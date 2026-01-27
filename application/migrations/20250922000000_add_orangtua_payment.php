<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_add_orangtua_payment extends CI_Migration {

    public function up() {
        // 1. Create master_orangtua table
        $this->dbforge->add_field(array(
            'id_orangtua' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'auto_increment' => TRUE
            ),
            'id_user' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'null' => TRUE,
            ),
            'nama_orangtua' => array(
                'type' => 'VARCHAR',
                'constraint' => '100',
            ),
            'username' => array(
                'type' => 'VARCHAR',
                'constraint' => '50',
                'null' => TRUE,
            ),
            'password' => array(
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => TRUE,
            ),
            'nohp' => array(
                'type' => 'VARCHAR',
                'constraint' => '20',
                'null' => TRUE,
            ),
            'alamat' => array(
                'type' => 'TEXT',
                'null' => TRUE,
            ),
             'email' => array(
                'type' => 'VARCHAR',
                'constraint' => '100',
                'null' => TRUE,
            ),
            'foto' => array(
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => TRUE,
            ),
        ));
        $this->dbforge->add_key('id_orangtua', TRUE);
        $this->dbforge->create_table('master_orangtua', TRUE);

        // 2. Add id_orangtua to master_siswa
        if (!$this->db->field_exists('id_orangtua', 'master_siswa')) {
            $this->dbforge->add_column('master_siswa', array(
                'id_orangtua' => array(
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => TRUE,
                    'null' => TRUE,
                    'after' => 'id_siswa'
                )
            ));
        }

        // 3. Create master_jenis_pembayaran table
        $this->dbforge->add_field(array(
            'id_jenis_pembayaran' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'auto_increment' => TRUE
            ),
            'nama_pembayaran' => array(
                'type' => 'VARCHAR',
                'constraint' => '100',
            ),
            'kategori' => array(
                'type' => 'VARCHAR', // e.g., 'Bulanan', 'Bebas'
                'constraint' => '50',
                'default' => 'Bulanan'
            ),
            'nominal' => array(
                'type' => 'DOUBLE',
                'default' => 0
            ),
            'id_tp' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'default' => 0
            ),
            'id_smt' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'default' => 0
            ),
        ));
        $this->dbforge->add_key('id_jenis_pembayaran', TRUE);
        $this->dbforge->create_table('master_jenis_pembayaran', TRUE);

        // 4. Create data_pembayaran table
        $this->dbforge->add_field(array(
            'id_pembayaran' => array(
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
            'tanggal_bayar' => array(
                'type' => 'DATE',
                'null' => TRUE,
            ),
            'jumlah_bayar' => array(
                'type' => 'DOUBLE',
                'default' => 0
            ),
            'bulan' => array(
                'type' => 'VARCHAR', // e.g., 'Juli'
                'constraint' => '20',
                'null' => TRUE,
            ),
            'tahun' => array(
                'type' => 'VARCHAR', // e.g., '2024'
                'constraint' => '4',
                'null' => TRUE,
            ),
            'status' => array(
                'type' => 'INT', // 0: Pending, 1: Approved, 2: Rejected
                'constraint' => 1,
                'default' => 0
            ),
            'bukti_upload' => array(
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => TRUE,
            ),
            'user_verify' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'null' => TRUE,
            ),
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ));
        $this->dbforge->add_key('id_pembayaran', TRUE);
        $this->dbforge->create_table('data_pembayaran', TRUE);

        // 5. Add 'orangtua' group to groups table
        $group_exists = $this->db->get_where('groups', ['name' => 'orangtua'])->row();
        if (!$group_exists) {
            $this->db->insert('groups', [
                'name' => 'orangtua',
                'description' => 'Group for Parents'
            ]);
        }
    }
    public function down() {
        $this->dbforge->drop_table('data_pembayaran', TRUE);
        $this->dbforge->drop_table('master_jenis_pembayaran', TRUE);
        if ($this->db->field_exists('id_orangtua', 'master_siswa')) {
            $this->dbforge->drop_column('master_siswa', 'id_orangtua');
        }
        $this->dbforge->drop_table('master_orangtua', TRUE);
        // Optionally remove group, but might be unsafe if users assigned
    }
}
