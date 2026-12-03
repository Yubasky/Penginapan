<?php

namespace App\Controllers\Api;

use App\Models\HotelModel;
use App\Models\InquiryModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/** API Dashboard & Interaksi Pengguna (/akun web versi JSON untuk Flutter). */
class Akun extends ApiBase
{
    private function requireUserId(): array|ResponseInterface
    {
        if ($r = $this->butuhKey()) {
            return $r;
        }
        $uid = (int) ($this->authActor['id'] ?? 0);
        if ($uid <= 0) {
            return $this->json([
                'status'  => 'error',
                'message' => 'Endpoint ini memerlukan akun pengguna yang terautentikasi.',
            ], 403);
        }

        return ['uid' => $uid];
    }

    /** GET /api/v1/akun/dashboard — Profil, hotel favorit, ulasan saya, dan QnA saya. */
    public function dashboard(): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid = $auth['uid'];

        $user = (new UserModel())->find($uid);
        if (! $user) {
            return $this->json(['status' => 'error', 'message' => 'Akun tidak ditemukan.'], 404);
        }

        $db = db_connect();

        $favoritRows = $db->table('favorites')
            ->select('hotels.*')
            ->join('hotels', 'hotels.id = favorites.hotel_id')
            ->where('favorites.user_id', $uid)
            ->orderBy('favorites.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $favorit    = array_map([Hotels::class, 'format'], $favoritRows);
        $favoriteIds = array_map(static fn (array $h): int => (int) $h['id'], $favoritRows);

        $ulasan = $db->table('reviews')
            ->select('reviews.*, hotels.nama AS hotel_nama, hotels.slug AS hotel_slug')
            ->join('hotels', 'hotels.id = reviews.hotel_id')
            ->where('reviews.user_id', $uid)
            ->orderBy('reviews.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $pesanRows = $db->table('inquiries')
            ->select('inquiries.*, hotels.nama AS hotel_nama, hotels.slug AS hotel_slug')
            ->join('hotels', 'hotels.id = inquiries.hotel_id')
            ->where('inquiries.user_id', $uid)
            ->orderBy('inquiries.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $pesan = array_map(static function (array $p): array {
            $jawaban = json_decode($p['jawaban'] ?? '[]', true);
            if (! is_array($jawaban)) {
                $jawaban = [];
            }
            if (! empty($p['balasan_admin'])) {
                $exists = false;
                foreach ($jawaban as $j) {
                    if (($j['isi'] ?? '') === $p['balasan_admin']) {
                        $exists = true;
                        break;
                    }
                }
                if (! $exists) {
                    array_unshift($jawaban, [
                        'nama' => 'Pengelola Hotel / Admin',
                        'role' => 'admin',
                        'isi'  => $p['balasan_admin'],
                    ]);
                }
            }
            $p['jawaban_list'] = $jawaban;

            return $p;
        }, $pesanRows);

        return $this->json([
            'status' => 'ok',
            'data'   => [
                'user' => [
                    'id'            => (int) $user['id'],
                    'nama'          => $user['nama'],
                    'email'         => $user['email'],
                    'role'          => $user['role'] ?? 'user',
                    'no_hp'         => $user['no_hp'] ?? null,
                    'jenis_kelamin' => $user['jenis_kelamin'] ?? null,
                    'tanggal_lahir' => $user['tanggal_lahir'] ?? null,
                    'kota_asal'     => $user['kota_asal'] ?? null,
                    'created_at'    => $user['created_at'] ?? null,
                ],
                'favorite_ids' => $favoriteIds,
                'favorit'      => $favorit,
                'ulasan'       => $ulasan,
                'pesan'        => $pesan,
            ],
        ]);
    }

    /** PUT /api/v1/akun/profile — Perbarui data profil & opsional ganti password. */
    public function updateProfile(): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid = $auth['uid'];

        $userModel   = new UserModel();
        $currentUser = $userModel->find($uid);
        if (! $currentUser) {
            return $this->json(['status' => 'error', 'message' => 'Akun tidak ditemukan.'], 404);
        }

        $json  = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();

        $nama         = trim((string) ($input['nama'] ?? ''));
        $email        = strtolower(trim((string) ($input['email'] ?? '')));
        $noHp         = trim((string) ($input['no_hp'] ?? ($currentUser['no_hp'] ?? '')));
        $jenisKelamin = trim((string) ($input['jenis_kelamin'] ?? ''));
        $tanggalLahir = trim((string) ($input['tanggal_lahir'] ?? ''));
        $kotaAsal     = trim((string) ($input['kota_asal'] ?? ''));
        $pwLama       = (string) ($input['password_lama'] ?? '');
        $pwBaru       = (string) ($input['password_baru'] ?? '');
        $pwKonf       = (string) ($input['password_konfirmasi'] ?? '');

        if ($nama === '' || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            return $this->json(['status' => 'error', 'message' => 'Nama lengkap wajib diisi (2–100 karakter).'], 422);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json(['status' => 'error', 'message' => 'Format email tidak valid.'], 422);
        }
        if ($jenisKelamin !== '' && ! in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
            return $this->json(['status' => 'error', 'message' => 'Pilihan jenis kelamin tidak valid.'], 422);
        }
        if ($tanggalLahir !== '') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $tanggalLahir);
            if (! $dt || $dt->format('Y-m-d') !== $tanggalLahir) {
                return $this->json(['status' => 'error', 'message' => 'Format tanggal lahir harus YYYY-MM-DD.'], 422);
            }
            $today = new \DateTimeImmutable('today');
            if ($dt > $today || $dt->diff($today)->y < 13) {
                return $this->json(['status' => 'error', 'message' => 'Tanggal lahir tidak valid (usia minimal 13 tahun).'], 422);
            }
        }
        if (mb_strlen($kotaAsal) > 100) {
            return $this->json(['status' => 'error', 'message' => 'Kota asal maksimal 100 karakter.'], 422);
        }

        $duplikat = $userModel->where('email', $email)->where('id !=', $uid)->first();
        if ($duplikat) {
            return $this->json(['status' => 'error', 'message' => 'Email tersebut sudah digunakan oleh akun lain.'], 409);
        }

        $updateData = [
            'nama'          => $nama,
            'email'         => $email,
            'no_hp'         => $noHp !== '' ? $noHp : null,
            'jenis_kelamin' => $jenisKelamin !== '' ? $jenisKelamin : null,
            'tanggal_lahir' => $tanggalLahir !== '' ? $tanggalLahir : null,
            'kota_asal'     => $kotaAsal !== '' ? $kotaAsal : null,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($pwBaru !== '' || $pwKonf !== '') {
            if ($pwLama === '') {
                return $this->json(['status' => 'error', 'message' => 'Password terkini wajib diisi untuk mengganti password baru.'], 422);
            }
            if (! password_verify($pwLama, (string) ($currentUser['password_hash'] ?? ''))) {
                return $this->json(['status' => 'error', 'message' => 'Password terkini tidak sesuai.'], 422);
            }
            if (strlen($pwBaru) < 8 || strlen($pwBaru) > 72) {
                return $this->json(['status' => 'error', 'message' => 'Password baru harus 8–72 karakter.'], 422);
            }
            if (! preg_match('/^(?=.*[A-Za-z])(?=.*\d).+$/', $pwBaru)) {
                return $this->json(['status' => 'error', 'message' => 'Password baru harus mengandung huruf dan angka.'], 422);
            }
            if ($pwBaru !== $pwKonf) {
                return $this->json(['status' => 'error', 'message' => 'Konfirmasi password baru tidak cocok.'], 422);
            }
            $updateData['password_hash'] = password_hash($pwBaru, PASSWORD_DEFAULT);
        }

        $userModel->update($uid, $updateData);
        $updated = $userModel->find($uid);

        return $this->json([
            'status'  => 'ok',
            'message' => 'Profil berhasil diperbarui.',
            'data'    => [
                'id'            => (int) $updated['id'],
                'nama'          => $updated['nama'],
                'email'         => $updated['email'],
                'role'          => $updated['role'] ?? 'user',
                'no_hp'         => $updated['no_hp'] ?? null,
                'jenis_kelamin' => $updated['jenis_kelamin'] ?? null,
                'tanggal_lahir' => $updated['tanggal_lahir'] ?? null,
                'kota_asal'     => $updated['kota_asal'] ?? null,
            ],
        ]);
    }

    /** POST /api/v1/favorit/{hotelId} — Toggle simpan/hapus hotel favorit user. */
    public function toggleFavorit(int $hotelId): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid = $auth['uid'];

        if (! (new HotelModel())->find($hotelId)) {
            return $this->json(['status' => 'error', 'message' => 'Hotel tidak ditemukan.'], 404);
        }

        $db  = db_connect();
        $ada = $db->table('favorites')->where(['user_id' => $uid, 'hotel_id' => $hotelId])->countAllResults() > 0;

        if ($ada) {
            $db->table('favorites')->where(['user_id' => $uid, 'hotel_id' => $hotelId])->delete();
            $favorited = false;
            $msg       = 'Dihapus dari favorit.';
        } else {
            $db->table('favorites')->insert(['user_id' => $uid, 'hotel_id' => $hotelId]);
            $favorited = true;
            $msg       = 'Disimpan ke favorit.';
        }

        return $this->json([
            'status'    => 'ok',
            'favorited' => $favorited,
            'message'   => $msg,
        ]);
    }

    /** POST /api/v1/hotels/{hotelId}/tanya — Ajukan pertanyaan baru seputar hotel. */
    public function createPertanyaan(int $hotelId): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid = $auth['uid'];

        if (! (new HotelModel())->find($hotelId)) {
            return $this->json(['status' => 'error', 'message' => 'Hotel tidak ditemukan.'], 404);
        }

        $json  = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();
        $pesan = trim((string) ($input['pertanyaan'] ?? $input['pesan'] ?? ''));

        if (mb_strlen($pesan) < 5 || mb_strlen($pesan) > 1000) {
            return $this->json(['status' => 'error', 'message' => 'Pertanyaan harus antara 5–1000 karakter.'], 422);
        }

        $user = (new UserModel())->find($uid);
        $m    = new InquiryModel();
        $id   = $m->insert([
            'hotel_id' => $hotelId,
            'user_id'  => $uid,
            'nama'     => $user['nama'] ?? ($this->authActor['nama'] ?? 'Pengguna'),
            'email'    => $user['email'] ?? ($this->authActor['email'] ?? ''),
            'pesan'    => $pesan,
            'status'   => 'baru',
        ]);

        if (! $id) {
            return $this->json(['status' => 'error', 'message' => 'Gagal mengirim pertanyaan.'], 500);
        }

        return $this->json([
            'status'  => 'ok',
            'message' => 'Pertanyaan berhasil diajukan.',
            'data'    => $m->find($id),
        ], 201);
    }

    /** PUT /api/v1/tanya/{id} — Edit pertanyaan milik sendiri. */
    public function updatePertanyaan(int $id): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid = $auth['uid'];

        $m   = new InquiryModel();
        $row = $m->find($id);
        if (! $row) {
            return $this->json(['status' => 'error', 'message' => 'Pertanyaan tidak ditemukan.'], 404);
        }
        if ((int) ($row['user_id'] ?? 0) !== $uid && ($this->authActor['role'] ?? '') !== 'admin') {
            return $this->json(['status' => 'error', 'message' => 'Anda tidak berhak mengubah pertanyaan ini.'], 403);
        }

        $json  = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();
        $pesan = trim((string) ($input['pertanyaan'] ?? $input['pesan'] ?? ''));

        if (mb_strlen($pesan) < 5 || mb_strlen($pesan) > 1000) {
            return $this->json(['status' => 'error', 'message' => 'Pertanyaan harus antara 5–1000 karakter.'], 422);
        }

        $m->update($id, ['pesan' => $pesan]);

        return $this->json([
            'status'  => 'ok',
            'message' => 'Pertanyaan berhasil diperbarui.',
            'data'    => $m->find($id),
        ]);
    }

    /** DELETE /api/v1/tanya/{id} — Hapus pertanyaan milik sendiri. */
    public function deletePertanyaan(int $id): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid = $auth['uid'];

        $m   = new InquiryModel();
        $row = $m->find($id);
        if (! $row) {
            return $this->json(['status' => 'error', 'message' => 'Pertanyaan tidak ditemukan.'], 404);
        }
        if ((int) ($row['user_id'] ?? 0) !== $uid && ($this->authActor['role'] ?? '') !== 'admin') {
            return $this->json(['status' => 'error', 'message' => 'Anda tidak berhak menghapus pertanyaan ini.'], 403);
        }

        $m->delete($id);

        return $this->json([
            'status'  => 'ok',
            'message' => 'Pertanyaan berhasil dihapus.',
        ]);
    }

    /** GET /api/v1/hotels/{hotelId}/tanya — Daftar QnA publik pada hotel tertentu. */
    public function listPertanyaanHotel(int $hotelId): ResponseInterface
    {
        if ($r = $this->butuhKey()) {
            return $r;
        }
        if (! (new HotelModel())->find($hotelId)) {
            return $this->json(['status' => 'error', 'message' => 'Hotel tidak ditemukan.'], 404);
        }

        $rows = db_connect()->table('inquiries')
            ->where('hotel_id', $hotelId)
            ->where('pesan IS NOT NULL', null, false)
            ->where("TRIM(pesan) != ''", null, false)
            ->orderBy('created_at', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        $data = array_map(static function (array $p): array {
            $jawaban = json_decode($p['jawaban'] ?? '[]', true);
            if (! is_array($jawaban)) {
                $jawaban = [];
            }
            if (! empty($p['balasan_admin'])) {
                $exists = false;
                foreach ($jawaban as $j) {
                    if (($j['isi'] ?? '') === $p['balasan_admin']) {
                        $exists = true;
                        break;
                    }
                }
                if (! $exists) {
                    array_unshift($jawaban, [
                        'nama' => 'Pengelola Hotel / Admin',
                        'role' => 'admin',
                        'isi'  => $p['balasan_admin'],
                    ]);
                }
            }
            $p['jawaban_list'] = $jawaban;

            return $p;
        }, $rows);

        return $this->json([
            'status' => 'ok',
            'data'   => $data,
        ]);
    }

    /** POST /api/v1/tanya/{id}/jawab — Mengirim jawaban pada pertanyaan QnA hotel. */
    public function jawabPertanyaan(int $id): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid  = $auth['uid'];
        $role = $this->authActor['role'] ?? 'user';
        $nama = $this->authActor['nama'] ?? 'Pengguna';

        $json  = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();
        $teks  = trim((string) ($input['jawaban'] ?? $input['isi'] ?? ''));

        if (mb_strlen($teks) < 3 || mb_strlen($teks) > 1500) {
            return $this->json(['status' => 'error', 'message' => 'Jawaban harus antara 3–1500 karakter.'], 422);
        }

        $m  = new InquiryModel();
        $db = db_connect();
        $db->transBegin();

        try {
            $locked = $m->findForUpdate($id);
            if (! $locked) {
                $db->transRollback();

                return $this->json(['status' => 'error', 'message' => 'Pertanyaan tidak ditemukan.'], 404);
            }

            $list = json_decode($locked['jawaban'] ?? '[]', true);
            if (! is_array($list)) {
                $list = [];
            }
            $list[] = [
                'id'         => bin2hex(random_bytes(6)),
                'user_id'    => $uid,
                'nama'       => $nama,
                'role'       => $role,
                'isi'        => $teks,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            $updateData = ['jawaban' => json_encode($list)];
            if ($role === 'admin') {
                $updateData['balasan_admin'] = $teks;
                $updateData['dibalas_at']    = date('Y-m-d H:i:s');
                $updateData['status']        = 'selesai';
            }
            $m->update($id, $updateData);

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->json(['status' => 'error', 'message' => 'Gagal menyimpan jawaban.'], 500);
            }
            $db->transCommit();

            return $this->json([
                'status'  => 'ok',
                'message' => 'Jawaban berhasil dikirim.',
                'data'    => $list,
            ], 201);
        } catch (\Throwable $e) {
            $db->transRollback();

            return $this->json(['status' => 'error', 'message' => 'Terjadi kesalahan saat mengirim jawaban.'], 500);
        }
    }

    /** GET /api/v1/notifikasi — Notifikasi balasan QnA milik user. */
    public function notifikasi(): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid  = $auth['uid'];
        $user = (new UserModel())->find($uid);
        $dibacaAt = $user['notif_dibaca_at'] ?? null;

        $rows = db_connect()->table('inquiries')
            ->select('inquiries.*, hotels.nama AS hotel_nama')
            ->join('hotels', 'hotels.id = inquiries.hotel_id', 'left')
            ->where('inquiries.user_id', $uid)
            ->orderBy('inquiries.updated_at', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        $items  = [];
        $unread = 0;
        foreach ($rows as $row) {
            $jawaban = json_decode($row['jawaban'] ?? '[]', true);
            if (! is_array($jawaban)) {
                $jawaban = [];
            }
            $hasReply = ! empty($row['balasan_admin']) || count($jawaban) > 0;
            if (! $hasReply) {
                continue;
            }
            $replyTime = (string) ($row['dibalas_at'] ?? $row['updated_at'] ?? $row['created_at'] ?? '');
            $isUnread  = $dibacaAt === null || ($replyTime !== '' && $replyTime > $dibacaAt);
            if ($isUnread) {
                $unread++;
            }
            $lastAnswer = ! empty($jawaban) ? end($jawaban) : null;
            $items[] = [
                'id'         => (int) $row['id'],
                'hotel_id'   => (int) $row['hotel_id'],
                'hotel_nama' => $row['hotel_nama'] ?? 'Hotel',
                'pertanyaan' => $row['pesan'] ?? '',
                'balasan'    => is_array($lastAnswer) ? ($lastAnswer['isi'] ?? '') : ($row['balasan_admin'] ?? ''),
                'penjawab'   => is_array($lastAnswer) ? ($lastAnswer['nama'] ?? 'Admin') : 'Admin',
                'waktu'      => $replyTime,
                'unread'     => $isUnread,
            ];
        }

        return $this->json([
            'status' => 'ok',
            'data'   => [
                'unread_count' => $unread,
                'items'        => $items,
            ],
        ]);
    }

    /** POST /api/v1/notifikasi/baca — Tandai semua notifikasi sudah dibaca. */
    public function bacaNotifikasi(): ResponseInterface
    {
        $auth = $this->requireUserId();
        if ($auth instanceof ResponseInterface) {
            return $auth;
        }
        $uid = $auth['uid'];

        db_connect()->table('users')
            ->where('id', $uid)
            ->update(['notif_dibaca_at' => date('Y-m-d H:i:s')]);

        return $this->json([
            'status'  => 'ok',
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }
}

