<?php
declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** P3-WP03-A: preserve branch directory change history without altering P2 foundation tables. */
final class CreateP3BranchChangeHistory extends Migration
{
    public function up(): void
    {
        if ($this->db->getPlatform() !== 'MySQLi' || !$this->db->tableExists('branches')) {
            throw new RuntimeException('P3 requires the existing MySQLi branch directory.');
        }
        if ($this->db->tableExists('branch_change_history')) {
            // A prior DDL attempt may have succeeded before CI recorded its migration.
            // Adopt only the expected table; never drop or overwrite existing history.
            $this->verifyExistingTable();
            return;
        }
        $created = $this->db->query(<<<'SQL'
CREATE TABLE branch_change_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 branch_id BIGINT UNSIGNED NOT NULL,
 actor_user_id INT UNSIGNED NOT NULL,
 action_code VARCHAR(40) NOT NULL,
 reason VARCHAR(500) NOT NULL,
 before_json JSON NULL,
 after_json JSON NOT NULL,
 created_at DATETIME(6) NOT NULL,
 FOREIGN KEY (branch_id) REFERENCES branches(id),
 FOREIGN KEY (actor_user_id) REFERENCES users(id),
 KEY idx_branch_history (branch_id, id),
 CHECK (action_code IN ('created','updated','activated','deactivated'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
        if ($created === false) {
            $error = $this->db->error();
            throw new RuntimeException('P3 branch history DDL failed: ' . ($error['code'] ?? 'unknown') . ' ' . ($error['message'] ?? 'Database rejected CREATE TABLE.'));
        }
        if (!$this->db->tableExists('branch_change_history')) {
            throw new RuntimeException('P3 branch history table was not created after a successful CREATE TABLE statement.');
        }
    }

    private function verifyExistingTable(): void
    {
        $fail = static function (string $detail): void {
            throw new RuntimeException('Existing branch_change_history schema differs: ' . $detail . '. No data changed; inspect SHOW CREATE TABLE branch_change_history.');
        };
        $table = $this->db->query("SELECT ENGINE AS engine, TABLE_COLLATION AS collation_name FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='branch_change_history'")->getRowArray();
        if (!$table || strtolower($table['engine'] ?? '') !== 'innodb' || $table['collation_name'] !== 'utf8mb4_unicode_ci') {
            $fail('engine/collation');
        }
        $columns = $this->db->query("SELECT COLUMN_NAME AS name, COLUMN_TYPE AS type, IS_NULLABLE AS nullable, EXTRA AS extra FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='branch_change_history' ORDER BY ORDINAL_POSITION")->getResultArray();
        $expected = [
            'id'=>['bigint unsigned','NO','auto_increment'],
            'branch_id'=>['bigint unsigned','NO',''],
            'actor_user_id'=>['int unsigned','NO',''],
            'action_code'=>['varchar(40)','NO',''],
            'reason'=>['varchar(500)','NO',''],
            'before_json'=>['json','YES',''],
            'after_json'=>['json','NO',''],
            'created_at'=>['datetime(6)','NO',''],
        ];
        if (array_column($columns,'name') !== array_keys($expected)) $fail('column names/order');
        $ddlRow = $this->db->query('SHOW CREATE TABLE branch_change_history')->getRowArray();
        $ddl = strtolower((string)($ddlRow['Create Table'] ?? ''));
        $normal = preg_replace('/[\s`]+/', '', $ddl);
        $normal = str_replace(['_utf8mb4', '_utf8mb3', '_utf8'], '', $normal);
        foreach ($columns as $column) {
            [$type,$nullable,$extra] = $expected[$column['name']];
            $actual = preg_replace('/^(bigint|int)\(\d+\)/', '$1', strtolower($column['type']));
            // MariaDB represents JSON as LONGTEXT with a JSON_VALID check.
            $jsonAlias = $type === 'json' && $actual === 'longtext'
                && str_contains($normal,'json_valid('.$column['name'].')');
            if (($actual !== $type && !$jsonAlias) || $column['nullable'] !== $nullable || strtolower($column['extra']) !== $extra) {
                $fail('column '.$column['name']);
            }
        }
        $indexes = $this->db->query("SELECT INDEX_NAME AS name, COLUMN_NAME AS col, NON_UNIQUE AS non_unique FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='branch_change_history' ORDER BY INDEX_NAME,SEQ_IN_INDEX")->getResultArray();
        $keys = [];
        foreach ($indexes as $index) $keys[$index['name']][] = $index['col'];
        if (($keys['PRIMARY'] ?? []) !== ['id'] || ($keys['idx_branch_history'] ?? []) !== ['branch_id','id']) $fail('required indexes');
        foreach ($indexes as $index) {
            if ($index['name'] !== 'PRIMARY' && (int)$index['non_unique'] === 0) $fail('unexpected unique index');
        }
        $foreign = $this->db->query("SELECT COLUMN_NAME AS col, REFERENCED_TABLE_NAME AS target, REFERENCED_COLUMN_NAME AS target_col, REFERENCED_TABLE_SCHEMA AS target_schema FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='branch_change_history' AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY COLUMN_NAME")->getResultArray();
        if (array_column($foreign,'col')!==['actor_user_id','branch_id'] || str_contains($normal,'notenforced') || !preg_match("/check\\(+action_codein\\('created','updated','activated','deactivated'\\)\\)+/", $normal)) $fail('foreign keys/action check');
        $database = $this->db->query('SELECT DATABASE() AS name')->getRowArray()['name'];
        foreach ($foreign as $fk) {
            $target = ['actor_user_id'=>'users','branch_id'=>'branches'][$fk['col']] ?? null;
            if ($target !== $fk['target'] || $fk['target_col'] !== 'id' || $fk['target_schema'] !== $database) $fail('foreign key '.$fk['col']);
        }
        // Refuse cascade/set-null behaviours that would destroy historical evidence.
        $rules = $this->db->query("SELECT DELETE_RULE AS delete_rule, UPDATE_RULE AS update_rule FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='branch_change_history'")->getResultArray();
        if (count($rules)!==2) $fail('foreign key rules');
        foreach ($rules as $rule) {
            if (!in_array($rule['delete_rule'],['RESTRICT','NO ACTION'],true) || !in_array($rule['update_rule'],['RESTRICT','NO ACTION'],true)) $fail('foreign key rules');
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('branch_change_history')
            && $this->db->table('branch_change_history')->countAllResults() > 0) {
            throw new RuntimeException('Refusing to remove populated branch history.');
        }
        $this->forge->dropTable('branch_change_history', true);
    }
}
