<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3MemberDuplicateCases extends Migration {
 public function up():void{
 if($this->db->tableExists('member_duplicate_cases'))throw new RuntimeException('Existing member_duplicate_cases; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE member_duplicate_cases (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,member_id BIGINT UNSIGNED NOT NULL,possible_duplicate_member_id BIGINT UNSIGNED NOT NULL,case_status VARCHAR(25) NOT NULL,match_reason VARCHAR(500) NOT NULL,review_notes TEXT NULL,reviewed_by_user_id INT UNSIGNED NULL,reviewed_at DATETIME(6) NULL,canonical_member_id BIGINT UNSIGNED NULL,created_at DATETIME(6) NOT NULL,UNIQUE(member_id,possible_duplicate_member_id),FOREIGN KEY(member_id) REFERENCES members(id),FOREIGN KEY(possible_duplicate_member_id) REFERENCES members(id),FOREIGN KEY(reviewed_by_user_id) REFERENCES users(id),FOREIGN KEY(canonical_member_id) REFERENCES members(id),CHECK(member_id<>possible_duplicate_member_id),CHECK(case_status IN ('open','confirmed','not_duplicate','merged','closed'))) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: member_duplicate_cases');
 }
 public function down():void{if($this->db->table('member_duplicate_cases')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('member_duplicate_cases',true);}
}
