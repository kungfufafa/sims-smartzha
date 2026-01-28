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
        $email = $this->input->post('email', true);
        $nohp = $this->input->post('nohp', true);
        $alamat = $this->input->post('alamat', true);

        $this->form_validation->set_rules('nama_orangtua', 'Nama Orangtua', 'required|trim|min_length[2]');

        if (!$this->form_validation->run()) {
            $data = [
                'status' => false,
                'errors' => [
                    'nama_orangtua' => form_error('nama_orangtua'),
                ]
            ];
            $this->output_json($data);
        } else {
            $nohp = trim($nohp);
            if (!empty($nohp)) {
                $existing_parent_phone = $this->db->get_where('master_orangtua', ['nohp' => $nohp])->row();
                if ($existing_parent_phone) {
                    $this->output_json([
                        'status' => false,
                        'errors' => [
                            'nohp' => 'No. HP sudah terdaftar'
                        ]
                    ]);
                    return;
                }
            }

            $username = !empty($nohp) ? $nohp : '';

            $this->db->trans_start();
            
            try {
                $input = [
                    'id_user' => null,
                    'nama_orangtua' => trim($nama_orangtua),
                    'username' => $username,
                    'email' => trim($email),
                    'nohp' => $nohp,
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
        $email = $this->input->post('email', true);
        $nohp = $this->input->post('nohp', true);
        $alamat = $this->input->post('alamat', true);

        $dbdata = $this->orangtua->getById($id_orangtua);

        $this->form_validation->set_rules('nama_orangtua', 'Nama Orangtua', 'required|trim|min_length[2]');

        if (!$this->form_validation->run()) {
            $data = [
                'status' => false,
                'errors' => [
                    'nama_orangtua' => form_error('nama_orangtua'),
                ]
            ];
            $this->output_json($data);
        } else {
            $candidate = trim($nohp);
            if (!empty($candidate) && $candidate !== $dbdata->nohp) {
                $existing_parent_phone = $this->db->get_where('master_orangtua', ['nohp' => $candidate])->row();
                if ($existing_parent_phone && (int)$existing_parent_phone->id_orangtua !== (int)$id_orangtua) {
                    $this->output_json([
                        'status' => false,
                        'errors' => [
                            'nohp' => 'No. HP sudah terdaftar'
                        ]
                    ]);
                    return;
                }
            }

            $username = !empty($candidate) ? $candidate : '';

            $this->db->trans_start();
            
            try {
                $input = [
                    'nama_orangtua' => trim($nama_orangtua),
                    'username' => $username,
                    'email' => trim($email),
                    'nohp' => trim($nohp),
                    'alamat' => trim($alamat),
                ];

                // Update orangtua table
                $action = $this->orangtua->update($id_orangtua, $input);
                
                if (!$action) {
                    $this->db->trans_rollback();
                    $this->output_json(['status' => false, 'message' => 'Gagal update data orangtua']);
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

    public function delete()
    {
        $id_orangtua = $this->input->post('id_orangtua', true);
        
        $data = $this->orangtua->getById($id_orangtua);
        if (!$data) {
            $this->output_json(['status' => false, 'message' => 'Data orangtua tidak ditemukan']);
            return;
        }
        
        $this->db->trans_start();
        
        try {
            // Unlink students
            $this->db->where('id_orangtua', $id_orangtua);
            $this->db->update('master_siswa', ['id_orangtua' => NULL]);

            // Delete from orangtua table
            $action = $this->orangtua->delete($id_orangtua);
            
            if (!$action) {
                $this->db->trans_rollback();
                $this->output_json(['status' => false, 'message' => 'Gagal menghapus data orangtua']);
                return;
            }

            // Delete user account if exists (active = has user)
            if (!empty($data->id_user)) {
                $deleted_user = $this->auth->delete_user($data->id_user);
                if (!$deleted_user) {
                    $this->db->trans_rollback();
                    $this->output_json(['status' => false, 'message' => 'Gagal menghapus akun user orangtua']);
                    return;
                }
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
    
    // --- Manage Children ---
    
    public function getAnak($id_orangtua) {
        $anak = $this->orangtua->getSiswaByOrangtua($id_orangtua);
        $this->output_json($anak);
    }
    
    public function searchSiswa() {
        $term = $this->input->get('q');
        $this->db->select('master_siswa.id_siswa, master_siswa.nama, master_siswa.nis, master_kelas.nama_kelas');
        $this->db->from('master_siswa');
        $this->db->join('kelas_siswa', 'kelas_siswa.id_siswa = master_siswa.id_siswa', 'left');
        $this->db->join('master_kelas', 'master_kelas.id_kelas = kelas_siswa.id_kelas', 'left');
        $this->db->like('master_siswa.nama', $term);
        $this->db->or_like('master_siswa.nis', $term);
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

    public function sync_parents() {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        // 1. Get students with parent phone numbers
        $this->db->select('*');
        $this->db->from('master_siswa');
        $this->db->where("nohp_ayah != '' OR nohp_ibu != ''", NULL, FALSE);
        $students = $this->db->get()->result();

        $stats = [
            'processed' => 0,
            'created_parents' => 0,
            'linked_students' => 0,
            'skipped' => 0
        ];

        foreach ($students as $siswa) {
            $phone = '';
            $name = '';
            $alamat_parent = '';
            
            // Prioritize Father, then Mother
            if (!empty($siswa->nohp_ayah) && strlen($siswa->nohp_ayah) > 5) {
                $phone = trim($siswa->nohp_ayah);
                $name = $siswa->nama_ayah ?: 'Ayah ' . ($siswa->nama ?? '');
                $alamat_parent = $siswa->alamat_ayah ?? '';
            } elseif (!empty($siswa->nohp_ibu) && strlen($siswa->nohp_ibu) > 5) {
                $phone = trim($siswa->nohp_ibu);
                $name = $siswa->nama_ibu ?: 'Ibu ' . ($siswa->nama ?? '');
                $alamat_parent = $siswa->alamat_ibu ?? '';
            }

            if (empty($alamat_parent)) {
                $alamat_parent = $siswa->alamat ?? '';
            }

            if (empty($phone)) {
                $stats['skipped']++;
                continue;
            }

            // Auto-merge by phone: reuse existing parent if same No. HP
            $parent = $this->db->get_where('master_orangtua', ['nohp' => $phone])->row();
            $id_orangtua = null;

            if ($parent) {
                $id_orangtua = $parent->id_orangtua;
                if (empty($parent->id_user) || empty($parent->username)) {
                    $user = $this->db->get_where('users', ['phone' => $phone])->row();
                    if (!$user) {
                        $user = $this->db->get_where('users', ['username' => $phone])->row();
                    }
                    $update_parent = [];
                    if ($user) {
                        $update_parent['id_user'] = $user->id;
                    }
                    if (empty($parent->username)) {
                        $update_parent['username'] = $phone;
                    }
                    if (!empty($update_parent)) {
                        $this->db->update('master_orangtua', $update_parent, ['id_orangtua' => $parent->id_orangtua]);
                    }
                }
            } else {
                $id_user = null;
                $user = $this->db->get_where('users', ['phone' => $phone])->row();
                if (!$user) {
                    $user = $this->db->get_where('users', ['username' => $phone])->row();
                }
                if ($user) {
                    $id_user = $user->id;
                }

                // Create Parent Profile (no user creation here)
                $insert_parent = [
                    'id_user' => $id_user,
                    'nama_orangtua' => $name,
                    'username' => $phone,
                    'nohp' => $phone,
                    'alamat' => $alamat_parent,
                    'foto' => 'uploads/profiles/default.jpg'
                ];
                $this->db->insert('master_orangtua', $insert_parent);
                $id_orangtua = $this->db->insert_id();
                $stats['created_parents']++;
            }

            // Link Student
            if ($id_orangtua && $siswa->id_orangtua != $id_orangtua) {
                $this->db->where('id_siswa', $siswa->id_siswa);
                $this->db->update('master_siswa', ['id_orangtua' => $id_orangtua]);
                $stats['linked_students']++;
            }
            
            $stats['processed']++;
        }

        $this->output_json([
            'status' => true,
            'message' => "Sync Complete. Processed: {$stats['processed']}, Created Parents: {$stats['created_parents']}, Linked Students: {$stats['linked_students']}"
        ]);
    }

}
