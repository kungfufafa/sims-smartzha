<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pembayaran extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->auth->is_admin() && !$this->auth->in_group('tu')) {
            show_error('Hanya Administrator atau TU yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }
        
        $this->load->library(['datatables', 'form_validation']);
        $this->load->model('Pembayaran_model', 'pembayaran');
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    public function index()
    {
        redirect('pembayaran/transaksi');
    }
    
    // --- Jenis Pembayaran ---
    
    public function jenis() {
         if (!$this->auth->is_admin()) redirect('dashboard');

        $user = $this->auth->user();
        $setting = $this->dashboard->getSetting();
        $data = [
            'user' => $user,
            'judul' => 'Jenis Pembayaran',
            'subjudul' => 'Master Data Pembayaran',
            'setting' => $setting
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->render_view(1, 'pembayaran/jenis', $data);
    }
    
    public function dataJenis() {
         $this->output_json($this->pembayaran->getDataTableJenis(), false);
    }
    
    public function saveJenis() {
         $id = $this->input->post('id_jenis_pembayaran');
         $nama = $this->input->post('nama_pembayaran');
         $kategori = $this->input->post('kategori');
         $nominal = $this->input->post('nominal');
         
         $tp = $this->dashboard->getTahunActive();
         $smt = $this->dashboard->getSemesterActive();
         
         $data = [
             'nama_pembayaran' => $nama,
             'kategori' => $kategori,
             'nominal' => $nominal,
             'id_tp' => $tp->id_tp,
             'id_smt' => $smt->id_smt
         ];
         
         if (empty($id)) {
             $this->pembayaran->createJenis($data);
         } else {
             $this->pembayaran->updateJenis($id, $data);
         }
         $this->output_json(['status' => true]);
    }
    
    public function deleteJenis() {
        $id = $this->input->post('id_jenis_pembayaran');
        $this->pembayaran->deleteJenis($id);
        $this->output_json(['status' => true]);
    }
    
    // --- Tagihan (Bills) ---
    
    public function tagihan() {
        $user = $this->auth->user();
        $setting = $this->dashboard->getSetting();
        $data = [
            'user' => $user,
            'judul' => 'Data Tagihan',
            'subjudul' => 'Kelola Tagihan Siswa',
            'setting' => $setting
        ];
        
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();
        
        $data['jenis_pembayaran'] = $this->pembayaran->getAllJenis($data['tp_active']->id_tp);
        $data['kelas'] = $this->master->getAllKelas();

        $this->render_view(1, 'pembayaran/tagihan', $data);
    }
    
    public function generateTagihan() {
        $id_jenis = $this->input->post('id_jenis_pembayaran');
        $id_kelas = $this->input->post('id_kelas'); // if 'all' then all class
        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        
        $jenis = $this->pembayaran->getJenisById($id_jenis);
        if (!$jenis) {
            $this->output_json(['status' => false, 'message' => 'Jenis Pembayaran tidak valid']);
            return;
        }
        
        // Get Students
        if ($id_kelas == 'all') {
             // Logic to get all students active
             // Use direct query for simplicity now
             $siswas = $this->db->get('master_siswa')->result();
        } else {
             // Get students by class
             // Need proper method, using direct query on kelas_siswa
             $this->db->select('id_siswa');
             $this->db->where('id_kelas', $id_kelas);
             $siswas = $this->db->get('kelas_siswa')->result();
        }
        
        $count = 0;
        foreach ($siswas as $s) {
            $nominal_dasar = (float) $jenis->nominal;
            $nominal_potongan = 0.0;
            $nominal_final = max($nominal_dasar - $nominal_potongan, 0);
            $data = [
                'id_siswa' => $s->id_siswa,
                'id_jenis_pembayaran' => $id_jenis,
                'nominal' => $nominal_final,
                'nominal_dasar' => $nominal_dasar,
                'nominal_potongan' => $nominal_potongan,
                'nominal_final' => $nominal_final,
                'total_terbayar' => 0,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'status' => 0 // Unpaid
            ];
            
            if ($this->pembayaran->createTagihan($data)) {
                $count++;
            }
        }
        
        $this->output_json(['status' => true, 'message' => 'Berhasil generate '.$count.' tagihan.']);
    }
    
    // --- Transaksi & Verifikasi ---
    
    public function transaksi() {
        $user = $this->auth->user();
        $setting = $this->dashboard->getSetting();
        $data = [
            'user' => $user,
            'judul' => 'Transaksi Pembayaran',
            'subjudul' => 'Verifikasi & Input',
            'setting' => $setting
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();
        
        $this->db->select('p.*, s.nama, s.nis, j.nama_pembayaran, t.bulan, t.tahun');
        $this->db->select('t.nominal as nominal_tagihan, t.nominal_dasar, t.nominal_potongan, t.nominal_final, t.total_terbayar');
        $this->db->from('data_pembayaran p');
        $this->db->join('master_siswa s', 'p.id_siswa = s.id_siswa');
        $this->db->join('master_jenis_pembayaran j', 'p.id_jenis_pembayaran = j.id_jenis_pembayaran');
        $this->db->join('data_tagihan t', 'p.id_tagihan = t.id_tagihan', 'left');
        $this->db->where('p.status', 0);
        $data['pending'] = $this->db->get()->result();
        
        $data['kelas'] = $this->master->getAllKelas();

        $this->render_view(1, 'pembayaran/transaksi', $data);
    }
    
    public function verify() {
        $id_pembayaran = $this->input->post('id_pembayaran');
        $action = $this->input->post('action'); // accept / reject
        $keterangan = $this->input->post('keterangan'); // Reason
        
        $this->db->trans_start(); // Start Transaction

        $pembayaran = $this->db->get_where('data_pembayaran', ['id_pembayaran' => $id_pembayaran])->row();
        if (!$pembayaran) {
            $this->db->trans_complete();
            $this->output_json(['status' => false, 'message' => 'Data pembayaran tidak ditemukan']);
            return;
        }
        
        if ($pembayaran->status != 0) {
            $this->db->trans_complete();
            $this->output_json(['status' => false, 'message' => 'Pembayaran sudah diproses sebelumnya']);
            return;
        }

        if ($pembayaran->id_tagihan) {
            // Lock tagihan to prevent race conditions
            $this->pembayaran->lockTagihan($pembayaran->id_tagihan);
            
            // Re-check availability if accepting
            if ($action == 'accept') {
                $availability = $this->pembayaran->getTagihanAvailability($pembayaran->id_tagihan);
                // We must exclude THIS payment from pending calculation? 
                // getTagihanAvailability sums pending payments. This payment IS pending. 
                // sisa_tersedia = nominal_final - approved - pending.
                // If we approve this, it moves from pending to approved.
                // We need to ensure that approved + (pending - this) + this <= nominal_final.
                // Which is logically: approved + pending <= nominal_final.
                // So sisa_tersedia calculation is correct?
                // Wait. sisa_tersedia = nominal - approved - pending.
                // If sisa_tersedia < 0, it means we are already overbooked?
                // Actually, if sisa_tersedia is >= 0, it means we have room.
                // But this payment is ALREADY in pending_total.
                // So we actually need to check if (sisa_bayar - this_amount) >= 0?
                // sisa_bayar = nominal - approved.
                // If we approve this, new_approved = approved + this_amount.
                // We need new_approved <= nominal_final.
                
                $sisa_bayar = $availability->sisa_bayar; // nominal - approved
                if ((float)$pembayaran->jumlah_bayar > (float)$sisa_bayar) {
                     $this->db->trans_rollback();
                     $this->output_json(['status' => false, 'message' => 'Gagal verifikasi: Nominal melebihi sisa tagihan. Sisa: ' . $sisa_bayar]);
                     return;
                }
            }
        }
        
        if ($action == 'accept') {
            $dataUpdate = [
                'status' => 1,
                'user_verify' => $this->auth->user()->id
            ];
            // Only update keterangan if column exists (handled by migration, but safe check?)
            // We assume migration runs.
            $dataUpdate['keterangan_verify'] = $keterangan;

            $this->pembayaran->updatePembayaran($id_pembayaran, $dataUpdate);
            
            if ($pembayaran->id_tagihan) {
                $this->pembayaran->recalculateTagihan($pembayaran->id_tagihan);
            }
            
            $this->db->trans_complete();
            if ($this->db->trans_status() === FALSE) {
                 $this->output_json(['status' => false, 'message' => 'Database Error saat verifikasi']);
            } else {
                 $this->output_json(['status' => true, 'message' => 'Pembayaran diterima']);
            }
        } else {
            $dataUpdate = [
                'status' => 2,
                'user_verify' => $this->auth->user()->id,
                'keterangan_verify' => $keterangan
            ];
            $this->pembayaran->updatePembayaran($id_pembayaran, $dataUpdate);
            if ($pembayaran->id_tagihan) {
                $this->pembayaran->recalculateTagihan($pembayaran->id_tagihan);
            }
            
            $this->db->trans_complete();
            $this->output_json(['status' => true, 'message' => 'Pembayaran ditolak']);
        }
    }

    // --- Tunai Logic ---

    public function getSiswaByKelas($id_kelas) {
        $this->db->select('a.id_siswa, b.nama');
        $this->db->from('kelas_siswa a');
        $this->db->join('master_siswa b', 'a.id_siswa = b.id_siswa');
        $this->db->where('a.id_kelas', $id_kelas);
        $result = $this->db->get()->result();
        
        $this->output_json($result);
    }

    public function getUnpaidBills($id_siswa) {
        $tagihan = $this->pembayaran->getTagihanBySiswa($id_siswa);
        $unpaid = [];
        foreach ($tagihan as $t) {
            // Treat bills as unpaid while there is still a remaining balance.
            if ((float) ($t->sisa_bayar ?? 0) > 0) {
                $unpaid[] = $t;
            }
        }
        $this->output_json($unpaid);
    }

    public function getTagihanDetail($id_tagihan) {
        $availability = $this->pembayaran->getTagihanAvailability($id_tagihan);
        if (!$availability) {
            $this->output_json(['status' => false, 'message' => 'Tagihan tidak ditemukan']);
            return;
        }

        $tagihan = $availability->tagihan;
        $tagihan->nominal_final = $availability->nominal_final;
        $tagihan->approved_total = $availability->approved_total;
        $tagihan->pending_total = $availability->pending_total;
        $tagihan->sisa_bayar = $availability->sisa_bayar;
        $tagihan->sisa_tersedia = $availability->sisa_tersedia;

        $this->output_json(['status' => true, 'data' => $tagihan]);
    }

    public function setPotongan() {
        $id_tagihan = (int) $this->input->post('id_tagihan');
        $nominal_potongan = (float) $this->input->post('nominal_potongan');
        $keterangan = $this->input->post('keterangan', true);

        if ($id_tagihan <= 0) {
            $this->output_json(['status' => false, 'message' => 'Tagihan tidak valid']);
            return;
        }
        if ($nominal_potongan < 0) {
            $this->output_json(['status' => false, 'message' => 'Potongan tidak boleh negatif']);
            return;
        }

        $result = $this->pembayaran->updateTagihanPotongan($id_tagihan, $nominal_potongan, $keterangan);
        $this->output_json($result);
    }

    public function payTunai() {
        $id_tagihan = $this->input->post('id_tagihan');
        $jumlah_bayar_input = $this->input->post('jumlah_bayar');
        $jumlah_bayar_input = $jumlah_bayar_input !== null && $jumlah_bayar_input !== ''
            ? (float) $jumlah_bayar_input
            : null;

        $this->db->trans_start(); // Start Transaction

        // Lock the tagihan row
        $this->pembayaran->lockTagihan($id_tagihan);

        $availability = $this->pembayaran->getTagihanAvailability($id_tagihan);
        $tagihan = $availability ? $availability->tagihan : null;
        
        if (!$tagihan) {
            $this->db->trans_complete();
            $this->output_json(['status' => false, 'message' => 'Tagihan tidak ditemukan']);
            return;
        }
        if (!$availability || $availability->sisa_tersedia <= 0) {
            $this->db->trans_complete();
            $this->output_json(['status' => false, 'message' => 'Tagihan sudah lunas atau tidak memiliki sisa pembayaran']);
            return;
        }

        $jumlah_bayar = $jumlah_bayar_input === null ? (float) $availability->sisa_tersedia : $jumlah_bayar_input;
        if ($jumlah_bayar <= 0) {
            $this->db->trans_complete();
            $this->output_json(['status' => false, 'message' => 'Nominal bayar harus lebih besar dari 0']);
            return;
        }
        if ($jumlah_bayar > (float) $availability->sisa_tersedia) {
             $this->db->trans_complete();
             $this->output_json([
                'status' => false,
                'message' => 'Nominal bayar melebihi sisa tagihan yang tersedia (' . number_format($availability->sisa_tersedia) . ')'
            ]);
            return;
        }

        $data = [
            'id_siswa' => $tagihan->id_siswa,
            'id_jenis_pembayaran' => $tagihan->id_jenis_pembayaran,
            'id_tagihan' => $id_tagihan,
            'tanggal_bayar' => date('Y-m-d'),
            'jumlah_bayar' => $jumlah_bayar,
            'status' => 1, // Approved directly
            'metode_pembayaran' => 'tunai',
            'user_verify' => $this->auth->user()->id
        ];

        if ($this->pembayaran->createPembayaran($data)) {
            $this->pembayaran->recalculateTagihan($id_tagihan);
            $this->db->trans_complete();
            
            if ($this->db->trans_status() === FALSE) {
                 $this->output_json(['status' => false, 'message' => 'Database error saat menyimpan pembayaran']);
            } else {
                 $this->output_json(['status' => true, 'message' => 'Pembayaran Tunai Berhasil']);
            }
        } else {
            $this->db->trans_complete();
            $this->output_json(['status' => false, 'message' => 'Gagal menyimpan pembayaran']);
        }
    }
}
