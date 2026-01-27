<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dataorangtua extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        } else if (!$this->auth->is_admin()) {
            show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }
        $this->load->library(['datatables', 'form_validation']);
        $this->load->model('Orangtua_model', 'orangtua');
        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->form_validation->set_error_delimiters('', '');
    }

    public function index()
    {
        $user = $this->auth->user();
        $setting = $this->dashboard->getSetting();
        $data = [
            'user' => $user,
            'judul' => 'Orangtua',
            'subjudul' => 'Data Orangtua',
            'setting' => $setting
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->render_view(1, 'master/orangtua/data', $data);
    }

    public function data()
    {
        $this->output_json($this->orangtua->getDataTable(), false);
    }

    public function create()
    {
        $nama_orangtua = $this->input->post('nama_orangtua', true);
        $username = $this->input->post('username', true);
        $password = $this->input->post('password', true);
        $email = $this->input->post('email', true);
        $nohp = $this->input->post('nohp', true);
        $alamat = $this->input->post('alamat', true);

        $u_username = '|is_unique[master_orangtua.username]';

        $this->form_validation->set_rules('nama_orangtua', 'Nama Orangtua', 'required|trim|min_length[2]');
        $this->form_validation->set_rules('username', 'Username', 'required|trim' . $u_username);
        $this->form_validation->set_rules('password', 'Password', 'required');

        if (!$this->form_validation->run()) {
            $data = [
                'status' => false,
                'errors' => [
                    'nama_orangtua' => form_error('nama_orangtua'),
                    'username' => form_error('username'),
                    'password' => form_error('password'),
                ]
            ];
            $this->output_json($data);
        } else {
            $existing_user = $this->auth->isExist(trim($username));
            if ($existing_user) {
                $this->output_json([
                    'status' => false,
                    'errors' => [
                        'username' => 'Username sudah digunakan pada akun lain'
                    ]
                ]);
                return;
            }

            $this->db->trans_start();
            
            try {
                // Register to users table first
                $user_data = [
                    'username' => trim($username),
                    'password' => password_hash(trim($password), PASSWORD_BCRYPT),
                    'email' => trim($email),
                    'phone' => trim($nohp),
                    'first_name' => trim($nama_orangtua),
                ];
                
                // Fetch group 'orangtua'
                $group = $this->db->get_where('groups', ['name' => 'orangtua'])->row();
                if (!$group) {
                    $this->db->trans_rollback();
                    $this->output_json(['status' => false, 'message' => 'Group orangtua tidak ditemukan']);
                    return;
                }
                
                $id_user = $this->auth->register($user_data, $group->id);
                
                if (!$id_user) {
                    $this->db->trans_rollback();
                    $this->output_json(['status' => false, 'message' => 'Gagal membuat user']);
                    return;
                }

                $input = [
                    'id_user' => $id_user,
                    'nama_orangtua' => trim($nama_orangtua),
                    'username' => trim($username),
                    'password' => trim($password),
                    'email' => trim($email),
                    'nohp' => trim($nohp),
                    'alamat' => trim($alamat),
                    'foto' => 'uploads/profiles/default.jpg'
                ];

                $action = $this->orangtua->create($input);

                if (!$action) {
                    $this->db->trans_rollback();
                    $this->output_json(['status' => false, 'message' => 'Gagal membuat data orangtua']);
                    return;
                }
                
                $this->db->trans_complete();
                
                if ($this->db->trans_status() === FALSE) {
                    $this->output_json(['status' => false, 'message' => 'Transaksi gagal']);
                } else {
                    $this->output_json(['status' => true]);
                }
            } catch (Exception $e) {
                $this->db->trans_rollback();
                $this->output_json(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }
    }

    public function edit($id)
    {
        $user = $this->auth->user();
        $setting = $this->dashboard->getSetting();
        $orangtua = $this->orangtua->getById($id);

        $data = [
            'user' => $user,
            'judul' => 'Edit Orangtua',
            'subjudul' => 'Edit Data Orangtua',
            'orangtua' => $orangtua,
            'setting' => $setting
        ];
        
        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->render_view(1, 'master/orangtua/edit', $data);
    }

    public function update()
    {
        $id_orangtua = $this->input->post('id_orangtua', true);
        $nama_orangtua = $this->input->post('nama_orangtua', true);
        $username = $this->input->post('username', true);
        $password = $this->input->post('password', true);
        $email = $this->input->post('email', true);
        $nohp = $this->input->post('nohp', true);
        $alamat = $this->input->post('alamat', true);

        $dbdata = $this->orangtua->getById($id_orangtua);
        $u_username = $dbdata->username == $username ? "" : "|is_unique[master_orangtua.username]";

        $this->form_validation->set_rules('nama_orangtua', 'Nama Orangtua', 'required|trim|min_length[2]');
        $this->form_validation->set_rules('username', 'Username', 'required|trim' . $u_username);

        if (!$this->form_validation->run()) {
            $data = [
                'status' => false,
                'errors' => [
                    'nama_orangtua' => form_error('nama_orangtua'),
                    'username' => form_error('username'),
                ]
            ];
            $this->output_json($data);
        } else {
            $this->db->trans_start();
            
            try {
                $input = [
                    'nama_orangtua' => trim($nama_orangtua),
                    'username' => trim($username),
                    'email' => trim($email),
                    'nohp' => trim($nohp),
                    'alamat' => trim($alamat),
                ];
                
                $user_update = [
                    'username' => trim($username),
                    'email' => trim($email),
                    'first_name' => trim($nama_orangtua),
                    'phone' => trim($nohp),
                ];
                
                if (!empty($password)) {
                    $input['password'] = trim($password);
                    $user_update['password'] = password_hash(trim($password), PASSWORD_BCRYPT);
                }

                // Update orangtua table
                $action = $this->orangtua->update($id_orangtua, $input);
                
                if (!$action) {
                    $this->db->trans_rollback();
                    $this->output_json(['status' => false, 'message' => 'Gagal update data orangtua']);
                    return;
                }
                
                // Update users table
                $this->db->update('users', $user_update, ['id' => $dbdata->id_user]);
                
                $this->db->trans_complete();
                
                if ($this->db->trans_status() === FALSE) {
                    $this->output_json(['status' => false, 'message' => 'Transaksi gagal']);
                } else {
                    $this->output_json(['status' => true]);
                }
            } catch (Exception $e) {
                $this->db->trans_rollback();
                $this->output_json(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        }
    }

    public function delete()
    {
        $id_orangtua = $this->input->post('id_orangtua', true);
        
        $data = $this->orangtua->getById($id_orangtua);
        if (!$data) {
            $this->output_json(['status' => false, 'message' => 'Data orangtua tidak ditemukan']);
            return;
        }
        
        // Check if parent has linked students
        $linked_students = $this->orangtua->getSiswaByOrangtua($id_orangtua);
        if (!empty($linked_students)) {
            $this->output_json([
                'status' => false, 
                'message' => 'Tidak dapat menghapus orangtua yang masih memiliki anak terdaftar. Lepaskan hubungan dengan siswa terlebih dahulu.'
            ]);
            return;
        }
        
        $this->db->trans_start();
        
        try {
            // Delete from orangtua table
            $action = $this->orangtua->delete($id_orangtua);
            
            if (!$action) {
                $this->db->trans_rollback();
                $this->output_json(['status' => false, 'message' => 'Gagal menghapus data orangtua']);
                return;
            }
            
            // Delete from users table
            $this->auth->delete_user($data->id_user);
            
            $this->db->trans_complete();
            
            if ($this->db->trans_status() === FALSE) {
                $this->output_json(['status' => false, 'message' => 'Transaksi gagal']);
            } else {
                $this->output_json(['status' => true]);
            }
        } catch (Exception $e) {
            $this->db->trans_rollback();
            $this->output_json(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    // --- Manage Children ---
    
    public function getAnak($id_orangtua) {
        $anak = $this->orangtua->getSiswaByOrangtua($id_orangtua);
        $this->output_json($anak);
    }
    
    public function searchSiswa() {
        $term = $this->input->get('q');
        $this->db->select('id_siswa, nama, nis, nama_kelas');
        $this->db->from('master_siswa');
        $this->db->join('kelas_siswa', 'kelas_siswa.id_siswa = master_siswa.id_siswa', 'left');
        $this->db->join('master_kelas', 'master_kelas.id_kelas = kelas_siswa.id_kelas', 'left');
        $this->db->like('nama', $term);
        $this->db->or_like('nis', $term);
        $this->db->limit(10);
        $query = $this->db->get();
        $data = [];
        foreach($query->result() as $row) {
            $data[] = ['id' => $row->id_siswa, 'text' => $row->nama . ' (' . $row->nama_kelas . ')'];
        }
        $this->output_json($data);
    }
    
    public function addAnak() {
        $id_orangtua = $this->input->post('id_orangtua');
        $id_siswa = $this->input->post('id_siswa');
        
        // Check if student already linked to another parent
        $this->db->select('master_orangtua.nama_orangtua, master_orangtua.id_orangtua');
        $this->db->from('master_siswa');
        $this->db->join('master_orangtua', 'master_orangtua.id_orangtua = master_siswa.id_orangtua', 'left');
        $this->db->where('master_siswa.id_siswa', $id_siswa);
        $existing = $this->db->get()->row();
        
        if ($existing && $existing->id_orangtua) {
            if ($existing->id_orangtua == $id_orangtua) {
                $this->output_json(['status' => false, 'message' => 'Siswa sudah terhubung dengan orangtua ini']);
            } else {
                $this->output_json([
                    'status' => false, 
                    'message' => 'Siswa sudah terhubung dengan orangtua lain: ' . $existing->nama_orangtua
                ]);
            }
            return;
        }
        
        if ($this->orangtua->linkSiswa($id_siswa, $id_orangtua)) {
             $this->output_json(['status' => true, 'message' => 'Siswa berhasil ditambahkan']);
        } else {
             $this->output_json(['status' => false, 'message' => 'Gagal menambahkan siswa']);
        }
    }
    
    public function deleteAnak() {
        $id_siswa = $this->input->post('id_siswa');
         if ($this->orangtua->unlinkSiswa($id_siswa)) {
             $this->output_json(['status' => true, 'message' => 'Siswa berhasil dihapus']);
        } else {
             $this->output_json(['status' => false, 'message' => 'Gagal menghapus siswa']);
        }
    }

    public function activate() {
        $id_orangtua = $this->input->post('id_orangtua', true);
        $is_active = $this->input->post('is_active', true);
        $nama = $this->input->post('nama', true);
        $msg = $is_active == 'aktifkan' ? ' diaktifkan' : ' dinonaktifkan';

        $active = $this->auth->aktifkanOrangtua($is_active, $id_orangtua);
        $data = [
            'status' => $active,
            'msg'    => $active ? 'Orangtua ' . $nama . $msg : 'Orangtua ' . $nama . ' gagal' . $msg
        ];

        $this->output_json($data);
    }

    public function aktifkanSemua() {
        $is_active = $this->input->post('is_active', true);
        $msg = $is_active == 'aktifkan' ? ' diaktifkan' : ' dinonaktifkan';

        $count = $this->auth->aktifkanAllOrangtua($is_active);
        $data = [
            'status' => true,
            'msg'    => $count . ' orangtua' . $msg
        ];

        $this->output_json($data);
    }
}
