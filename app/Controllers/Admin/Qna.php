<?php

namespace App\Controllers\Admin;

use App\Controllers\AppBase;
use App\Models\InquiryModel;

class Qna extends AppBase
{
    public function index()
    {
        if ($r = $this->butuhAdmin()) {
            return $r;
        }

        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));

        $m = new InquiryModel();
        $m->select("inquiries.*, COALESCE(NULLIF(inquiries.nama, ''), users.nama, 'Pengunjung') AS penanya, hotels.nama AS hotel_nama, hotels.slug AS hotel_slug", false)
            ->join('hotels', 'hotels.id = inquiries.hotel_id')
            ->join('users', 'users.id = inquiries.user_id', 'left');

        if ($status === 'belum') {
            $m->groupStart()
                ->where('inquiries.balasan_admin IS NULL', null, false)
                ->where("(inquiries.jawaban IS NULL OR inquiries.jawaban = '' OR inquiries.jawaban = '[]')", null, false)
              ->groupEnd();
        } elseif ($status === 'sudah') {
            $m->groupStart()
                ->where('inquiries.balasan_admin IS NOT NULL', null, false)
                ->orWhere("(inquiries.jawaban IS NOT NULL AND inquiries.jawaban != '' AND inquiries.jawaban != '[]')", null, false)
              ->groupEnd();
        }

        if ($q !== '') {
            $m->groupStart()
                ->like('inquiries.pesan', $q, 'both', null, true)
                ->orLike('inquiries.nama', $q, 'both', null, true)
                ->orLike('hotels.nama', $q, 'both', null, true)
              ->groupEnd();
        }

        $items = $m->orderBy('inquiries.created_at', 'DESC')->paginate(20);

        return view('admin/qna', [
            'title'  => 'Pertanyaan & Jawaban (QnA)',
            'items'  => $items,
            'page'   => $m->pager->getCurrentPage(),
            'pages'  => $m->pager->getPageCount(),
            'total'  => $m->pager->getTotal(),
            'status' => $status,
            'q'      => $q,
        ]);
    }

    public function jawab(int $id)
    {
        if ($r = $this->butuhAdmin()) {
            return $r;
        }
        if (! $this->tokenOk()) {
            return redirect()->back()->with('error', 'Sesi kedaluwarsa, silakan coba lagi.');
        }

        $isi = trim((string) $this->request->getPost('jawaban'));
        if (mb_strlen($isi) < 2 || mb_strlen($isi) > 1000) {
            return redirect()->back()->with('error', 'Jawaban harus diisi (2–1000 karakter).');
        }

        $m   = new InquiryModel();
        $row = $m->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Pertanyaan tidak ditemukan.');
        }

        $admin   = $this->user();
        $list    = json_decode((string) ($row['jawaban'] ?? '[]'), true) ?: [];
        $list[]  = [
            'id'      => uniqid('ans_'),
            'user_id' => (int) ($admin['id'] ?? 0),
            'nama'    => $admin['nama'] ?? 'Admin Singgah Medan',
            'role'    => 'admin',
            'isi'     => $isi,
            'waktu'   => date('Y-m-d H:i:s'),
        ];

        $m->update($id, [
            'balasan_admin' => $isi,
            'dibalas_at'    => date('Y-m-d H:i:s'),
            'status'        => 'dibalas',
            'jawaban'       => json_encode($list, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()->back()->with('ok', 'Jawaban berhasil dikirim.');
    }

    public function hapus(int $id)
    {
        if ($r = $this->butuhAdmin()) {
            return $r;
        }
        if (! $this->tokenOk()) {
            return redirect()->back()->with('error', 'Sesi kedaluwarsa, silakan coba lagi.');
        }

        (new InquiryModel())->delete($id);

        return redirect()->back()->with('ok', 'Pertanyaan berhasil dihapus.');
    }
}
