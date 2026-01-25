<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Install extends CI_Controller {

    function __construct(){
        parent::__construct();

        include APPPATH . 'config/database.php';
        if ($db['default']['database'] != '') {
            $this->load->database();
            $this->load->dbforge();
        }

        $this->load->model('Install_model', 'install');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    protected function output_json($data, $encode = true) {
        if ($encode) $data = json_encode($data);
        $this->output->set_content_type('application/json')->set_output($data);
    }

    public function index(){
        $res = $this->install->check_installer();
        if ($res == '0') {
            redirect('update');
        } else {
            if ($res == '2') {
                $data['msg'] = 'sebagian tabel belum dibuat';
            } elseif ($res == '3') {
                $data['msg'] = 'belum ada administrator';
            } else {
                $data['msg'] = 'belum ada data sekolah';
            }

            $data = $this->getSaved();
            $data->error = $res;
            $this->load->view('install/header', ['data'=>$data]);
            $this->load->view('install/step');
            $this->load->view('install/footer');
        }
    }

    function getSaved() {
        include APPPATH . 'config/database.php';
        $database = $db['default']['database'];
        $data['hostname'] = $db['default']['hostname'];
        $data['username'] = $db['default']['username'];
        $data['password'] = $db['default']['password'];
        $data['database'] = $database;

        $data['nama_admin'] = '';
        $data['user_admin'] = '';
        $data['pass_admin'] = '';

        $data['aplikasi'] = '';
        $data['sekolah'] = '';
        $data['jenjang'] = '';
        $data['satuan'] = '';
        $data['kepsek'] = '';
        $data['alamat'] = '';
        $data['desa'] = '';
        $data['kec'] = '';
        $data['kota'] = '';
        $data['prov'] = '';

        $current_page = 2;
        if ($this->db->table_exists('users')) {
            $admin = $this->db->get('users')->row();
            if ($admin != null) {
                $data['nama_admin'] = $admin->first_name . ' ' . $admin->last_name;
                $data['user_admin'] = $admin->username;
                $data['pass_admin'] = $admin->password;
            }

            $setting = $this->dashboard->getSetting();
            if ($setting != null) {
                $data['aplikasi'] = $setting->nama_aplikasi;
                $data['sekolah'] = $setting->sekolah;
                $data['jenjang'] = $setting->jenjang;
                $data['satuan'] = $setting->satuan_pendidikan;
                $data['kepsek'] = $setting->kepsek;
                $data['alamat'] = $setting->alamat;
                $data['desa'] = $setting->desa;
                $data['kec'] = $setting->kecamatan;
                $data['kota'] = $setting->kota;
                $data['prov'] = $setting->provinsi;
            }
            $current_page = $admin == null ? 2 : ($setting == null ? 3 : 4);
        } else {
            $current_page = 2;
            $data['msg'] = 'Table `users` belum dibuat';
        }
        $data['current_page'] = $current_page;
        return json_decode(json_encode($data));
    }

    public function steps() {
        $data = $this->getSaved();
        $this->load->view('install/header', ['data'=>$data]);
        $this->load->view('install/step');
        $this->load->view('install/footer');
    }

    public function checkDatabase() {
        $hostname = $this->input->post('hostname', true);
        $hostuser = $this->input->post('hostuser', true);
        $hostpass = $this->input->post('hostpass', true);
        $database = $this->input->post('database', true);
        //buat database
        if ($this->validate_host($hostname, $hostuser, $database)) {
            $write_ok = $this->write_env_config([
                'hostname' => $hostname,
                'username' => $hostuser,
                'password' => $hostpass,
                'database' => $database
            ]);
            if ($write_ok) {
                $data['host'] = true;
                $data['database'] = $this->create_database($hostname, $hostuser, $hostpass, $database);
                $data['table'] = $this->create_tables($hostname, $hostuser, $hostpass, $database);
                $data['host_msg'] = 'sukses';
            } else {
                $data['host'] = false;
                $data['host_msg'] = 'tidak ada akses ke file .env, pastikan permission sudah dizinkan';
            }
        } else {
            $data['host'] = false;
            $data['host_msg'] = 'tidak boleh ada yang kosong';
        }
        $this->output_json($data);
    }

    public function createDb() {
        $page = $this->input->post('page', true);
        if ($page == '0') {
            $hostname = $this->input->post('hostname', true);
            $hostuser = $this->input->post('hostuser', true);
            $hostpass = $this->input->post('hostpass', true);
            $database = $this->input->post('database', true);

            $data['table'] = $this->create_tables($hostname, $hostuser, $hostpass, $database);
            $data['host'] = true;
            $data['host_msg'] = 'sukses';
            $data['database'] = true;
        } else {
            $data['host'] = true;
            $data['host_msg'] = 'step salah';
            $data['database'] = false;
            $data['table'] = false;
        }
        $this->output_json($data);
    }

    function validate_host($host, $usr, $db){
        return !empty($host) && !empty($usr) && !empty($db);
    }

    protected function write_env_config($data) {
        $output_path = defined('FCPATH')
            ? FCPATH . '.env'
            : dirname(APPPATH) . DIRECTORY_SEPARATOR . '.env';
        $env_lines = array();

        if (file_exists($output_path)) {
            $env_lines = file($output_path, FILE_IGNORE_NEW_LINES);
            if ($env_lines === false) {
                error_log("Gagal membaca file .env.");
                return false;
            }
        }

        $escape_env_value = function ($value) {
            $value = trim(str_replace(array("\r", "\n"), '', (string) $value));
            $value = str_replace("\\", "\\\\", $value);
            $value = str_replace('"', '\\"', $value);
            return '"' . $value . '"';
        };

        $values = array(
            'DB_HOST' => isset($data['hostname']) ? $escape_env_value($data['hostname']) : '""',
            'DB_USERNAME' => isset($data['username']) ? $escape_env_value($data['username']) : '""',
            'DB_PASSWORD' => isset($data['password']) ? $escape_env_value($data['password']) : '""',
            'DB_DATABASE' => isset($data['database']) ? $escape_env_value($data['database']) : '""'
        );

        $updated = array();
        $new_lines = array();

        foreach ($env_lines as $line) {
            $trim = trim($line);
            if ($trim === '' || $trim[0] === '#' || $trim[0] === ';') {
                $new_lines[] = $line;
                continue;
            }

            $pos = strpos($line, '=');
            if ($pos === false) {
                $new_lines[] = $line;
                continue;
            }

            $key = trim(substr($line, 0, $pos));
            if ($key !== '' && array_key_exists($key, $values)) {
                $new_lines[] = $key . '=' . $values[$key];
                $updated[$key] = true;
            } else {
                $new_lines[] = $line;
            }
        }

        foreach ($values as $key => $value) {
            if (!isset($updated[$key])) {
                $new_lines[] = $key . '=' . $value;
            }
        }

        $new = implode(PHP_EOL, $new_lines);
        if ($new === '' || substr($new, -strlen(PHP_EOL)) !== PHP_EOL) {
            $new .= PHP_EOL;
        }

        $can_write = file_exists($output_path) ? is_writable($output_path) : is_writable(dirname($output_path));
        if (!$can_write) {
            return false;
        }

        $handle = fopen($output_path, 'w+');
        if ($handle === false) {
            error_log("Gagal membuka file .env untuk ditulis.");
            return false;
        }

        if (fwrite($handle, $new) === false) {
            fclose($handle);
            error_log("Gagal menulis konfigurasi ke .env.");
            return false;
        }

        fclose($handle);
        if (!@chmod($output_path, 0600)) {
            error_log("Gagal mengatur permission file .env.");
        }
        return true;
    }

    protected function validate_admin_input($require_confirm = false) {
        $this->load->library('form_validation');
        $this->form_validation->set_error_delimiters('', '');
        $this->form_validation->set_message('required', '{field} wajib diisi.');
        $this->form_validation->set_message('min_length', '{field} minimal {param} karakter.');
        $this->form_validation->set_message('max_length', '{field} maksimal {param} karakter.');
        $this->form_validation->set_message('matches', '{field} tidak sama.');

        $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|trim|min_length[3]|max_length[100]');
        $this->form_validation->set_rules('username', 'Username', 'required|trim|min_length[5]|max_length[50]');
        $this->form_validation->set_rules('password', 'Password', 'required|trim|min_length[6]|max_length[100]');
        if ($require_confirm) {
            $this->form_validation->set_rules('password_confirm', 'Ulangi Password', 'required|trim|matches[password]');
        }

        if ($this->form_validation->run() === false) {
            return [
                'status' => false,
                'errors' => [
                    'nama_lengkap' => form_error('nama_lengkap'),
                    'username' => form_error('username'),
                    'password' => form_error('password'),
                    'password_confirm' => $require_confirm ? form_error('password_confirm') : ''
                ]
            ];
        }

        return ['status' => true];
    }

    function create_database($hostname, $hostuser, $hostpass, $database) {
        $mysqli = new mysqli($hostname, $hostuser, $hostpass, '');
        if(mysqli_connect_errno()) return false;
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $database)) {
            $mysqli->close();
            return false;
        }
        $result = $mysqli->query("CREATE DATABASE IF NOT EXISTS `{$database}`");
        if ($result === false) {
            error_log('Gagal membuat database: ' . $mysqli->errno . ' - ' . $mysqli->error);
            $mysqli->close();
            return false;
        }
        $mysqli->close();
        return true;
    }

    function create_tables($hostname, $hostuser, $hostpass, $database){
        $mysqli = new mysqli($hostname,$hostuser,$hostpass,$database);
        if(mysqli_connect_errno()) return false;

        $query = file_get_contents('./assets/app/db/master.sql');
        $mysqli->multi_query($query);
        $mysqli->close();

        return true;
    }

    public function createSetting(){
        $nama_aplikasi = $this->input->post('nama_aplikasi', true);
        $sekolah = $this->input->post('nama_sekolah', true);
        $jenjang = $this->input->post('jenjang', true);
        $satuan_pendidikan = $this->input->post('satuan_pendidikan', true);
        $kepsek = $this->input->post('kepsek', true);
        $alamat = $this->input->post('alamat', true);
        $kota = $this->input->post('kota', true);
        $kec = $this->input->post('kec', true);
        $desa = $this->input->post('desa', true);
        $tlp = $this->input->post('tlp', true);

        $insert = [
            'id_setting' => 1,
            'sekolah' => $sekolah,
            'jenjang' => $jenjang,
            'satuan_pendidikan' => $satuan_pendidikan,
            'alamat' => $alamat,
            'desa' => $desa,
            'kota' => $kota,
            'kecamatan' => $kec,
            'telp' => $tlp,
            'kepsek' => $kepsek,
            'nama_aplikasi' => $nama_aplikasi,
            'login_mode' => '0',
        ];
        $data['insert'] = $this->db->insert('setting', $insert);
        $data['saved'] = $this->getSaved();
        $this->output_json($data);
    }

    public function createAdmin() {
        $validation = $this->validate_admin_input(false);
        if (!$validation['status']) {
            $data = [
                'admin' => false,
                'errors' => $validation['errors'],
                'message' => 'Validasi gagal.'
            ];
            $this->output_json($data);
            return;
        }

        $this->load->model('Auth_model', 'auth');
        $nama = trim($this->input->post('nama_lengkap', true));
        $username = trim($this->input->post('username', true));
        $password = trim($this->input->post('password', true));

        $namaAdmin = explode(' ', $nama ?? '');
        $first_name = $namaAdmin[0];
        $last_name = end($namaAdmin);
        $emailUser = preg_replace('/\s+/', '.', trim($nama ?? ''));
        $emailUser = trim($emailUser, '.');
        $email = strtolower($emailUser).'@admin.com';

        $user = [
            'username' => $username,
            'password' => password_hash($password, PASSWORD_BCRYPT),
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email'     => $email
        ];
        $create = $this->auth->register($user, '1');

        $data['admin'] = $create;
        $this->output_json($data);
    }

    public function createApp() {
        $validation = $this->validate_admin_input(true);
        if (!$validation['status']) {
            $data = [
                'admin' => false,
                'insert' => false,
                'errors' => $validation['errors'],
                'message' => 'Validasi gagal.'
            ];
            $this->output_json($data);
            return;
        }

        $this->load->model('Auth_model', 'auth');
        $nama = trim($this->input->post('nama_lengkap', true));
        $username = trim($this->input->post('username', true));
        $password = trim($this->input->post('password', true));

        $nama_aplikasi = $this->input->post('nama_aplikasi', true);
        $sekolah = $this->input->post('nama_sekolah', true);
        $jenjang = $this->input->post('jenjang', true);
        $satuan_pendidikan = $this->input->post('satuan', true);
        $kepsek = $this->input->post('kepsek', true);
        $alamat = $this->input->post('alamat', true);
        $kota = $this->input->post('kota', true);
        $kec = $this->input->post('kec', true);
        $desa = $this->input->post('desa', true);
        $prov = $this->input->post('prov', true);

        $insert = [
            'id_setting' => 1,
            'sekolah' => $sekolah,
            'jenjang' => $jenjang,
            'satuan_pendidikan' => $satuan_pendidikan,
            'alamat' => $alamat,
            'desa' => $desa,
            'kota' => $kota,
            'kecamatan' => $kec,
            'provinsi' => $prov,
            'kepsek' => $kepsek,
            'nama_aplikasi' => $nama_aplikasi,
            'login_mode' => '0',
        ];

        $namaAdmin = explode(' ', $nama ?? '');
        $first_name = $namaAdmin[0];
        $last_name = end($namaAdmin);
        $emailUser = preg_replace('/\s+/', '.', trim($nama ?? ''));
        $emailUser = trim($emailUser, '.');
        $email = strtolower($emailUser).'@admin.com';
        $user = [
            'username' => $username,
            'password' => password_hash($password, PASSWORD_BCRYPT),
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email'     => $email
        ];
        $create = $this->auth->register($user, '1');

        $data['insert'] = $this->db->insert('setting', $insert);
        $data['admin'] = $create;
        $this->output_json($data);
    }
}
