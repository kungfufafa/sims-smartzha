<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Userorangtua extends MY_Controller {

    public function __construct(){
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        } else if (!$this->auth->is_admin()) {
            show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }
    }

    public function index() {
        $this->load->model('Dashboard_model', 'dashboard');
        $user = $this->auth->user();

        $data = [
            'user' => $user,
            'judul' => 'User Management',
            'subjudul' => 'Data User Orangtua',
            'profile' => null,
            'setting' => $this->dashboard->getSetting()
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->render_view(1, 'users/orangtua/data', $data);
    }

    public function list() {
        $this->load->model('Dashboard_model', 'dashboard');

        $page = $this->input->post('page', true);
        $limit = $this->input->post('limit', true);
        $search = $this->input->post('search', true);

        $offset = ($page - 1) * $limit;

        $this->db->select('a.id_orangtua, a.nama_orangtua, a.username, a.nohp, a.foto, '.
            'u.id as user_id, u.active, '.
            '(SELECT COUNT(login) FROM login_attempts WHERE login_attempts.login = a.username) AS reset, '.
            '(SELECT COUNT(*) FROM master_siswa WHERE master_siswa.id_orangtua = a.id_orangtua) AS jumlah_anak');
        $this->db->from('master_orangtua a');
        $this->db->join('users u', 'a.id_user = u.id', 'left');
        $this->db->limit($limit, $offset);
        $this->db->order_by('a.nama_orangtua', 'ASC');

        if ($search != null) {
            $this->db->group_start();
            $this->db->like('a.nama_orangtua', $search);
            $this->db->or_like('a.username', $search);
            $this->db->or_like('a.nohp', $search);
            $this->db->group_end();
        }

        $lists = $this->db->get()->result();

        $this->db->from('master_orangtua');
        if ($search != null) {
            $this->db->group_start();
            $this->db->like('nama_orangtua', $search);
            $this->db->or_like('username', $search);
            $this->db->or_like('nohp', $search);
            $this->db->group_end();
        }
        $total = $this->db->count_all_results();

        foreach ($lists as $list) {
            $list->foto = $list->foto != null && $list->foto != "" && file_exists($list->foto) 
                ? $list->foto 
                : 'assets/img/user.png';
        }

        $data = [
            'lists' => $lists,
            'total' => $total,
            'pages' => ceil($total / $limit),
            'search' => $search,
            'perpage' => $limit
        ];

        $this->output_json($data);
    }

    public function activate() {
        $id_orangtua = $this->input->post('id_orangtua', true);
        $is_active = $this->input->post('is_active', true);
        $nama = $this->input->post('nama', true);
        $msg = $is_active == 'aktifkan' ? ' diaktifkan' : ' dinonaktifkan';

        $duplikat = $this->db->select('username, COUNT(*) as total')
            ->from('master_orangtua')
            ->where('username IS NOT NULL', null, false)
            ->where('username !=', '')
            ->group_by('username')
            ->having('total >', 1)
            ->get()->result();

        if (!empty($duplikat)) {
            $msg = '';
            foreach ($duplikat as $row) {
                $msg .= "<br>Username: {$row->username} duplikat {$row->total} kali<br>";
            }
            $this->output_json([
                'status' => false,
                'msg' => 'Terdapat username duplikat, silahkan ganti username terlebih dahulu!' . $msg
            ]);
            return;
        }

        $parent = $this->db->get_where('master_orangtua', ['id_orangtua' => $id_orangtua])->row();
        if (!$parent) {
            $this->output_json([
                'status' => false,
                'msg' => 'Data orangtua tidak ditemukan'
            ]);
            return;
        }

        $username = trim($parent->nohp ?? '');
        if (empty($username)) {
            $username = trim($parent->username ?? '');
        }
        if (empty($username)) {
            $this->output_json([
                'status' => false,
                'msg' => 'No. HP kosong, akun tidak bisa dibuat'
            ]);
            return;
        }

        if (empty($parent->username) || $parent->username !== $username) {
            $this->db->update('master_orangtua', ['username' => $username], ['id_orangtua' => $id_orangtua]);
        }

        $user = null;
        if (!empty($parent->id_user)) {
            $user = $this->db->get_where('users', ['id' => $parent->id_user])->row();
        }

        if ($user) {
            if ($user->username !== $username) {
                $conflict = $this->db->get_where('users', ['username' => $username])->row();
                if ($conflict && (int)$conflict->id !== (int)$user->id) {
                    $this->output_json([
                        'status' => false,
                        'msg' => 'Username sudah digunakan akun lain'
                    ]);
                    return;
                }
                $this->db->update('users', [
                    'username' => $username,
                    'phone' => $parent->nohp ?? '',
                    'email' => $parent->email ?? ''
                ], ['id' => $user->id]);
            }
        } else {
            $user = $this->db->get_where('users', ['username' => $username])->row();
            if (!$user && !empty($parent->nohp)) {
                $user = $this->db->get_where('users', ['phone' => $parent->nohp])->row();
            }

            if ($user) {
                $this->db->update('master_orangtua', [
                    'id_user' => $user->id,
                    'username' => $username
                ], ['id_orangtua' => $id_orangtua]);
            } elseif ($is_active == 'aktifkan') {
                $nama_parts = explode(' ', trim($parent->nama_orangtua ?? ''));
                $first_name = $nama_parts[0] ?? '';
                $last_name = end($nama_parts);

                $group = $this->db->get_where('groups', ['name' => 'orangtua'])->row();
                $group_id = $group ? $group->id : '4';

                $user_data = [
                    'username' => $username,
                    'password' => password_hash(trim($parent->nohp ?? $username), PASSWORD_BCRYPT),
                    'email' => trim($parent->email ?? ''),
                    'phone' => trim($parent->nohp ?? ''),
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'active' => 1
                ];

                $id_user = $this->auth->register($user_data, $group_id);
                if (!$id_user) {
                    $this->output_json([
                        'status' => false,
                        'msg' => 'Gagal membuat akun orangtua'
                    ]);
                    return;
                }
                $this->db->update('master_orangtua', [
                    'id_user' => $id_user,
                    'username' => $username
                ], ['id_orangtua' => $id_orangtua]);
            }
        }

        $active = $this->auth->aktifkanOrangtua($is_active, $id_orangtua);
        $data = [
            'status' => $active,
            'msg' => $active ? 'Orangtua ' . $nama . $msg : 'Orangtua ' . $nama . ' gagal' . $msg
        ];

        $this->output_json($data);
    }

    public function aktifkanSemua() {
        $duplikat = $this->db->select('username, COUNT(*) as total')
            ->from('master_orangtua')
            ->where('username IS NOT NULL', null, false)
            ->where('username !=', '')
            ->group_by('username')
            ->having('total >', 1)
            ->get()->result();

        if (!empty($duplikat)) {
            $msg = '';
            foreach ($duplikat as $row) {
                $msg .= "<br>Username: {$row->username} duplikat {$row->total} kali<br>";
            }
            $this->output_json([
                'status' => false,
                'msg' => 'Terdapat username duplikat, silahkan ganti username terlebih dahulu!' . $msg
            ]);
            return;
        }

        $is_active = $this->input->post('is_active', true);

        if ($is_active == 'aktifkan') {
            $group = $this->db->get_where('groups', ['name' => 'orangtua'])->row();
            $group_id = $group ? $group->id : '4';

            $this->db->from('master_orangtua');
            $this->db->where('nohp !=', '');
            $this->db->where('nohp IS NOT NULL', null, false);
            $this->db->where('id_user IS NULL', null, false);
            $parents = $this->db->get()->result();

            foreach ($parents as $parent) {
                $username = trim($parent->nohp ?? '');
                if (empty($username)) {
                    continue;
                }

                if (empty($parent->username) || $parent->username !== $username) {
                    $this->db->update('master_orangtua', ['username' => $username], ['id_orangtua' => $parent->id_orangtua]);
                }

                $user = $this->db->get_where('users', ['username' => $username])->row();
                if (!$user) {
                    $user = $this->db->get_where('users', ['phone' => $parent->nohp])->row();
                }

                if ($user) {
                    $this->db->update('master_orangtua', ['id_user' => $user->id], ['id_orangtua' => $parent->id_orangtua]);
                    continue;
                }

                $nama_parts = explode(' ', trim($parent->nama_orangtua ?? ''));
                $first_name = $nama_parts[0] ?? '';
                $last_name = end($nama_parts);

                $user_data = [
                    'username' => $username,
                    'password' => password_hash(trim($parent->nohp ?? $username), PASSWORD_BCRYPT),
                    'email' => trim($parent->email ?? ''),
                    'phone' => trim($parent->nohp ?? ''),
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'active' => 1
                ];

                $id_user = $this->auth->register($user_data, $group_id);
                if ($id_user) {
                    $this->db->update('master_orangtua', ['id_user' => $id_user], ['id_orangtua' => $parent->id_orangtua]);
                }
            }
        }

        $res = $this->auth->aktifkanAllOrangtua($is_active);

        $msg = $is_active == 'aktifkan' ? ' orangtua diaktifkan.' : ' orangtua dinonaktifkan.';
        $data = [
            'status' => true,
            'jumlah' => $res,
            'msg' => $res . $msg
        ];
        $this->output_json($data);
    }

    public function reset_login() {
        $username = $this->input->post('username', true);
        $nama = $this->input->post('nama', true);
        
        if (!$this->auth->logged_in() || !$this->auth->is_admin()) {
            $data = [
                'status' => false,
                'msg' => 'You must be an administrator to view this page.'
            ];
        } else {
            $this->db->where('login', $username);
            if ($this->db->delete('login_attempts')) {
                $data = [
                    'status' => true,
                    'msg' => 'User ' . $nama . ' berhasil direset'
                ];
            } else {
                $data = [
                    'status' => false,
                    'msg' => 'User ' . $nama . ' gagal direset'
                ];
            }
        }

        $this->output_json($data, true);
    }
}
