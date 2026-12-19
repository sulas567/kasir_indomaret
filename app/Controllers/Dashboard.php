<?php
namespace App\Controllers;

class Dashboard extends BaseController
{
    private function stats(?string $branch=null): array
    {
        $db=db_connect(); $today=date('Y-m-d');
        $sales=$db->table('transaksi')->select('COUNT(*) AS trx,COALESCE(SUM(total_belanja),0) AS omzet',false)->where('status','selesai')->where('DATE(tanggal_waktu)',$today);
        $stock=$db->table('stok');
        if($branch!==null && $branch!==''){ $sales->where('kode_cabang',$branch); $stock->where('kode_cabang',$branch); }
        $s=$sales->get()->getRowArray();
        $products=(int)$db->table('produk')->where('status','aktif')->countAllResults();
        $stockRows=$stock->get()->getResultArray(); $low=0; foreach($stockRows as $r){if((int)$r['jumlah_stok']<=(int)$r['stok_minimum'])$low++;}
        return ['omzet'=>(float)($s['omzet']??0),'trx'=>(int)($s['trx']??0),'products'=>$products,'low'=>$low];
    }
    public function admin()
    {
        return view('dashboard/index',['pageTitle'=>'Dashboard Administrator','roleLabel'=>'Administrator','description'=>'Pusat pemantauan dan pengelolaan seluruh cabang.',
            'menus'=>['Kelola Perusahaan','Data Cabang','Manajemen Pengguna','Kategori Barang','Data Produk','Manajemen Stok','Transaksi Penjualan','Laporan Penjualan'],
            'stats'=>$this->stats(),'success'=>session()->getFlashdata('success')]);
    }
    public function kasir()
    {
        return view('dashboard/index',['pageTitle'=>'Dashboard Kasir','roleLabel'=>'Kasir','description'=>'Ringkasan aktivitas penjualan cabang.',
            'menus'=>['Transaksi Penjualan','Riwayat Transaksi'],'stats'=>$this->stats((string)session()->get('kode_cabang')),
            'success'=>session()->getFlashdata('success')]);
    }
}
