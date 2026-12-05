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

/** Local synthetic acceptance only. Never provisions a real administrator. */
final class P3OrganisationTestAccess extends BaseCommand
{
    protected $group = 'IEDPU';
    protected $name = 'iedpu:p3-organisation-test-access';
    protected $description = 'Grant the existing synthetic test actor temporary branch and office management access.';

    public function run(array $params): int
    {
        if (ENVIRONMENT !== 'development'
            || (string)env('IEDPU_ALLOW_SYNTHETIC_AUTH','0') !== '1'
            || CLI::getOption('confirm-synthetic') === null
            || CLI::getOption('confirm-disposable') === null) {
            CLI::write('REFUSED: development, synthetic opt-in and both confirmations are required.','red');
            return 1;
        }
        $db = Database::connect();
        if (!in_array((string)$db->hostname,['localhost','127.0.0.1','::1'],true)
            || (string)$db->database !== 'iedpu_disposable_invitation') {
            CLI::write('REFUSED: use only local iedpu_disposable_invitation.','red');
            return 1;
        }
        $permissionKeys=['branches.manage','branches.activate','offices.manage'];
        $now=(new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        $start=$now->format('Y-m-d H:i:s.u');
        $expiry=$now->modify('+8 hours')->format('Y-m-d H:i:s.u');
        try {
            (new AtomicAuditedMutation($db))->run(function() use($db,$permissionKeys,$start,$expiry): void {
                $actor=$db->table('portal_login_identifiers i')->select('i.user_id')
                    ->join('users u','u.id=i.user_id')->where('i.normalised_value','+2348000000000')
                    ->where('i.identifier_type','phone')->where('i.status','active')
                    ->where('i.verified_at IS NOT NULL',null,false)->where('u.active',1)->get()->getRowArray();
                if (!$actor) throw new RuntimeException('Existing verified synthetic actor is missing.');
                $id=(int)$actor['user_id'];
                if (!$db->table('portal_totp_factors')->where('user_id',$id)->countAllResults()) {
                    throw new RuntimeException('Synthetic actor must first enrol TOTP.');
                }
                $permissions=$db->table('portal_permissions')->select('id,permission_key')->whereIn('permission_key',$permissionKeys)
                    ->where('status','active')->get()->getResultArray();
                if (count($permissions)!==count($permissionKeys)) throw new RuntimeException('Required active permission catalogue entries are missing.');
                $role=$db->table('portal_roles')->where('role_code','synthetic_p3_organisation_acceptance')->get()->getRowArray();
                if (!$role) {
                    $db->table('portal_roles')->insert([
                        'role_code'=>'synthetic_p3_organisation_acceptance','role_name'=>'P3 Organisation Acceptance (LOCAL TEST ONLY)',
                        'description'=>'Synthetic branch and office management; time-limited, never production.',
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
                    if ($actualIds!==$expectedIds || $role['status']!=='active' || (int)$role['is_assignable']!==0
                        || $db->table('portal_user_role_assignments')->where('role_id',$roleId)->where('user_id !=',$id)->countAllResults()) {
                        throw new RuntimeException('Existing fixture role differs; refusing to modify it.');
                    }
                }
                // Renew by ending only previous active fixture grants and recording a fresh grant.
                $db->table('portal_user_role_assignments')->where('role_id',$roleId)->where('user_id',$id)->where('assignment_status','active')
                    ->update(['assignment_status'=>'revoked','revoked_at'=>$start,'revoked_by_user_id'=>$id]);
                $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);
                $uuid=vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
                $db->table('portal_user_role_assignments')->insert([
                    'public_id'=>$uuid,'user_id'=>$id,'role_id'=>$roleId,'scope_type'=>'global',
                    'starts_at'=>$start,'expires_at'=>$expiry,'assignment_status'=>'active',
                    'assignment_reason'=>'TEMPORARY LOCAL P3 SYNTHETIC ACCEPTANCE ONLY','assigned_by_user_id'=>$id,'created_at'=>$start
                ]);
                (new AuditTrail($db))->append([
                    'action_key'=>'security.synthetic_p3_organisation_access','module_code'=>'security','event_category'=>'role',
                    'outcome'=>'success','actor_user_id'=>$id,'subject_type'=>'user','subject_id'=>$id,
                    'reason'=>'Local disposable acceptance only; branch and office permissions expire in eight hours.'
                ]);
            });
        } catch (Throwable $error) {
            CLI::write('FAIL: '.$error->getMessage(),'red');
            return 1;
        }
        CLI::write('OK: synthetic +2348000000000 has temporary branch and office management permissions.','green');
        CLI::write('Expires in eight hours. Sign out and sign in with existing password and TOTP.','yellow');
        return 0;
    }
}
