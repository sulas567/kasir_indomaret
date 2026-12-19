<?php
namespace App\Controllers;

class Laporan extends BaseController
{
    public function index()
    {
        $db=db_connect();
        $from=(string)$this->request->getGet('dari'); $to=(string)$this->request->getGet('sampai');
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)) $from=date('Y-m-01');
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)) $to=date('Y-m-d');
        $branch=trim((string)$this->request->getGet('cabang'));
        $base=$db->table('transaksi t')->where('t.status','selesai')->where('DATE(t.tanggal_waktu) >=',$from)->where('DATE(t.tanggal_waktu) <=',$to);
        if($branch!=='') $base->where('t.kode_cabang',$branch);
        $summary=$base->select('COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total_belanja),0) AS omzet',false)->get()->getRowArray();
        $builder=$db->table('transaksi t')->select('t.no_transaksi,t.tanggal_waktu,t.total_belanja,c.nama_cabang,u.nama_lengkap,p.metode')
            ->join('cabang c','c.kode_cabang=t.kode_cabang')->join('users u','u.id_user=t.id_user')->join('pembayaran p','p.no_transaksi=t.no_transaksi','left')
            ->where('t.status','selesai')->where('DATE(t.tanggal_waktu) >=',$from)->where('DATE(t.tanggal_waktu) <=',$to);
        if($branch!=='') $builder->where('t.kode_cabang',$branch);
        $rows=$builder->orderBy('t.tanggal_waktu','DESC')->limit(500)->get()->getResultArray();
        $productQuery=$db->table('detail_transaksi d')->select('p.kode_barang,p.nama_barang,SUM(d.qty) AS qty,SUM(d.subtotal) AS omzet',false)
            ->join('transaksi t','t.no_transaksi=d.no_transaksi')->join('produk p','p.kode_barang=d.kode_barang')
            ->where('t.status','selesai')->where('DATE(t.tanggal_waktu) >=',$from)->where('DATE(t.tanggal_waktu) <=',$to);
        if($branch!=='') $productQuery->where('t.kode_cabang',$branch);
        $topProducts=$productQuery->groupBy('p.kode_barang,p.nama_barang')->orderBy('qty','DESC')->limit(10)->get()->getResultArray();
        $branches=$db->table('cabang')->orderBy('nama_cabang')->get()->getResultArray();
        return view('laporan/index',['pageTitle'=>'Laporan Penjualan','roleLabel'=>'Administrator',
            'menus'=>['Kelola Perusahaan','Data Cabang','Manajemen Pengguna','Kategori Barang','Data Produk','Manajemen Stok','Transaksi Penjualan','Laporan Penjualan'],
            'from'=>$from,'to'=>$to,'selectedBranch'=>$branch,'branches'=>$branches,'summary'=>$summary,'rows'=>$rows,'topProducts'=>$topProducts]);
    }
}
