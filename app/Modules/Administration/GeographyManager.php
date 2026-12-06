<?php
declare(strict_types=1);
namespace App\Modules\Administration;

use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Security\AtomicAuditedMutation;
use App\Libraries\Security\AuditTrail;
use App\Libraries\Security\RequestId;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class GeographyManager
{
    public function __construct(private readonly BaseConnection $db) {}
    public function canView(int $actor): bool
    {
        $p=new ScopeAuthorizer($this->db);
        return ENVIRONMENT==='development' && ($p->allows($actor,'organisation.view','global') || $p->allows($actor,'organisation.manage','global'));
    }
    public function canManage(int $actor): bool
    {
        return ENVIRONMENT==='development' && (new ScopeAuthorizer($this->db))->allows($actor,'organisation.manage','global');
    }
    public static function today(): string {return (new \DateTimeImmutable('now',new \DateTimeZone('Africa/Lagos')))->format('Y-m-d');}
    /** Shared operational eligibility for branch and office workflows. */
    public function covered(int $zone,int $state,bool $lock=false): bool
    {
        $sql="SELECT c.id FROM project_coverage_states c JOIN org_zones z ON z.id=c.zone_id JOIN geo_states s ON s.id=c.state_id
            WHERE c.zone_id=? AND c.state_id=? AND z.is_project_scope=1 AND z.status='active' AND s.is_active=1
            AND c.coverage_status='active' AND c.effective_from<=? AND (c.effective_to IS NULL OR c.effective_to>=?) AND c.approved_by_user_id IS NOT NULL AND c.approval_reference IS NOT NULL";
        return $this->db->query($sql.($lock?' FOR UPDATE':''),[$zone,$state,self::today(),self::today()])->getRowArray()!==null;
    }
    public function directory(int $actor): array
    {
        if (!$this->canView($actor)) throw new DomainException('Access denied.');
        return [
            'can_manage'=>$this->canManage($actor),'today'=>self::today(),
            'zones'=>$this->db->table('org_zones')->orderBy('zone_name')->get()->getResultArray(),
            'states'=>$this->db->table('geo_states')->orderBy('state_name')->get()->getResultArray(),
            'coverage'=>$this->db->query("SELECT c.*,z.zone_name,s.state_name,s.geo_type,s.is_active AS state_active,z.status AS zone_status,z.is_project_scope,
              (SELECT COUNT(*) FROM branches b WHERE b.zone_id=c.zone_id AND b.state_id=c.state_id) AS branch_count
              FROM project_coverage_states c JOIN org_zones z ON z.id=c.zone_id JOIN geo_states s ON s.id=c.state_id WHERE z.is_project_scope=1 ORDER BY s.state_name")->getResultArray()
        ];
    }
    public function save(int $actor,string $kind,array $data,?int $id=null): int
    {
        if (!$this->canManage($actor)) throw new DomainException('Access denied.');
        $reason=$this->text($data,'reason',500,true);
        return (new AtomicAuditedMutation($this->db))->run(function() use($actor,$kind,$data,$id,$reason): int {
            if (!$this->canManage($actor)) throw new DomainException('Access denied.');
            return match($kind) {
                'zones'=>$this->zone($actor,$data,$id,$reason),
                'states'=>$this->state($actor,$data,$id,$reason),
                'coverage'=>$this->coverage($actor,$data,$id,$reason),
                default=>throw new DomainException('Unknown directory.')
            };
        });
    }
    public function importStates(int $actor,array $rows,string $reason): int
    {
        if (!$this->canManage($actor) || count($rows)<1 || count($rows)>37 || trim($reason)==='' || strlen($reason)>500) throw new DomainException('Invalid import.');
        return (new AtomicAuditedMutation($this->db))->run(function() use($actor,$rows,$reason): int {
            if (!$this->canManage($actor)) throw new DomainException('Access denied.');
            foreach ($rows as $row) {
                if (!$row instanceof \stdClass) throw new DomainException('Invalid import row.');
                $this->state($actor,(array)$row,null,$reason);
            }
            return count($rows);
        });
    }
    private function zone(int $actor,array $d,?int $id,string $reason): int
    {
        $this->keys($d,['zone_code','zone_name','display_alias','description','is_project_scope','status','reason','approval_reference']);
        $code=$this->text($d,'zone_code',30,true);$name=$this->text($d,'zone_name',120,true);
        $alias=$this->text($d,'display_alias',120);
        $scope=$this->flag($d,'is_project_scope');$status=$this->choice($d,'status',['active','inactive']);
        $old=$id===null?null:$this->lock('org_zones',$id);
        if ($old && $old['zone_code']!==$code) throw new DomainException('Zone code cannot change.');
        $names=array_filter([$name,$alias]);
        foreach ($this->db->table('org_zones')->get()->getResultArray() as $other) {
            if ((int)$other['id']===$id) continue;
            foreach ($names as $n) foreach ([$other['zone_name'],$other['display_alias']] as $existing) {
                if ($existing!==null && $this->zoneName($existing)===$this->zoneName($n)) throw new DomainException('Duplicate zone name or alias.');
            }
            if ($scope && (int)$other['is_project_scope']===1) throw new DomainException('Only one project zone is authorised.');
        }
        if ($scope && (!$old || !(int)$old['is_project_scope'])) {
            if (!$this->text($d,'approval_reference',150,true)) throw new DomainException('Approved Northern Zone reference required.');
            // The administrator confirms the constitutional designation; never seed a zone or infer scope by its name.
            $reason=$this->reasonWithReference($reason,$d['approval_reference']);
        }
        if ($old && ((int)$old['is_project_scope']!==$scope || $status==='inactive')) {
            if ($this->db->table('branches')->where('zone_id',$id)->where('operational_status','active')->countAllResults()
                || $this->db->table('official_office_assignments')->where('zone_id',$id)->whereIn('assignment_status',['current','suspended'])->countAllResults()
                || $this->db->table('project_coverage_states')->where('zone_id',$id)->where('coverage_status','active')->countAllResults()) throw new DomainException('Close active coverage, branches and open office terms first.');
            if ((int)$old['is_project_scope']===1 && !$scope && ($this->db->table('branches')->where('zone_id',$id)->countAllResults() || $this->db->table('project_coverage_states')->where('zone_id',$id)->countAllResults() || $this->db->table('official_office_assignments')->where('zone_id',$id)->countAllResults())) throw new DomainException('Project scope cannot be removed from a zone with historical records.');
        }
        $fields=['zone_code'=>$code,'zone_name'=>$name,'display_alias'=>$alias,'description'=>$this->text($d,'description',5000),'is_project_scope'=>$scope,'status'=>$status];
        if ($id===null) $fields+=['public_id'=>$this->uuid(),'created_at'=>gmdate('Y-m-d H:i:s')]; else $fields['updated_at']=gmdate('Y-m-d H:i:s');
        $id=$this->persist('org_zones',$id,$fields);
        $this->audit($actor,'zone',$id,$reason,$id);return $id;
    }
    private function state(int $actor,array $d,?int $id,string $reason): int
    {
        $this->keys($d,['state_code','state_name','geo_type','is_active','reason']);
        $code=$this->text($d,'state_code',10,true);$name=$this->text($d,'state_name',100,true);
        $type=$this->choice($d,'geo_type',['state','fct']);$active=$this->flag($d,'is_active');
        if ($id!==null) {
            $old=$this->lock('geo_states',$id);
            if ($old['state_code']!==$code || $old['geo_type']!==$type) throw new DomainException('State code and type cannot change.');
            if (!$active && ($this->db->table('branches')->where('state_id',$id)->where('operational_status','active')->countAllResults() || $this->db->table('project_coverage_states')->where('state_id',$id)->where('coverage_status','active')->countAllResults())) throw new DomainException('Close active coverage and deactivate dependent branches first.');
        }
        if ($type==='fct') {
            $q=$this->db->table('geo_states')->where('geo_type','fct');if($id!==null)$q->where('id !=',$id);
            if($q->countAllResults())throw new DomainException('Only one FCT reference is permitted.');
        }
        $fields=['state_code'=>$code,'state_name'=>$name,'geo_type'=>$type,'country_code'=>'NG','is_active'=>$active];
        if ($id===null)$fields['created_at']=gmdate('Y-m-d H:i:s');
        $id=$this->persist('geo_states',$id,$fields);$this->audit($actor,'geographical_reference',$id,$reason);return $id;
    }
    private function coverage(int $actor,array $d,?int $id,string $reason): int
    {
        $this->keys($d,['zone_id','state_id','coverage_status','effective_from','effective_to','approval_reference','reason']);
        $zone=$this->id($d,'zone_id');$state=$this->id($d,'state_id');$z=$this->lock('org_zones',$zone);$s=$this->lock('geo_states',$state);
        $status=$this->choice($d,'coverage_status',['active','suspended','closed']);$from=$this->date($d,'effective_from',true);$to=$this->date($d,'effective_to',false);
        $reference=$this->text($d,'approval_reference',150,true);
        if (!(int)$z['is_project_scope'] || ($status==='active' && ($z['status']!=='active'||!(int)$s['is_active']))) throw new DomainException('Select an active project zone and geographical reference.');
        if ($to!==null && $to<$from) throw new DomainException('Invalid effective dates.');
        if ($id!==null) {
            $old=$this->lock('project_coverage_states',$id);
            if ((int)$old['zone_id']!==$zone||(int)$old['state_id']!==$state) throw new DomainException('Coverage identity cannot change.');
        }
        if ($status==='active') {
            $q=$this->db->table('project_coverage_states c')->join('geo_states s','s.id=c.state_id')->where('c.zone_id',$zone)->where('c.coverage_status','active')->where('s.geo_type',$s['geo_type']);
            if ($id!==null)$q->where('c.id !=',$id);
            if ($q->countAllResults()>=($s['geo_type']==='fct'?1:19)) throw new DomainException('Approved project coverage limit reached.');
        }
        if (($status!=='active'||$from>self::today()||($to!==null && $to<self::today())) && $this->db->table('branches')->where('zone_id',$zone)->where('state_id',$state)->where('operational_status','active')->countAllResults()) throw new DomainException('Deactivate affected branches before making coverage unavailable.');
        $fields=['zone_id'=>$zone,'state_id'=>$state,'coverage_status'=>$status,'effective_from'=>$from,'effective_to'=>$to,'approved_by_user_id'=>$actor,'approval_reference'=>$reference];
        if ($id===null)$fields['created_at']=gmdate('Y-m-d H:i:s');
        $id=$this->persist('project_coverage_states',$id,$fields);$this->audit($actor,'coverage',$id,$this->reasonWithReference($reason,$reference),$zone);return $id;
    }
    private function persist(string $table,?int $id,array $fields): int
    {
        if ($id===null) {if(!$this->db->table($table)->insert($fields))throw new DomainException('Record could not be saved.');return (int)$this->db->insertID();}
        if(!$this->db->table($table)->where('id',$id)->update($fields))throw new DomainException('Record could not be saved.');return $id;
    }
    private function lock(string $table,int $id): array
    {
        $r=$this->db->query("SELECT * FROM ".$table." WHERE id=? FOR UPDATE",[$id])->getRowArray();
        if (!$r)throw new DomainException('Record not found.');return $r;
    }
    private function audit(int $actor,string $kind,int $id,string $reason,?int $zone=null): void
    {
        (new AuditTrail($this->db))->append(['action_key'=>'organisation.'.$kind.'_saved','module_code'=>'administration','event_category'=>'system','outcome'=>'success','actor_user_id'=>$actor,'permission_key'=>'organisation.manage','subject_type'=>$kind,'subject_id'=>$id,'zone_id'=>$zone,'reason'=>$reason,'request_id'=>RequestId::current()]);
    }
    private function keys(array $d,array $allowed): void {if(array_diff(array_keys($d),$allowed))throw new DomainException('Unexpected fields.');}
    private function text(array $d,string $key,int $max,bool $required=false): ?string {$v=$d[$key]??null;if($v!==null&&!is_string($v))throw new DomainException('Invalid '.$key);$v=trim($v??'');if(($required&&$v==='')||strlen($v)>$max)throw new DomainException('Invalid '.$key);return $v===''?null:$v;}
    private function choice(array $d,string $key,array $values): string {$v=$this->text($d,$key,30,true);if(!in_array($v,$values,true))throw new DomainException('Invalid '.$key);return $v;}
    private function flag(array $d,string $key): int {if(!in_array($d[$key]??null,[0,1,'0','1'],true))throw new DomainException('Invalid '.$key);return (int)$d[$key];}
    private function id(array $d,string $key): int {$v=$d[$key]??null;if((!is_int($v)&&!is_string($v))||!($i=filter_var($v,FILTER_VALIDATE_INT))||$i<1)throw new DomainException('Invalid '.$key);return $i;}
    private function date(array $d,string $key,bool $required): ?string {$v=$this->text($d,$key,10,$required);if($v===null)return null;$date=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$date||$date->format('Y-m-d')!==$v)throw new DomainException('Invalid '.$key);return $v;}
    private function zoneName(string $name): string {$n=strtolower(preg_replace('/\s+/',' ',trim($name)));return $n==='north zone'?'northern zone':$n;}
    private function reasonWithReference(string $reason,string $reference): string {$v=$reason.'; Reference: '.$reference;if(strlen($v)>500)throw new DomainException('Reason and reference together must fit 500 characters.');return $v;}
    private function uuid(): string {$b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));}
}
