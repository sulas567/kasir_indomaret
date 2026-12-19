<?php
namespace App\Controllers;

use App\Models\UsersModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class Users extends BaseController
{
    private UsersModel $usersModel;

    public function __construct()
    {
        $this->usersModel = new UsersModel();
    }

    private function redirectIndex()
    {
        return redirect()->to(site_url('admin/pengguna'));
    }

    private function adminLayout(): array
    {
        return [
            'pageTitle' => 'Manajemen Pengguna',
            'roleLabel' => 'Administrator',
            'menus' => [
                'Kelola Perusahaan',
                'Data Cabang',
                'Manajemen Pengguna',
                'Kategori Barang',
                'Data Produk',
                'Manajemen Stok',
                'Transaksi Penjualan',
                'Laporan Penjualan',
            ],
        ];
    }

    private function userWithBranch(int $idUser): ?array
    {
        $row = db_connect()->table('users u')
            ->select('u.id_user, u.kode_user, u.nama_lengkap, u.username, u.role, u.kode_cabang, u.status, u.created_at, u.updated_at, c.nama_cabang, c.status AS status_cabang')
            ->join('cabang c', 'c.kode_cabang = u.kode_cabang', 'left')
            ->where('u.id_user', $idUser)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function usernameExists(string $username, ?int $excludeId = null): bool
    {
        $builder = db_connect()->table('users')->where('username', $username);

        if ($excludeId !== null) {
            $builder->where('id_user !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    private function activeAdminCount(): int
    {
        return (int) db_connect()->table('users')
            ->where('role', 'admin')
            ->where('status', 'aktif')
            ->countAllResults();
    }

    private function activeBranch(string $kodeCabang): ?array
    {
        $branch = db_connect()->table('cabang')
            ->select('kode_cabang, nama_cabang, status')
            ->where('kode_cabang', $kodeCabang)
            ->get()
            ->getRowArray();

        return $branch ?: null;
    }

    private function generateUserCode(string $role): string
    {
        $prefix = $role === 'admin' ? 'ADM' : 'KSR';
        $db = db_connect();

        do {
            $code = $prefix . strtoupper(bin2hex(random_bytes(4)));
            $exists = $db->table('users')->where('kode_user', $code)->countAllResults() > 0;
        } while ($exists);

        return $code;
    }

    private function reopenModal(string $modal, array $errors, ?int $editUserId = null)
    {
        $redirect = $this->redirectIndex()
            ->withInput()
            ->with('errors', $errors)
            ->with('openModal', $modal);

        if ($editUserId !== null) {
            $redirect = $redirect->with('editUserId', $editUserId);
        }

        return $redirect;
    }

    public function index()
    {
        helper(['form', 'url']);

        $db = db_connect();
        $query = trim((string) $this->request->getGet('q'));
        $roleFilter = (string) $this->request->getGet('role');
        $statusFilter = (string) $this->request->getGet('status');

        $builder = $db->table('users u')
            ->select('u.id_user, u.kode_user, u.nama_lengkap, u.username, u.role, u.kode_cabang, u.status, u.created_at, u.updated_at, c.nama_cabang, c.status AS status_cabang')
            ->join('cabang c', 'c.kode_cabang = u.kode_cabang', 'left');

        if ($query !== '') {
            $builder->groupStart()
                ->like('u.nama_lengkap', $query)
                ->orLike('u.username', $query)
                ->orLike('u.kode_user', $query)
                ->groupEnd();
        }

        if (in_array($roleFilter, ['admin', 'kasir'], true)) {
            $builder->where('u.role', $roleFilter);
        } else {
            $roleFilter = '';
        }

        if (in_array($statusFilter, ['aktif', 'nonaktif'], true)) {
            $builder->where('u.status', $statusFilter);
        } else {
            $statusFilter = '';
        }

        $users = $builder->orderBy('u.created_at', 'DESC')
            ->orderBy('u.id_user', 'DESC')
            ->get()
            ->getResultArray();

        $editUserId = session()->getFlashdata('editUserId');
        $statusUserId = session()->getFlashdata('statusUserId');
        $editUser = is_numeric($editUserId) ? $this->userWithBranch((int) $editUserId) : null;
        $statusUser = is_numeric($statusUserId) ? $this->userWithBranch((int) $statusUserId) : null;

        $branches = $db->table('cabang')
            ->select('kode_cabang, nama_cabang, status')
            ->orderBy('nama_cabang', 'ASC')
            ->get()
            ->getResultArray();

        $totalUsers = (int) $db->table('users')->countAllResults();
        $activeUsers = (int) $db->table('users')->where('status', 'aktif')->countAllResults();
        $adminUsers = (int) $db->table('users')->where('role', 'admin')->countAllResults();
        $cashierUsers = (int) $db->table('users')->where('role', 'kasir')->countAllResults();

        return view('users/index', array_merge($this->adminLayout(), [
            'users' => $users,
            'branches' => $branches,
            'query' => $query,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'adminUsers' => $adminUsers,
            'cashierUsers' => $cashierUsers,
            'activeAdminCount' => $this->activeAdminCount(),
            'currentUserId' => (int) session()->get('id_user'),
            'success' => session()->getFlashdata('success'),
            'error' => session()->getFlashdata('error'),
            'errors' => session()->getFlashdata('errors') ?? [],
            'openModal' => session()->getFlashdata('openModal'),
            'editUser' => $editUser,
            'statusUser' => $statusUser,
        ]));
    }

    public function store()
    {
        $rules = [
            'nama_lengkap' => 'required|max_length[120]',
            'username' => 'required|alpha_numeric|min_length[4]|max_length[50]',
            'role' => 'required|in_list[admin,kasir]',
            'kode_cabang' => 'permit_empty|max_length[20]',
            'password' => 'required|min_length[8]|max_length[100]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return $this->reopenModal('userAddModal', $this->validator->getErrors());
        }

        $nama = trim((string) $this->request->getPost('nama_lengkap'));
        $username = strtolower(trim((string) $this->request->getPost('username')));
        $role = (string) $this->request->getPost('role');
        $kodeCabang = trim((string) $this->request->getPost('kode_cabang'));

        if ($this->usernameExists($username)) {
            return $this->reopenModal('userAddModal', ['Username sudah digunakan. Pilih username lain.']);
        }

        if ($role === 'kasir') {
            $branch = $kodeCabang !== '' ? $this->activeBranch($kodeCabang) : null;
            if ($branch === null || $branch['status'] !== 'aktif') {
                return $this->reopenModal('userAddModal', ['Kasir harus ditempatkan pada cabang yang aktif.']);
            }
        } else {
            $kodeCabang = '';
        }

        try {
            $this->usersModel->insert([
                'kode_user' => $this->generateUserCode($role),
                'nama_lengkap' => $nama,
                'username' => $username,
                'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
                'role' => $role,
                'kode_cabang' => $kodeCabang !== '' ? $kodeCabang : null,
                'status' => 'aktif',
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Penambahan pengguna gagal: ' . $e->getMessage());
            return $this->reopenModal('userAddModal', ['Akun belum berhasil disimpan. Periksa log aplikasi.']);
        }

        return $this->redirectIndex()->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function update(int $idUser)
    {
        $user = $this->usersModel->find($idUser);
        if (!is_array($user)) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $isSelf = $idUser === (int) session()->get('id_user');
        $rules = [
            'nama_lengkap' => 'required|max_length[120]',
            'username' => 'required|alpha_numeric|min_length[4]|max_length[50]',
            'password' => 'permit_empty|min_length[8]|max_length[100]',
            'password_confirm' => 'permit_empty|matches[password]',
        ];

        if (!$isSelf) {
            $rules['role'] = 'required|in_list[admin,kasir]';
            $rules['kode_cabang'] = 'permit_empty|max_length[20]';
        }

        if (!$this->validate($rules)) {
            return $this->reopenModal('userEditModal', $this->validator->getErrors(), $idUser);
        }

        $nama = trim((string) $this->request->getPost('nama_lengkap'));
        $username = strtolower(trim((string) $this->request->getPost('username')));
        $password = (string) $this->request->getPost('password');
        $passwordConfirm = (string) $this->request->getPost('password_confirm');

        if ($password !== '' && $passwordConfirm === '') {
            return $this->reopenModal('userEditModal', ['Konfirmasi password baru wajib diisi.'], $idUser);
        }

        if ($this->usernameExists($username, $idUser)) {
            return $this->reopenModal('userEditModal', ['Username sudah digunakan oleh pengguna lain.'], $idUser);
        }

        $newRole = $isSelf ? $user['role'] : (string) $this->request->getPost('role');
        $kodeCabang = $isSelf
            ? (string) ($user['kode_cabang'] ?? '')
            : trim((string) $this->request->getPost('kode_cabang'));

        if ($newRole === 'kasir') {
            $branch = $kodeCabang !== '' ? $this->activeBranch($kodeCabang) : null;
            $isKeepingSameInactiveBranch = $kodeCabang !== ''
                && $kodeCabang === (string) ($user['kode_cabang'] ?? '')
                && $branch !== null
                && $branch['status'] === 'nonaktif';

            if ($branch === null || ($branch['status'] !== 'aktif' && !$isKeepingSameInactiveBranch)) {
                return $this->reopenModal('userEditModal', ['Pilih cabang yang aktif untuk akun kasir.'], $idUser);
            }
        } else {
            $kodeCabang = '';
        }

        if (
            $user['role'] === 'admin'
            && $user['status'] === 'aktif'
            && $newRole !== 'admin'
            && $this->activeAdminCount() <= 1
        ) {
            return $this->reopenModal('userEditModal', ['Administrator aktif terakhir tidak boleh diubah menjadi kasir. Buat administrator lain terlebih dahulu.'], $idUser);
        }

        $updateData = [
            'nama_lengkap' => $nama,
            'username' => $username,
            'role' => $newRole,
            'kode_cabang' => $kodeCabang !== '' ? $kodeCabang : null,
        ];

        if ($password !== '') {
            $updateData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            $this->usersModel->update($idUser, $updateData);
        } catch (Throwable $e) {
            log_message('error', 'Pembaruan pengguna gagal: ' . $e->getMessage());
            return $this->reopenModal('userEditModal', ['Perubahan pengguna belum berhasil disimpan. Periksa log aplikasi.'], $idUser);
        }

        if ($isSelf) {
            session()->set([
                'nama_lengkap' => $nama,
                'username' => $username,
            ]);
        }

        return $this->redirectIndex()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(int $idUser)
    {
        $user = $this->usersModel->find($idUser);
        if (!is_array($user)) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        if ($idUser === (int) session()->get('id_user')) {
            return $this->redirectIndex()->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        }

        $nextStatus = $user['status'] === 'aktif' ? 'nonaktif' : 'aktif';

        if (
            $user['role'] === 'admin'
            && $user['status'] === 'aktif'
            && $nextStatus === 'nonaktif'
            && $this->activeAdminCount() <= 1
        ) {
            return $this->redirectIndex()->with('error', 'Administrator aktif terakhir tidak boleh dinonaktifkan. Buat administrator lain terlebih dahulu.');
        }

        if ($user['role'] === 'kasir' && $nextStatus === 'aktif') {
            $branch = $this->activeBranch((string) ($user['kode_cabang'] ?? ''));
            if ($branch === null || $branch['status'] !== 'aktif') {
                return $this->redirectIndex()->with('error', 'Kasir tidak dapat diaktifkan karena cabangnya belum aktif.');
            }
        }

        try {
            $this->usersModel->update($idUser, ['status' => $nextStatus]);
        } catch (Throwable $e) {
            log_message('error', 'Perubahan status pengguna gagal: ' . $e->getMessage());
            return $this->redirectIndex()->with('error', 'Status pengguna belum berhasil diubah. Periksa log aplikasi.');
        }

        $message = $nextStatus === 'aktif'
            ? 'Akun pengguna berhasil diaktifkan.'
            : 'Akun pengguna berhasil dinonaktifkan.';

        return $this->redirectIndex()->with('success', $message);
    }
}
