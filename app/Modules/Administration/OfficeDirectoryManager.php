<?php
declare(strict_types=1);

namespace App\Modules\Administration;

use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Security\AtomicAuditedMutation;
use App\Libraries\Security\AuditTrail;
use App\Libraries\Security\RequestId;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;

/** Official organisational records only; never provisions users or portal roles. */
final class OfficeDirectoryManager
{
    public function __construct(private readonly BaseConnection $db) {}

    public function canManage(int $actor): bool
    {
        return ENVIRONMENT === 'development'
            && (new ScopeAuthorizer($this->db))->allows($actor, 'offices.manage', 'global');
    }

    private function authorise(int $actor): void
    {
        if (!$this->canManage($actor)) throw new RuntimeException('Office management is unavailable.');
    }

    public function directory(int $actor): array
    {
        $this->authorise($actor);
        return [
            'offices'=>$this->db->table('official_office_catalog')->orderBy('office_name')->get()->getResultArray(),
            'zones'=>$this->db->table('org_zones')->select('id,zone_name')->where('is_project_scope',1)->where('status','active')->orderBy('zone_name')->get()->getResultArray(),
            'branches'=>$this->db->query("SELECT b.id,b.branch_name,b.zone_id FROM branches b JOIN org_zones z ON z.id=b.zone_id WHERE z.is_project_scope=1 AND z.status='active' AND b.operational_status='active' AND b.recognition_status='approved' AND EXISTS (SELECT 1 FROM project_coverage_states c JOIN geo_states s ON s.id=c.state_id WHERE c.zone_id=b.zone_id AND c.state_id=b.state_id AND s.is_active=1 AND c.coverage_status='active' AND c.effective_from<=? AND (c.effective_to IS NULL OR c.effective_to>=?) AND c.approved_by_user_id IS NOT NULL AND c.approval_reference IS NOT NULL) ORDER BY b.branch_name",[GeographyManager::today(),GeographyManager::today()])->getResultArray(),
        ];
    }

    public function terms(int $actor, int $officeId, int $page): array
    {
        $this->authorise($actor);
        if ($officeId<1 || $page<1 || $page>10000) throw new DomainException('Invalid page.');
        $rows=$this->db->query("SELECT a.id,a.holder_name_snapshot,a.term_start_date,a.term_end_date,a.assignment_status,a.appointment_method,a.appointment_reference,z.zone_name,b.branch_name
            FROM official_office_assignments a JOIN org_zones z ON z.id=a.zone_id
            JOIN official_office_catalog o ON o.id=a.office_id
            LEFT JOIN branches b ON b.id=a.branch_id
            WHERE a.office_id=? AND z.is_project_scope=1
            AND ((o.organisational_level='zone' AND a.branch_id IS NULL) OR (o.organisational_level='branch' AND b.zone_id=z.id))
            ORDER BY a.term_start_date DESC,a.id DESC LIMIT 51 OFFSET ".(($page-1)*50),[$officeId])->getResultArray();
        return ['items'=>array_slice($rows,0,50),'has_more'=>count($rows)>50,'page'=>$page];
    }

    public function saveOffice(int $actor,array $data,?int $id=null): int
    {
        $this->authorise($actor);
        $this->keys($data,['office_code','office_name','organisational_level','description','source_section','reason']);
        $reason=$this->text($data,'reason',500,true);
        $level=$this->text($data,'organisational_level',20,true);
        if (!in_array($level,['national','zone','branch'],true)) throw new DomainException('Select a valid office level.');
        $fields=['office_code'=>$this->text($data,'office_code',80,true),
            'office_name'=>$this->text($data,'office_name',150,true),'organisational_level'=>$level,
            'description'=>$this->text($data,'description',5000),'source_section'=>$this->text($data,'source_section',80)];
        return (new AtomicAuditedMutation($this->db))->run(function() use($actor,$fields,$id,$reason): int {
            $this->authorise($actor);
            if ($id===null) {
                $this->db->table('official_office_catalog')->insert($fields+['is_active'=>1,'created_at'=>gmdate('Y-m-d H:i:s')]);
                $id=(int)$this->db->insertID();
                $action='created';
            } else {
                $old=$this->lockOffice($id);
                if ($old['office_code']!==$fields['office_code'] || $old['organisational_level']!==$fields['organisational_level']) {
                    throw new DomainException('Office code and level are immutable. Create a separate office type.');
                }
                $this->db->table('official_office_catalog')->where('id',$id)->update($fields);
                $action='updated';
            }
            $this->audit($actor,'office_'.$action,'official_office',$id,$reason);
            return $id;
        });
    }

    public function appoint(int $actor,array $data): int
    {
        $this->authorise($actor);
        $this->keys($data,['office_id','zone_id','branch_id','holder_name_snapshot','term_start_date','term_end_date','appointment_method','appointment_reference','reason']);
        $officeId=$this->id($data,'office_id');
        $zoneId=$this->id($data,'zone_id');
        $branchId=$this->id($data,'branch_id',false);
        $start=$this->date($data,'term_start_date',true);
        $end=$this->date($data,'term_end_date',false);
        if ($start>gmdate('Y-m-d') || ($end!==null && ($end<$start || $end<gmdate('Y-m-d')))) throw new DomainException('Current term dates are invalid.');
        $reason=$this->text($data,'reason',500,true);
        $fields=['holder_name_snapshot'=>$this->text($data,'holder_name_snapshot',180,true),
            'appointment_method'=>$this->text($data,'appointment_method',30),
            'appointment_reference'=>$this->text($data,'appointment_reference',150,true)];
        return (new AtomicAuditedMutation($this->db))->run(function() use($actor,$officeId,$zoneId,$branchId,$start,$end,$reason,$fields): int {
            $this->authorise($actor);
            $office=$this->lockOffice($officeId);
            if (!(int)$office['is_active'] || !in_array($office['organisational_level'],['zone','branch'],true)) throw new DomainException('Only active zonal or branch offices can be assigned.');
            if (($office['organisational_level']==='branch')!==($branchId!==null)) throw new DomainException('Select the correct office scope.');
            $this->lockScope($zoneId,$branchId,true);
            $existing=$this->db->table('official_office_assignments')->where('office_id',$officeId)->where('zone_id',$zoneId)->where('branch_id',$branchId)
                ->groupStart()->whereIn('assignment_status',['current','suspended'])
                ->orGroupStart()->where('term_start_date <=',$end??'9999-12-31')->groupStart()->where('term_end_date',null)->orWhere('term_end_date >=',$start)->groupEnd()->groupEnd()->groupEnd()->countAllResults();
            if ($existing>0) throw new DomainException('An overlapping or unresolved term already exists. Close the prior term first.');
            $this->db->table('official_office_assignments')->insert($fields+[
                'public_id'=>$this->uuid(),'member_id'=>null,'office_id'=>$officeId,'zone_id'=>$zoneId,'branch_id'=>$branchId,
                'term_start_date'=>$start,'term_end_date'=>$end,'assignment_status'=>'current',
                'recorded_by_user_id'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s')]);
            $id=(int)$this->db->insertID();
            $this->audit($actor,'office_term_recorded','official_office_assignment',$id,$reason,$zoneId,$branchId);
            return $id;
        });
    }

    public function closeTerm(int $actor,int $id,array $data): void
    {
        $this->authorise($actor);
        $this->keys($data,['term_end_date','assignment_status','reason']);
        $end=$this->date($data,'term_end_date',true);
        $status=$this->text($data,'assignment_status',20,true);
        $reason=$this->text($data,'reason',500,true);
        if (!in_array($status,['completed','vacated','revoked'],true) || $end>gmdate('Y-m-d')) throw new DomainException('Select a valid closing status and date.');
        (new AtomicAuditedMutation($this->db))->run(function() use($actor,$id,$end,$status,$reason): void {
            $this->authorise($actor);
            $term=$this->db->query('SELECT * FROM official_office_assignments WHERE id=? FOR UPDATE',[$id])->getRowArray();
            if (!$term || !in_array($term['assignment_status'],['current','suspended'],true) || $term['zone_id']===null) throw new DomainException('No open project term found.');
            $office=$this->lockOffice((int)$term['office_id']);
            $zone=(int)$term['zone_id'];$branch=$term['branch_id']===null?null:(int)$term['branch_id'];
            if (!in_array($office['organisational_level'],['zone','branch'],true) || (($office['organisational_level']==='branch')!==($branch!==null))) throw new DomainException('Invalid term scope.');
            $this->lockScope($zone,$branch,false);
            if ($end<$term['term_start_date']) throw new DomainException('End date cannot precede start date.');
            $this->db->table('official_office_assignments')->where('id',$id)->update(['term_end_date'=>$end,'assignment_status'=>$status]);
            $this->audit($actor,'office_term_'.$status,'official_office_assignment',$id,$reason,$zone,$branch);
        });
    }

    private function lockOffice(int $id): array
    {
        $row=$this->db->query('SELECT * FROM official_office_catalog WHERE id=? FOR UPDATE',[$id])->getRowArray();
        if (!$row) throw new DomainException('Office not found.');
        return $row;
    }

    private function lockScope(int $zone,?int $branch,bool $active): void
    {
        $z=$this->db->query('SELECT * FROM org_zones WHERE id=? AND is_project_scope=1 FOR UPDATE',[$zone])->getRowArray();
        if (!$z || ($active && $z['status']!=='active')) throw new DomainException('Select a project zone.');
        if ($branch!==null) {
            $b=$this->db->query('SELECT * FROM branches WHERE id=? AND zone_id=? FOR UPDATE',[$branch,$zone])->getRowArray();
            if (!$b || ($active && ($b['operational_status']!=='active'||$b['recognition_status']!=='approved'||$b['state_id']===null||!(new GeographyManager($this->db))->covered($zone,(int)$b['state_id'],true)))) throw new DomainException('Select an approved active branch in this zone.');
        }
    }

    private function audit(int $actor,string $action,string $subject,int $id,string $reason,?int $zone=null,?int $branch=null): void
    {
        (new AuditTrail($this->db))->append(['action_key'=>'organisation.'.$action,'module_code'=>'administration',
            'event_category'=>'system','outcome'=>'success','actor_user_id'=>$actor,'subject_type'=>$subject,'subject_id'=>$id,
            'zone_id'=>$zone,'branch_id'=>$branch,'reason'=>$reason,'request_id'=>RequestId::current()]);
    }
    private function keys(array $data,array $allowed): void {if (array_diff(array_keys($data),$allowed)) throw new DomainException('Unexpected fields.');}
    private function text(array $data,string $key,int $max,bool $required=false): ?string
    {
        $v=$data[$key]??null;
        if ($v!==null && !is_string($v)) throw new DomainException('Invalid field: '.$key);
        $v=trim($v??'');
        if (($required && $v==='') || strlen($v)>$max) throw new DomainException('Invalid field: '.$key);
        return $v===''?null:$v;
    }
    private function id(array $data,string $key,bool $required=true): ?int
    {
        $v=$data[$key]??null;
        if (!$required && ($v===null||$v==='')) return null;
        if ((!is_int($v)&&!is_string($v)) || !($id=filter_var($v,FILTER_VALIDATE_INT)) || $id<1) throw new DomainException('Invalid selection: '.$key);
        return $id;
    }
    private function date(array $data,string $key,bool $required): ?string
    {
        $v=$this->text($data,$key,10,$required);
        if ($v===null) return null;
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if (!$d || $d->format('Y-m-d')!==$v) throw new DomainException('Invalid date: '.$key);
        return $v;
    }
    private function uuid(): string
    {
        $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
    }
}
