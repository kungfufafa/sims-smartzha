<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pembayaran_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    // --- Jenis Pembayaran ---

    public function createJenis($data) {
        $this->db->insert('master_jenis_pembayaran', $data);
        return $this->db->insert_id();
    }

    public function updateJenis($id, $data) {
        $this->db->where('id_jenis_pembayaran', $id);
        return $this->db->update('master_jenis_pembayaran', $data);
    }

    public function deleteJenis($id) {
        $this->db->where('id_jenis_pembayaran', $id);
        return $this->db->delete('master_jenis_pembayaran');
    }

    public function getJenisById($id) {
        $this->db->where('id_jenis_pembayaran', $id);
        return $this->db->get('master_jenis_pembayaran')->row();
    }

    public function getAllJenis($id_tp = null, $id_smt = null) {
        if ($id_tp) $this->db->where('id_tp', $id_tp);
        if ($id_smt) $this->db->where('id_smt', $id_smt);
        return $this->db->get('master_jenis_pembayaran')->result();
    }
    
    public function getDataTableJenis() {
        $this->datatables->select('a.id_jenis_pembayaran, a.nama_pembayaran, a.kategori, a.nominal, b.tahun, c.nama_smt');
        $this->datatables->from('master_jenis_pembayaran a');
        $this->datatables->join('master_tp b', 'a.id_tp = b.id_tp', 'left');
        $this->datatables->join('master_smt c', 'a.id_smt = c.id_smt', 'left');
        return $this->datatables->generate();
    }

    // --- Data Pembayaran ---

    public function createPembayaran($data) {
        $this->db->insert('data_pembayaran', $data);
        return $this->db->insert_id();
    }

    public function updatePembayaran($id, $data) {
        $this->db->where('id_pembayaran', $id);
        return $this->db->update('data_pembayaran', $data);
    }
    
    public function deletePembayaran($id) {
        $this->db->where('id_pembayaran', $id);
        return $this->db->delete('data_pembayaran');
    }

    public function getPembayaranBySiswa($id_siswa) {
        $this->db->select('a.*, b.nama_pembayaran, b.kategori, b.nominal as nominal_master, t.nominal as nominal_tagihan');
        $this->db->from('data_pembayaran a');
        $this->db->join('master_jenis_pembayaran b', 'a.id_jenis_pembayaran = b.id_jenis_pembayaran');
        $this->db->join('data_tagihan t', 'a.id_tagihan = t.id_tagihan', 'left');
        $this->db->where('a.id_siswa', $id_siswa);
        $this->db->order_by('a.tanggal_bayar', 'DESC');
        return $this->db->get()->result();
    }
    
    // --- Tagihan (Bills) ---

    public function createTagihan($data) {
        // Prevent duplicate bill for same student, type, month, year
        $this->db->where('id_siswa', $data['id_siswa']);
        $this->db->where('id_jenis_pembayaran', $data['id_jenis_pembayaran']);
        if (isset($data['bulan'])) $this->db->where('bulan', $data['bulan']);
        if (isset($data['tahun'])) $this->db->where('tahun', $data['tahun']);
        $exist = $this->db->get('data_tagihan')->row();
        
        if ($exist) return false;

        // Normalize financial fields to support per-student adjustments.
        $nominal_dasar = isset($data['nominal_dasar'])
            ? (float) $data['nominal_dasar']
            : (float) ($data['nominal'] ?? 0);
        $nominal_potongan = isset($data['nominal_potongan'])
            ? max((float) $data['nominal_potongan'], 0)
            : 0.0;
        $nominal_final = isset($data['nominal_final'])
            ? (float) $data['nominal_final']
            : ($nominal_dasar - $nominal_potongan);
        $nominal_final = max($nominal_final, 0);

        $data['nominal_dasar'] = $nominal_dasar;
        $data['nominal_potongan'] = $nominal_potongan;
        $data['nominal_final'] = $nominal_final;
        $data['total_terbayar'] = isset($data['total_terbayar']) ? (float) $data['total_terbayar'] : 0.0;
        // Keep legacy column aligned for compatibility with existing views/queries.
        $data['nominal'] = $nominal_final;
        
        // Handle duplicate entry gracefully using DB debug toggle
        $db_debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        if (!$this->db->insert('data_tagihan', $data)) {
            $error = $this->db->error();
            $this->db->db_debug = $db_debug; // Restore debug setting

            // Error 1062 is Duplicate Entry
            if (isset($error['code']) && $error['code'] == 1062) {
                return false;
            }
            return false;
        }

        $insert_id = $this->db->insert_id();
        $this->db->db_debug = $db_debug; // Restore debug setting
        return $insert_id;
    }

    public function getTagihanBySiswa($id_siswa) {
        $this->db->select("
            a.*,
            b.nama_pembayaran,
            b.kategori,
            b.nominal as nominal_master,
            (
                SELECT COALESCE(SUM(dp.jumlah_bayar), 0)
                FROM data_pembayaran dp
                WHERE dp.id_tagihan = a.id_tagihan AND dp.status = 1
            ) as approved_total,
            (
                SELECT COALESCE(SUM(dp0.jumlah_bayar), 0)
                FROM data_pembayaran dp0
                WHERE dp0.id_tagihan = a.id_tagihan AND dp0.status = 0
            ) as pending_total
        ");
        $this->db->from('data_tagihan a');
        $this->db->join('master_jenis_pembayaran b', 'a.id_jenis_pembayaran = b.id_jenis_pembayaran');
        $this->db->where('a.id_siswa', $id_siswa);
        $this->db->order_by('a.status', 'ASC'); // Unpaid first
        $this->db->order_by('a.created_at', 'DESC');
        $rows = $this->db->get()->result();

        foreach ($rows as $row) {
            $nominal_dasar = $this->resolveNominalDasar($row);
            $nominal_potongan = $this->resolveNominalPotongan($row, $nominal_dasar);
            $nominal_final = $this->resolveNominalFinal($row, $nominal_dasar, $nominal_potongan);
            $approved_total = isset($row->approved_total) ? (float) $row->approved_total : 0.0;
            $pending_total = isset($row->pending_total) ? (float) $row->pending_total : 0.0;

            $row->nominal_dasar = $nominal_dasar;
            $row->nominal_potongan = $nominal_potongan;
            $row->nominal_final = $nominal_final;
            $row->total_terbayar = $approved_total;
            $row->sisa_bayar = max($nominal_final - $approved_total, 0);
            $row->sisa_tersedia = max($nominal_final - $approved_total - $pending_total, 0);
        }

        return $rows;
    }

    public function getTagihanById($id) {
        $this->db->select("
            a.*,
            b.nama_pembayaran,
            b.kategori,
            b.nominal as nominal_master,
            (
                SELECT COALESCE(SUM(dp.jumlah_bayar), 0)
                FROM data_pembayaran dp
                WHERE dp.id_tagihan = a.id_tagihan AND dp.status = 1
            ) as approved_total,
            (
                SELECT COALESCE(SUM(dp0.jumlah_bayar), 0)
                FROM data_pembayaran dp0
                WHERE dp0.id_tagihan = a.id_tagihan AND dp0.status = 0
            ) as pending_total
        ");
        $this->db->from('data_tagihan a');
        $this->db->join('master_jenis_pembayaran b', 'a.id_jenis_pembayaran = b.id_jenis_pembayaran');
        $this->db->where('a.id_tagihan', $id);
        $row = $this->db->get()->row();
        if (!$row) {
            return null;
        }

        $nominal_dasar = $this->resolveNominalDasar($row);
        $nominal_potongan = $this->resolveNominalPotongan($row, $nominal_dasar);
        $nominal_final = $this->resolveNominalFinal($row, $nominal_dasar, $nominal_potongan);
        $approved_total = isset($row->approved_total) ? (float) $row->approved_total : 0.0;
        $pending_total = isset($row->pending_total) ? (float) $row->pending_total : 0.0;

        $row->nominal_dasar = $nominal_dasar;
        $row->nominal_potongan = $nominal_potongan;
        $row->nominal_final = $nominal_final;
        $row->total_terbayar = $approved_total;
        $row->sisa_bayar = max($nominal_final - $approved_total, 0);
        $row->sisa_tersedia = max($nominal_final - $approved_total - $pending_total, 0);

        return $row;
    }

    public function lockTagihan($id) {
        $sql = "SELECT * FROM data_tagihan WHERE id_tagihan = ? FOR UPDATE";
        return $this->db->query($sql, [$id])->row();
    }
    
    public function updateTagihanStatus($id, $status) {
        $this->db->where('id_tagihan', $id);
        return $this->db->update('data_tagihan', ['status' => $status]);
    }

    public function updateTagihanPotongan($id_tagihan, $nominal_potongan, $keterangan = null) {
        $tagihan = $this->getTagihanById($id_tagihan);
        if (!$tagihan) {
            return ['status' => false, 'message' => 'Tagihan tidak ditemukan'];
        }

        $nominal_dasar = $this->resolveNominalDasar($tagihan);
        $potongan = max((float) $nominal_potongan, 0);
        if ($potongan > $nominal_dasar) {
            $potongan = $nominal_dasar;
        }

        $nominal_final = max($nominal_dasar - $potongan, 0);

        $data = [
            'nominal_dasar' => $nominal_dasar,
            'nominal_potongan' => $potongan,
            'nominal_final' => $nominal_final,
            // Keep legacy nominal aligned with final nominal.
            'nominal' => $nominal_final,
        ];
        if ($this->db->field_exists('potongan_keterangan', 'data_tagihan')) {
            $data['potongan_keterangan'] = $keterangan;
        }

        $this->db->where('id_tagihan', $id_tagihan);
        $updated = $this->db->update('data_tagihan', $data);
        if (!$updated) {
            return ['status' => false, 'message' => 'Gagal memperbarui potongan tagihan'];
        }

        $this->recalculateTagihan($id_tagihan);

        return ['status' => true, 'message' => 'Potongan tagihan berhasil diperbarui'];
    }

    public function sumPembayaranByTagihan($id_tagihan, $status = null) {
        $this->db->select('COALESCE(SUM(jumlah_bayar), 0) as total', false);
        $this->db->from('data_pembayaran');
        $this->db->where('id_tagihan', $id_tagihan);
        if ($status !== null) {
            $this->db->where('status', (int) $status);
        }
        $row = $this->db->get()->row();
        return $row ? (float) $row->total : 0.0;
    }

    public function getTagihanAvailability($id_tagihan) {
        $tagihan = $this->getTagihanById($id_tagihan);
        if (!$tagihan) {
            return null;
        }

        $nominal_final = $this->resolveNominalFinal(
            $tagihan,
            $this->resolveNominalDasar($tagihan),
            $this->resolveNominalPotongan($tagihan, $this->resolveNominalDasar($tagihan))
        );
        $approved_total = $this->sumPembayaranByTagihan($id_tagihan, 1);
        $pending_total = $this->sumPembayaranByTagihan($id_tagihan, 0);

        $sisa_bayar = max($nominal_final - $approved_total, 0);
        $sisa_tersedia = max($nominal_final - $approved_total - $pending_total, 0);

        return (object) [
            'tagihan' => $tagihan,
            'nominal_final' => $nominal_final,
            'approved_total' => $approved_total,
            'pending_total' => $pending_total,
            'sisa_bayar' => $sisa_bayar,
            'sisa_tersedia' => $sisa_tersedia,
        ];
    }

    public function recalculateTagihan($id_tagihan) {
        $tagihan = $this->getTagihanById($id_tagihan);
        if (!$tagihan) {
            return false;
        }

        $nominal_dasar = $this->resolveNominalDasar($tagihan);
        $nominal_potongan = $this->resolveNominalPotongan($tagihan, $nominal_dasar);
        $nominal_final = $this->resolveNominalFinal($tagihan, $nominal_dasar, $nominal_potongan);
        $approved_total = $this->sumPembayaranByTagihan($id_tagihan, 1);
        $status = $nominal_final <= 0
            ? 1
            : ($approved_total >= $nominal_final ? 1 : 0);

        $data = [
            'nominal_dasar' => $nominal_dasar,
            'nominal_potongan' => $nominal_potongan,
            'nominal_final' => $nominal_final,
            'total_terbayar' => $approved_total,
            'status' => $status,
            // Keep legacy nominal aligned with final nominal.
            'nominal' => $nominal_final,
        ];

        $this->db->where('id_tagihan', $id_tagihan);
        return $this->db->update('data_tagihan', $data);
    }
    
    // Override getPembayaranBySiswa to include status check
    public function getPembayaranBySiswaWithTagihan($id_siswa) {
         $this->db->select('
            a.*,
            b.nama_pembayaran,
            b.kategori,
            t.bulan as bulan_tagihan,
            t.tahun as tahun_tagihan,
            t.nominal as nominal_tagihan,
            t.nominal_dasar,
            t.nominal_potongan,
            t.nominal_final
         ');
         $this->db->from('data_pembayaran a');
         $this->db->join('data_tagihan t', 'a.id_tagihan = t.id_tagihan', 'left');
         $this->db->join('master_jenis_pembayaran b', 'a.id_jenis_pembayaran = b.id_jenis_pembayaran', 'left'); // Left join incase direct payment
         $this->db->where('a.id_siswa', $id_siswa);
         $this->db->order_by('a.tanggal_bayar', 'DESC');
         return $this->db->get()->result();
    }

    private function resolveNominalDasar($row) {
        if (isset($row->nominal_dasar) && $row->nominal_dasar !== null && $row->nominal_dasar !== '') {
            return (float) $row->nominal_dasar;
        }
        if (isset($row->nominal_master) && $row->nominal_master !== null && $row->nominal_master !== '') {
            return (float) $row->nominal_master;
        }
        return isset($row->nominal) ? (float) $row->nominal : 0.0;
    }

    private function resolveNominalPotongan($row, $nominal_dasar) {
        if (isset($row->nominal_potongan) && $row->nominal_potongan !== null && $row->nominal_potongan !== '') {
            $potongan = (float) $row->nominal_potongan;
        } else {
            $potongan = 0.0;
        }
        if ($potongan < 0) {
            $potongan = 0.0;
        }
        if ($potongan > $nominal_dasar) {
            $potongan = $nominal_dasar;
        }
        return $potongan;
    }

    private function resolveNominalFinal($row, $nominal_dasar, $nominal_potongan) {
        if (isset($row->nominal_final) && $row->nominal_final !== null && $row->nominal_final !== '') {
            $nominal_final = (float) $row->nominal_final;
        } else {
            $nominal_final = isset($row->nominal) ? (float) $row->nominal : ($nominal_dasar - $nominal_potongan);
        }

        if ($nominal_final < 0) {
            $nominal_final = 0.0;
        }
        if ($nominal_final > $nominal_dasar && $nominal_dasar > 0) {
            $nominal_final = $nominal_dasar;
        }

        return $nominal_final;
    }
}
