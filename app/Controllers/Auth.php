<?php
namespace App\Controllers;

use App\Models\UsersModel;

class Auth extends BaseController
{
    protected UsersModel $users;

    public function __construct()
    {
        $this->users = new UsersModel();
    }

    private function redirectByRole()
    {
        $role = session()->get('role');

        if ($role === 'admin') {
            return redirect()->to(site_url('admin/dashboard'));
        }

        if ($role === 'kasir') {
            return redirect()->to(site_url('kasir/dashboard'));
        }

        session()->destroy();

        return redirect()->to(site_url('login'));
    }

    public function index()
    {
        // Jika setup belum selesai, arahkan ke setup.
        if (!$this->users->hasAdmin()) {
            return redirect()->to(site_url('setup'));
        }

        // Pengguna yang sudah login tidak perlu login kembali.
        if (session()->get('isLoggedIn') === true) {
            return $this->redirectByRole();
        }

        return view('auth/login', [
            'error' => session()->getFlashdata('error'),
            'oldUsername' => session()->getFlashdata('oldUsername') ?? '',
        ]);
    }

    public function authenticate()
    {
        if (!$this->users->hasAdmin()) {
            return redirect()->to(site_url('setup'));
        }

        $username = strtolower(trim(
            (string) $this->request->getPost('username')
        ));

        $password = (string) $this->request->getPost('password');

        $rules = [
            'username' => 'required|max_length[50]',
            'password' => 'required|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to(site_url('login'))
                ->with('oldUsername', $username)
                ->with('error', 'Username dan password wajib diisi.');
        }

        $user = $this->users->findActiveByUsername($username);

        // Pesan dibuat umum agar tidak membocorkan keberadaan akun.
        if (
            !$user ||
            !password_verify($password, $user['password_hash'])
        ) {
            return redirect()->to(site_url('login'))
                ->with('oldUsername', $username)
                ->with('error', 'Username atau password tidak sesuai.');
        }

        if (!in_array($user['role'], ['admin', 'kasir'], true)) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Hak akses akun tidak valid.');
        }

        // Kasir hanya dapat masuk jika cabangnya masih aktif.
        if ($user['role'] === 'kasir') {
            $branch = db_connect()->table('cabang')
                ->select('status')
                ->where('kode_cabang', $user['kode_cabang'] ?? '')
                ->get()
                ->getRowArray();

            if ($branch === null || $branch['status'] !== 'aktif') {
                return redirect()->to(site_url('login'))
                    ->with('error', 'Akun kasir tidak dapat digunakan karena cabangnya tidak aktif. Hubungi administrator.');
            }
        }

        // Perbarui ID session setelah login berhasil.
        session()->regenerate(true);

        session()->set([
            'isLoggedIn' => true,
            'id_user' => (int) $user['id_user'],
            'kode_user' => $user['kode_user'],
            'nama_lengkap' => $user['nama_lengkap'],
            'username' => $user['username'],
            'role' => $user['role'],
            'kode_cabang' => $user['kode_cabang'],
        ]);

        return $this->redirectByRole();
    }

    public function dashboardRedirect()
    {
        return $this->redirectByRole();
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
