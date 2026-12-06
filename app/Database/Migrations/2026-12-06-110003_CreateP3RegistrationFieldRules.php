<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3RegistrationFieldRules extends Migration {
 public function up():void {
 
 if (!$this->db->query(<<<'SQL'
CREATE TABLE registration_field_rules (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,form_version_id BIGINT UNSIGNED NOT NULL,
 field_code VARCHAR(80) NOT NULL,field_label VARCHAR(160) NOT NULL,data_type VARCHAR(30) NOT NULL,
 is_required TINYINT(1) NOT NULL DEFAULT 0,counts_for_completeness TINYINT(1) NOT NULL DEFAULT 1,
 optional_consent_type VARCHAR(60) NULL,sequence_number SMALLINT UNSIGNED NOT NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME(6) NOT NULL,
 UNIQUE(form_version_id,field_code),UNIQUE(form_version_id,sequence_number),FOREIGN KEY(form_version_id) REFERENCES registration_form_versions(id),
 CHECK(is_required IN (0,1) AND counts_for_completeness IN (0,1) AND is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 )) throw new RuntimeException('P3 DDL failed; inspect schema before retrying.');
 }
 public function down():void {if($this->db->table('registration_field_rules')->countAllResults())throw new RuntimeException('Preserve history.');$this->forge->dropTable('registration_field_rules',true);}
}
