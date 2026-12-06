<?php
declare(strict_types=1);
namespace App\Modules\Administration;

use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Auth\VerifiedIdentifierResolver;
use App\Libraries\Security\AtomicAuditedMutation;
use App\Libraries\Security\AuditTrail;
use App\Libraries\Security\RequestId;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class EnumeratorManager
{
    public function __construct(private readonly BaseConnection $db) {}
    public function canManage(int $actor): bool
    {return ENVIRONMENT==='development'&&(new ScopeAuthorizer($this->db))->allows($actor,'enumerators.manage','global');}
    private function guard(int $actor): void {if(!$this->canManage($actor))throw new DomainException('Enumerator management is unavailable.');}
    private function eligibleBranch(int $id,bool $lock=false): ?array
    {
        $b=$this->db->query("SELECT b.id,b.zone_id,b.state_id,b.branch_name FROM branches b WHERE b.id=? AND b.operational_status='active' AND b.recognition_status='approved'".($lock?' FOR UPDATE':''),[$id])->getRowArray();
        return $b && $b['state_id']!==null && (new GeographyManager($this->db))->covered((int)$b['zone_id'],(int)$b['state_id'],$lock)?$b:null;
    }
    /** Exact, least-privilege permission bundle; no fixed role name or ID. */
    private function suitableRole(int $id,bool $lock=false): bool
    {
        $r=$this->db->query('SELECT * FROM portal_roles WHERE id=?'.($lock?' FOR UPDATE':''),[$id])->getRowArray();
        if(!$r||$r['status']!=='active'||!(int)$r['is_assignable']||(int)$r['requires_second_approval']||(int)$r['is_system_role'])return false;
        $p=$this->db->table('portal_role_permissions rp')->select('p.permission_key,p.status')->join('portal_permissions p','p.id=rp.permission_id')->where('rp.role_id',$id)->get()->getResultArray();
        return count($p)===1&&$p[0]['permission_key']==='members.register'&&$p[0]['status']==='active';
    }
    /** WP03-D must call this inside its audited transaction, after auth/MFA validation. */
    public function canRegister(int $actor,int $branchId,bool $lock=false): bool
    {
        if($actor<1||!$this->eligibleBranch($branchId,$lock))return false;
        $u=$this->db->table('users')->select('active,status,deleted_at')->where('id',$actor)->get()->getRowArray();
        if(!$u||!(int)$u['active']||$u['status']==='banned'||$u['deleted_at']!==null)return false;
        if(!(new VerifiedIdentifierResolver($this->db))->hasVerifiedIdentifier($actor)
            ||!(new ScopeAuthorizer($this->db))->allows($actor,'members.register','branch',null,$branchId))return false;
        $rows=$this->db->query("SELECT a.role_id,a.zone_id,b.zone_id AS actual_zone FROM portal_user_role_assignments a JOIN branches b ON b.id=a.branch_id
            WHERE a.user_id=? AND a.branch_id=? AND a.scope_type='branch' AND a.assignment_status='active' AND a.starts_at<=UTC_TIMESTAMP(6) AND a.expires_at>UTC_TIMESTAMP(6)".($lock?' FOR UPDATE':''),[$actor,$branchId])->getResultArray();
        foreach($rows as $r)if(($r['zone_id']===null||(int)$r['zone_id']===(int)$r['actual_zone'])&&$this->suitableRole((int)$r['role_id'],$lock))return true;
        return false;
    }
    public function myBranches(int $actor): array
    {
        if (ENVIRONMENT!=='development') throw new DomainException('Enumerator access unavailable.');
        $rows=$this->db->query("SELECT DISTINCT b.id,b.branch_name FROM portal_user_role_assignments a JOIN branches b ON b.id=a.branch_id WHERE a.user_id=? AND a.scope_type='branch'",[$actor])->getResultArray();
        return array_values(array_filter($rows,fn($b)=>$this->canRegister($actor,(int)$b['id'])));
    }
    public function directory(int $actor): array
    {
        $this->guard($actor);
        $branches=[];foreach($this->db->table('branches')->select('id')->where('operational_status','active')->get()->getResultArray() as $b){$row=$this->eligibleBranch((int)$b['id']);if($row)$branches[]=$row;}
        $roles=[];foreach($this->db->table('portal_roles')->select('id,role_code,role_name')->where('status','active')->orderBy('role_name')->get()->getResultArray() as $r){if($this->suitableRole((int)$r['id']))$roles[]=$r;}
        // History remains visible after role retirement or geography closure.
        $assignments=$this->db->query("SELECT a.id,a.user_id,a.role_id,a.branch_id,a.starts_at,a.expires_at,a.assignment_status,
            a.assignment_reason,a.revoked_at,r.role_name,b.branch_name,
            CASE WHEN a.assignment_status='active' AND a.expires_at<=UTC_TIMESTAMP(6) THEN 'expired' WHEN a.assignment_status='active' AND a.starts_at>UTC_TIMESTAMP(6) THEN 'scheduled' ELSE a.assignment_status END AS effective_status
            FROM portal_user_role_assignments a JOIN portal_roles r ON r.id=a.role_id JOIN branches b ON b.id=a.branch_id JOIN org_zones z ON z.id=b.zone_id
            WHERE a.scope_type='branch' AND z.is_project_scope=1 AND EXISTS(SELECT 1 FROM portal_role_permissions rp JOIN portal_permissions p ON p.id=rp.permission_id WHERE rp.role_id=r.id AND p.permission_key='members.register')
            ORDER BY a.id DESC LIMIT 200")->getResultArray();
        return ['branches'=>$branches,'roles'=>$roles,'assignments'=>$assignments];
    }
    public function createProfile(int $actor,array $data): int
    {
        $this->guard($actor);$this->keys($data,['role_code','role_name','reason']);
        $code=$this->text($data,'role_code',80);$name=$this->text($data,'role_name',120);$reason=$this->text($data,'reason',500);
        if(!preg_match('/\A[a-z][a-z0-9_]*\z/D',$code))throw new DomainException('Use a stable lowercase code with underscores.');
        return (new AtomicAuditedMutation($this->db))->run(function()use($actor,$code,$name,$reason):int{
            $this->guard($actor);
            $p=$this->db->table('portal_permissions')->where('permission_key','members.register')->where('status','active')->get()->getRowArray();
            if(!$p)throw new DomainException('Run the P3 permission catalogue seeder.');
            if($this->db->table('portal_roles')->where('role_code',$code)->countAllResults())throw new DomainException('Role code already exists.');
            if(!$this->db->table('portal_roles')->insert(['role_code'=>$code,'role_name'=>$name,'description'=>'Branch-scoped assisted registration only','is_system_role'=>0,'is_assignable'=>1,'requires_second_approval'=>0,'status'=>'active','created_at'=>gmdate('Y-m-d H:i:s')]))throw new DomainException('Role could not be saved.');
            $id=(int)$this->db->insertID();
            if(!$this->db->table('portal_role_permissions')->insert(['role_id'=>$id,'permission_id'=>$p['id'],'granted_at'=>gmdate('Y-m-d H:i:s'),'granted_by_user_id'=>$actor]))throw new DomainException('Permission link failed.');
            $this->audit($actor,'profile_created','portal_role',$id,$reason,null,null);return $id;
        });
    }
    public function allocate(int $actor,array $data): int
    {
        $this->guard($actor);$this->keys($data,['identifier','role_id','branch_id','starts_at','expires_at','reason']);
        $identifier=$this->text($data,'identifier',190);$role=$this->id($data,'role_id');$branch=$this->id($data,'branch_id');
        $start=$this->localTime($data,'starts_at');$end=$this->localTime($data,'expires_at');$reason=$this->text($data,'reason',500);
        if($end<=$start||$end<=gmdate('Y-m-d H:i:s'))throw new DomainException('Expiry must be after the start and in the future.');
        return (new AtomicAuditedMutation($this->db))->run(function()use($actor,$identifier,$role,$branch,$start,$end,$reason):int{
            $this->guard($actor);
            $target=(new VerifiedIdentifierResolver($this->db))->resolve($identifier);
            if(!$target||$target['user_id']===$actor)throw new DomainException('Select another existing verified account.');
            $uid=$target['user_id'];
            $u=$this->db->query('SELECT id,active,status,deleted_at FROM users WHERE id=? FOR UPDATE',[$uid])->getRowArray();
            if(!$u||!(int)$u['active']||$u['status']==='banned'||$u['deleted_at']!==null)throw new DomainException('Account unavailable.');
            $b=$this->eligibleBranch($branch,true);
            if(!$b||!$this->suitableRole($role,true))throw new DomainException('Select an eligible branch and least-privilege enumerator profile.');
            // Reject overlap with ANY other nonempty active/scheduled profile or allocation.
            $conflict=$this->db->query("SELECT a.id FROM portal_user_role_assignments a JOIN portal_roles r ON r.id=a.role_id
                WHERE a.user_id=? AND a.assignment_status IN ('active','suspended') AND r.status='active' AND a.starts_at<? AND (a.expires_at IS NULL OR a.expires_at>?)
                AND EXISTS(SELECT 1 FROM portal_role_permissions rp WHERE rp.role_id=a.role_id) LIMIT 1",[$uid,$end,$start])->getRowArray();
            if($conflict)throw new DomainException('Account already has an overlapping allocation or permission-bearing role. Resolve it before assigning.');
            $now=gmdate('Y-m-d H:i:s');
            if(!$this->db->table('portal_user_role_assignments')->insert(['public_id'=>$this->uuid(),'user_id'=>$uid,'role_id'=>$role,'scope_type'=>'branch','zone_id'=>$b['zone_id'],'branch_id'=>$branch,'starts_at'=>$start,'expires_at'=>$end,'assignment_status'=>'active','assignment_reason'=>$reason,'assigned_by_user_id'=>$actor,'created_at'=>$now]))throw new DomainException('Allocation could not be saved.');
            $id=(int)$this->db->insertID();$this->audit($actor,'allocated','portal_role_assignment',$id,$reason,(int)$b['zone_id'],$branch);return $id;
        });
    }
    public function changeStatus(int $actor,int $id,array $data): void
    {
        $this->guard($actor);$this->keys($data,['status','reason']);$status=$this->text($data,'status',20);$reason=$this->text($data,'reason',500);
        if(!in_array($status,['suspended','revoked'],true))throw new DomainException('Choose suspend or revoke.');
        (new AtomicAuditedMutation($this->db))->run(function()use($actor,$id,$status,$reason):void{
            $this->guard($actor);
            $a=$this->db->query("SELECT a.*,b.zone_id AS actual_zone FROM portal_user_role_assignments a JOIN branches b ON b.id=a.branch_id JOIN org_zones z ON z.id=b.zone_id WHERE a.id=? AND a.scope_type='branch' AND z.is_project_scope=1 FOR UPDATE",[$id])->getRowArray();
            if(!$a||(int)$a['user_id']===$actor||!in_array($a['assignment_status'],['active','suspended'],true)||!$this->suitableRole((int)$a['role_id'],true))throw new DomainException('No manageable enumerator allocation found.');
            if($status==='suspended'&&$a['assignment_status']!=='active')throw new DomainException('Allocation already suspended.');
            $fields=['assignment_status'=>$status];if($status==='revoked')$fields+=['revoked_at'=>gmdate('Y-m-d H:i:s'),'revoked_by_user_id'=>$actor];
            if(!$this->db->table('portal_user_role_assignments')->where('id',$id)->update($fields))throw new DomainException('Allocation update failed.');
            $this->audit($actor,$status,'portal_role_assignment',$id,$reason,(int)$a['actual_zone'],(int)$a['branch_id']);
        });
    }
    private function audit(int $actor,string $action,string $subject,int $id,string $reason,?int $zone,?int $branch):void
    {(new AuditTrail($this->db))->append(['action_key'=>'enumerators.'.$action,'module_code'=>'administration','event_category'=>'role','outcome'=>'success','actor_user_id'=>$actor,'permission_key'=>'enumerators.manage','subject_type'=>$subject,'subject_id'=>$id,'zone_id'=>$zone,'branch_id'=>$branch,'reason'=>$reason,'request_id'=>RequestId::current()]);}
    private function keys(array $d,array $allowed):void{if(array_diff(array_keys($d),$allowed))throw new DomainException('Unexpected fields.');}
    private function text(array $d,string $key,int $max):string{$v=$d[$key]??null;if(!is_string($v)||trim($v)===''||strlen(trim($v))>$max)throw new DomainException('Invalid '.$key);return trim($v);}
    private function id(array $d,string $key):int{$v=$d[$key]??null;if((!is_int($v)&&!is_string($v))||!($i=filter_var($v,FILTER_VALIDATE_INT))||$i<1)throw new DomainException('Invalid '.$key);return $i;}
    private function localTime(array $d,string $key):string{$v=$this->text($d,$key,16);$t=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v,new \DateTimeZone('Africa/Lagos'));if(!$t||$t->format('Y-m-d\TH:i')!==$v)throw new DomainException('Invalid '.$key);return $t->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');}
    private function uuid():string{$b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));}
}
