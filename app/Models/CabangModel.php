<?php
namespace App\Models;

use CodeIgniter\Model;

class CabangModel extends Model
{
    protected $table = 'cabang';
    protected $primaryKey = 'kode_cabang';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $protectFields = true;

    protected $allowedFields = [
        'kode_cabang',
        'npwp',
        'id_alamat',
        'nama_cabang',
        'no_telepon',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function getWithAddress(?string $kodeCabang = null): array|null
    {
        $builder = $this->db->table('cabang c')
            ->select('c.kode_cabang, c.npwp, c.id_alamat, c.nama_cabang, c.no_telepon, c.status, c.created_at, c.updated_at, a.jalan, a.kecamatan, a.kota, a.kode_pos')
            ->join('alamat_toko a', 'a.id_alamat = c.id_alamat', 'left');

        if ($kodeCabang !== null) {
            $row = $builder->where('c.kode_cabang', $kodeCabang)->get()->getRowArray();
            return $row ?: null;
        }

        return $builder->orderBy('c.nama_cabang', 'ASC')->get()->getResultArray();
    }
}
