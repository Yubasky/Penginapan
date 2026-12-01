<?php

namespace App\Controllers\Admin;

use App\Controllers\AppBase;
use App\Models\UserModel;

class Dashboard extends AppBase
{
    public function index()
    {
        $user    = $this->user();
        $isAdmin = ($user['role'] ?? '') === 'admin';

        // Jika belum login sebagai admin
        if (! $isAdmin) {
            // Jika ada form submit POST untuk login admin langsung di /admin
            if (strtolower($this->request->getMethod()) === 'post') {
                if (! $this->tokenOk()) {
                    return redirect()->to(site_url('admin'))->with('error', 'Sesi form kedaluwarsa. Silakan coba lagi.');
                }

                $login    = trim((string) $this->request->getPost('email'));
                $password = (string) $this->request->getPost('password');

                $u = (new UserModel())->findByLogin($login);

                if (! $u || ! password_verify($password, $u['password_hash'])) {
                    return redirect()->to(site_url('admin'))->withInput()->with('error', 'Email/username atau password admin salah.');
                }

                if ($u['role'] !== 'admin') {
                    return redirect()->to(site_url('admin'))->withInput()->with('error', 'Akun ini bukan admin.');
                }

                session()->regenerate();
                session()->set('user', [
                    'id'    => (int) $u['id'],
                    'nama'  => $u['nama'],
                    'email' => $u['email'],
                    'role'  => $u['role'],
                ]);

                return redirect()->to(site_url('admin'))->with('ok', 'Selamat datang di panel Admin, ' . $u['nama'] . '!');
            }

            // Tampilkan halaman login admin khusus langsung di /admin
            return view('admin/login', [
                'title'       => 'Masuk Admin — Singgah Medan',
                'currentUser' => $user,
            ]);
        }

        // Tampilkan Dashboard Admin
        $db = db_connect();
        $n  = static fn (string $t, ?array $w = null) => $w ? $db->table($t)->where($w)->countAllResults() : $db->table($t)->countAllResults();

        return view('admin/dashboard', [
            'title' => 'Dashboard Admin',
            'c'     => [
                'hotel'     => $n('hotels'),
                'geo'       => $db->table('hotels')->where('latitude IS NOT NULL', null, false)->countAllResults(),
                'pengguna'  => $n('users'),
                'ulasan'    => $n('reviews'),
                'kuliner'   => $n('kuliner'),
                'apikey'    => $n('api_keys', ['aktif' => 'true']),
            ],
            'syncTerakhir'  => $db->table('kuliner')->selectMax('synced_at')->get()->getRowArray()['synced_at'] ?? null,
            'ulasanTerbaru' => $db->table('reviews r')
                ->select("r.id, r.rating, r.judul, r.isi, r.created_at, COALESCE(NULLIF(r.penulis_eksternal, ''), u.nama) AS penulis, h.nama AS hotel_nama, h.slug AS hotel_slug", false)
                ->join('users u', 'u.id = r.user_id')
                ->join('hotels h', 'h.id = r.hotel_id')
                ->orderBy('r.created_at', 'DESC')
                ->limit(8)
                ->get()
                ->getResultArray(),
        ]);
    }
}
