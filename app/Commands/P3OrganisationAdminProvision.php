<?php
declare(strict_types=1);

namespace App\Commands;

use App\Libraries\Security\AtomicAuditedMutation;
use App\Libraries\Security\AuditTrail;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use RuntimeException;
use Throwable;

/** Owner-authorised local development provisioning; not production bootstrap. */
final class P3OrganisationAdminProvision extends BaseCommand
{
    protected $group = 'IEDPU';
    protected $name = 'iedpu:p3-organisation-admin-provision';
    protected $description = 'Provision a persistent Committee organisation administrator on the existing local development database.';

    public function run(array $params): int
    {
        if (ENVIRONMENT !== 'development'
            || CLI::getOption('confirm-owner-authorised') !== 'yes') {
            CLI::write('REFUSED: development and explicit owner authorisation are required.','red');
            return 1;
        }
        $db = Database::connect();
        if (!in_array((string)$db->hostname,['localhost','127.0.0.1','::1'],true)
            || (string)$db->database !== 'iedpu_dev') {
            CLI::write('REFUSED: use only local iedpu_dev.','red');
            return 1;
        }
        $phone = CLI::getOption('phone');
        if (!is_string($phone) || !preg_match('/\A\+[1-9][0-9]{7,14}\z/D',$phone)) {
            CLI::write('Provide --phone with the existing verified E.164 number.','red');
            return 1;
        }
        $permissionKeys=['organisation.view','organisation.manage','enumerators.manage','branches.view','branches.manage','branches.activate','offices.view','offices.manage','registration.manage','registration.approve','privacy.view','privacy.manage','privacy.approve'];
        $now=(new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        $start=$now->format('Y-m-d H:i:s.u');
        try {
            (new AtomicAuditedMutation($db))->run(function() use($db,$permissionKeys,$start,$phone): void {
                if ($db->table('portal_bootstrap_state')->countAllResults()!==0) throw new RuntimeException('Formal bootstrap already recorded; use the approved governance workflow.');
                $actor=$db->table('portal_login_identifiers i')->select('i.user_id')
                    ->join('users u','u.id=i.user_id')->where('i.normalised_value',$phone)
                    ->where('i.identifier_type','phone')->where('i.status','active')
                    ->where('i.verified_at IS NOT NULL',null,false)->where('u.active',1)->get()->getRowArray();
                if (!$actor) throw new RuntimeException('Existing verified account is missing.');
                $id=(int)$actor['user_id'];
                if (!$db->table('portal_totp_factors')->where('user_id',$id)->countAllResults()) {
                    throw new RuntimeException('Account must first enrol TOTP.');
                }
                $permissions=$db->table('portal_permissions')->select('id,permission_key')->whereIn('permission_key',$permissionKeys)
                    ->where('status','active')->get()->getResultArray();
                if (count($permissions)!==count($permissionKeys)) throw new RuntimeException('Required active permission catalogue entries are missing.');
                $role=$db->table('portal_roles')->where('role_code','committee_organisation_administrator')->get()->getRowArray();
                if (!$role) {
                    $db->table('portal_roles')->insert([
                        'role_code'=>'committee_organisation_administrator','role_name'=>'Committee Organisation Administrator',
                        'description'=>'Owner-authorised local development role for organisation directory, branches and official offices.',
                        'is_system_role'=>0,'is_assignable'=>0,'requires_second_approval'=>0,'status'=>'active','created_at'=>$start
                    ]);
                    $roleId=(int)$db->insertID();
                    foreach ($permissions as $permission) {
                        $db->table('portal_role_permissions')->insert(['role_id'=>$roleId,'permission_id'=>$permission['id'],'granted_at'=>$start,'granted_by_user_id'=>$id]);
                    }
                } else {
                    $roleId=(int)$role['id'];
                    $actual=$db->table('portal_role_permissions')->select('permission_id')->where('role_id',$roleId)->get()->getResultArray();
                    $actualIds=array_map('intval',array_column($actual,'permission_id'));
                    $expectedIds=array_map('intval',array_column($permissions,'id'));
                    sort($actualIds);sort($expectedIds);
                    $enumeratorId=(int)array_values(array_filter($permissions,static fn($x)=>$x['permission_key']==='enumerators.manage'))[0]['id'];
                    $manageId=(int)array_values(array_filter($permissions,static fn($x)=>$x['permission_key']==='organisation.manage'))[0]['id'];
                    $newKeys=['registration.manage','registration.approve','privacy.view','privacy.manage','privacy.approve'];
                    $newIds=array_map('intval',array_column(array_filter($permissions,static fn($x)=>in_array($x['permission_key'],$newKeys,true)),'id'));
                    $wpBIds=array_values(array_diff($expectedIds,$newIds));
                    $previousIds=array_values(array_diff($wpBIds,[$enumeratorId]));
                    $originalIds=array_values(array_diff($wpBIds,[$manageId,$enumeratorId]));
                    if (($actualIds!==$expectedIds && $actualIds!==$wpBIds && $actualIds!==$previousIds && $actualIds!==$originalIds) || $role['status']!=='active' || (int)$role['is_assignable']!==0
                        || $db->table('portal_user_role_assignments')->where('role_id',$roleId)->where('user_id !=',$id)->countAllResults()) {
                        throw new RuntimeException('Existing role differs or belongs to another account; refusing to modify it.');
                    }
                }
                $existing=$db->table('portal_user_role_assignments')->where('role_id',$roleId)->where('user_id',$id)
                    ->where('assignment_status','active')->get()->getResultArray();
                if ($existing) {
                    if (count($existing)!==1 || $existing[0]['scope_type']!=='global' || $existing[0]['expires_at']!==null
                        || $existing[0]['starts_at']>$start || $existing[0]['zone_id']!==null || $existing[0]['branch_id']!==null) {
                        throw new RuntimeException('Existing assignment differs; inspect before changing it.');
                    }
                    if (isset($previousIds) && $actualIds!==$expectedIds) {
                        foreach(array_diff($expectedIds,$actualIds) as $permissionId) {
                            if (!$db->table('portal_role_permissions')->insert(['role_id'=>$roleId,'permission_id'=>$permissionId,'granted_at'=>$start,'granted_by_user_id'=>$id])) throw new RuntimeException('Approved permission extension failed.');
                        }
                        (new AuditTrail($db))->append(['action_key'=>'security.local_registration_permissions_granted','module_code'=>'security','event_category'=>'role','outcome'=>'success','subject_type'=>'user','subject_id'=>$id,'permission_key'=>'registration.manage','reason'=>'Owner-approved P3-WP03-C persistent local role extension.']);
                        return;
                    }
                    (new AuditTrail($db))->append(['action_key'=>'security.local_organisation_admin_verified','module_code'=>'security','event_category'=>'role','outcome'=>'success','subject_type'=>'user','subject_id'=>$id,'reason'=>'Owner-authorised CLI confirmed existing persistent development grant.']);
                    return;
                }
                if ($db->table('portal_user_role_assignments')->where('role_id',$roleId)->where('user_id',$id)->countAllResults()) {
                    throw new RuntimeException('A prior assignment was ended; use the approved role governance workflow.');
                }
                $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);
                $uuid=vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
                $db->table('portal_user_role_assignments')->insert([
                    'public_id'=>$uuid,'user_id'=>$id,'role_id'=>$roleId,'scope_type'=>'global',
                    'starts_at'=>$start,'expires_at'=>null,'assignment_status'=>'active',
                    'assignment_reason'=>'Owner-authorised persistent local development organisation administrator','assigned_by_user_id'=>$id,'created_at'=>$start
                ]);
                (new AuditTrail($db))->append([
                    'action_key'=>'security.local_organisation_admin_provisioned','module_code'=>'security','event_category'=>'role',
                    'outcome'=>'success','actor_user_id'=>null,'subject_type'=>'user','subject_id'=>$id,
                    'reason'=>'Owner-authorised CLI provisioning on iedpu_dev; persistent scoped role; not production bootstrap.'
                ]);
            });
        } catch (Throwable $error) {
            CLI::write('FAIL: '.$error->getMessage(),'red');
            return 1;
        }
        CLI::write('OK: existing account has persistent Committee organisation administration permissions.','green');
        CLI::write('No expiry. Sign out and sign in with existing password and TOTP.','yellow');
        return 0;
    }
}
