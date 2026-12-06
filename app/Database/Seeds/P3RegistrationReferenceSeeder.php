<?php
declare(strict_types=1);
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
use RuntimeException;
final class P3RegistrationReferenceSeeder extends Seeder {
 public function run():void{
 if(ENVIRONMENT!=='development')throw new RuntimeException('Development reference setup only.');
 $q=$this->db->table('identifier_sequences')->where('sequence_code','REGISTRATION_REFERENCE');
 if($q->countAllResults())return;
 if(!$this->db->table('identifier_sequences')->insert(['sequence_code'=>'REGISTRATION_REFERENCE','prefix'=>'DEV-REG-','period_key'=>'all','last_value'=>0,'number_width'=>6,'reset_period'=>'never','is_active'=>1,'updated_at'=>gmdate('Y-m-d H:i:s')]))throw new RuntimeException('Reference setup failed.');
 }
}
