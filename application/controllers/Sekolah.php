<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sekolah extends MY_Controller {

	public function __construct(){
		parent::__construct();
		if (!$this->auth->logged_in()){
			redirect('auth');
		}else if(!$this->auth->is_admin()){
            show_error('Hanya Admin yang boleh mengakses halaman ini', 403, 'Akses dilarang');
		}
		$this->load->library('upload');
		$this->load->helper('directory');
	}

    public function index() {
        $this->load->model('Dashboard_model', 'dashboard');
		$user = $this->auth->user();
		$data = [
			'user' => $user,
			'judul'	=> 'Profile Sekolah',
			'subjudul'=> '',
			'profile'		=> null,
			'setting'		=> $this->dashboard->getSetting()
		];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->render_view(1, 'setting/data', $data);
	}

	public function dbManager(){
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Settings_model', 'settings');

		$data = [
			'user' => $this->auth->user(),
			'judul'	=> 'Backup dan Restore',
			'subjudul'=> 'Backup dan Restore',
		];

		$data['tp'] = $this->dashboard->getTahun();
		$data['tp_active'] = $this->dashboard->getTahunActive();
		$data['smt'] = $this->dashboard->getSemester();
		$data['smt_active'] = $this->dashboard->getSemesterActive();
		$data['setting'] = $this->settings->getSetting();
		$data['list'] = directory_map('./backups/');

		$this->render_view(1, 'setting/db', $data);
	}

	function uploadFile($logo){
		if(isset($_FILES["logo"]["name"])){
			//$newName = $_FILES["logo"]["name"].".".$_FILES['logo']['type'];

			$config['upload_path'] = './uploads/settings/';
			$config['allowed_types'] = 'gif|jpg|png|jpeg|JPEG|JPG|PNG|GIF';
			$config['overwrite'] = true;
			$config['file_name'] = $logo;

			$this->upload->initialize($config);
			if(!$this->upload->do_upload('logo')){
				$data['status'] = false;
				$data['src'] = $this->upload->display_errors();
			}else{
				$result = $this->upload->data();
				$data['src'] = base_url().'uploads/settings/'.$result['file_name'];
				$data['filename'] = pathinfo($result['file_name'], PATHINFO_FILENAME);
				$data['status'] = true;
			}
			$data['type'] = $_FILES['logo']['type'];
			$data['size'] = $_FILES['logo']['size'];
		} else {
			$data['src'] = '';
		}
		$this->output_json($data);
	}

	function deleteFile() {
		$src = $this->input->post('src');
		$file_name = str_replace(base_url(), '', $src ?? '');
		if (unlink($file_name)) {
			echo 'File Delete Successfully';
		}
	}

	public function saveSetting() {
		$this->ensure_login_mode_column();
		$this->ensure_auth_background_columns();
		$sekolah = $this->input->post('nama_sekolah', true);
		$nss = $this->input->post('nss', true);
        $npsn = $this->input->post('npsn', true);
		$jenjang = $this->input->post('jenjang', true);
        $satuan_pendidikan = $this->input->post('satuan_pendidikan', true);

		$alamat = $this->input->post('alamat', true);
		$kota = $this->input->post('kota', true);
        $desa = $this->input->post('desa', true);
		$kec = $this->input->post('kec', true);
        $prov = $this->input->post('provinsi', true);
		$kodepos = $this->input->post('kode_pos', true);
		$tlp = $this->input->post('tlp', true);

        $web = $this->input->post('web', true);
        $fax = $this->input->post('fax', true);
        $email = $this->input->post('email', true);

        $kepsek = $this->input->post('kepsek', true);
		$nip = $this->input->post('nip', true);
		$tanda_tangan = $this->input->post('tanda_tangan', true);

		$nama_aplikasi = $this->input->post('nama_aplikasi', true);
		$logo_kanan = $this->input->post('logo_kanan', true);
		$logo_kiri = $this->input->post('logo_kiri', true);
		$auth_bg_1 = $this->input->post('auth_bg_1', true);
		$login_mode = $this->input->post('login_mode', true);
		$login_mode = in_array($login_mode, ['0', '1', '2'], true) ? $login_mode : '0';

        $bank_nama = $this->input->post('bank_nama', true);
        $bank_rekening = $this->input->post('bank_rekening', true);
        $bank_atas_nama = $this->input->post('bank_atas_nama', true);
        $qris_image = $this->input->post('qris_image', true);


		$insert = [
			'sekolah' => $sekolah,
			'nss' => $nss,
            'npsn' => $npsn,
			'jenjang' => $jenjang,
            'satuan_pendidikan' => $satuan_pendidikan,
			'alamat' => $alamat,
            'desa' => $desa,
			'kota' => $kota,
			'kecamatan' => $kec,
			'kode_pos' => $kodepos,
            'provinsi' => $prov,
            'web' => $web,
            'fax' => $fax,
            'email' => $email,
			'telp' => $tlp,
			'kepsek' => $kepsek,
			'nip' => $nip,
			'tanda_tangan' => str_replace(base_url(), '', $tanda_tangan ?? ''),
			'nama_aplikasi' => $nama_aplikasi,
			'logo_kanan' => str_replace(base_url(), '', $logo_kanan ?? ''),
			'logo_kiri' => str_replace(base_url(), '', $logo_kiri ?? ''),
			'auth_bg_1' => str_replace(base_url(), '', $auth_bg_1 ?? ''),
			'login_mode' => $login_mode,
		];

		$this->db->where('id_setting', 1);
		$update = $this->db->update('setting', $insert);

        // Update setting_pembayaran
        $payment_data = [
            'bank_nama' => $bank_nama,
            'bank_rekening' => $bank_rekening,
            'bank_atas_nama' => $bank_atas_nama,
            'qris_image' => str_replace(base_url(), '', $qris_image ?? ''),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $exists = $this->db->where('id_setting', 1)->count_all_results('setting_pembayaran');
        if ($exists) {
            $this->db->where('id_setting', 1);
            $this->db->update('setting_pembayaran', $payment_data);
        } else {
            $payment_data['id_setting'] = 1;
            $this->db->insert('setting_pembayaran', $payment_data);
        }

		$this->output_json($update);
	}

	private function ensure_login_mode_column() {
		if ($this->db->field_exists('login_mode', 'setting')) {
			return;
		}

		$this->load->dbforge();
		$fields = [
			'login_mode' => [
				'type' => 'TINYINT',
				'constraint' => 1,
				'default' => 0
			]
		];
		$this->dbforge->add_column('setting', $fields);
		$this->db->set('login_mode', '0', false);
		$this->db->where('login_mode IS NULL', null, false);
		$this->db->update('setting');
	}

	private function ensure_auth_background_columns() {
		if ($this->db->field_exists('auth_bg_1', 'setting')) {
			return;
		}

		$this->load->dbforge();
		$this->dbforge->add_column('setting', [
			'auth_bg_1' => ['type' => 'LONGTEXT']
		]);
	}
}
