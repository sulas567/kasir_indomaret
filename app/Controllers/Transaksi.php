<?php
namespace App\Controllers;

use Throwable;

class Transaksi extends BaseController
{
    private function isAdmin(): bool { return session()->get('role') === 'admin'; }
    private function basePath(): string { return $this->isAdmin() ? 'admin' : 'kasir'; }
    private function layout(string $title = 'Transaksi Penjualan'): array
    {
        return ['pageTitle'=>$title, 'roleLabel'=>$this->isAdmin()?'Administrator':'Kasir',
            'menus'=>$this->isAdmin()
                ? ['Kelola Perusahaan','Data Cabang','Manajemen Pengguna','Kategori Barang','Data Produk','Manajemen Stok','Transaksi Penjualan','Laporan Penjualan']
                : ['Transaksi Penjualan','Riwayat Transaksi']];
    }
    private function branchCode(): string
    {
        return $this->isAdmin() ? trim((string)$this->request->getGet('cabang')) : (string)session()->get('kode_cabang');
    }

    public function index()
    {
        $db = db_connect();
        $branches = $db->table('cabang')->where('status','aktif')->orderBy('nama_cabang')->get()->getResultArray();
        $branch = $this->branchCode();
        if ($this->isAdmin() && $branch === '' && $branches) $branch = (string)$branches[0]['kode_cabang'];
        if (!$this->isAdmin()) $branch = (string)session()->get('kode_cabang');
        $products = [];
        if ($branch !== '') {
            $products = $db->table('produk p')->select('p.kode_barang,p.barcode,p.nama_barang,p.harga_jual,p.satuan,s.jumlah_stok')
                ->join('stok s','s.kode_barang=p.kode_barang','inner')->where('s.kode_cabang',$branch)
                ->where('p.status','aktif')->where('s.jumlah_stok >',0)->orderBy('p.nama_barang')->get()->getResultArray();
        }
        $recent = $db->table('transaksi t')->select('t.no_transaksi,t.tanggal_waktu,t.total_belanja,t.status,u.nama_lengkap')
            ->join('users u','u.id_user=t.id_user')->where('t.kode_cabang',$branch)->orderBy('t.tanggal_waktu','DESC')->limit(8)->get()->getResultArray();
        return view('transaksi/index', $this->layout() + ['branches'=>$branches,'selectedBranch'=>$branch,'products'=>$products,
            'recent'=>$recent,'success'=>session()->getFlashdata('success'),'error'=>session()->getFlashdata('error'),
            'errors'=>session()->getFlashdata('errors')??[]]);
    }

    public function store()
    {
        $db = db_connect();
        $branch = trim((string)$this->request->getPost('kode_cabang'));
        if (!$this->isAdmin()) $branch = (string)session()->get('kode_cabang');
        $method = strtoupper(trim((string)$this->request->getPost('metode')));
        $items = $this->request->getPost('items');
        $paidRaw = preg_replace('/\D+/', '', (string)$this->request->getPost('nominal_dibayar'));
        $paidInput = $paidRaw === '' ? 0 : (int)$paidRaw;
        if ($branch === '' || !in_array($method,['TUNAI','QRIS','DEBIT','TRANSFER'],true) || !is_array($items) || !$items) {
            return redirect()->to(site_url($this->basePath().'/transaksi'))->withInput()->with('error','Lengkapi cabang, barang, dan metode pembayaran.');
        }
        $idUser = (int)session()->get('id_user');
        $db->transException(true);
        $db->transBegin();
        try {
            $branchRow = $db->table('cabang')->where('kode_cabang',$branch)->where('status','aktif')->get()->getRowArray();
            if (!$branchRow) throw new \RuntimeException('Cabang tidak ditemukan atau tidak aktif.');
            $clean = [];
            $total = 0;
            foreach ($items as $item) {
                if (!is_array($item)) continue;
                $code = trim((string)($item['kode_barang']??''));
                $qty = filter_var($item['qty']??null,FILTER_VALIDATE_INT);
                $voucherRaw = preg_replace('/\D+/', '', (string)($item['voucher']??'0'));
                $voucher = $voucherRaw === '' ? 0 : (int)$voucherRaw;
                if ($code === '' || $qty === false || $qty < 1) continue;
                $stock = $db->query('SELECT s.id_stok,s.jumlah_stok,p.nama_barang,p.harga_jual,p.satuan,p.status FROM stok s JOIN produk p ON p.kode_barang=s.kode_barang WHERE s.kode_cabang=? AND s.kode_barang=? FOR UPDATE',[$branch,$code])->getRowArray();
                if (!$stock || $stock['status'] !== 'aktif') throw new \RuntimeException('Produk '.$code.' tidak tersedia pada cabang ini.');
                if ((int)$stock['jumlah_stok'] < $qty) throw new \RuntimeException('Stok '.$stock['nama_barang'].' tidak mencukupi. Tersedia '.number_format((int)$stock['jumlah_stok'],0,',','.').' '. $stock['satuan'].'.');
                $price = (int)round((float)$stock['harga_jual']);
                $gross = $price * $qty;
                if ($voucher < 0 || $voucher > $gross) throw new \RuntimeException('Diskon untuk '.$stock['nama_barang'].' tidak valid.');
                $sub = $gross - $voucher;
                $total += $sub;
                $clean[] = ['kode_barang'=>$code,'qty'=>$qty,'harga_satuan'=>$price,'voucher'=>$voucher,'subtotal'=>$sub,
                    'stock_id'=>(int)$stock['id_stok'],'before'=>(int)$stock['jumlah_stok'],'nama'=>$stock['nama_barang']];
            }
            if (!$clean || $total <= 0) throw new \RuntimeException('Keranjang belanja masih kosong atau total tidak valid.');
            $paid = $method === 'TUNAI' ? $paidInput : $total;
            if ($paid < $total) throw new \RuntimeException('Nominal pembayaran kurang dari total belanja.');
            $trxNo = 'TRX-'.$branch.'-'.date('YmdHis').'-'.strtoupper(bin2hex(random_bytes(2)));
            $db->table('transaksi')->insert(['no_transaksi'=>$trxNo,'kode_cabang'=>$branch,'id_user'=>$idUser,
                'tanggal_waktu'=>date('Y-m-d H:i:s'),'total_belanja'=>$total,'dpp'=>null,'ppn'=>null,'status'=>'selesai']);
            foreach ($clean as $line) {
                $db->table('detail_transaksi')->insert(['no_transaksi'=>$trxNo,'kode_barang'=>$line['kode_barang'],'qty'=>$line['qty'],
                    'harga_satuan'=>$line['harga_satuan'],'voucher'=>$line['voucher'],'subtotal'=>$line['subtotal']]);
                $after = $line['before'] - $line['qty'];
                $db->table('stok')->where('id_stok',$line['stock_id'])->update(['jumlah_stok'=>$after]);
                $db->table('riwayat_stok')->insert(['kode_cabang'=>$branch,'kode_barang'=>$line['kode_barang'],'jenis_perubahan'=>'keluar',
                    'jumlah_perubahan'=>-$line['qty'],'stok_sebelum'=>$line['before'],'stok_sesudah'=>$after,'keterangan'=>'Penjualan '.$trxNo]);
            }
            $db->table('pembayaran')->insert(['no_transaksi'=>$trxNo,'metode'=>$method,'nominal_dibayar'=>$paid,
                'kembalian'=>$method==='TUNAI'?$paid-$total:0,'status'=>'berhasil']);
            if ($db->transStatus() === false) throw new \RuntimeException('Transaksi gagal disimpan.');
            $db->transCommit();
            return redirect()->to(site_url($this->basePath().'/transaksi/struk/'.rawurlencode($trxNo)))->with('success','Transaksi berhasil disimpan.');
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error','Transaksi gagal: '.$e->getMessage());
            return redirect()->to(site_url($this->basePath().'/transaksi'))->withInput()->with('error',$e->getMessage());
        }
    }

    public function riwayat()
    {
        $db=db_connect(); $branch=$this->isAdmin()?trim((string)$this->request->getGet('cabang')):(string)session()->get('kode_cabang');
        $from=(string)$this->request->getGet('dari'); $to=(string)$this->request->getGet('sampai');
        $builder=$db->table('transaksi t')->select('t.*,c.nama_cabang,u.nama_lengkap,p.metode,p.status AS status_bayar')
            ->join('cabang c','c.kode_cabang=t.kode_cabang')->join('users u','u.id_user=t.id_user')->join('pembayaran p','p.no_transaksi=t.no_transaksi','left');
        if(!$this->isAdmin()) $builder->where('t.kode_cabang',$branch); elseif($branch!=='') $builder->where('t.kode_cabang',$branch);
        if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)) $builder->where('DATE(t.tanggal_waktu) >=',$from);
        if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)) $builder->where('DATE(t.tanggal_waktu) <=',$to);
        $rows=$builder->orderBy('t.tanggal_waktu','DESC')->limit(300)->get()->getResultArray();
        $branches=$this->isAdmin()?$db->table('cabang')->orderBy('nama_cabang')->get()->getResultArray():[];
        return view('transaksi/riwayat',$this->layout('Riwayat Transaksi')+['rows'=>$rows,'branches'=>$branches,'selectedBranch'=>$branch,'from'=>$from,'to'=>$to]);
    }

    public function struk(string $number)
    {
        $db=db_connect(); $trx=$db->table('transaksi t')->select('t.*,c.nama_cabang,c.no_telepon,c.npwp,a.jalan,a.kecamatan,a.kota,p.nama_perusahaan,p.alamat_pusat,u.nama_lengkap')
            ->join('cabang c','c.kode_cabang=t.kode_cabang')->join('alamat_toko a','a.id_alamat=c.id_alamat')->join('perusahaan p','p.npwp=c.npwp')->join('users u','u.id_user=t.id_user')
            ->where('t.no_transaksi',$number)->get()->getRowArray();
        if(!$trx || (!$this->isAdmin() && $trx['kode_cabang']!==session()->get('kode_cabang'))) return redirect()->to(site_url($this->basePath().'/transaksi/riwayat'))->with('error','Struk tidak ditemukan.');
        $details=$db->table('detail_transaksi d')->select('d.*,p.nama_barang,p.satuan')->join('produk p','p.kode_barang=d.kode_barang')->where('d.no_transaksi',$number)->get()->getResultArray();
        $payment=$db->table('pembayaran')->where('no_transaksi',$number)->get()->getRowArray();
        return view('transaksi/struk',['trx'=>$trx,'details'=>$details,'payment'=>$payment]);
    }
}
