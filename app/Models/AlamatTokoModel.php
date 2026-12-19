<?php
namespace App\Models;

use CodeIgniter\Model;

class AlamatTokoModel extends Model
{
    protected $table = 'alamat_toko';
    protected $primaryKey = 'id_alamat';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $protectFields = true;

    protected $allowedFields = [
        'id_alamat',
        'jalan',
        'kecamatan',
        'kota',
        'kode_pos',
    ];
}
