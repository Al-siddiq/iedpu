<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3MemberBranchAssignments extends Migration {
 public function up():void{
 if($this->db->tableExists('member_branch_assignments'))throw new RuntimeException('Existing member_branch_assignments; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE member_branch_assignments (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,member_id BIGINT UNSIGNED NOT NULL,branch_id BIGINT UNSIGNED NOT NULL,starts_on DATE NOT NULL,ends_on DATE NULL,assignment_status VARCHAR(20) NOT NULL,transfer_reason TEXT NULL,approval_request_id BIGINT UNSIGNED NULL,recorded_by_user_id INT UNSIGNED NULL,approved_by_user_id INT UNSIGNED NULL,created_at DATETIME(6) NOT NULL,FOREIGN KEY(member_id) REFERENCES members(id),FOREIGN KEY(branch_id) REFERENCES branches(id),FOREIGN KEY(approval_request_id) REFERENCES approval_requests(id),FOREIGN KEY(recorded_by_user_id) REFERENCES users(id),FOREIGN KEY(approved_by_user_id) REFERENCES users(id),CHECK(assignment_status IN ('current','previous','transferred','cancelled')),CHECK(ends_on IS NULL OR ends_on>=starts_on),KEY(member_id,assignment_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: member_branch_assignments');
 }
 public function down():void{if($this->db->table('member_branch_assignments')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('member_branch_assignments',true);}
}
