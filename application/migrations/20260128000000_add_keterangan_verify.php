<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_add_keterangan_verify extends CI_Migration {

    public function up() {
        if (!$this->db->field_exists('keterangan_verify', 'data_pembayaran')) {
            $this->dbforge->add_column('data_pembayaran', array(
                'keterangan_verify' => array(
                    'type' => 'TEXT',
                    'null' => TRUE,
                    'after' => 'user_verify'
                )
            ));
        }

        if (!$this->db->field_exists('updated_at', 'data_pembayaran')) {
            $this->dbforge->add_column('data_pembayaran', array(
                'updated_at' => array(
                    'type' => 'DATETIME',
                    'null' => TRUE
                )
            ));
        }
    }

    public function down() {
        if ($this->db->field_exists('keterangan_verify', 'data_pembayaran')) {
            $this->dbforge->drop_column('data_pembayaran', 'keterangan_verify');
        }
    }
}
