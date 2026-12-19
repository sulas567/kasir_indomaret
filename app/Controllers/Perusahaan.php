<?php
namespace App\Controllers;

use App\Models\PerusahaanModel;
use Throwable;

class Perusahaan extends BaseController
{
    private PerusahaanModel $perusahaanModel;

    public function __construct()
    {
        $this->perusahaanModel = new PerusahaanModel();
    }

    private function adminLayout(): array
    {
        return [
            'roleLabel' => 'Administrator',
            'menus' => [
                'Kelola Perusahaan',
                'Data Cabang',
                'Manajemen Pengguna',
                'Kategori Barang',
                'Data Produk',
                'Manajemen Stok',
                'Transaksi Penjualan',
                'Laporan Penjualan',
            ],
        ];
    }

    private function currentCompany(): ?array
    {
        $company = $this->perusahaanModel->first();
        return is_array($company) ? $company : null;
    }

    public function index()
    {
        helper(['form', 'url']);

        $company = $this->currentCompany();

        if ($company === null) {
            return redirect()->to(site_url('setup'));
        }

        $db = db_connect();
        $branchCount = $db->table('cabang')->countAllResults();
        $activeBranchCount = $db->table('cabang')->where('status', 'aktif')->countAllResults();

        return view('perusahaan/index', array_merge($this->adminLayout(), [
            'pageTitle' => 'Kelola Perusahaan',
            'company' => $company,
            'branchCount' => $branchCount,
            'activeBranchCount' => $activeBranchCount,
            'success' => session()->getFlashdata('success'),
            'error' => session()->getFlashdata('error'),
            'errors' => session()->getFlashdata('errors') ?? [],
            'openModal' => session()->getFlashdata('openModal'),
        ]));
    }

    /**
     * URL lama tetap didukung, tetapi formulir sekarang dibuka sebagai modal
     * pada halaman daftar perusahaan.
     */
    public function edit()
    {
        if ($this->currentCompany() === null) {
            return redirect()->to(site_url('setup'));
        }

        return redirect()->to(site_url('admin/perusahaan'))
            ->with('openModal', 'company-edit');
    }

    public function update()
    {
        $current = $this->currentCompany();

        if ($current === null) {
            return redirect()->to(site_url('setup'));
        }

        $rules = [
            'nama_perusahaan' => 'required|max_length[150]',
            'gedung' => 'permit_empty|max_length[150]',
            'alamat_pusat' => 'permit_empty|max_length[255]',
            'layanan_sms_wa' => 'permit_empty|max_length[30]',
            'layanan_telp' => 'permit_empty|max_length[30]',
            'email_konsumen' => 'permit_empty|valid_email|max_length[120]',
            'website' => 'permit_empty|max_length[150]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to(site_url('admin/perusahaan'))
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('openModal', 'company-edit');
        }

        $data = [
            'nama_perusahaan' => trim((string) $this->request->getPost('nama_perusahaan')),
            'gedung' => trim((string) $this->request->getPost('gedung')),
            'alamat_pusat' => trim((string) $this->request->getPost('alamat_pusat')),
            'layanan_sms_wa' => trim((string) $this->request->getPost('layanan_sms_wa')),
            'layanan_telp' => trim((string) $this->request->getPost('layanan_telp')),
            'email_konsumen' => trim((string) $this->request->getPost('email_konsumen')),
            'website' => trim((string) $this->request->getPost('website')),
        ];

        $db = db_connect();

        try {
            $db->transException(true);
            $db->transBegin();

            $updated = $this->perusahaanModel->update($current['npwp'], $data);

            if ($updated === false || $db->transStatus() === false) {
                throw new \RuntimeException('Pembaruan data perusahaan gagal.');
            }

            $db->transCommit();
        } catch (Throwable $e) {
            if ($db->transDepth() > 0) {
                $db->transRollback();
            }

            log_message('error', 'Pembaruan perusahaan gagal: ' . $e->getMessage());

            return redirect()->to(site_url('admin/perusahaan'))
                ->withInput()
                ->with('error', 'Data perusahaan belum berhasil diperbarui. Periksa log aplikasi.')
                ->with('openModal', 'company-edit');
        }

        return redirect()->to(site_url('admin/perusahaan'))
            ->with('success', 'Identitas perusahaan berhasil diperbarui. NPWP tetap dipertahankan agar relasi cabang tidak rusak.');
    }
}
