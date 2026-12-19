<?php
namespace App\Models;

use CodeIgniter\Model;

class UsersModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id_user';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $protectFields = true;

    protected $allowedFields = [
        'kode_user',
        'nama_lengkap',
        'username',
        'password_hash',
        'role',
        'kode_cabang',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function hasAdmin(): bool
    {
        return $this->where('role', 'admin')
            ->countAllResults() > 0;
    }

    public function findActiveByUsername(string $username): ?array
    {
        $user = $this->where('username', $username)
            ->where('status', 'aktif')
            ->first();

        return is_array($user) ? $user : null;
    }
}
