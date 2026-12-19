<?php
namespace App\Controllers;

use App\Models\ProdukModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class Produk extends BaseController
{
    private ProdukModel $produkModel;

    public function __construct()
    {
        $this->produkModel = new ProdukModel();
    }

    private function redirectIndex()
    {
        return redirect()->to(site_url('admin/produk'));
    }

    private function layout(): array
    {
        return [
            'pageTitle' => 'Data Produk',
            'roleLabel' => 'Administrator',
            'menus' => [
                'Kelola Perusahaan', 'Data Cabang', 'Manajemen Pengguna',
                'Kategori Barang', 'Data Produk', 'Manajemen Stok',
                'Transaksi Penjualan', 'Laporan Penjualan',
            ],
        ];
    }

    private function reopenModal(string $modal, array $errors, ?string $code = null)
    {
        $response = $this->redirectIndex()->withInput()
            ->with('errors', $errors)->with('openModal', $modal);
        if ($code !== null) $response = $response->with('editProductCode', $code);
        return $response;
    }

    private function normalizeRupiah($value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    private function generateProductCode(): string
    {
        $db = db_connect();
        // Continue the sequence from both BRG-00001 and legacy BRG00001 codes.
        $rows = $db->table('produk')->select('kode_barang')
            ->groupStart()->like('kode_barang', 'BRG-', 'after')
            ->orLike('kode_barang', 'BRG', 'after')->groupEnd()
            ->get()->getResultArray();
        $max = 0;
        foreach ($rows as $row) {
            $code = strtoupper((string) ($row['kode_barang'] ?? ''));
            if (preg_match('/^BRG-?(\d+)$/', $code, $match)) {
                $max = max($max, (int) $match[1]);
            }
        }
        do {
            $max++;
            $candidate = 'BRG-' . str_pad((string) $max, 5, '0', STR_PAD_LEFT);
        } while ($this->uniqueValue('kode_barang', $candidate));

        return $candidate;
    }

    private function categoryExists(int $id): bool
    {
        return db_connect()->table('kategori')->where('id_kategori', $id)->countAllResults() > 0;
    }

    private function uniqueValue(string $field, string $value, ?string $excludeCode = null): bool
    {
        if ($value === '') return false;
        $builder = db_connect()->table('produk')->where($field, $value);
        if ($excludeCode !== null) $builder->where('kode_barang !=', $excludeCode);
        return $builder->countAllResults() > 0;
    }

    public function index()
    {
        helper(['form', 'url']);
        $db = db_connect();
        $query = trim((string) $this->request->getGet('q'));
        $categoryFilter = (string) $this->request->getGet('kategori');
        $statusFilter = (string) $this->request->getGet('status');

        $builder = $db->table('produk p')
            ->select('p.kode_barang, p.id_kategori, p.barcode, p.nama_barang, p.harga_modal, p.harga_jual, p.satuan, p.status, p.created_at, k.nama_kategori')
            ->join('kategori k', 'k.id_kategori = p.id_kategori', 'left');
        if ($query !== '') {
            $builder->groupStart()->like('p.kode_barang', $query)
                ->orLike('p.barcode', $query)->orLike('p.nama_barang', $query)->groupEnd();
        }
        if ($categoryFilter === 'belum') {
            $builder->where('p.id_kategori', null);
        } elseif ($categoryFilter !== '' && ctype_digit($categoryFilter)) {
            $builder->where('p.id_kategori', (int) $categoryFilter);
        } else {
            $categoryFilter = '';
        }
        if (in_array($statusFilter, ['aktif', 'nonaktif'], true)) $builder->where('p.status', $statusFilter);
        else $statusFilter = '';

        $products = $builder->orderBy('p.nama_barang', 'ASC')->get()->getResultArray();
        $categories = $db->table('kategori')->orderBy('nama_kategori', 'ASC')->get()->getResultArray();
        $branches = $db->table('cabang')->where('status', 'aktif')->orderBy('nama_cabang', 'ASC')->get()->getResultArray();
        $editCode = session()->getFlashdata('editProductCode');
        $editProduct = is_string($editCode) ? $this->produkModel->find($editCode) : null;

        $nextProductCode = $this->generateProductCode();

        $summary = [
            'total' => (int) $db->table('produk')->countAllResults(),
            'active' => (int) $db->table('produk')->where('status', 'aktif')->countAllResults(),
            'inactive' => (int) $db->table('produk')->where('status', 'nonaktif')->countAllResults(),
            'uncategorized' => (int) $db->table('produk')->where('id_kategori', null)->countAllResults(),
        ];
        return view('produk/index', $this->layout() + [
            'products' => $products, 'categories' => $categories, 'branches' => $branches,
            'query' => $query, 'categoryFilter' => $categoryFilter, 'statusFilter' => $statusFilter,
            'summary' => $summary, 'editProduct' => $editProduct, 'nextProductCode' => $nextProductCode,
            'success' => session()->getFlashdata('success'), 'error' => session()->getFlashdata('error'),
            'errors' => session()->getFlashdata('errors') ?? [], 'openModal' => session()->getFlashdata('openModal'),
            'selectedCodes' => session()->getFlashdata('selectedCodes') ?? [],
        ]);
    }

    public function store()
    {
        $post = $this->request->getPost();
        $post['harga_jual'] = $this->normalizeRupiah($post['harga_jual'] ?? '');
        $rules = [
            'nama_barang' => 'required|min_length[2]|max_length[150]',
            'id_kategori' => 'permit_empty|is_natural_no_zero',
            'barcode' => 'permit_empty|max_length[60]',
            'harga_modal' => 'permit_empty|decimal',
            'harga_jual' => 'required|decimal|greater_than_equal_to[0]',
            'satuan' => 'required|min_length[1]|max_length[30]',
            'kode_cabang' => 'required|max_length[20]',
            'stok_awal' => 'required|is_natural',
            'stok_minimum' => 'required|is_natural',
        ];
        if (!$this->validateData($post, $rules)) return $this->reopenModal('productAddModal', $this->validator->getErrors());

        $code = $this->generateProductCode();
        $barcode = trim((string) ($post['barcode'] ?? ''));
        if ($this->uniqueValue('kode_barang', $code)) return $this->reopenModal('productAddModal', ['Kode barang otomatis sedang digunakan. Silakan coba simpan kembali.']);
        if ($barcode !== '' && $this->uniqueValue('barcode', $barcode)) return $this->reopenModal('productAddModal', ['Barcode sudah digunakan oleh produk lain.']);
        $rawCategoryId = trim((string) ($post['id_kategori'] ?? ''));
        $categoryId = $rawCategoryId === '' ? null : (int) $rawCategoryId;
        if ($categoryId !== null && !$this->categoryExists($categoryId)) return $this->reopenModal('productAddModal', ['Kategori yang dipilih tidak tersedia.']);

        $branchCode = trim((string) ($post['kode_cabang'] ?? ''));
        $branch = db_connect()->table('cabang')->where('kode_cabang', $branchCode)->where('status', 'aktif')->get()->getRowArray();
        if (!$branch) return $this->reopenModal('productAddModal', ['Pilih cabang aktif yang tersedia.']);
        $initialStock = (int) $post['stok_awal'];
        $minimumStock = (int) $post['stok_minimum'];
        if ($initialStock < 0 || $minimumStock < 0) return $this->reopenModal('productAddModal', ['Jumlah stok tidak boleh negatif.']);

        $db = db_connect();
        try {
            $db->transBegin();
            $this->produkModel->insert([
                'kode_barang' => $code, 'id_kategori' => $categoryId,
                'barcode' => $barcode !== '' ? $barcode : null,
                'nama_barang' => trim((string) $post['nama_barang']),
                'harga_modal' => ($post['harga_modal'] ?? '') !== '' ? $post['harga_modal'] : null,
                'harga_jual' => $post['harga_jual'],
                'satuan' => trim((string) $post['satuan']),
                'status' => 'aktif',
            ]);
            $db->table('stok')->insert([
                'kode_cabang' => $branchCode, 'kode_barang' => $code,
                'jumlah_stok' => $initialStock, 'stok_minimum' => $minimumStock,
            ]);
            $db->table('riwayat_stok')->insert([
                'kode_cabang' => $branchCode, 'kode_barang' => $code,
                'jenis_perubahan' => 'stok_awal', 'jumlah_perubahan' => $initialStock,
                'stok_sebelum' => 0, 'stok_sesudah' => $initialStock,
                'keterangan' => 'Stok awal saat produk ditambahkan',
            ]);
            if ($db->transStatus() === false) throw new \RuntimeException('Transaksi database gagal.');
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Penambahan produk gagal: ' . $e->getMessage());
            return $this->reopenModal('productAddModal', ['Produk belum berhasil disimpan. Periksa log aplikasi.']);
        }
        return $this->redirectIndex()->with('success', 'Produk ' . $code . ' berhasil ditambahkan dengan stok awal ' . number_format($initialStock, 0, ',', '.') . ' ' . trim((string) $post['satuan']) . '.');
    }

    public function update(string $code)
    {
        $product = $this->produkModel->find($code);
        if (!is_array($product)) throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');

        $post = $this->request->getPost();
        $post['harga_jual'] = $this->normalizeRupiah($post['harga_jual'] ?? '');
        $rules = [
            'nama_barang' => 'required|min_length[2]|max_length[150]',
            'id_kategori' => 'permit_empty|is_natural_no_zero',
            'barcode' => 'permit_empty|max_length[60]',
            'harga_modal' => 'permit_empty|decimal',
            'harga_jual' => 'required|decimal|greater_than_equal_to[0]',
            'satuan' => 'required|min_length[1]|max_length[30]',
        ];
        if (!$this->validateData($post, $rules)) return $this->reopenModal('productEditModal', $this->validator->getErrors(), $code);

        $barcode = trim((string) ($post['barcode'] ?? ''));
        if ($barcode !== '' && $this->uniqueValue('barcode', $barcode, $code)) return $this->reopenModal('productEditModal', ['Barcode sudah digunakan oleh produk lain.'], $code);
        $rawCategoryId = trim((string) ($post['id_kategori'] ?? ''));
        $categoryId = $rawCategoryId === '' ? null : (int) $rawCategoryId;
        if ($categoryId !== null && !$this->categoryExists($categoryId)) return $this->reopenModal('productEditModal', ['Kategori yang dipilih tidak tersedia.'], $code);

        try {
            $this->produkModel->update($code, [
                'id_kategori' => $categoryId, 'barcode' => $barcode !== '' ? $barcode : null,
                'nama_barang' => trim((string) $post['nama_barang']),
                'harga_modal' => ($post['harga_modal'] ?? '') !== '' ? $post['harga_modal'] : null,
                'harga_jual' => $post['harga_jual'],
                'satuan' => trim((string) $post['satuan']),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Perubahan produk gagal: ' . $e->getMessage());
            return $this->reopenModal('productEditModal', ['Perubahan produk belum berhasil disimpan. Periksa log aplikasi.'], $code);
        }
        return $this->redirectIndex()->with('success', 'Data produk berhasil diperbarui.');
    }

    public function assignCategory()
    {
        $codes = $this->request->getPost('kode_barang');
        $rawCategoryId = trim((string) $this->request->getPost('id_kategori'));
        $categoryId = $rawCategoryId === '' ? null : (int) $rawCategoryId;

        if (!is_array($codes) || count($codes) === 0) {
            return $this->redirectIndex()->with('error', 'Pilih minimal satu produk terlebih dahulu.');
        }
        if (count($codes) > 500) {
            return $this->redirectIndex()->with('error', 'Maksimal 500 produk dapat diubah sekaligus.');
        }
        if ($categoryId !== null && !$this->categoryExists($categoryId)) {
            return $this->redirectIndex()->with('error', 'Kategori tujuan tidak tersedia.');
        }

        $codes = array_values(array_unique(array_filter(array_map('strval', $codes), static function ($code) {
            return $code !== '' && strlen($code) <= 30;
        })));
        if ($codes === []) {
            return $this->redirectIndex()->with('error', 'Daftar produk yang dipilih tidak valid.');
        }

        try {
            $db = db_connect();
            $db->table('produk')->whereIn('kode_barang', $codes)->update(['id_kategori' => $categoryId]);
            $affected = $db->affectedRows();
        } catch (Throwable $e) {
            log_message('error', 'Pengaturan kategori massal gagal: ' . $e->getMessage());
            return $this->redirectIndex()->with('error', 'Kategori produk belum berhasil diperbarui. Periksa log aplikasi.');
        }

        return $this->redirectIndex()->with('success', count($codes) . ' produk diproses untuk pengaturan kategori.');
    }

    public function toggleStatus(string $code)
    {
        $product = $this->produkModel->find($code);
        if (!is_array($product)) throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        $next = $product['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        try {
            $this->produkModel->update($code, ['status' => $next]);
        } catch (Throwable $e) {
            log_message('error', 'Perubahan status produk gagal: ' . $e->getMessage());
            return $this->redirectIndex()->with('error', 'Status produk belum berhasil diubah. Periksa log aplikasi.');
        }
        return $this->redirectIndex()->with('success', 'Produk ' . ($next === 'aktif' ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }
}
