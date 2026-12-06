<?php
declare(strict_types=1);
namespace App\Modules\Membership;
use App\Libraries\Auth\ScopeAuthorizer;
use App\Libraries\Security\AtomicAuditedMutation;
use App\Libraries\Security\AuditTrail;
use App\Libraries\Security\RequestId;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class RegistrationConfiguration {
 public function __construct(private readonly BaseConnection $db){}
 public function allows(int $actor,string $p):bool{return ENVIRONMENT==='development'&&(new ScopeAuthorizer($this->db))->allows($actor,$p,'global');}
 private function guard(int $actor,string $p):void{if(!$this->allows($actor,$p))throw new DomainException('Permission denied.');}
 public function canView(int $actor):bool{foreach(['registration.manage','registration.approve','privacy.manage','privacy.approve','privacy.view'] as $p)if($this->allows($actor,$p))return true;return false;}
 public function directory(int $actor):array {
 if(!$this->canView($actor))throw new DomainException('Permission denied.');
 $permissions=[];foreach(['registration.manage','registration.approve','privacy.manage','privacy.approve'] as $p)$permissions[$p]=$this->allows($actor,$p);
 return ['permissions'=>$permissions,'notices'=>$this->db->table('privacy_notice_versions')->orderBy('id','DESC')->get()->getResultArray(),'forms'=>$this->db->table('registration_form_versions')->orderBy('id','DESC')->get()->getResultArray(),'rules'=>$this->db->table('registration_field_rules')->orderBy('sequence_number')->get()->getResultArray(),'catalogue'=>RegistrationFieldCatalogue::display(),'live_registration'=>false];
 }
 public function save(int $actor,string $kind,array $d,?int $id=null):int{
 [$table,$status,$perm]=$this->kind($kind);$this->guard($actor,$perm.'.manage');
 $notice=$kind==='notice';$this->keys($d,$notice?['version_code','title','notice_text','professional_consent_text','reason']:['version_code','title','description','privacy_notice_version_id','rules','reason']);
 $reason=$this->text($d,'reason',500,true);$fields=['version_code'=>$this->text($d,'version_code',40,true),'title'=>$this->text($d,'title',180,true)];
 if($notice){$fields+=['notice_text'=>$this->text($d,'notice_text',20000,true),'professional_consent_text'=>$this->text($d,'professional_consent_text',4000)];$rules=[];}
 else {$fields+=['description'=>$this->text($d,'description',5000),'privacy_notice_version_id'=>$this->id($d,'privacy_notice_version_id')];$rules=$this->rules($d['rules']??null);}
 return (new AtomicAuditedMutation($this->db))->run(function()use($actor,$kind,$table,$status,$perm,$notice,$id,$fields,$rules,$reason):int{
 $this->guard($actor,$perm.'.manage');$now=gmdate('Y-m-d H:i:s');
 if(!$notice&&$this->lock('privacy_notice_versions',$fields['privacy_notice_version_id'])['notice_status']==='retired')throw new DomainException('Choose a non-retired notice.');
 if($id!==null){$old=$this->lock($table,$id);if($old[$status]!=='draft'||$old['version_code']!==$fields['version_code'])throw new DomainException('Only draft content can be edited; code is immutable.');$fields+=['reviewed_at'=>null,'reviewed_by_user_id'=>null];}
 else {$fields+=['created_at'=>$now,$status=>'draft'];if($notice)$fields['effective_at']=$now;}
 $id=$this->persist($table,$id,$fields);
 if(!$notice){if(!$this->db->table('registration_field_rules')->where('form_version_id',$id)->delete())throw new DomainException('Could not replace draft rules.');foreach($rules as $r)if(!$this->db->table('registration_field_rules')->insert($r+['form_version_id'=>$id,'created_at'=>$now]))throw new DomainException('Rule save failed.');}
 $this->audit($actor,$kind,'draft_saved',$id,$reason,$perm.'.manage');return $id;
 });
 }
 public function transition(int $actor,string $kind,int $id,array $d):void{
 [$table,$status,$perm]=$this->kind($kind);$notice=$kind==='notice';$this->keys($d,['action','reason','approval_reference']);
 $action=$this->text($d,'action',20,true);$reason=$this->text($d,'reason',500,true);
 if(!in_array($action,['review','approve','activate','retire'],true)||($notice&&$action==='activate'))throw new DomainException('Invalid transition; notice activates with its form.');
 $permission=$perm.($action==='review'?'.manage':'.approve');$this->guard($actor,$permission);
 $ref=$action==='approve'?$this->text($d,'approval_reference',150,true):null;
 (new AtomicAuditedMutation($this->db))->run(function()use($actor,$kind,$table,$status,$notice,$id,$action,$reason,$ref,$permission):void{
 $this->guard($actor,$permission);$r=$this->lock($table,$id);$now=gmdate('Y-m-d H:i:s');
 if($action==='review'){
 if($r[$status]!=='draft')throw new DomainException('Review a draft only.');
 if(!$notice)$this->checkForm($id,$r);
 $this->persist($table,$id,['reviewed_at'=>$now,'reviewed_by_user_id'=>$actor]);
 }elseif($action==='approve'){
 if($r[$status]!=='draft'||$r['reviewed_at']===null)throw new DomainException('Review the current draft first.');
 if(!$notice)$this->checkForm($id,$r);
 $this->persist($table,$id,[$status=>'approved','approved_by_user_id'=>$actor,'approval_reference'=>$ref]);
 }elseif($action==='activate'){
 if($r[$status]!=='approved'||$r['approved_by_user_id']===null)throw new DomainException('Approve the form first.');
 $this->guard($actor,'privacy.approve');$n=$this->checkForm($id,$r);
 foreach($this->db->table('registration_form_versions')->where('form_status','active')->get()->getResultArray() as $old){$this->persist('registration_form_versions',(int)$old['id'],['form_status'=>'retired','effective_to'=>$now]);$this->audit($actor,'form','retired',(int)$old['id'],'Superseded by active version.','registration.approve');}
 foreach($this->db->table('privacy_notice_versions')->where('notice_status','active')->get()->getResultArray() as $old){if((int)$old['id']===(int)$n['id'])continue;if($this->db->table('registration_form_versions')->where('privacy_notice_version_id',$old['id'])->where('form_status','approved')->countAllResults())throw new DomainException('Retire approved forms linked to the old notice first.');$this->persist('privacy_notice_versions',(int)$old['id'],['notice_status'=>'retired','retired_at'=>$now]);$this->audit($actor,'notice','retired',(int)$old['id'],'Superseded by active version.','privacy.approve');}
 if($n['notice_status']==='approved'){$this->persist('privacy_notice_versions',(int)$n['id'],['notice_status'=>'active','effective_at'=>$now]);$this->audit($actor,'notice','activated',(int)$n['id'],$reason,'privacy.approve');}
 $this->persist($table,$id,[$status=>'active','effective_from'=>$now]);
 }else{
 if(!in_array($r[$status],['approved','active'],true))throw new DomainException('Retire approved or active versions only.');
 if($notice&&$this->db->table('registration_form_versions')->where('privacy_notice_version_id',$id)->whereIn('form_status',['approved','active'])->countAllResults())throw new DomainException('Retire dependent forms first.');
 $fields=[$status=>'retired'];if($notice)$fields['retired_at']=$now;elseif($r['effective_from']!==null)$fields['effective_to']=$now;
 $this->persist($table,$id,$fields);
 }
 $this->audit($actor,$kind,['review'=>'reviewed','approve'=>'approved','activate'=>'activated','retire'=>'retired'][$action],$id,$reason,$permission);
 });
 }
 private function checkForm(int $id,array $r):array{
 $n=$this->lock('privacy_notice_versions',(int)$r['privacy_notice_version_id']);
 if(!in_array($n['notice_status'],['approved','active'],true)||$n['approved_by_user_id']===null)throw new DomainException('Approve the linked privacy notice first.');
 $rules=$this->db->table('registration_field_rules')->where('form_version_id',$id)->get()->getResultArray();
 $this->rules(array_map(fn($x)=>(object)array_intersect_key($x,array_flip(['field_code','field_label','is_required','counts_for_completeness','is_active','sequence_number'])),$rules));
 foreach($rules as $rule)if((int)$rule['is_active']&&$rule['optional_consent_type']!==null&&trim((string)$n['professional_consent_text'])==='')throw new DomainException('Optional professional fields require purpose-specific consent wording in the notice.');
 return $n;
 }
 private function rules(mixed $rows):array{
 if(!is_array($rows)||!count($rows)||count($rows)>count(RegistrationFieldCatalogue::FIELDS))throw new DomainException('Invalid field rules.');
 $out=[];$codes=[];$seq=[];
 foreach($rows as $row){if(!$row instanceof \stdClass)throw new DomainException('Invalid rule.');$d=(array)$row;$this->keys($d,['field_code','field_label','is_required','counts_for_completeness','is_active','sequence_number']);
 $code=$this->text($d,'field_code',80,true);$def=RegistrationFieldCatalogue::FIELDS[$code]??null;if(!$def||isset($codes[$code]))throw new DomainException('Unknown or duplicate field.');
 [$label,$type,$max,$mandatory,$consent]=$def;$required=$this->flag($d,'is_required');$active=$this->flag($d,'is_active');$complete=$this->flag($d,'counts_for_completeness');$order=$this->id($d,'sequence_number');
 if($order>65535||isset($seq[$order])||($required&&!$active)||($complete&&!$active)||($mandatory&&(!$active||!$required))||($consent!==null&&($required||$complete)))throw new DomainException('Invalid rule for '.$code.'; professional data is optional and excluded from completeness.');
 $codes[$code]=true;$seq[$order]=true;$out[]=['field_code'=>$code,'field_label'=>$this->text($d,'field_label',160,true),'data_type'=>$type,'is_required'=>$required,'counts_for_completeness'=>$complete,'is_active'=>$active,'optional_consent_type'=>$consent,'sequence_number'=>$order];}
 foreach(RegistrationFieldCatalogue::FIELDS as $code=>$def)if($def[3]&&!isset($codes[$code]))throw new DomainException('Missing structural field: '.$code);
 return $out;
 }
 private function kind(string $kind):array{return match($kind){'notice'=>['privacy_notice_versions','notice_status','privacy'],'form'=>['registration_form_versions','form_status','registration'],default=>throw new DomainException('Unknown configuration type.')};}
 private function lock(string $table,int $id):array{$r=$this->db->query('SELECT * FROM '.$table.' WHERE id=? FOR UPDATE',[$id])->getRowArray();if(!$r)throw new DomainException('Version not found.');return $r;}
 private function persist(string $table,?int $id,array $fields):int{if($id===null){if(!$this->db->table($table)->insert($fields))throw new DomainException('Save failed.');return (int)$this->db->insertID();}if(!$this->db->table($table)->where('id',$id)->update($fields))throw new DomainException('Save failed.');return $id;}
 private function audit(int $actor,string $kind,string $action,int $id,string $reason,string $permission):void{(new AuditTrail($this->db))->append(['action_key'=>($kind==='notice'?'privacy.notice_':'registration.form_').$action,'module_code'=>'membership','event_category'=>'system','outcome'=>'success','actor_user_id'=>$actor,'permission_key'=>$permission,'subject_type'=>$kind==='notice'?'privacy_notice_version':'registration_form_version','subject_id'=>$id,'reason'=>$reason,'request_id'=>RequestId::current()]);}
 private function keys(array $d,array $a):void{if(array_diff(array_keys($d),$a))throw new DomainException('Unexpected fields.');}
 private function text(array $d,string $k,int $max,bool $required=false):?string{$v=$d[$k]??null;if($v!==null&&!is_string($v))throw new DomainException('Invalid '.$k);$v=trim($v??'');if(($required&&$v==='')||strlen($v)>$max)throw new DomainException('Invalid '.$k);return $v===''?null:$v;}
 private function flag(array $d,string $k):int{if(!in_array($d[$k]??null,[0,1,'0','1'],true))throw new DomainException('Invalid '.$k);return (int)$d[$k];}
 private function id(array $d,string $k):int{$v=$d[$k]??null;if((!is_int($v)&&!is_string($v))||!($i=filter_var($v,FILTER_VALIDATE_INT))||$i<1)throw new DomainException('Invalid '.$k);return $i;}
}
