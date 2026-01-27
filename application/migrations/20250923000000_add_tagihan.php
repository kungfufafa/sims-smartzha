<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_add_tagihan extends CI_Migration {

    public function up() {
        // 1. Create data_tagihan table
        $this->dbforge->add_field(array(
            'id_tagihan' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'auto_increment' => TRUE
            ),
            'id_siswa' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
            ),
            'id_jenis_pembayaran' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
            ),
            'nominal' => array(
                'type' => 'DOUBLE',
                'default' => 0
            ),
            'bulan' => array(
                'type' => 'VARCHAR',
                'constraint' => '20',
                'null' => TRUE,
            ),
            'tahun' => array(
                'type' => 'VARCHAR',
                'constraint' => '4',
                'null' => TRUE,
            ),
            'status' => array(
                'type' => 'INT', // 0: Belum Lunas, 1: Lunas
                'constraint' => 1,
                'default' => 0
            ),
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ));
        $this->dbforge->add_key('id_tagihan', TRUE);
        $this->dbforge->create_table('data_tagihan', TRUE);

        // 2. Modify data_pembayaran to link to tagihan
        if (!$this->db->field_exists('id_tagihan', 'data_pembayaran')) {
            $this->dbforge->add_column('data_pembayaran', array(
                'id_tagihan' => array(
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => TRUE,
                    'null' => TRUE,
                    'after' => 'id_pembayaran'
                )
            ));
        }
    }

    public function down() {
        $this->dbforge->drop_table('data_tagihan', TRUE);
        if ($this->db->field_exists('id_tagihan', 'data_pembayaran')) {
            $this->dbforge->drop_column('data_pembayaran', 'id_tagihan');
        }
    }
}
