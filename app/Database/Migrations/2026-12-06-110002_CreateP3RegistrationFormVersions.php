<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3RegistrationFormVersions extends Migration {
 public function up():void {
 
 if (!$this->db->query(<<<'SQL'
CREATE TABLE registration_form_versions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 version_code VARCHAR(40) NOT NULL UNIQUE,title VARCHAR(180) NOT NULL,description TEXT NULL,
 form_status VARCHAR(20) NOT NULL DEFAULT 'draft',approved_by_user_id INT UNSIGNED NULL,approval_reference VARCHAR(150) NULL,
 effective_from DATETIME(6) NULL,effective_to DATETIME(6) NULL,created_at DATETIME(6) NOT NULL,
 privacy_notice_version_id BIGINT UNSIGNED NULL,reviewed_by_user_id INT UNSIGNED NULL,reviewed_at DATETIME(6) NULL,
 FOREIGN KEY (approved_by_user_id) REFERENCES users(id), FOREIGN KEY (reviewed_by_user_id) REFERENCES users(id),
 FOREIGN KEY (privacy_notice_version_id) REFERENCES privacy_notice_versions(id),
 CHECK(form_status IN ('draft','approved','active','retired')), CHECK(effective_to IS NULL OR effective_to>=effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 )) throw new RuntimeException('P3 DDL failed; inspect schema before retrying.');
 }
 public function down():void {if($this->db->table('registration_form_versions')->countAllResults())throw new RuntimeException('Preserve history.');$this->forge->dropTable('registration_form_versions',true);}
}
