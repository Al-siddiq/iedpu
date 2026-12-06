<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3MemberConsents extends Migration {
 public function up():void{
 if($this->db->tableExists('member_consents'))throw new RuntimeException('Existing member_consents; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE member_consents (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,member_id BIGINT UNSIGNED NOT NULL,consent_type VARCHAR(60) NOT NULL,purpose_description TEXT NOT NULL,privacy_notice_version_id BIGINT UNSIGNED NULL,consent_status VARCHAR(20) NOT NULL,granted_at DATETIME(6) NULL,withdrawn_at DATETIME(6) NULL,recorded_by_user_id INT UNSIGNED NULL,consent_method VARCHAR(30) NOT NULL,created_at DATETIME(6) NOT NULL,FOREIGN KEY(member_id) REFERENCES members(id),FOREIGN KEY(privacy_notice_version_id) REFERENCES privacy_notice_versions(id),FOREIGN KEY(recorded_by_user_id) REFERENCES users(id),CHECK(consent_status IN ('granted','withdrawn','expired')),KEY(member_id,consent_type)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: member_consents');
 }
 public function down():void{if($this->db->table('member_consents')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('member_consents',true);}
}
