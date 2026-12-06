<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3MemberRegistrations extends Migration {
 public function up():void{
 if($this->db->tableExists('member_registrations'))throw new RuntimeException('Existing member_registrations; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE member_registrations (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,public_id CHAR(36) NOT NULL UNIQUE,registration_reference VARCHAR(70) NOT NULL UNIQUE,member_id BIGINT UNSIGNED NOT NULL,branch_id BIGINT UNSIGNED NOT NULL,submission_channel VARCHAR(25) NOT NULL,submitted_by_user_id INT UNSIGNED NULL,enumerator_user_id INT UNSIGNED NULL,submission_status VARCHAR(25) NOT NULL,submission_snapshot JSON NOT NULL,privacy_notice_version_id BIGINT UNSIGNED NOT NULL,registration_form_version_id BIGINT UNSIGNED NOT NULL,submitted_at DATETIME(6) NOT NULL,last_status_at DATETIME(6) NULL,created_at DATETIME(6) NOT NULL,request_digest CHAR(64) NOT NULL UNIQUE,payload_digest CHAR(64) NOT NULL,FOREIGN KEY(member_id) REFERENCES members(id),FOREIGN KEY(branch_id) REFERENCES branches(id),FOREIGN KEY(submitted_by_user_id) REFERENCES users(id),FOREIGN KEY(enumerator_user_id) REFERENCES users(id),FOREIGN KEY(privacy_notice_version_id) REFERENCES privacy_notice_versions(id),FOREIGN KEY(registration_form_version_id) REFERENCES registration_form_versions(id),CHECK(submission_channel IN ('self','assisted','field_activity')),CHECK(submission_status IN ('submitted','pending','verified','disputed','rejected','withdrawn')),KEY(branch_id,submission_status),KEY(enumerator_user_id,submitted_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: member_registrations');
 }
 public function down():void{if($this->db->table('member_registrations')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('member_registrations',true);}
}
