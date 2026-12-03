<?php

namespace App\Controllers\Api;

use App\Models\KulinerModel;
use CodeIgniter\HTTP\ResponseInterface;

class Kuliner extends ApiBase
{
    /** GET /api/kuliner — salinan data kuliner yang tersimpan di server kami. */
    public function index(): ResponseInterface
    {
        if ($r = $this->butuhKey()) {
            return $r;
        }
        $m = new KulinerModel();
        [$page, $limit] = $this->paging();
        $m->filtered(['q' => (string) $this->request->getGet('q'), 'kecamatan' => (string) $this->request->getGet('kecamatan')]);
        $total = $m->countAllResults(false);
        $rows  = $m->findAll($limit, ($page - 1) * $limit);

        return $this->json([
            'status' => 'ok',
            'meta'   => ['page' => $page, 'limit' => $limit, 'total' => $total, 'total_pages' => (int) ceil($total / $limit)],
            'data'   => array_map(static fn ($r) => [
                'id'        => $r['sumber_id'] ?: $r['id'],
                'local_id'  => (int) $r['id'],
                'sumber_id' => $r['sumber_id'] ?? null,
                'nama'      => $r['nama'],
                'kategori'  => $r['kategori'],
                'alamat'    => $r['alamat'],
                'kecamatan' => $r['kecamatan'],
                'rating'    => $r['rating'] !== null ? (float) $r['rating'] : null,
                'harga'     => $r['harga'],
                'foto'      => $r['foto'],
                'url'       => $r['url'],
                'synced_at' => $r['synced_at'] ?? null,
                'latitude'  => isset($r['latitude']) && $r['latitude'] !== null ? (float) $r['latitude'] : null,
                'longitude' => isset($r['longitude']) && $r['longitude'] !== null ? (float) $r['longitude'] : null,
            ], $rows),
        ]);
    }

    /** GET /api/v1/kuliner/{idOrSumber} — detail lengkap restoran kuliner, ulasan, menu, dan hotel terdekat. */
    public function show(string $idOrSumber): ResponseInterface
    {
        if ($r = $this->butuhKey()) {
            return $r;
        }

        $km = new KulinerModel();
        $k  = $km->where('sumber_id', $idOrSumber)->first();
        if (! $k && is_numeric($idOrSumber)) {
            $k = $km->find((int) $idOrSumber);
        }
        if (! $k) {
            return $this->json(['status' => 'error', 'message' => 'Data kuliner tidak ditemukan.'], 404);
        }

        $klien = new \App\Libraries\KulinerClient();
        $slug  = '';
        if (! empty($k['url'])) {
            $path = (string) parse_url((string) $k['url'], PHP_URL_PATH);
            $slug = trim((string) basename($path));
        }

        $liveDetail  = $slug !== '' ? $klien->detail($slug) : null;
        $ulasan      = ! empty($k['sumber_id']) ? $klien->ulasan((string) $k['sumber_id']) : [];
        $ulasanError = $klien->lastError();

        if ($ulasan === [] && is_array($liveDetail['ulasan'] ?? null)) {
            $ulasan      = \App\Libraries\KulinerClient::normalizeUlasanRows($liveDetail['ulasan']);
            $ulasanError = '';
        }

        if ($ulasanError === '' && ! empty($k['sumber_id'])) {
            $km->simpanUlasan((int) $k['id'], $ulasan);
        } elseif ($ulasan === [] && ! empty($k['ulasan_json'])) {
            $cachedUlasan = json_decode((string) $k['ulasan_json'], true);
            if (is_array($cachedUlasan)) {
                $ulasan      = \App\Libraries\KulinerClient::normalizeUlasanRows($cachedUlasan);
                $ulasanError = '';
            }
        }

        $hm     = new \App\Models\HotelModel();
        $hotels = [];
        if (! empty($k['latitude']) && ! empty($k['longitude'])) {
            $hotels = $hm->terdekatDari((float) $k['latitude'], (float) $k['longitude'], 4, $k['kecamatan'] ?? null);
        } elseif (! empty($k['kecamatan'])) {
            $hotels = $hm->select('id, peringkat, nama, slug, rating, jumlah_ulasan, sarapan, alamat, kecamatan, foto, latitude, longitude')
                ->where('kecamatan', $k['kecamatan'])
                ->orderBy('rating DESC NULLS LAST', '', false)
                ->findAll(4);
        }

        $formattedHotels = array_map(static function ($h) use ($k) {
            $item = Hotels::format($h);
            if (! empty($k['latitude']) && ! empty($k['longitude']) && ! empty($h['latitude']) && ! empty($h['longitude'])) {
                $item['jarak_km'] = hitung_jarak(
                    (float) $k['latitude'],
                    (float) $k['longitude'],
                    (float) $h['latitude'],
                    (float) $h['longitude']
                );
            } elseif (isset($h['jarak'])) {
                $item['jarak_km'] = (float) $h['jarak'];
            }
            return $item;
        }, $hotels);

        $menus = is_array($liveDetail['menu'] ?? ($liveDetail['menus'] ?? null))
            ? ($liveDetail['menu'] ?? $liveDetail['menus'])
            : [];

        return $this->json([
            'status' => 'ok',
            'data'   => [
                'id'              => $k['sumber_id'] ?: $k['id'],
                'local_id'        => (int) $k['id'],
                'sumber_id'       => $k['sumber_id'] ?? null,
                'nama'            => $k['nama'],
                'kategori'        => $k['kategori'],
                'alamat'          => $k['alamat'],
                'kecamatan'       => $k['kecamatan'],
                'rating'          => $k['rating'] !== null ? (float) $k['rating'] : null,
                'harga'           => $k['harga'],
                'foto'            => $k['foto'],
                'url'             => $k['url'],
                'synced_at'       => $k['synced_at'] ?? null,
                'latitude'        => isset($k['latitude']) && $k['latitude'] !== null ? (float) $k['latitude'] : null,
                'longitude'       => isset($k['longitude']) && $k['longitude'] !== null ? (float) $k['longitude'] : null,
                'deskripsi'       => (string) ($liveDetail['deskripsi'] ?? ''),
                'telepon'         => (string) ($liveDetail['telepon'] ?? ($liveDetail['no_hp'] ?? '')),
                'info_halal'      => (string) ($liveDetail['info_halal'] ?? ''),
                'jenis_masakan'   => (string) ($liveDetail['jenis_masakan'] ?? ''),
                'google_maps_url' => (string) ($liveDetail['google_maps_url'] ?? ($liveDetail['link_maps'] ?? '')),
                'menus'           => $menus,
                'ulasan'          => $ulasan,
                'ulasan_error'    => $ulasanError,
                'hotels_terdekat' => $formattedHotels,
            ],
        ]);
    }

    /**
     * POST /api/kuliner/push  (header X-API-KEY wajib)
     * Body JSON: {"data":[{...}]} atau langsung array. Kelompok kuliner bisa mendorong datanya ke sini.
     */
    public function push(): ResponseInterface
    {
        if ($r = $this->butuhRole(['admin', 'partner'])) {
            return $r;
        }
        $json = json_decode((string) $this->request->getBody(), true);
        $rows = is_array($json) ? ($json['data'] ?? (array_is_list($json) ? $json : [])) : [];
        if (! is_array($rows) || $rows === []) {
            return $this->json(['status' => 'error', 'message' => 'Body JSON kosong atau format salah. Kirim {"data":[...]}.'], 422);
        }
        if (count($rows) > 500) {
            return $this->json(['status' => 'error', 'message' => 'Maksimal 500 data per permintaan.'], 422);
        }

        $klien = new \App\Libraries\KulinerClient();
        $m     = new KulinerModel();
        $db    = db_connect();
        $ok    = 0;
        $gagal = [];

        $db->transBegin();
        try {
            foreach ($rows as $i => $r) {
                $n = is_array($r) ? $klien->normalize($r) : ['nama' => ''];
                if ($n['nama'] === '') {
                    $gagal[] = ['index' => $i, 'alasan' => 'nama kosong'];
                    continue;
                }
                $m->upsert($n);
                $ok++;
            }

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->json(['status' => 'error', 'message' => 'Gagal menyimpan batch data kuliner.'], 500);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'API Kuliner::push gagal: {msg}', ['msg' => $e->getMessage()]);

            return $this->json(['status' => 'error', 'message' => 'Terjadi kesalahan pada server saat memproses data kuliner.'], 500);
        }

        return $this->json(['status' => 'ok', 'diterima' => $ok, 'ditolak' => $gagal]);
    }
}
