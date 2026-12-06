<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3MemberProfessionalDetails extends Migration {
 public function up():void{
 if($this->db->tableExists('member_professional_details'))throw new RuntimeException('Existing member_professional_details; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE member_professional_details (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,member_id BIGINT UNSIGNED NOT NULL UNIQUE,education_level VARCHAR(120) NULL,occupation VARCHAR(160) NULL,profession VARCHAR(160) NULL,professional_details TEXT NULL,updated_at DATETIME(6) NULL,updated_by_user_id INT UNSIGNED NULL,FOREIGN KEY(member_id) REFERENCES members(id),FOREIGN KEY(updated_by_user_id) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: member_professional_details');
 }
 public function down():void{if($this->db->table('member_professional_details')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('member_professional_details',true);}
}
