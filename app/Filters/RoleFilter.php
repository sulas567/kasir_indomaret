<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn') !== true) {
            return redirect()->to(site_url('login'));
        }

        $requiredRole = $arguments[0] ?? '';
        $currentRole = session()->get('role');

        if ($currentRole !== $requiredRole) {
            if ($currentRole === 'admin') {
                return redirect()->to(site_url('admin/dashboard'));
            }

            if ($currentRole === 'kasir') {
                return redirect()->to(site_url('kasir/dashboard'));
            }

            session()->destroy();

            return redirect()->to(site_url('login'));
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
