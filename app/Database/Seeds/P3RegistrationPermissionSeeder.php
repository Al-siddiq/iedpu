<?php
declare(strict_types=1);
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
use RuntimeException;
final class P3RegistrationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $rows=[
 'registration.manage'=>['registration','manage','Manage registration form drafts','high','committee'],
 'registration.approve'=>['registration','approve','Approve and activate registration form versions','high','committee'],
 'privacy.manage'=>['privacy','manage','Manage privacy notice drafts','high','committee']
 ];
        $this->db->transBegin();
        try {
            foreach($rows as $key=>[$module,$action,$label,$risk,$domain]){
                $fields=['permission_key'=>$key,'module_code'=>$module,'action_code'=>$action,'permission_name'=>$label,
                    'description'=>'P3 release catalogue; grant domain: '.$domain,'risk_level'=>$risk,'requires_reason'=>1,'requires_online'=>1,'is_system_permission'=>1,'status'=>'active'];
                $old=$this->db->table('portal_permissions')->where('permission_key',$key)->get()->getRowArray();
                if($old){foreach($fields as $k=>$v)if((string)$old[$k]!== (string)$v)throw new RuntimeException('Permission catalogue drift at '.$key);continue;}
                if(!$this->db->table('portal_permissions')->insert($fields+['created_at'=>gmdate('Y-m-d H:i:s')]))throw new RuntimeException('Permission insert failed.');
            }
            if(!$this->db->transStatus()||!$this->db->transCommit())throw new RuntimeException('Catalogue transaction failed.');
        }catch(\Throwable $e){$this->db->transRollback();throw $e;}
    }
}
