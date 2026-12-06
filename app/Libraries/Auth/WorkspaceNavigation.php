<?php
declare(strict_types=1);
namespace App\Libraries\Auth;

use App\Modules\Administration\ScopedDirectory;
use App\Modules\Administration\GeographyManager;
use App\Modules\Administration\OfficeDirectoryManager;
use App\Modules\Administration\EnumeratorManager;
use App\Modules\Membership\RegistrationConfiguration;
use App\Modules\Membership\RegistrationIntake;
use CodeIgniter\Database\BaseConnection;

/** UI capability discovery only. Each destination retains its own server authorization. */
final class WorkspaceNavigation
{
 public function __construct(private readonly BaseConnection $db){}
 private function item(string $path,string $label,string $short,string $icon,string $description):array
 {return compact('path','label','short','icon','description');}
 public function discover(int $id,bool $mfa):array
 {
 $policy=new ScopeAuthorizer($this->db);$groups=['committee'=>[],'branch'=>[],'enumerator'=>[],'account'=>[]];
 $roleMfa=$mfa&&$policy->requiresPendingMfa($id);
 $factor=$mfa&&$this->db->table('portal_totp_factors')->where('user_id',$id)->countAllResults()>0;
 if($roleMfa){
  $directory=new ScopedDirectory($this->db);
  $globalDirectory=false;$scopedDirectory=false;
  foreach(['zones','branches','offices','roles','permissions'] as $kind){
   if($policy->allows($id,$directory->permissionFor($kind),'global'))$globalDirectory=true;
   elseif($directory->canView($kind,$id))$scopedDirectory=true;
  }
  if($globalDirectory)$groups['committee'][]=$this->item('administration/workspace','Organisation directory','Directory','list-ul','View authorised organisational records.');
  elseif($scopedDirectory)$groups['branch'][]=$this->item('administration/workspace','Organisation directory','Directory','list-ul','View records within your assigned scope.');
  if((new GeographyManager($this->db))->canView($id))$groups['committee'][]=$this->item('administration/organisation','Zones and geography','Geography','globe','Maintain geographical references and approved coverage.');
  if($policy->allows($id,'branches.manage','global'))$groups['committee'][]=$this->item('administration/branches','Branches','Branches','people','Manage recognised branch records.');
  if((new OfficeDirectoryManager($this->db))->canManage($id))$groups['committee'][]=$this->item('administration/offices','Official offices','Offices','building','Manage official offices and holder terms.');
  if((new EnumeratorManager($this->db))->canManage($id))$groups['committee'][]=$this->item('administration/enumerators','Enumerators','Enumerators','person-check','Manage authorised branch allocations.');
  if((new RegistrationConfiguration($this->db))->canView($id))$groups['committee'][]=$this->item('administration/registration-configuration','Registration configuration','Registration','clipboard-check','Manage versioned registration rules and privacy notices.');
  if(ENVIRONMENT==='development'){
   $branches=(new EnumeratorManager($this->db))->myBranches($id);
   if($branches){$groups['enumerator'][]=$this->item('enumerator/workspace','My branch allocation','Allocation','person-check','View your current authorised branch.');
    if(RegistrationIntake::enabled())$groups['enumerator'][]=$this->item('enumerator/register','Assisted registration','Register','person-plus','Submit registration for your assigned branch.');}
  }
 }
 if($factor){
  if($policy->allows($id,'users.invite','global')||$policy->allows($id,'approvals.decide','global')||$policy->allows($id,'approvals.view','global'))$groups['committee'][]=$this->item('administration/invitations','Account invitations','Invitations','envelope','Manage invitations within your approval authority.');
  $groups['account'][]=$this->item('account/security','Account security','Security','shield-lock','Manage your password and account security.');
 }
 return $groups;
 }
 public function navigation(array $groups,string $surface='app'):array
 {
 $nav=[$this->item('app','Dashboard','Home','house-door','Return to your application dashboard.')];
 if($surface==='app'){
  if($groups['committee'])$nav[]=$this->item('committee','Committee administration','Committee','building','Open authorised Committee services.');
  if($groups['branch'])$nav[]=$this->item('branch','Branch administration','Branch','people','Open your scoped branch services.');
  if($groups['enumerator'])$nav[]=$this->item('enumerator/workspace','Enumerator workspace','Enumerator','person-check','Open your assigned branch workspace.');
 }else{
  if($surface==='committee')$nav[]=$this->item('committee','Committee home','Committee','building','Return to Committee home.');
  if($surface==='branch')$nav[]=$this->item('branch','Branch home','Branch','people','Return to branch home.');
  $nav=array_merge($nav,$groups[$surface]??[]);
 }
 return array_merge($nav,$groups['account'],[$this->item('/','Public homepage','Public','globe','Return to public information.')]);
 }
 public function flags(int $id,bool $mfa):array
 {
 $g=$this->discover($id,$mfa);return ['privileged_access'=>!empty($g['committee'])||!empty($g['branch'])||!empty($g['enumerator']),'administration_available'=>!empty($g['committee'])||!empty($g['branch']),'workspace_available'=>true];
 }
}
