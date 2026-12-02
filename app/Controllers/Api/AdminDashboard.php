<?php

namespace App\Controllers\Api;

use App\Libraries\KulinerClient;
use App\Libraries\KulinerSync;
use App\Models\InquiryModel;
use App\Models\KulinerModel;
use CodeIgniter\HTTP\ResponseInterface;

class AdminDashboard extends ApiBase
{
    /** GET /api/v1/admin/dashboard — Statistik asli + daftar pesan, ulasan, pengguna, kuliner. */
    public function index(): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin'])) {
            return $r;
        }

        $db = db_connect();
        $n  = static fn (string $t, ?array $w = null) => $w ? $db->table($t)->where($w)->countAllResults() : $db->table($t)->countAllResults();

        $totalHotel    = $n('hotels');
        $totalGeo      = $db->table('hotels')->where('latitude IS NOT NULL', null, false)->countAllResults();
        $totalPesan    = $n('inquiries');
        $pesanBaru     = $n('inquiries', ['status' => 'baru']);
        $totalUlasan   = $n('reviews');
        $totalPengguna = $n('users');
        $totalKuliner  = $n('kuliner');
        $syncTerakhir  = $db->table('kuliner')->selectMax('synced_at')->get()->getRowArray()['synced_at'] ?? null;

        // Daftar Pesan Terbaru dari tabel inquiries
        $pesan = $db->table('inquiries')
            ->select('inquiries.*, hotels.nama AS hotel_nama, hotels.slug AS hotel_slug')
            ->join('hotels', 'hotels.id = inquiries.hotel_id', 'left')
            ->orderBy('inquiries.created_at', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        // Daftar Ulasan Pengunjung dari tabel reviews
        $ulasan = $db->table('reviews')
            ->select('reviews.*, hotels.nama AS hotel_nama, COALESCE(users.nama, \'Pengunjung\') AS penulis')
            ->join('hotels', 'hotels.id = reviews.hotel_id', 'left')
            ->join('users', 'users.id = reviews.user_id', 'left')
            ->orderBy('reviews.created_at', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        // Daftar Pengguna
        $pengguna = $db->table('users')
            ->select('id, nama, email, role, created_at')
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        // Daftar Kuliner
        $kuliner = (new KulinerModel())
            ->orderBy('synced_at', 'DESC')
            ->findAll(20);

        return $this->json([
            'status' => 'ok',
            'data'   => [
                'counts' => [
                    'hotel'     => $totalHotel,
                    'geo'       => $totalGeo,
                    'pesan'     => $totalPesan,
                    'pesanBaru' => $pesanBaru,
                    'ulasan'    => $totalUlasan,
                    'pengguna'  => $totalPengguna,
                    'kuliner'   => $totalKuliner,
                ],
                'kuliner_info' => [
                    'aktif'         => (new KulinerClient())->enabled(),
                    'api_url'       => (string) env('kuliner.apiUrl', ''),
                    'sync_terakhir' => $syncTerakhir,
                ],
                'pesan'    => $pesan,
                'ulasan'   => $ulasan,
                'pengguna' => $pengguna,
                'kuliner'  => $kuliner,
            ],
        ]);
    }

    /** POST /api/v1/admin/pesan/{id}/status — Balas pesan & ubah status pada tabel inquiries. */
    public function updatePesan(int $id): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin'])) {
            return $r;
        }

        $in      = $this->request->getJSON(true) ?: [];
        $s       = trim((string) ($in['status'] ?? 'diproses'));
        $balasan = trim((string) ($in['balasan_admin'] ?? ''));

        $db   = db_connect();
        $mInq = new InquiryModel();
        $db->transBegin();

        try {
            $data = [];
            if (in_array($s, ['baru', 'diproses', 'selesai'], true)) {
                $data['status'] = $s;
            }
            if (array_key_exists('balasan_admin', $in)) {
                $data['balasan_admin'] = $balasan !== '' ? $balasan : null;
                $data['dibalas_at']    = $balasan !== '' ? date('Y-m-d H:i:s') : null;

                if ($balasan !== '') {
                    $inq = $mInq->findForUpdate($id);
                    if ($inq) {
                        $jawaban   = json_decode($inq['jawaban'] ?? '[]', true) ?: [];
                        $jawaban[] = [
                            'id'         => bin2hex(random_bytes(6)),
                            'user_id'    => $this->apiUser['id'] ?? null,
                            'nama'       => $this->apiUser['nama'] ?? 'Admin Pengelola',
                            'role'       => 'admin',
                            'isi'        => $balasan,
                            'created_at' => date('Y-m-d H:i:s'),
                        ];
                        $data['jawaban'] = json_encode($jawaban);
                    }
                }
            }

            if ($data !== []) {
                $mInq->update($id, $data);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->json(['status' => 'error', 'message' => 'Gagal memperbarui pesan.'], 500);
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            return $this->json(['status' => 'error', 'message' => 'Terjadi kesalahan saat menyimpan balasan: ' . $e->getMessage()], 500);
        }

        return $this->json(['status' => 'ok', 'message' => 'Balasan dan status pesan berhasil disimpan.']);
    }

    /** DELETE /api/v1/admin/ulasan/{id} — Hapus ulasan pada tabel reviews. */
    public function deleteUlasan(int $id): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin'])) {
            return $r;
        }

        db_connect()->table('reviews')->where('id', $id)->delete();

        return $this->json(['status' => 'ok', 'message' => 'Ulasan berhasil dihapus.']);
    }

    /** PATCH /api/v1/admin/pengguna/{id}/peran — Ubah role admin/user. */
    public function togglePeran(int $id): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin'])) {
            return $r;
        }

        $db = db_connect();
        $u  = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $u) {
            return $this->json(['status' => 'error', 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        $newRole = ($u['role'] ?? 'user') === 'admin' ? 'user' : 'admin';
        $db->table('users')->where('id', $id)->update(['role' => $newRole]);

        return $this->json(['status' => 'ok', 'message' => 'Peran pengguna diperbarui.', 'role' => $newRole]);
    }

    /** DELETE /api/v1/admin/pengguna/{id} — Hapus pengguna. */
    public function deletePengguna(int $id): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin'])) {
            return $r;
        }

        db_connect()->table('users')->where('id', $id)->delete();

        return $this->json(['status' => 'ok', 'message' => 'Pengguna berhasil dihapus.']);
    }

    /** POST /api/v1/admin/kuliner/sinkron — Sinkronisasi kuliner langsung dari server kuliner. */
    public function sinkronKuliner(): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin'])) {
            return $r;
        }

        set_time_limit(120);
        $hasil = (new KulinerSync())->jalankan();

        return $this->json([
            'status'  => $hasil['ok'] ? 'ok' : 'error',
            'message' => $hasil['pesan'],
        ], $hasil['ok'] ? 200 : 422);
    }
    /** DELETE /api/v1/admin/pesan/{id} — Hapus pertanyaan QnA pada tabel inquiries. */
    public function deletePesan(int $id): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin'])) {
            return $r;
        }

        db_connect()->table('inquiries')->where('id', $id)->delete();

        return $this->json(['status' => 'ok', 'message' => 'Pertanyaan QnA berhasil dihapus.']);
    }
}