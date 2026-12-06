<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class ExtendP3PrivacyNoticeWorkflow extends Migration {
 public function up():void {
 if (!$this->db->tableExists('privacy_notice_versions') || $this->db->table('privacy_notice_versions')->countAllResults()) throw new RuntimeException('Existing notices require reviewed migration.');
 if (!$this->db->query(<<<'SQL'
ALTER TABLE privacy_notice_versions
 ADD notice_status VARCHAR(20) NOT NULL DEFAULT 'draft',
 ADD reviewed_by_user_id INT UNSIGNED NULL,
 ADD reviewed_at DATETIME(6) NULL,
 ADD approval_reference VARCHAR(150) NULL,
 ADD professional_consent_text TEXT NULL,
 ADD CONSTRAINT fk_p3_notice_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users(id),
 ADD CONSTRAINT chk_p3_notice_status CHECK(notice_status IN ('draft','approved','active','retired'))
SQL
 )) throw new RuntimeException('P3 DDL failed; inspect schema before retrying.');
 }
 public function down():void {throw new RuntimeException('Privacy workflow rollback requires reviewed schema recovery.');}
}
