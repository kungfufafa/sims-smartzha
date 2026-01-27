<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Consolidated Migration: Complete Parent Payment Feature
 * 
 * This migration consolidates all parent/orangtua payment features into a single,
 * clean schema migration. It creates the final database structure without any
 * intermediate steps or column additions/removals.
 * 
 * Tables created:
 * - master_orangtua: Parent/Guardian master data with user reference
 * - master_jenis_pembayaran: Payment types/categories
 * - data_tagihan: Invoice/billing records with financial tracking
 * - data_pembayaran: Payment transaction records
 * - setting_pembayaran: Payment method settings (bank, QRIS)
 */
class Migration_Feature_orangtua_pembayaran_full extends CI_Migration {

    public function up() {
        // ============================================================================
        // 1. Create master_orangtua table (Parent/Guardian master data)
        // ============================================================================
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
                'comment' => 'Reference to users table for authentication'
            ),
            'nama_orangtua' => array(
                'type' => 'VARCHAR',
                'constraint' => '100',
                'comment' => 'Parent/Guardian full name'
            ),
            'username' => array(
                'type' => 'VARCHAR',
                'constraint' => '50',
                'null' => TRUE,
                'comment' => 'Legacy username (will be migrated to users table)'
            ),
            'nohp' => array(
                'type' => 'VARCHAR',
                'constraint' => '20',
                'null' => TRUE,
                'comment' => 'Mobile phone number'
            ),
            'alamat' => array(
                'type' => 'TEXT',
                'null' => TRUE,
                'comment' => 'Physical address'
            ),
            'email' => array(
                'type' => 'VARCHAR',
                'constraint' => '100',
                'null' => TRUE,
                'comment' => 'Email address'
            ),
            'foto' => array(
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => TRUE,
                'comment' => 'Profile photo file path'
            ),
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ));
        $this->dbforge->add_key('id_orangtua', TRUE);
        $this->dbforge->add_key('id_user');
        $this->dbforge->create_table('master_orangtua', TRUE);

        // ============================================================================
        // 2. Add id_orangtua reference to master_siswa
        // ============================================================================
        if (!$this->db->field_exists('id_orangtua', 'master_siswa')) {
            $this->dbforge->add_column('master_siswa', array(
                'id_orangtua' => array(
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => TRUE,
                    'null' => TRUE,
                    'after' => 'id_siswa',
                    'comment' => 'Reference to parent/guardian'
                )
            ));
        }

        // ============================================================================
        // 3. Create master_jenis_pembayaran table (Payment types)
        // ============================================================================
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
                'comment' => 'Payment type name (e.g., SPP, Registration Fee)'
            ),
            'kategori' => array(
                'type' => 'VARCHAR',
                'constraint' => '50',
                'default' => 'Bulanan',
                'comment' => 'Category: Bulanan (Monthly) or Bebas (Free/Variable)'
            ),
            'nominal' => array(
                'type' => 'DOUBLE',
                'default' => 0,
                'comment' => 'Default/standard amount'
            ),
            'id_tp' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'default' => 0,
                'comment' => 'Academic year reference'
            ),
            'id_smt' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'default' => 0,
                'comment' => 'Semester reference'
            ),
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ));
        $this->dbforge->add_key('id_jenis_pembayaran', TRUE);
        $this->dbforge->add_key('id_tp');
        $this->dbforge->add_key('id_smt');
        $this->dbforge->create_table('master_jenis_pembayaran', TRUE);

        // ============================================================================
        // 4. Create data_tagihan table (Invoices/Billing records)
        // ============================================================================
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
                'comment' => 'Student reference'
            ),
            'id_jenis_pembayaran' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'comment' => 'Payment type reference'
            ),
            'nominal_dasar' => array(
                'type' => 'DOUBLE',
                'default' => 0,
                'comment' => 'Base invoice amount'
            ),
            'nominal_potongan' => array(
                'type' => 'DOUBLE',
                'default' => 0,
                'comment' => 'Discount/reduction amount'
            ),
            'nominal' => array(
                'type' => 'DOUBLE',
                'default' => 0,
                'comment' => 'Standard/listed amount'
            ),
            'nominal_final' => array(
                'type' => 'DOUBLE',
                'default' => 0,
                'comment' => 'Final amount after discount: nominal_dasar - nominal_potongan'
            ),
            'total_terbayar' => array(
                'type' => 'DOUBLE',
                'default' => 0,
                'comment' => 'Total amount paid so far'
            ),
            'potongan_keterangan' => array(
                'type' => 'TEXT',
                'null' => TRUE,
                'comment' => 'Reason/description for discount'
            ),
            'bulan' => array(
                'type' => 'VARCHAR',
                'constraint' => '20',
                'null' => TRUE,
                'comment' => 'Month (e.g., Januari, Februar)'
            ),
            'tahun' => array(
                'type' => 'VARCHAR',
                'constraint' => '4',
                'null' => TRUE,
                'comment' => 'Year (e.g., 2025)'
            ),
            'status' => array(
                'type' => 'INT',
                'constraint' => 1,
                'default' => 0,
                'comment' => '0: Unpaid, 1: Paid/Settled'
            ),
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ));
        $this->dbforge->add_key('id_tagihan', TRUE);
        $this->dbforge->add_key('id_siswa');
        $this->dbforge->add_key('id_jenis_pembayaran');
        // Unique constraint: one invoice per student, payment type, month, year
        $this->dbforge->create_table('data_tagihan', TRUE);
        
        // Add unique index after table creation
        $this->db->query("ALTER TABLE data_tagihan ADD UNIQUE KEY unique_tagihan (id_siswa, id_jenis_pembayaran, bulan, tahun)");

        // ============================================================================
        // 5. Create data_pembayaran table (Payment transactions)
        // ============================================================================
        $this->dbforge->add_field(array(
            'id_pembayaran' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'auto_increment' => TRUE
            ),
            'id_tagihan' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'null' => TRUE,
                'comment' => 'Reference to invoice'
            ),
            'id_siswa' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'comment' => 'Student reference'
            ),
            'id_jenis_pembayaran' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'comment' => 'Payment type reference'
            ),
            'tanggal_bayar' => array(
                'type' => 'DATE',
                'null' => TRUE,
                'comment' => 'Payment date'
            ),
            'jumlah_bayar' => array(
                'type' => 'DOUBLE',
                'default' => 0,
                'comment' => 'Payment amount'
            ),
            'bulan' => array(
                'type' => 'VARCHAR',
                'constraint' => '20',
                'null' => TRUE,
                'comment' => 'Month period'
            ),
            'tahun' => array(
                'type' => 'VARCHAR',
                'constraint' => '4',
                'null' => TRUE,
                'comment' => 'Year period'
            ),
            'status' => array(
                'type' => 'INT',
                'constraint' => 1,
                'default' => 0,
                'comment' => '0: Pending, 1: Approved, 2: Rejected'
            ),
            'bukti_upload' => array(
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => TRUE,
                'comment' => 'Payment proof/receipt file path'
            ),
            'user_verify' => array(
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => TRUE,
                'null' => TRUE,
                'comment' => 'Staff user who verified payment'
            ),
            'keterangan_verify' => array(
                'type' => 'TEXT',
                'null' => TRUE,
                'comment' => 'Verification notes/remarks'
            ),
            'metode_pembayaran' => array(
                'type' => 'VARCHAR',
                'constraint' => '20',
                'default' => 'transfer',
                'comment' => 'Payment method: transfer, cash, qris, etc.'
            ),
            'keterangan' => array(
                'type' => 'TEXT',
                'null' => TRUE,
                'comment' => 'General payment notes'
            ),
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ));
        $this->dbforge->add_key('id_pembayaran', TRUE);
        $this->dbforge->add_key('id_tagihan');
        $this->dbforge->add_key('id_siswa');
        $this->dbforge->add_key('id_jenis_pembayaran');
        $this->dbforge->add_key('status');
        $this->dbforge->create_table('data_pembayaran', TRUE);

        // ============================================================================
        // 6. Create setting_pembayaran table (Payment method configuration)
        // ============================================================================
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
                'default' => 1,
                'comment' => 'Setting group ID (typically 1 for main settings)'
            ),
            'bank_nama' => array(
                'type' => 'VARCHAR',
                'constraint' => '50',
                'null' => TRUE,
                'comment' => 'Bank name for transfers'
            ),
            'bank_rekening' => array(
                'type' => 'VARCHAR',
                'constraint' => '50',
                'null' => TRUE,
                'comment' => 'Bank account number'
            ),
            'bank_atas_nama' => array(
                'type' => 'VARCHAR',
                'constraint' => '100',
                'null' => TRUE,
                'comment' => 'Account holder name'
            ),
            'qris_image' => array(
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => TRUE,
                'comment' => 'QRIS code image file path'
            ),
            'updated_at' => array(
                'type' => 'DATETIME',
                'null' => TRUE,
                'comment' => 'Last updated timestamp'
            )
        ));
        $this->dbforge->add_key('id', TRUE);
        $this->dbforge->create_table('setting_pembayaran', TRUE);

        // Insert default settings row
        $has_default_row = $this->db
            ->where('id_setting', 1)
            ->count_all_results('setting_pembayaran') > 0;
        if (!$has_default_row) {
            $this->db->insert('setting_pembayaran', array('id_setting' => 1));
        }

        // ============================================================================
        // 7. Add 'orangtua' group to authentication system
        // ============================================================================
        $group_exists = $this->db->get_where('groups', ['name' => 'orangtua'])->row();
        if (!$group_exists) {
            $this->db->insert('groups', [
                'name' => 'orangtua',
                'description' => 'Group for Parents/Guardians'
            ]);
        }
    }

    public function down() {
        // Remove 'orangtua' group (careful: only if no users assigned)
        // Omitted to prevent accidental data loss

        // Drop tables in reverse order of dependencies
        $this->dbforge->drop_table('setting_pembayaran', TRUE);
        $this->dbforge->drop_table('data_pembayaran', TRUE);
        $this->dbforge->drop_table('data_tagihan', TRUE);
        $this->dbforge->drop_table('master_jenis_pembayaran', TRUE);

        // Remove id_orangtua from master_siswa
        if ($this->db->field_exists('id_orangtua', 'master_siswa')) {
            $this->dbforge->drop_column('master_siswa', 'id_orangtua');
        }

        // Drop master_orangtua last
        $this->dbforge->drop_table('master_orangtua', TRUE);
    }
}
