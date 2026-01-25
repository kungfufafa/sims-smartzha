<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_add_login_mode extends CI_Migration {

    public function up() {
        if (!$this->db->table_exists('setting')) {
            return;
        }

        $fieldExist = $this->db->list_fields('setting');
        $fields['login_mode'] = [
            'type' => 'TINYINT',
            'constraint' => 1,
            'default' => 0
        ];

        if (!in_array('login_mode', $fieldExist, true)) {
            $this->dbforge->add_column('setting', $fields);
        } else {
            $this->dbforge->modify_column('setting', $fields);
        }

        $this->db->set('login_mode', '0', false);
        $this->db->where('login_mode IS NULL', null, false);
        $this->db->update('setting');
    }
}
