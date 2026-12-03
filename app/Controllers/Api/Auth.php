<?php

namespace App\Controllers\Api;

use App\Libraries\JwtHelper;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/** Autentikasi terpadu berbasis token JWT untuk client Web / Mobile. */
class Auth extends ApiBase
{
    /**
     * POST /api/v1/auth/login
     * Body JSON / form: {"email": "...", "password": "..."}
     */
    public function login(): ResponseInterface
    {
        if ($r = $this->cekRateLimit(30)) {
            return $r;
        }

        $json     = $this->request->getJSON(true);
        $input    = is_array($json) ? $json : $this->request->getPost();
        $login    = strtolower(trim((string) ($input['email'] ?? $input['username'] ?? '')));
        $password = (string) ($input['password'] ?? '');

        if ($login === '' || $password === '') {
            return $this->json([
                'status'  => 'error',
                'message' => 'Email/username dan password wajib diisi.',
            ], 422);
        }

        $u = (new UserModel())->findByLogin($login);

        if (! $u || ! password_verify($password, (string) $u['password_hash'])) {
            return $this->json([
                'status'  => 'error',
                'message' => 'Email/username atau password salah.',
            ], 401);
        }

        $ttl   = 86400; // 24 jam
        $token = JwtHelper::encode([
            'sub'   => (int) $u['id'],
            'email' => $u['email'],
            'role'  => $u['role'],
        ], $ttl);

        return $this->json([
            'status'  => 'ok',
            'message' => 'Login berhasil.',
            'data'    => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'expires_in' => $ttl,
                'user'       => [
                    'id'    => (int) $u['id'],
                    'nama'  => $u['nama'],
                    'email' => $u['email'],
                    'role'  => $u['role'],
                ],
            ],
        ]);
    }

    /**
     * POST /api/v1/auth/register
     * Registrasi akun baru role 'user' untuk aplikasi client (mengembalikan token JWT).
     */
    public function register(): ResponseInterface
    {
        if ($r = $this->cekRateLimit(20)) {
            return $r;
        }

        $json  = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();

        $nama         = trim((string) ($input['nama'] ?? ''));
        $email        = strtolower(trim((string) ($input['email'] ?? '')));
        $password     = (string) ($input['password'] ?? '');
        $jenisKelamin = trim((string) ($input['jenis_kelamin'] ?? ''));
        $tanggalLahir = trim((string) ($input['tanggal_lahir'] ?? ''));
        $kotaAsal     = trim((string) ($input['kota_asal'] ?? ''));

        if (mb_strlen($nama) < 2) {
            return $this->json(['status' => 'error', 'message' => 'nama minimal 2 karakter.'], 422);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json(['status' => 'error', 'message' => 'Format email tidak valid.'], 422);
        }
        if (mb_strlen($password) < 8) {
            return $this->json(['status' => 'error', 'message' => 'password minimal 8 karakter.'], 422);
        }
        if ($jenisKelamin !== '' && ! in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
            return $this->json(['status' => 'error', 'message' => 'jenis_kelamin harus Laki-laki atau Perempuan.'], 422);
        }

        $um = new UserModel();
        if ($um->where('email', $email)->first()) {
            return $this->json(['status' => 'error', 'message' => 'Email sudah terdaftar.'], 409);
        }

        $id = $um->insert([
            'nama'          => $nama,
            'email'         => $email,
            'jenis_kelamin' => $jenisKelamin !== '' ? $jenisKelamin : null,
            'tanggal_lahir' => $tanggalLahir !== '' ? $tanggalLahir : null,
            'kota_asal'     => $kotaAsal !== '' ? $kotaAsal : null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'user',
        ]);

        if (! $id) {
            return $this->json(['status' => 'error', 'message' => 'Gagal mendaftarkan pengguna.'], 500);
        }

        $u     = $um->find($id);
        $ttl   = 86400;
        $token = JwtHelper::encode([
            'sub'   => (int) $u['id'],
            'email' => $u['email'],
            'role'  => $u['role'],
        ], $ttl);

        return $this->json([
            'status'  => 'ok',
            'message' => 'Registrasi berhasil.',
            'data'    => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'expires_in' => $ttl,
                'user'       => [
                    'id'    => (int) $u['id'],
                    'nama'  => $u['nama'],
                    'email' => $u['email'],
                    'role'  => $u['role'],
                ],
            ],
        ], 201);
    }

    /** GET /api/v1/auth/me — melihat profil user dari token aktif. */
    public function me(): ResponseInterface
    {
        if ($r = $this->butuhKey()) {
            return $r;
        }

        return $this->json([
            'status' => 'ok',
            'data'   => $this->authActor,
        ]);
    }

    /**
     * POST /api/v1/auth/lupa-sandi
     * Reset password akun role 'user' menggunakan email + tanggal_lahir.
     */
    public function lupaSandi(): ResponseInterface
    {
        if ($r = $this->cekRateLimit(10)) {
            return $r;
        }

        $json  = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();

        $email        = strtolower(trim((string) ($input['email'] ?? '')));
        $tanggalLahir = trim((string) ($input['tanggal_lahir'] ?? ''));
        $password     = (string) ($input['password'] ?? '');
        $password2    = (string) ($input['password2'] ?? $input['password_confirmation'] ?? '');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json(['status' => 'error', 'message' => 'Format email tidak valid.'], 422);
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $tanggalLahir);
        if (! $dt || $dt->format('Y-m-d') !== $tanggalLahir) {
            return $this->json(['status' => 'error', 'message' => 'Format tanggal lahir harus YYYY-MM-DD.'], 422);
        }
        if (strlen($password) < 8 || strlen($password) > 72 || ! preg_match('/^(?=.*[A-Za-z])(?=.*\d).+$/', $password)) {
            return $this->json(['status' => 'error', 'message' => 'Password baru harus 8–72 karakter serta mengandung huruf dan angka.'], 422);
        }
        if ($password !== $password2) {
            return $this->json(['status' => 'error', 'message' => 'Konfirmasi password baru tidak sama.'], 422);
        }

        $m = new UserModel();
        $u = $m->where('email', $email)->first();
        if (
            ! $u
            || ($u['role'] ?? 'user') === 'admin'
            || empty($u['tanggal_lahir'])
            || $u['tanggal_lahir'] !== $tanggalLahir
        ) {
            return $this->json([
                'status'  => 'error',
                'message' => 'Email atau tanggal lahir tidak cocok, atau akun ini tidak dapat direset lewat fitur ini.',
            ], 422);
        }

        $m->update($u['id'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return $this->json([
            'status'  => 'ok',
            'message' => 'Password berhasil diperbarui. Silakan login dengan password baru.',
        ]);
    }
}

