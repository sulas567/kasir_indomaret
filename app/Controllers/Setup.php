<?php

namespace App\Controllers;

use Throwable;

class Setup extends BaseController
{
    private function adminAlreadyExists(): bool
    {
        return db_connect()
            ->table('users')
            ->where('role', 'admin')
            ->countAllResults() > 0;
    }

    public function index()
    {
        helper(['form', 'url']);

        if ($this->adminAlreadyExists()) {
            return view('setup/locked');
        }

        return view('setup/index', [
            'errors' => session()->getFlashdata('errors') ?? [],
            'errorMessage' => session()->getFlashdata('error'),
        ]);
    }

    public function store()
    {
        helper(['form', 'url']);

        $db = db_connect();

        if ($this->adminAlreadyExists()) {
            return redirect()->to('/setup');
        }

        $rules = [
            'npwp' => 'required|max_length[30]|is_unique[perusahaan.npwp]',
            'nama_perusahaan' => 'required|max_length[150]',
            'gedung' => 'permit_empty|max_length[150]',
            'alamat_pusat' => 'permit_empty|max_length[255]',
            'layanan_sms_wa' => 'permit_empty|max_length[30]',
            'layanan_telp' => 'permit_empty|max_length[30]',
            'email_konsumen' => 'permit_empty|valid_email|max_length[120]',
            'website' => 'permit_empty|max_length[150]',

            'kode_cabang' => 'required|alpha_numeric_punct|max_length[20]|is_unique[cabang.kode_cabang]',
            'nama_cabang' => 'required|max_length[100]',
            'jalan' => 'required|max_length[200]',
            'kecamatan' => 'permit_empty|max_length[100]',
            'kota' => 'permit_empty|max_length[100]',
            'kode_pos' => 'permit_empty|max_length[10]',
            'no_telepon' => 'permit_empty|max_length[30]',

            'nama_lengkap' => 'required|max_length[120]',
            'username' => 'required|alpha_numeric|min_length[4]|max_length[50]|is_unique[users.username]',
            'password' => 'required|min_length[8]|max_length[100]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $npwp = trim((string) $this->request->getPost('npwp'));
        $kodeCabang = strtoupper(trim((string) $this->request->getPost('kode_cabang')));
        $username = strtolower(trim((string) $this->request->getPost('username')));

        $idAlamat = 'ALM' . strtoupper(bin2hex(random_bytes(4)));
        $kodeUser = 'ADM' . strtoupper(bin2hex(random_bytes(4)));

        try {
            $db->transException(true);
            $db->transBegin();

            // Pemeriksaan ulang agar setup tidak dibuat dua kali.
            if ($this->adminAlreadyExists()) {
                $db->transRollback();
                return redirect()->to('/setup');
            }

            // 1. Simpan identitas perusahaan.
            $db->table('perusahaan')->insert([
                'npwp' => $npwp,
                'nama_perusahaan' => trim((string) $this->request->getPost('nama_perusahaan')),
                'gedung' => trim((string) $this->request->getPost('gedung')),
                'alamat_pusat' => trim((string) $this->request->getPost('alamat_pusat')),
                'layanan_sms_wa' => trim((string) $this->request->getPost('layanan_sms_wa')),
                'layanan_telp' => trim((string) $this->request->getPost('layanan_telp')),
                'email_konsumen' => trim((string) $this->request->getPost('email_konsumen')),
                'website' => trim((string) $this->request->getPost('website')),
            ]);

            // 2. Simpan alamat cabang pertama.
            $db->table('alamat_toko')->insert([
                'id_alamat' => $idAlamat,
                'jalan' => trim((string) $this->request->getPost('jalan')),
                'kecamatan' => trim((string) $this->request->getPost('kecamatan')),
                'kota' => trim((string) $this->request->getPost('kota')),
                'kode_pos' => trim((string) $this->request->getPost('kode_pos')),
            ]);

            // 3. Simpan cabang pertama.
            $db->table('cabang')->insert([
                'kode_cabang' => $kodeCabang,
                'npwp' => $npwp,
                'id_alamat' => $idAlamat,
                'nama_cabang' => trim((string) $this->request->getPost('nama_cabang')),
                'no_telepon' => trim((string) $this->request->getPost('no_telepon')),
                'status' => 'aktif',
            ]);

            // 4. Buat akun admin pertama.
            $db->table('users')->insert([
                'kode_user' => $kodeUser,
                'nama_lengkap' => trim((string) $this->request->getPost('nama_lengkap')),
                'username' => $username,
                'password_hash' => password_hash(
                    (string) $this->request->getPost('password'),
                    PASSWORD_DEFAULT
                ),
                'role' => 'admin',
                'kode_cabang' => null,
                'status' => 'aktif',
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Penyimpanan database gagal.');
            }

            $db->transCommit();

        } catch (Throwable $e) {
            $db->transRollback();

            log_message('error', 'Setup awal gagal: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Setup gagal disimpan. Periksa log aplikasi atau konfigurasi database.');
        }

        return redirect()->to('/setup/selesai')
            ->with('setup_username', $username);
    }

    public function success()
    {
        if (!$this->adminAlreadyExists()) {
            return redirect()->to('/setup');
        }

        return view('setup/success', [
            'username' => session()->getFlashdata('setup_username'),
        ]);
    }
}
