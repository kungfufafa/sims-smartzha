<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_payment_methods extends CI_Migration {

    public function up()
    {
        $this->dbforge->add_field(array(
            'id' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'auto_increment' => TRUE
            ),
            'id_setting' => array(
                'type' => 'INT',
                'constraint' => 11,
                'default' => 1
            ),
            'bank_nama' => array(
                'type' => 'VARCHAR',
                'constraint' => '50',
                'null' => TRUE,
                'default' => NULL
            ),
            'bank_rekening' => array(
                'type' => 'VARCHAR',
                'constraint' => '50',
                'null' => TRUE,
                'default' => NULL
            ),
            'bank_atas_nama' => array(
                'type' => 'VARCHAR',
                'constraint' => '100',
                'null' => TRUE,
                'default' => NULL
            ),
            'qris_image' => array(
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => TRUE,
                'default' => NULL
            ),
            'updated_at' => array(
                'type' => 'DATETIME',
                'null' => TRUE,
                'default' => NULL
            )
        ));
        $this->dbforge->add_key('id', TRUE);
        $this->dbforge->create_table('setting_pembayaran', TRUE);

        $has_default_row = $this->db
            ->where('id_setting', 1)
            ->count_all_results('setting_pembayaran') > 0;
        if (!$has_default_row) {
            $this->db->insert('setting_pembayaran', array('id_setting' => 1));
        }

        $fields_pembayaran = array(
            'metode_pembayaran' => array(
                'type' => 'VARCHAR',
                'constraint' => '20',
                'null' => FALSE,
                'default' => 'transfer' 
            ),
            'keterangan' => array(
                'type' => 'TEXT',
                'null' => TRUE,
                'default' => NULL
            )
        );

        if (!$this->db->field_exists('metode_pembayaran', 'data_pembayaran')) {
            $this->dbforge->add_column('data_pembayaran', $fields_pembayaran);
        }
    }

    public function down()
    {
        $this->dbforge->drop_table('setting_pembayaran');
        
        $this->dbforge->drop_column('data_pembayaran', 'metode_pembayaran');
        $this->dbforge->drop_column('data_pembayaran', 'keterangan');
    }
}
