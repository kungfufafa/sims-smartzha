<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_add_tagihan_financials extends CI_Migration {

    public function up() {
        if (!$this->db->table_exists('data_tagihan')) {
            return;
        }

        $fields = [];
        if (!$this->db->field_exists('nominal_dasar', 'data_tagihan')) {
            $fields['nominal_dasar'] = [
                'type' => 'DOUBLE',
                'default' => 0,
                'after' => 'id_jenis_pembayaran',
            ];
        }
        if (!$this->db->field_exists('nominal_potongan', 'data_tagihan')) {
            $fields['nominal_potongan'] = [
                'type' => 'DOUBLE',
                'default' => 0,
                'after' => 'nominal_dasar',
            ];
        }
        if (!$this->db->field_exists('nominal_final', 'data_tagihan')) {
            $fields['nominal_final'] = [
                'type' => 'DOUBLE',
                'default' => 0,
                'after' => 'nominal',
            ];
        }
        if (!$this->db->field_exists('total_terbayar', 'data_tagihan')) {
            $fields['total_terbayar'] = [
                'type' => 'DOUBLE',
                'default' => 0,
                'after' => 'nominal_final',
            ];
        }
        if (!$this->db->field_exists('potongan_keterangan', 'data_tagihan')) {
            $fields['potongan_keterangan'] = [
                'type' => 'TEXT',
                'null' => TRUE,
                'after' => 'total_terbayar',
            ];
        }

        if (!empty($fields)) {
            $this->dbforge->add_column('data_tagihan', $fields);
        }

        // Backfill financial fields from legacy nominal column.
        if ($this->db->field_exists('nominal_dasar', 'data_tagihan')) {
            $this->db->query('
                UPDATE data_tagihan
                SET nominal_dasar = nominal
                WHERE (nominal_dasar IS NULL OR nominal_dasar = 0) AND nominal IS NOT NULL
            ');
        }
        if ($this->db->field_exists('nominal_final', 'data_tagihan')) {
            $this->db->query('
                UPDATE data_tagihan
                SET nominal_final = nominal
                WHERE (nominal_final IS NULL OR nominal_final = 0) AND nominal IS NOT NULL
            ');
        }
        if ($this->db->field_exists('nominal_potongan', 'data_tagihan')) {
            $this->db->query('
                UPDATE data_tagihan
                SET nominal_potongan = 0
                WHERE nominal_potongan IS NULL
            ');
        }

        // Recompute total_terbayar using approved payments.
        if ($this->db->table_exists('data_pembayaran') && $this->db->field_exists('total_terbayar', 'data_tagihan')) {
            $totals = $this->db
                ->select('id_tagihan, COALESCE(SUM(jumlah_bayar), 0) AS total', false)
                ->from('data_pembayaran')
                ->where('status', 1)
                ->where('id_tagihan IS NOT NULL', null, false)
                ->group_by('id_tagihan')
                ->get()
                ->result();

            foreach ($totals as $row) {
                $this->db->where('id_tagihan', (int) $row->id_tagihan);
                $this->db->update('data_tagihan', ['total_terbayar' => (float) $row->total]);
            }
        }

        // Keep nominal_final within reasonable bounds and align legacy nominal.
        if ($this->db->field_exists('nominal_dasar', 'data_tagihan') && $this->db->field_exists('nominal_final', 'data_tagihan')) {
            $this->db->query('
                UPDATE data_tagihan
                SET nominal_final = nominal_dasar
                WHERE nominal_dasar > 0 AND nominal_final > nominal_dasar
            ');
        }
        if ($this->db->field_exists('nominal_final', 'data_tagihan')) {
            $this->db->query('
                UPDATE data_tagihan
                SET nominal = nominal_final
                WHERE nominal_final IS NOT NULL
            ');
        }

        // Re-evaluate bill status based on total_terbayar vs nominal_final.
        if ($this->db->field_exists('total_terbayar', 'data_tagihan')) {
            $this->db->query('
                UPDATE data_tagihan
                SET status = CASE
                    WHEN COALESCE(nominal_final, nominal, 0) <= 0 THEN 1
                    WHEN COALESCE(total_terbayar, 0) >= COALESCE(nominal_final, nominal, 0)
                    THEN 1
                    ELSE 0
                END
            ');
        }
    }

    public function down() {
        if (!$this->db->table_exists('data_tagihan')) {
            return;
        }

        $columns = [
            'potongan_keterangan',
            'total_terbayar',
            'nominal_final',
            'nominal_potongan',
            'nominal_dasar',
        ];
        foreach ($columns as $column) {
            if ($this->db->field_exists($column, 'data_tagihan')) {
                $this->dbforge->drop_column('data_tagihan', $column);
            }
        }
    }
}
