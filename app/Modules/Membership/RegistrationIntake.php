<?php
declare(strict_types=1);
namespace App\Modules\Membership;
use App\Libraries\Auth\LoginIdentifier;
use App\Libraries\Security\AtomicAuditedMutation;
use App\Libraries\Security\AuditTrail;
use App\Libraries\Security\RequestId;
use App\Modules\Administration\EnumeratorManager;
use App\Modules\Administration\GeographyManager;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;

final class RegistrationIntake {
 public function __construct(private readonly BaseConnection $db){}
 public static function enabled():bool{return ENVIRONMENT==='development' && (string)env('IEDPU_ENABLE_DEVELOPMENT_REGISTRATION','0')==='1';}
 private function guard():void{if(!self::enabled())throw new DomainException('Development registration is disabled.');}
 private function activeVersion(bool $lock=false):array{
 $rows=$this->db->query("SELECT f.*,n.title AS notice_title,n.notice_text,n.professional_consent_text,n.notice_status,n.effective_at,n.retired_at,n.approved_by_user_id AS notice_approver FROM registration_form_versions f JOIN privacy_notice_versions n ON n.id=f.privacy_notice_version_id WHERE f.form_status='active' AND f.approved_by_user_id IS NOT NULL AND f.effective_from<=UTC_TIMESTAMP(6) AND (f.effective_to IS NULL OR f.effective_to>UTC_TIMESTAMP(6)) AND n.notice_status='active' AND n.approved_by_user_id IS NOT NULL AND n.effective_at<=UTC_TIMESTAMP(6) AND n.retired_at IS NULL".($lock?' FOR UPDATE':''))->getResultArray();
 if(count($rows)!==1)throw new DomainException('No single approved active registration form and notice are available.');
 $r=$rows[0];$r['rules']=$this->db->table('registration_field_rules')->where('form_version_id',$r['id'])->where('is_active',1)->orderBy('sequence_number')->get()->getResultArray();
 if(!$r['rules'])throw new DomainException('Registration fields unavailable.');
 return $r;
 }
 private function branch(int $id,bool $lock=false):?array{
 $b=$this->db->query("SELECT id,zone_id,state_id,branch_name FROM branches WHERE id=? AND operational_status='active' AND recognition_status='approved'".($lock?' FOR UPDATE':''),[$id])->getRowArray();
 return $b&&$b['state_id']!==null&&(new GeographyManager($this->db))->covered((int)$b['zone_id'],(int)$b['state_id'],$lock)?$b:null;
 }
 public function configuration(?int $actor):array{
 $this->guard();$v=$this->activeVersion();
 $branches=[];if($actor!==null)$branches=(new EnumeratorManager($this->db))->myBranches($actor);
 else foreach($this->db->table('branches')->select('id')->where('operational_status','active')->get()->getResultArray() as $b){$x=$this->branch((int)$b['id']);if($x)$branches[]=['id'=>$x['id'],'branch_name'=>$x['branch_name']];}
 $rules=[];foreach($v['rules'] as $r){$def=RegistrationFieldCatalogue::FIELDS[$r['field_code']]??null;if(!$def||$def[1]!==$r['data_type'])throw new DomainException('Unsupported active field configuration.');$rules[]=['field_code'=>$r['field_code'],'field_label'=>$r['field_label'],'data_type'=>$r['data_type'],'is_required'=>(int)$r['is_required'],'max_length'=>$def[2],'optional_consent_type'=>$r['optional_consent_type']];}
 return ['form_id'=>$v['id'],'form_title'=>$v['title'],'notice_id'=>$v['privacy_notice_version_id'],'notice_title'=>$v['notice_title'],'notice_text'=>$v['notice_text'],'professional_consent_text'=>$v['professional_consent_text'],'rules'=>$rules,'branches'=>$branches,'states'=>$this->db->table('geo_states')->select('id,state_name')->where('is_active',1)->orderBy('state_name')->get()->getResultArray(),'ancestral_areas'=>$this->db->table('emirate_ancestral_areas')->select('id,area_name')->where('is_active',1)->orderBy('area_name')->get()->getResultArray()];
 }
 public function submit(?int $actor,array $d):array{
 $this->guard();if(array_diff(array_keys($d),['request_key','form_id','notice_id','acknowledged','professional_consent','fields']))throw new DomainException('Unexpected submission fields.');
 $key=$d['request_key']??null;if(!is_string($key)||!preg_match('/\A[a-f0-9]{64}\z/D',$key))throw new DomainException('Invalid submission key.');
 if(($d['acknowledged']??null)!==true||!is_bool($d['professional_consent']??null)||!(($d['fields']??null) instanceof \stdClass))throw new DomainException('Acknowledge the notice and provide valid fields.');
 $form=$this->positiveId($d['form_id']??null);$notice=$this->positiveId($d['notice_id']??null);$raw=(array)$d['fields'];ksort($raw);
 $digest=hash('sha256',($actor===null?'self':'assisted:'.$actor).':'.$key);
 $payload=hash('sha256',json_encode([$form,$notice,$raw,$d['acknowledged'],$d['professional_consent']],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
 return (new AtomicAuditedMutation($this->db))->run(function()use($actor,$d,$raw,$form,$notice,$digest,$payload):array{
 $this->guard();
 $branch=$this->positiveId($raw['branch_id']??null);$b=$this->branch($branch,true);
 if(!$b||($actor!==null&&!(new EnumeratorManager($this->db))->canRegister($actor,$branch,true)))throw new DomainException('Selected branch is not available to this submission.');
 $existing=$this->db->query('SELECT id,registration_reference,payload_digest FROM member_registrations WHERE request_digest=? FOR UPDATE',[$digest])->getRowArray();
 if($existing){if(!hash_equals($existing['payload_digest'],$payload))throw new DomainException('Submission key already used for different information.');$this->audit($actor,(int)$existing['id'],$branch,(int)$b['zone_id'],'registration.retry_received');return ['reference'=>$existing['registration_reference'],'status'=>'pending','replayed'=>true];}
 $v=$this->activeVersion(true);if((int)$v['id']!==$form||(int)$v['privacy_notice_version_id']!==$notice)throw new DomainException('Configuration changed. Reload the form and acknowledge the current notice.');
 $values=$this->validate($v,$raw,$d['professional_consent']);$now=gmdate('Y-m-d H:i:s');
 $matches=$this->duplicates($values);
 $memberKeys=['first_name','middle_name','last_name','other_names','gender','date_of_birth','ancestral_area_id','ancestry_details','current_residence_country','current_residence_state_id','current_residence_city','current_residence_lga','current_residence_address','relationship_to_iedpu'];
 $member=$this->insert('members',array_intersect_key($values,array_flip($memberKeys))+['public_id'=>$this->uuid(),'current_branch_id'=>$branch,'verification_status'=>'pending','membership_status'=>'inactive','created_at'=>$now,'created_by_user_id'=>$actor]);
 foreach(['phone','email'] as $type)if(isset($values[$type]))$this->insert('member_contact_points',['member_id'=>$member,'contact_type'=>$type,'contact_value'=>$values[$type],'normalised_value'=>$values[$type],'is_primary'=>1,'is_verified'=>0,'created_at'=>$now]);
 $prof=array_intersect_key($values,array_flip(['education_level','occupation','profession','professional_details']));
 if($prof)$this->insert('member_professional_details',$prof+['member_id'=>$member,'updated_at'=>$now,'updated_by_user_id'=>$actor]);
 $reference=$this->reference();
 $channel=$actor===null?'self':'assisted';
 $reg=$this->insert('member_registrations',['public_id'=>$this->uuid(),'registration_reference'=>$reference,'member_id'=>$member,'branch_id'=>$branch,'submission_channel'=>$channel,'submitted_by_user_id'=>$actor,'enumerator_user_id'=>$actor,'submission_status'=>'pending','submission_snapshot'=>json_encode($values,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'privacy_notice_version_id'=>$notice,'registration_form_version_id'=>$form,'submitted_at'=>$now,'last_status_at'=>$now,'created_at'=>$now,'request_digest'=>$digest,'payload_digest'=>$payload]);
 $this->insert('member_branch_assignments',['member_id'=>$member,'branch_id'=>$branch,'starts_on'=>GeographyManager::today(),'assignment_status'=>'current','recorded_by_user_id'=>$actor,'created_at'=>$now]);
 $this->insert('member_privacy_acknowledgements',['member_id'=>$member,'privacy_notice_version_id'=>$notice,'acknowledgement_method'=>$channel,'acknowledged_by_user_id'=>$actor,'acknowledged_at'=>$now,'source_registration_id'=>$reg]);
 if($d['professional_consent'])$this->insert('member_consents',['member_id'=>$member,'consent_type'=>'professional_profile','purpose_description'=>$v['professional_consent_text'],'privacy_notice_version_id'=>$notice,'consent_status'=>'granted','granted_at'=>$now,'recorded_by_user_id'=>$actor,'consent_method'=>$channel,'created_at'=>$now]);
 foreach($matches as $m)$this->insert('member_duplicate_cases',['member_id'=>$member,'possible_duplicate_member_id'=>$m['id'],'case_status'=>'open','match_reason'=>$m['reason'],'created_at'=>$now]);
 $this->audit($actor,$reg,$branch,(int)$b['zone_id'],'registration.submitted');
 if($matches)$this->audit($actor,$reg,$branch,(int)$b['zone_id'],'registration.duplicate_review_flagged');
 return ['reference'=>$reference,'status'=>'pending','replayed'=>false];
 });
 }
 private function validate(array $v,array $raw,bool $consent):array{
 $rules=[];foreach($v['rules'] as $r)$rules[$r['field_code']]=$r;
 if(array_diff(array_keys($raw),array_keys($rules)))throw new DomainException('Unexpected or inactive registration fields.');
 $out=[];$hasProfessional=false;
 foreach(RegistrationFieldCatalogue::FIELDS as $k=>$def)if($def[3]&&(!isset($rules[$k])||!(int)$rules[$k]['is_required']))throw new DomainException('Invalid structural configuration.');
 foreach($rules as $k=>$r){$def=RegistrationFieldCatalogue::FIELDS[$k]??null;if(!$def||$def[1]!==$r['data_type']||$def[4]!==$r['optional_consent_type'])throw new DomainException('Invalid active field configuration.');
 [$label,$type,$max,$structural,$category]=$def;$x=$raw[$k]??null;
 if($category!==null){$hasProfessional=true;if((int)$r['is_required'])throw new DomainException('Invalid professional field configuration.');}
 if($x===null||$x===''){if((int)$r['is_required'])throw new DomainException('Required: '.$label);continue;}
 if($category!==null&&!$consent)throw new DomainException('Professional data requires separate consent.');
 if($type==='confirmation'){if($x!==true)throw new DomainException('Confirm existing IEDPU membership.');$out[$k]=true;continue;}
 if(in_array($type,['branch','state','ancestral_area'],true)){$id=$this->positiveId($x);if($type!=='branch'&&!$this->db->table($type==='state'?'geo_states':'emirate_ancestral_areas')->where('id',$id)->where('is_active',1)->countAllResults())throw new DomainException('Invalid selection: '.$label);$out[$k]=$id;continue;}
 if(!is_string($x)||trim($x)===''||strlen(trim($x))>($max?:10))throw new DomainException('Invalid '.$label);$x=trim($x);
 if($type==='phone'||$type==='email'){try{$n=LoginIdentifier::normalise($x);}catch(\Throwable){throw new DomainException('Invalid '.$label);}if($n['type']!==$type)throw new DomainException('Invalid '.$label);$x=$n['value'];}
 if($type==='date'){$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$x);if(!$dt||$dt->format('Y-m-d')!==$x||$x>GeographyManager::today()||$x<'1900-01-01')throw new DomainException('Invalid date of birth.');}
 $out[$k]=$x;
 }
 if($consent&&(!$hasProfessional||trim((string)$v['professional_consent_text'])===''))throw new DomainException('Optional consent is unavailable for this form.');
 return $out;
 }
 private function duplicates(array $v):array{
 $rows=$this->db->query("SELECT DISTINCT m.id FROM members m WHERE m.anonymised_at IS NULL AND m.first_name=? AND m.last_name=? ORDER BY m.id LIMIT 21",[$v['first_name'],$v['last_name']])->getResultArray();
 $out=[];foreach($rows as $r)$out[(int)$r['id']]=['id'=>(int)$r['id'],'reason'=>'Matching first and last name; human review required.'];
 foreach(['phone','email'] as $t)if(isset($v[$t]))foreach($this->db->query("SELECT DISTINCT c.member_id FROM member_contact_points c JOIN members m ON m.id=c.member_id WHERE c.contact_type=? AND c.normalised_value=? AND c.is_active=1 AND m.anonymised_at IS NULL ORDER BY c.member_id LIMIT 21",[$t,$v[$t]])->getResultArray() as $r){$id=(int)$r['member_id'];$out[$id]=['id'=>$id,'reason'=>'Shared contact indicator; human review required, not proof of duplicate.'];}
 // Bound review fanout; stop rather than silently ignore additional candidates.
 if(count($out)>20)throw new DomainException('Registration requires assisted review. Contact the branch.');
 return array_values($out);
 }
 private function reference():string{
 $rows=$this->db->query("SELECT * FROM identifier_sequences WHERE sequence_code='REGISTRATION_REFERENCE' AND is_active=1 FOR UPDATE")->getResultArray();
 if(count($rows)!==1)throw new DomainException('Registration reference sequence unavailable.');
 $s=$rows[0];$width=(int)$s['number_width'];$last=(int)$s['last_value'];if($s['reset_period']!=='never'||$width<1||$width>18||$last<0||$last>=10**$width-1)throw new DomainException('Registration reference sequence exhausted or unsupported.');
 $next=$last+1;$ref=$s['prefix'].str_pad((string)$next,$width,'0',STR_PAD_LEFT);
 if(!$this->db->table('identifier_sequences')->where('id',$s['id'])->update(['last_value'=>$next,'updated_at'=>gmdate('Y-m-d H:i:s')]))throw new RuntimeException('Sequence update failed.');
 return $ref;
 }
 private function insert(string $table,array $data):int{if(!$this->db->table($table)->insert($data))throw new RuntimeException('Registration persistence failed.');return (int)$this->db->insertID();}
 private function audit(?int $actor,int $id,int $branch,int $zone,string $action):void{(new AuditTrail($this->db))->append(['action_key'=>$action,'module_code'=>'membership','event_category'=>'membership','outcome'=>'success','actor_user_id'=>$actor,'permission_key'=>$actor===null?null:'members.register','subject_type'=>'member_registration','subject_id'=>$id,'branch_id'=>$branch,'zone_id'=>$zone,'reason'=>'Development intake; pending branch verification.','request_id'=>RequestId::current()]);}
 private function positiveId(mixed $x):int{if((!is_int($x)&&!is_string($x))||!($i=filter_var($x,FILTER_VALIDATE_INT))||$i<1)throw new DomainException('Invalid selection.');return $i;}
 private function uuid():string{$b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));}
}
