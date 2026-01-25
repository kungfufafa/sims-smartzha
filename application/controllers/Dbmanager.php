<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dbmanager extends MY_Controller
{

	public function __construct()
	{
		parent::__construct();
		if (!$this->auth->logged_in()) {
			redirect('auth');
		} else if (!$this->auth->is_admin()) {
			show_error('Hanya Admin yang boleh mengakses halaman ini', 403, 'Akses dilarang');
		}
		$this->load->library('upload');
		$this->load->model('Settings_model', 'settings');
		$this->load->model('Dashboard_model', 'dashboard');
		$this->load->helper('directory');
	}

	public function index()
	{
        $user = $this->auth->user();
        $data = [
            'user' 			=> $user,
			'judul' => 'Backup dan Restore',
			'subjudul' => 'Backup Semua Database dan File',
            'profile'		=> null,
            'setting'		=> $this->dashboard->getSetting()
		];

		$data['tp'] = $this->dashboard->getTahun();
		$data['tp_active'] = $this->dashboard->getTahunActive();
		$data['smt'] = $this->dashboard->getSemester();
		$data['smt_active'] = $this->dashboard->getSemesterActive();

		$list = directory_map('./backups/');
		$arrFile = [];
		foreach ($list as $key => $value) {
            $nfile = explode('.', $value ?? '');
            $nama = $nfile[0];
            $type = $nfile[1];
            $tgl = filemtime('./backups/'.$value);
            $size = $this->formatSizeUnits(filesize('./backups/'.$value));

            if ($type !== 'html') {
                $arrFile[$key] = ['type' => $type, 'nama' => $nama, 'tgl' => $tgl, 'size' => $size, 'src'=>$value];
            }
			//array_push([$key=>$file]);
		}

		$data['list'] = $arrFile;
        $data['tables'] = $this->db->list_tables();

		$this->render_view(1, 'setting/db', $data);
	}

	public function manage() {
        $user = $this->auth->user();
        $data = [
            'user' 			=> $user,
            'judul' => 'Bersihkan Data',
            'subjudul' => 'Hapus Data',
            'profile'		=> null,
            'setting'		=> $this->dashboard->getSetting()
        ];

        $data['tp'] = $this->dashboard->getTahun();
        $data['tp_active'] = $this->dashboard->getTahunActive();
        $data['smt'] = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $data_tables = [];
        $tables = $this->db->list_tables();
        foreach ($tables as $table) {
            $data_tables[$table] = $this->settings->toJSON($table);
        }
        $data['tables'] = $data_tables;
        $this->render_view(1, 'setting/manage', $data);
    }

	public function truncate()
	{
		$tables = $this->db->list_tables();
		$this->settings->truncate($tables);

		$this->output_json(['status' => true]);
	}

	public function backupDb()
	{
		$this->load->dbutil();
        $this->dbutil->optimize_database();

        $prefs = [
            'tables' => $this->db->list_tables(),
            'ignore' => array(),           // List of tables to omit from the backup
            'format' => 'zip',             // gzip, zip, txt
            'filename' => 'backup.sql',    // File name - NEEDED ONLY WITH ZIP FILES
            'add_drop' => TRUE,              // Whether to add DROP TABLE statements to backup file
            'add_insert' => TRUE,              // Whether to add INSERT data to backup file
            'newline' => "\n"               // Newline character used in backup file
        ];

        $backup = $this->dbutil->backup($prefs);
        $this->load->helper('file');
        write_file('./backups/backup-db-' . date("Y-m-d-H-i-s") . '.sql.zip', $backup);
		$this->output_json(['type' => 'database', 'message' => 'Database berhasil dibackup']);

	}

	public function backupData()
	{
		$this->load->library('zip');
		$this->zip->read_dir('uploads');
		//$this->zip->download('my_backup.zip');
		$this->zip->archive('./backups/backup-file-' . date("Y-m-d-H-i-s") . '.zip');

		$this->output_json(['type' => 'file', 'message' => 'File data berhasil dibackup']);
	}

	public function hapusBackup($src)
	{
		if (unlink('./backups/' . $src)) {
			$this->output_json(['status' => true, 'message' => 'Backup berhasil dihapus']);
		} else {
			$this->output_json(['status' => false, 'message' => 'Gagal menghapus backup']);
		}
	}

    public function del_backup()
    {
        $list = directory_map('./backups/');
        foreach ($list as $value) {
            if (unlink('./backups/' . $value)) {
                $this->output_json(['status' => true, 'message' => 'Backup berhasil dihapus']);
            } else {
                $this->output_json(['status' => false, 'message' => 'Gagal menghapus backup']);
            }
        }
        $this->output_json(['status' => true, 'list'=>$list]);
    }

	function formatSizeUnits($bytes)
	{
		if ($bytes >= 1073741824) {
			$bytes = number_format($bytes / 1073741824, 2) . ' GB';
		} elseif ($bytes >= 1048576) {
			$bytes = number_format($bytes / 1048576, 2) . ' MB';
		} elseif ($bytes >= 1024) {
			$bytes = number_format($bytes / 1024, 2) . ' KB';
		} elseif ($bytes > 1) {
			$bytes = $bytes . ' bytes';
		} elseif ($bytes == 1) {
			$bytes = $bytes . ' byte';
		} else {
			$bytes = '0 bytes';
		}

		return $bytes;
	}
}
