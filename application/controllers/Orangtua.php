<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Orangtua extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->auth->in_group('orangtua')) {
             redirect('dashboard');
        }
        $this->load->model('Orangtua_model', 'orangtua');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Pembayaran_model', 'pembayaran');
        $this->load->model('Master_model', 'master');
    }

    public function index()
    {
        $user = $this->auth->user();
        $parent = $this->orangtua->getByUsername($user->username);
        if (!$parent) {
            show_error('Data Orangtua tidak ditemukan. Hubungi Administrator.', 404);
        }

        $data = [
            'user' => $user,
            'judul' => 'Dashboard',
            'subjudul' => 'Halaman Utama Orangtua',
            'parent' => $parent,
            'setting' => $this->dashboard->getSetting()
        ];
        
        $data['siswas'] = $this->orangtua->getSiswaByOrangtua($parent->id_orangtua);

        $this->render_view(4, 'members/orangtua/dashboard', $data);
    }
    
    public function pembayaran($id_siswa = null) {
        $user = $this->auth->user();
        $parent = $this->orangtua->getByUsername($user->username);
        if (!$parent) {
            show_error('Data Orangtua tidak ditemukan. Hubungi Administrator.', 404);
        }
        $siswas = $this->orangtua->getSiswaByOrangtua($parent->id_orangtua);

        if (empty($siswas)) {
            show_error('Data siswa untuk orangtua ini tidak ditemukan.', 404);
        }

        $siswa_ids = array_map(static function ($siswa) {
            return (string) $siswa->id_siswa;
        }, $siswas);

        if ($id_siswa !== null && !in_array((string) $id_siswa, $siswa_ids, true)) {
            show_error('Unauthorized: Siswa bukan anak Anda', 403);
        }

        if ($id_siswa === null) {
            $id_siswa = $siswas[0]->id_siswa;
        }

        $data = [
            'user' => $user,
            'judul' => 'Pembayaran',
            'subjudul' => 'Data Pembayaran Siswa',
            'parent' => $parent,
            'siswas' => $siswas,
            'selected_siswa' => $id_siswa,
             'setting' => $this->dashboard->getSetting()
        ];
        
        // Get Bills (Tagihan)
        $data['tagihan'] = $this->pembayaran->getTagihanBySiswa($id_siswa);
        // Get History
        $data['pembayaran'] = $this->pembayaran->getPembayaranBySiswaWithTagihan($id_siswa);
        
        $this->render_view(4, 'members/orangtua/pembayaran', $data);
    }

    public function getTagihanDetail($id_tagihan) {
        $user = $this->auth->user();
        $parent = $this->orangtua->getByUsername($user->username);
        if (!$parent) {
            $this->output_json(['status' => false, 'message' => 'Data Orangtua tidak ditemukan']);
            return;
        }

        $availability = $this->pembayaran->getTagihanAvailability($id_tagihan);
        $tagihan = $availability ? $availability->tagihan : null;
        if (!$tagihan) {
            $this->output_json(['status' => false, 'message' => 'Tagihan tidak ditemukan']);
            return;
        }

        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $tagihan->id_siswa])->row();
        if (!$siswa || (int) $siswa->id_orangtua !== (int) $parent->id_orangtua) {
            $this->output_json(['status' => false, 'message' => 'Unauthorized: Siswa bukan anak Anda']);
            return;
        }

        $tagihan->nominal_final = $availability->nominal_final;
        $tagihan->approved_total = $availability->approved_total;
        $tagihan->pending_total = $availability->pending_total;
        $tagihan->sisa_bayar = $availability->sisa_bayar;
        $tagihan->sisa_tersedia = $availability->sisa_tersedia;

        $this->output_json(['status' => true, 'data' => $tagihan]);
    }
    
    public function upload_bukti() {
        $id_tagihan = $this->input->post('id_tagihan');
        $jumlah_bayar_input = $this->input->post('jumlah_bayar');
        $jumlah_bayar_input = $jumlah_bayar_input !== null && $jumlah_bayar_input !== ''
            ? (float) $jumlah_bayar_input
            : null;
        $user = $this->auth->user();
        
        // Get orangtua data for current user
        $orangtua = $this->db->get_where('master_orangtua', ['id_user' => $user->id])->row();
        if (!$orangtua) {
            $this->output_json(['status' => false, 'message' => 'Data orangtua tidak ditemukan']);
            return;
        }
        
        $availability = $this->pembayaran->getTagihanAvailability($id_tagihan);
        $tagihan = $availability ? $availability->tagihan : null;
        
        if (!$tagihan) {
            $this->output_json(['status' => false, 'message' => 'Tagihan tidak ditemukan']);
            return;
        }
        
        // Authorization check: verify this student belongs to this parent
        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $tagihan->id_siswa])->row();
        if (!$siswa || $siswa->id_orangtua != $orangtua->id_orangtua) {
            $this->output_json(['status' => false, 'message' => 'Unauthorized: Siswa bukan anak Anda']);
            return;
        }

        if (!$availability || $availability->sisa_tersedia <= 0) {
            $this->output_json(['status' => false, 'message' => 'Tagihan sudah lunas atau tidak memiliki sisa pembayaran']);
            return;
        }

        $jumlah_bayar = $jumlah_bayar_input === null ? (float) $availability->sisa_tersedia : $jumlah_bayar_input;
        if ($jumlah_bayar <= 0) {
            $this->output_json(['status' => false, 'message' => 'Nominal bayar harus lebih besar dari 0']);
            return;
        }
        if ($jumlah_bayar > (float) $availability->sisa_tersedia) {
            $this->output_json(['status' => false, 'message' => 'Nominal bayar melebihi sisa tagihan yang tersedia']);
            return;
        }

        $metode_pembayaran = $this->input->post('metode_pembayaran', true);
        if (!in_array($metode_pembayaran, ['transfer', 'qris'])) {
             $this->output_json(['status' => false, 'message' => 'Metode pembayaran tidak valid']);
             return;
        }
        
        // Upload Config with encrypted filename
        $encrypted_filename = 'bukti_' . hash('sha256', $tagihan->id_siswa . '_' . $id_tagihan . '_' . time());
        
        $config['upload_path']          = './uploads/bukti_bayar/';
        $config['allowed_types']        = 'jpg|png|jpeg|pdf';
        $config['max_size']             = 2048; // 2MB
        $config['file_name']            = $encrypted_filename;
        $config['encrypt_name']         = FALSE; // We're handling encryption ourselves
        
        if (!is_dir($config['upload_path'])) {
            mkdir($config['upload_path'], 0755, true); // More restrictive permissions
        }

        $this->load->library('upload', $config);

        if (!$this->upload->do_upload('bukti_bayar')) {
            $this->output_json(['status' => false, 'message' => $this->upload->display_errors()]);
        } else {
            $upload_data = $this->upload->data();
            
            // Validate MIME type separately (not just extension)
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $upload_data['full_path']);
            finfo_close($finfo);
            
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
            if (!in_array($mime, $allowed_mimes)) {
                // Delete uploaded file
                unlink($upload_data['full_path']);
                $this->output_json(['status' => false, 'message' => 'Tipe file tidak valid. Hanya JPG, PNG, dan PDF yang diperbolehkan.']);
                return;
            }
            
            $file_name = $upload_data['file_name'];
            
            $data_pembayaran = [
                'id_siswa' => $tagihan->id_siswa,
                'id_jenis_pembayaran' => $tagihan->id_jenis_pembayaran,
                'id_tagihan' => $id_tagihan,
                'tanggal_bayar' => date('Y-m-d'),
                'jumlah_bayar' => $jumlah_bayar,
                'status' => 0, // Pending
                'metode_pembayaran' => $metode_pembayaran,
                'bukti_upload' => 'uploads/bukti_bayar/' . $file_name
            ];
            
            if ($this->pembayaran->createPembayaran($data_pembayaran)) {
                $this->output_json(['status' => true, 'message' => 'Bukti berhasil diupload. Menunggu verifikasi admin.']);
            } else {
                // DB Insert failed, remove uploaded file
                if (file_exists($upload_data['full_path'])) {
                    unlink($upload_data['full_path']);
                }
                $this->output_json(['status' => false, 'message' => 'Gagal menyimpan data pembayaran. Silahkan coba lagi.']);
            }
        }
    }
}
