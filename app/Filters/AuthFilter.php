<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn') !== true) {
            return redirect()->to(site_url('login'));
        }

        // Pengguna kasir hanya boleh melanjutkan sesi jika cabangnya aktif.
        if (session()->get('role') === 'kasir') {
            $kodeCabang = (string) session()->get('kode_cabang');
            $branch = db_connect()->table('cabang')
                ->select('status')
                ->where('kode_cabang', $kodeCabang)
                ->get()
                ->getRowArray();

            if ($branch === null || $branch['status'] !== 'aktif') {
                session()->remove([
                    'isLoggedIn',
                    'id_user',
                    'kode_user',
                    'nama_lengkap',
                    'username',
                    'role',
                    'kode_cabang',
                ]);

                return redirect()->to(site_url('login'))
                    ->with('error', 'Sesi kasir dihentikan karena cabang tidak aktif. Hubungi administrator.');
            }
        }

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
        return $response;
    }
}
