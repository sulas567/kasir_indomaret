<?php
namespace App\Controllers;

use App\Models\AlamatTokoModel;
use App\Models\CabangModel;
use App\Models\PerusahaanModel;
use Throwable;

class Cabang extends BaseController
{
    private CabangModel $cabangModel;
    private AlamatTokoModel $alamatModel;
    private PerusahaanModel $perusahaanModel;

    public function __construct()
    {
        $this->cabangModel = new CabangModel();
        $this->alamatModel = new AlamatTokoModel();
        $this->perusahaanModel = new PerusahaanModel();
    }

    private function adminLayout(): array
    {
        return [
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

    private function currentCompany(): ?array
    {
        $company = $this->perusahaanModel->first();
        return is_array($company) ? $company : null;
    }

    private function branchIndexRedirect()
    {
        return redirect()->to(site_url('admin/cabang'));
    }

    public function index()
    {
        helper(['form', 'url']);

        $company = $this->currentCompany();

        if ($company === null) {
            return redirect()->to(site_url('setup'));
        }

        $editBranchCode = session()->getFlashdata('editBranchCode');
        $statusBranchCode = session()->getFlashdata('statusBranchCode');

        $editBranch = is_string($editBranchCode) && $editBranchCode !== ''
            ? $this->cabangModel->getWithAddress($editBranchCode)
            : null;
        $statusBranch = is_string($statusBranchCode) && $statusBranchCode !== ''
            ? $this->cabangModel->getWithAddress($statusBranchCode)
            : null;

        return view('cabang/index', array_merge($this->adminLayout(), [
            'pageTitle' => 'Data Cabang',
            'branches' => $this->cabangModel->getWithAddress(),
            'success' => session()->getFlashdata('success'),
            'error' => session()->getFlashdata('error'),
            'errors' => session()->getFlashdata('errors') ?? [],
            'openModal' => session()->getFlashdata('openModal'),
            'editBranch' => $editBranch,
            'statusBranch' => $statusBranch,
        ]));
    }

    /** URL tambah lama tetap diarahkan ke modal di halaman daftar cabang. */
    public function create()
    {
        if ($this->currentCompany() === null) {
            return redirect()->to(site_url('setup'));
        }

        return $this->branchIndexRedirect()->with('openModal', 'branch-add');
    }

    public function store()
    {
        $company = $this->currentCompany();

        if ($company === null) {
            return redirect()->to(site_url('setup'));
        }

        $rules = [
            'kode_cabang' => 'required|alpha_numeric|min_length[2]|max_length[20]',
            'nama_cabang' => 'required|max_length[100]',
            'jalan' => 'required|max_length[200]',
            'kecamatan' => 'permit_empty|max_length[100]',
            'kota' => 'permit_empty|max_length[100]',
            'kode_pos' => 'permit_empty|max_length[10]',
            'no_telepon' => 'permit_empty|max_length[30]',
        ];

        if (!$this->validate($rules)) {
            return $this->branchIndexRedirect()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('openModal', 'branch-add');
        }

        $kodeCabang = strtoupper(trim((string) $this->request->getPost('kode_cabang')));

        if ($this->cabangModel->find($kodeCabang) !== null) {
            return $this->branchIndexRedirect()
                ->withInput()
                ->with('errors', ['Kode cabang sudah digunakan. Gunakan kode yang berbeda.'])
                ->with('openModal', 'branch-add');
        }

        $idAlamat = 'ALM' . strtoupper(bin2hex(random_bytes(4)));
        $db = db_connect();

        try {
            $db->transException(true);
            $db->transBegin();

            $this->alamatModel->insert([
                'id_alamat' => $idAlamat,
                'jalan' => trim((string) $this->request->getPost('jalan')),
                'kecamatan' => trim((string) $this->request->getPost('kecamatan')),
                'kota' => trim((string) $this->request->getPost('kota')),
                'kode_pos' => trim((string) $this->request->getPost('kode_pos')),
            ]);

            $this->cabangModel->insert([
                'kode_cabang' => $kodeCabang,
                'npwp' => $company['npwp'],
                'id_alamat' => $idAlamat,
                'nama_cabang' => trim((string) $this->request->getPost('nama_cabang')),
                'no_telepon' => trim((string) $this->request->getPost('no_telepon')),
                'status' => 'aktif',
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Penyimpanan cabang gagal.');
            }

            $db->transCommit();
        } catch (Throwable $e) {
            if ($db->transDepth() > 0) {
                $db->transRollback();
            }

            log_message('error', 'Penambahan cabang gagal: ' . $e->getMessage());

            return $this->branchIndexRedirect()
                ->withInput()
                ->with('error', 'Cabang belum berhasil disimpan. Periksa log aplikasi.')
                ->with('openModal', 'branch-add');
        }

        return $this->branchIndexRedirect()->with('success', 'Cabang baru berhasil ditambahkan.');
    }

    /** URL edit lama tetap diarahkan ke modal edit pada daftar cabang. */
    public function edit(string $kodeCabang)
    {
        $branch = $this->cabangModel->getWithAddress($kodeCabang);

        if ($branch === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Cabang tidak ditemukan.');
        }

        return $this->branchIndexRedirect()
            ->with('openModal', 'branch-edit')
            ->with('editBranchCode', $kodeCabang);
    }

    public function update(string $kodeCabang)
    {
        $branch = $this->cabangModel->getWithAddress($kodeCabang);

        if ($branch === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Cabang tidak ditemukan.');
        }

        $rules = [
            'nama_cabang' => 'required|max_length[100]',
            'jalan' => 'required|max_length[200]',
            'kecamatan' => 'permit_empty|max_length[100]',
            'kota' => 'permit_empty|max_length[100]',
            'kode_pos' => 'permit_empty|max_length[10]',
            'no_telepon' => 'permit_empty|max_length[30]',
        ];

        if (!$this->validate($rules)) {
            return $this->branchIndexRedirect()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('openModal', 'branch-edit')
                ->with('editBranchCode', $kodeCabang);
        }

        $db = db_connect();

        try {
            $db->transException(true);
            $db->transBegin();

            $this->alamatModel->update($branch['id_alamat'], [
                'jalan' => trim((string) $this->request->getPost('jalan')),
                'kecamatan' => trim((string) $this->request->getPost('kecamatan')),
                'kota' => trim((string) $this->request->getPost('kota')),
                'kode_pos' => trim((string) $this->request->getPost('kode_pos')),
            ]);

            $this->cabangModel->update($kodeCabang, [
                'nama_cabang' => trim((string) $this->request->getPost('nama_cabang')),
                'no_telepon' => trim((string) $this->request->getPost('no_telepon')),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Pembaruan cabang gagal.');
            }

            $db->transCommit();
        } catch (Throwable $e) {
            if ($db->transDepth() > 0) {
                $db->transRollback();
            }

            log_message('error', 'Pembaruan cabang gagal: ' . $e->getMessage());

            return $this->branchIndexRedirect()
                ->withInput()
                ->with('error', 'Perubahan cabang belum berhasil disimpan. Periksa log aplikasi.')
                ->with('openModal', 'branch-edit')
                ->with('editBranchCode', $kodeCabang);
        }

        return $this->branchIndexRedirect()->with('success', 'Data cabang berhasil diperbarui.');
    }

    public function toggleStatus(string $kodeCabang)
    {
        $branch = $this->cabangModel->find($kodeCabang);

        if ($branch === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Cabang tidak ditemukan.');
        }

        $newStatus = $branch['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $db = db_connect();

        if ($newStatus === 'nonaktif') {
            $activeBranches = $this->cabangModel->where('status', 'aktif')->countAllResults();

            if ($activeBranches <= 1) {
                return $this->branchIndexRedirect()
                    ->with('error', 'Minimal harus ada satu cabang yang berstatus aktif.')
                    ->with('openModal', 'branch-status')
                    ->with('statusBranchCode', $kodeCabang);
            }

            $activeCashiers = $db->table('users')
                ->where('kode_cabang', $kodeCabang)
                ->where('role', 'kasir')
                ->where('status', 'aktif')
                ->countAllResults();

            if ($activeCashiers > 0) {
                return $this->branchIndexRedirect()
                    ->with('error', 'Cabang masih memiliki akun kasir aktif. Nonaktifkan atau pindahkan akun kasir terlebih dahulu.')
                    ->with('openModal', 'branch-status')
                    ->with('statusBranchCode', $kodeCabang);
            }
        }

        try {
            $updated = $this->cabangModel->update($kodeCabang, ['status' => $newStatus]);

            if ($updated === false) {
                throw new \RuntimeException('Perubahan status cabang gagal.');
            }
        } catch (Throwable $e) {
            log_message('error', 'Perubahan status cabang gagal: ' . $e->getMessage());

            return $this->branchIndexRedirect()
                ->with('error', 'Status cabang belum berhasil diubah. Periksa log aplikasi.')
                ->with('openModal', 'branch-status')
                ->with('statusBranchCode', $kodeCabang);
        }

        $message = $newStatus === 'aktif'
            ? 'Cabang berhasil diaktifkan.'
            : 'Cabang berhasil dinonaktifkan.';

        return $this->branchIndexRedirect()->with('success', $message);
    }
}
