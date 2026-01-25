<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_add_auth_backgrounds extends CI_Migration {

    public function up() {
        if (!$this->db->table_exists('setting')) {
            return;
        }

        $fieldExist = $this->db->list_fields('setting');
        $fields = [
            'auth_bg_1' => ['type' => 'LONGTEXT']
        ];

        foreach ($fields as $name => $definition) {
            if (!in_array($name, $fieldExist, true)) {
                $this->dbforge->add_column('setting', [$name => $definition]);
            } else {
                $this->dbforge->modify_column('setting', [$name => $definition]);
            }
        }
    }
}
