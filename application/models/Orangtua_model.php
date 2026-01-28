<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Orangtua_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    public function create($data) {
        $this->db->insert('master_orangtua', $data);
        return $this->db->insert_id();
    }

    public function update($id, $data) {
        $this->db->where('id_orangtua', $id);
        return $this->db->update('master_orangtua', $data);
    }

    public function delete($id) {
        $this->db->where('id_orangtua', $id);
        return $this->db->delete('master_orangtua');
    }

    public function getById($id) {
        $this->db->where('id_orangtua', $id);
        return $this->db->get('master_orangtua')->row();
    }

    public function getByUsername($username) {
        $this->db->where('username', $username);
        return $this->db->get('master_orangtua')->row();
    }

    public function getByIdUser($id_user) {
        $this->db->where('id_user', $id_user);
        return $this->db->get('master_orangtua')->row();
    }

    public function getAll() {
        $this->db->order_by('nama_orangtua', 'ASC');
        return $this->db->get('master_orangtua')->result();
    }

    public function getSiswaByOrangtua($id_orangtua) {
        $this->db->select('master_siswa.id_siswa, master_siswa.nama, master_siswa.nis, master_siswa.nisn, MAX(master_kelas.nama_kelas) AS nama_kelas', false);
        $this->db->from('master_siswa');
        $this->db->join('kelas_siswa', 'kelas_siswa.id_siswa = master_siswa.id_siswa', 'left');
        $this->db->join('master_kelas', 'master_kelas.id_kelas = kelas_siswa.id_kelas', 'left');
        $this->db->where('master_siswa.id_orangtua', $id_orangtua);
        $this->db->group_by('master_siswa.id_siswa, master_siswa.nama, master_siswa.nis, master_siswa.nisn');
        return $this->db->get()->result();
    }
    
    public function getDataTable() {
        $this->datatables->select('o.id_orangtua, o.nama_orangtua, o.nohp, o.email, o.alamat');
        $this->datatables->from('master_orangtua o');
        $this->datatables->add_column('action', '<a href="'.base_url('dataorangtua/edit/$1').'" class="btn btn-warning btn-xs"><i class="fa fa-edit"></i> Edit</a> <button type="button" class="btn btn-danger btn-xs" onclick="hapus($1)"><i class="fa fa-trash"></i> Hapus</button>', 'id_orangtua');
        return $this->datatables->generate();
    }
    
    public function linkSiswa($id_siswa, $id_orangtua) {
        // Check if student exists and is not already linked to another parent
        $existing = $this->db->get_where('master_siswa', ['id_siswa' => $id_siswa])->row();
        if (!$existing) {
            return false; // Student not found
        }
        
        if ($existing->id_orangtua && $existing->id_orangtua != $id_orangtua) {
            return false; // Already linked to another parent
        }
        
        $this->db->where('id_siswa', $id_siswa);
        return $this->db->update('master_siswa', ['id_orangtua' => $id_orangtua]);
    }

    public function unlinkSiswa($id_siswa) {
        $this->db->where('id_siswa', $id_siswa);
        return $this->db->update('master_siswa', ['id_orangtua' => NULL]);
    }
}
