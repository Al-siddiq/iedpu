<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3MemberPrivacyAcknowledgements extends Migration {
 public function up():void{
 if($this->db->tableExists('member_privacy_acknowledgements'))throw new RuntimeException('Existing member_privacy_acknowledgements; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE member_privacy_acknowledgements (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,member_id BIGINT UNSIGNED NOT NULL,privacy_notice_version_id BIGINT UNSIGNED NOT NULL,acknowledgement_method VARCHAR(30) NOT NULL,acknowledged_by_user_id INT UNSIGNED NULL,acknowledged_at DATETIME(6) NOT NULL,source_registration_id BIGINT UNSIGNED NOT NULL UNIQUE,FOREIGN KEY(member_id) REFERENCES members(id),FOREIGN KEY(privacy_notice_version_id) REFERENCES privacy_notice_versions(id),FOREIGN KEY(acknowledged_by_user_id) REFERENCES users(id),FOREIGN KEY(source_registration_id) REFERENCES member_registrations(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: member_privacy_acknowledgements');
 }
 public function down():void{if($this->db->table('member_privacy_acknowledgements')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('member_privacy_acknowledgements',true);}
}
