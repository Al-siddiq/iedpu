<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
use RuntimeException;
final class CreateP3IdentifierSequences extends Migration {
 public function up():void{
 if($this->db->tableExists('identifier_sequences'))throw new RuntimeException('Existing identifier_sequences; inspect migration history.');
 if(!$this->db->query(<<<'SQL'
CREATE TABLE identifier_sequences (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,sequence_code VARCHAR(60) NOT NULL,prefix VARCHAR(30) NOT NULL,period_key VARCHAR(20) NOT NULL,last_value BIGINT UNSIGNED NOT NULL DEFAULT 0,number_width TINYINT UNSIGNED NOT NULL DEFAULT 6,reset_period VARCHAR(20) NOT NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,updated_at DATETIME(6) NOT NULL,UNIQUE(sequence_code,period_key),CHECK(reset_period IN ('never','yearly')),CHECK(number_width BETWEEN 1 AND 18)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
 ))throw new RuntimeException('Migration failed: identifier_sequences');
 }
 public function down():void{if($this->db->table('identifier_sequences')->countAllResults())throw new RuntimeException('Preserve registration history.');$this->forge->dropTable('identifier_sequences',true);}
}
