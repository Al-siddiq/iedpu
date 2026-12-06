<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3MemberContactPoints extends Migration {
 public function up():void{
 if($this->db->tableExists('member_contact_points'))throw new RuntimeException('Existing member_contact_points; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE member_contact_points (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,member_id BIGINT UNSIGNED NOT NULL,contact_type VARCHAR(20) NOT NULL,contact_value VARCHAR(190) NOT NULL,normalised_value VARCHAR(190) NOT NULL,is_primary TINYINT(1) NOT NULL DEFAULT 0,is_verified TINYINT(1) NOT NULL DEFAULT 0,verified_at DATETIME(6) NULL,verification_method VARCHAR(30) NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME(6) NOT NULL,updated_at DATETIME(6) NULL,FOREIGN KEY(member_id) REFERENCES members(id),CHECK(contact_type IN ('phone','email')),KEY(contact_type,normalised_value),KEY(member_id,contact_type)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: member_contact_points');
 }
 public function down():void{if($this->db->table('member_contact_points')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('member_contact_points',true);}
}
