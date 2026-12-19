<?php
namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class Stok extends BaseController
{
    private function layout(): array
    {
        return ['pageTitle' => 'Manajemen Stok', 'roleLabel' => 'Administrator', 'menus' => [
            'Kelola Perusahaan', 'Data Cabang', 'Manajemen Pengguna', 'Kategori Barang',
            'Data Produk', 'Manajemen Stok', 'Transaksi Penjualan', 'Laporan Penjualan',
        ]];
    }

    public function index()
    {
        $db = db_connect();
        $branch = trim((string) $this->request->getGet('cabang'));
        $branches = $db->table('cabang')->where('status', 'aktif')->orderBy('nama_cabang')->get()->getResultArray();
        if ($branch === '' && $branches) $branch = (string) $branches[0]['kode_cabang'];
        $rows = [];
        if ($branch !== '') {
            $rows = $db->table('stok s')->select('s.*, p.nama_barang, p.satuan, p.barcode, k.nama_kategori, c.nama_cabang')
                ->join('produk p', 'p.kode_barang=s.kode_barang')->join('cabang c', 'c.kode_cabang=s.kode_cabang')
                ->join('kategori k', 'k.id_kategori=p.id_kategori', 'left')->where('s.kode_cabang', $branch)
                ->orderBy('p.nama_barang')->get()->getResultArray();
        }
        $history = $db->table('riwayat_stok r')->select('r.*, p.nama_barang, c.nama_cabang')
            ->join('produk p', 'p.kode_barang=r.kode_barang')->join('cabang c', 'c.kode_cabang=r.kode_cabang')
            ->where('r.kode_cabang', $branch)->orderBy('r.created_at', 'DESC')->limit(100)->get()->getResultArray();
        return view('stok/index', $this->layout() + ['branches'=>$branches, 'selectedBranch'=>$branch, 'stocks'=>$rows, 'history'=>$history,
            'success'=>session()->getFlashdata('success'), 'error'=>session()->getFlashdata('error')]);
    }

    public function masuk() { return $this->mutate('masuk'); }
    public function keluar() { return $this->mutate('keluar'); }
    public function penyesuaian() { return $this->mutate('penyesuaian'); }

    private function mutate(string $type)
    {
        $post = $this->request->getPost();
        $branch = trim((string)($post['kode_cabang'] ?? ''));
        $code = trim((string)($post['kode_barang'] ?? ''));
        $qty = filter_var($post['jumlah'] ?? null, FILTER_VALIDATE_INT);
        $note = trim((string)($post['keterangan'] ?? ''));
        if ($branch === '' || $code === '' || $qty === false || $qty < 0 || ($type !== 'penyesuaian' && $qty < 1))
            return redirect()->to(site_url('admin/stok?cabang='.rawurlencode($branch)))->with('error', 'Data perubahan stok tidak valid.');
        $db = db_connect();
        $db->transBegin();
        try {
            $row = $db->query('SELECT * FROM stok WHERE kode_cabang = ? AND kode_barang = ? FOR UPDATE', [$branch, $code])->getRowArray();
            if (!$row) throw new \RuntimeException('Data stok untuk produk dan cabang tersebut belum tersedia.');
            $before = (int)$row['jumlah_stok'];
            $after = $type === 'masuk' ? $before + $qty : ($type === 'keluar' ? $before - $qty : $qty);
            if ($after < 0) throw new \RuntimeException('Stok tidak mencukupi untuk pengeluaran tersebut.');
            $delta = $type === 'masuk' ? $qty : ($type === 'keluar' ? -$qty : $after - $before);
            $db->table('stok')->where('id_stok', $row['id_stok'])->update(['jumlah_stok'=>$after]);
            $db->table('riwayat_stok')->insert(['kode_cabang'=>$branch,'kode_barang'=>$code,'jenis_perubahan'=>$type,
                'jumlah_perubahan'=>$delta,'stok_sebelum'=>$before,'stok_sesudah'=>$after,'keterangan'=>$note !== '' ? $note : null]);
            if ($db->transStatus() === false) throw new \RuntimeException('Gagal menyimpan perubahan stok.');
            $db->transCommit();
            return redirect()->to(site_url('admin/stok?cabang='.rawurlencode($branch)))->with('success','Stok berhasil diperbarui.');
        } catch (Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('admin/stok?cabang='.rawurlencode($branch)))->with('error',$e->getMessage());
        }
    }
}
