<?php
namespace App\Models;

use CodeIgniter\Model;

class ProdukModel extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'kode_barang';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $protectFields = true;
    protected $allowedFields = [
        'kode_barang', 'id_kategori', 'barcode', 'nama_barang',
        'harga_modal', 'harga_jual', 'satuan', 'status',
    ];
    protected $useTimestamps = false;
}
