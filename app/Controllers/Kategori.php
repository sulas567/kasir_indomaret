<?php
namespace App\Controllers;

use App\Models\KategoriModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class Kategori extends BaseController
{
    private KategoriModel $kategoriModel;

    public function __construct()
    {
        $this->kategoriModel = new KategoriModel();
    }

    private function redirectIndex()
    {
        return redirect()->to(site_url('admin/kategori'));
    }

    private function reopenModal(string $modal, array $errors, ?int $idKategori = null)
    {
        $response = $this->redirectIndex()
            ->withInput()
            ->with('errors', $errors)
            ->with('openModal', $modal);

        if ($idKategori !== null) {
            $response = $response->with('editKategoriId', $idKategori);
        }

        return $response;
    }

    private function categoryNameExists(string $name, ?int $excludeId = null): bool
    {
        $builder = db_connect()->table('kategori')->where('nama_kategori', $name);
        if ($excludeId !== null) {
            $builder->where('id_kategori !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }

    public function index()
    {
        helper(['form', 'url']);

        $db = db_connect();
        $query = trim((string) $this->request->getGet('q'));
        $builder = $db->table('kategori k')
            ->select('k.id_kategori, k.nama_kategori, k.deskripsi, k.created_at, COUNT(p.kode_barang) AS jumlah_produk')
            ->join('produk p', 'p.id_kategori = k.id_kategori', 'left')
            ->groupBy('k.id_kategori, k.nama_kategori, k.deskripsi, k.created_at');

        if ($query !== '') {
            $builder->groupStart()
                ->like('k.nama_kategori', $query)
                ->orLike('k.deskripsi', $query)
                ->groupEnd();
        }

        $categories = $builder->orderBy('k.nama_kategori', 'ASC')->get()->getResultArray();
        $editId = session()->getFlashdata('editKategoriId');
        $editCategory = is_numeric($editId) ? $this->kategoriModel->find((int) $editId) : null;
        $totalCategories = (int) $db->table('kategori')->countAllResults();
        $totalProducts = (int) $db->table('produk')->countAllResults();
        $usedCategories = $db->table('produk')->select('id_kategori')->distinct()->get()->getNumRows();

        return view('kategori/index', [
            'pageTitle' => 'Kategori Barang',
            'roleLabel' => 'Administrator',
            'menus' => [
                'Kelola Perusahaan', 'Data Cabang', 'Manajemen Pengguna',
                'Kategori Barang', 'Data Produk', 'Manajemen Stok',
                'Transaksi Penjualan', 'Laporan Penjualan',
            ],
            'categories' => $categories,
            'query' => $query,
            'totalCategories' => $totalCategories,
            'totalProducts' => $totalProducts,
            'usedCategories' => $usedCategories,
            'editCategory' => $editCategory,
            'success' => session()->getFlashdata('success'),
            'error' => session()->getFlashdata('error'),
            'errors' => session()->getFlashdata('errors') ?? [],
            'openModal' => session()->getFlashdata('openModal'),
        ]);
    }

    public function store()
    {
        $rules = [
            'nama_kategori' => 'required|min_length[2]|max_length[100]',
            'deskripsi' => 'permit_empty|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return $this->reopenModal('categoryAddModal', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('nama_kategori'));
        if ($this->categoryNameExists($name)) {
            return $this->reopenModal('categoryAddModal', ['Nama kategori sudah digunakan. Gunakan nama yang berbeda.']);
        }

        try {
            $this->kategoriModel->insert([
                'nama_kategori' => $name,
                'deskripsi' => trim((string) $this->request->getPost('deskripsi')) ?: null,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Penambahan kategori gagal: ' . $e->getMessage());
            return $this->reopenModal('categoryAddModal', ['Kategori belum berhasil disimpan. Periksa log aplikasi.']);
        }

        return $this->redirectIndex()->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function update(int $idKategori)
    {
        $category = $this->kategoriModel->find($idKategori);
        if (!is_array($category)) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $rules = [
            'nama_kategori' => 'required|min_length[2]|max_length[100]',
            'deskripsi' => 'permit_empty|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return $this->reopenModal('categoryEditModal', $this->validator->getErrors(), $idKategori);
        }

        $name = trim((string) $this->request->getPost('nama_kategori'));
        if ($this->categoryNameExists($name, $idKategori)) {
            return $this->reopenModal('categoryEditModal', ['Nama kategori sudah digunakan oleh kategori lain.'], $idKategori);
        }

        try {
            $this->kategoriModel->update($idKategori, [
                'nama_kategori' => $name,
                'deskripsi' => trim((string) $this->request->getPost('deskripsi')) ?: null,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Perubahan kategori gagal: ' . $e->getMessage());
            return $this->reopenModal('categoryEditModal', ['Perubahan kategori belum berhasil disimpan. Periksa log aplikasi.'], $idKategori);
        }

        return $this->redirectIndex()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function delete(int $idKategori)
    {
        $category = $this->kategoriModel->find($idKategori);
        if (!is_array($category)) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $productCount = (int) db_connect()->table('produk')->where('id_kategori', $idKategori)->countAllResults();
        if ($productCount > 0) {
            return $this->redirectIndex()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $productCount . ' produk. Ubah kategori produk terlebih dahulu.');
        }

        try {
            $this->kategoriModel->delete($idKategori);
        } catch (Throwable $e) {
            log_message('error', 'Penghapusan kategori gagal: ' . $e->getMessage());
            return $this->redirectIndex()->with('error', 'Kategori belum berhasil dihapus. Periksa log aplikasi.');
        }

        return $this->redirectIndex()->with('success', 'Kategori berhasil dihapus.');
    }
}
