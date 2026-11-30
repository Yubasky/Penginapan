<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<h1>Pertanyaan &amp; Jawaban (QnA) Terkini</h1>

<form class="panel" method="get" action="<?= site_url('admin/qna') ?>" style="display:flex;gap:.8rem;align-items:flex-end;flex-wrap:wrap;margin-bottom:1rem">
    <div style="flex:1;min-width:200px">
        <label class="small" for="f-q" style="display:block;margin-bottom:.25rem">Cari pertanyaan / hotel / penanya</label>
        <input id="f-q" type="search" name="q" placeholder="Kata kunci..." value="<?= esc($q) ?>">
    </div>
    <div>
        <label class="small" for="f-status" style="display:block;margin-bottom:.25rem">Status</label>
        <select id="f-status" name="status">
            <option value="" <?= $status === '' ? 'selected' : '' ?>>Semua</option>
            <option value="belum" <?= $status === 'belum' ? 'selected' : '' ?>>Belum dijawab</option>
            <option value="sudah" <?= $status === 'sudah' ? 'selected' : '' ?>>Sudah dijawab</option>
        </select>
    </div>
    <div style="display:flex;gap:.5rem;align-items:center">
        <button class="btn" type="submit">Terapkan</button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a class="btn btn--outline" href="<?= site_url('admin/qna') ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<p class="small muted" style="margin-bottom:1rem">
    Menampilkan <?= count($items) ?> dari <?= (int) $total ?> pertanyaan (diurutkan dari yang terbaru).
</p>

<?php foreach ($items as $p): ?>
    <?php
    $jawabanList = json_decode((string) ($p['jawaban'] ?? '[]'), true) ?: [];
    if (! empty($p['balasan_admin'])) {
        $exists = false;
        foreach ($jawabanList as $j) {
            if (($j['isi'] ?? '') === $p['balasan_admin']) {
                $exists = true;
                break;
            }
        }
        if (! $exists) {
            array_unshift($jawabanList, [
                'nama'  => 'Admin',
                'role'  => 'admin',
                'isi'   => $p['balasan_admin'],
                'waktu' => $p['dibalas_at'] ?? $p['updated_at'] ?? $p['created_at'],
            ]);
        }
    }
    $sudahDijawab = count($jawabanList) > 0;
    ?>
    <div class="panel msg" style="margin-bottom:1rem">
        <div class="msg__top">
            <div>
                <strong><?= esc($p['penanya']) ?></strong>
                <span class="badge" style="margin-left:.4rem;background:<?= $sudahDijawab ? '#dcfce7;color:#166534' : '#fef3c7;color:#92400e' ?>">
                    <?= $sudahDijawab ? 'Dijawab (' . count($jawabanList) . ')' : 'Belum Dijawab' ?>
                </span>
                <div class="small">
                    di <a class="link" href="<?= site_url('penginapan/' . $p['hotel_slug']) ?>#tanya" target="_blank"><?= esc($p['hotel_nama']) ?></a>
                    · <?= tgl_id($p['created_at']) ?>
                </div>
            </div>
            <form class="inline" method="post" action="<?= site_url('admin/qna/' . $p['id'] . '/hapus') ?>" onsubmit="return confirm('Hapus pertanyaan ini?')">
                <?= token_field() ?>
                <button class="linkbtn danger" type="submit">Hapus</button>
            </form>
        </div>

        <p style="margin:.7rem 0;font-size:.98rem"><strong>Pertanyaan:</strong> <?= nl2br(esc($p['pesan'] ?: '(tanpa pesan)')) ?></p>

        <?php if ($jawabanList): ?>
            <div style="margin:.8rem 0;padding-left:.9rem;border-left:3px solid #16a34a;display:flex;flex-direction:column;gap:.5rem">
                <?php foreach ($jawabanList as $ans): ?>
                    <div style="background:#f0fdf4;border:1px solid #bbf7d0;padding:.6rem .8rem;border-radius:8px">
                        <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;margin-bottom:.2rem">
                            <strong style="color:#166534;font-size:.85rem"><?= esc($ans['nama'] ?? 'Pengguna') ?></strong>
                            <?php if (($ans['role'] ?? '') === 'admin'): ?>
                                <span class="badge" style="background:#22c55e;color:#fff;font-size:.68rem">Admin</span>
                            <?php else: ?>
                                <span class="badge" style="background:#64748b;color:#fff;font-size:.68rem">Pengunjung</span>
                            <?php endif; ?>
                            <?php if (! empty($ans['waktu'])): ?>
                                <span class="muted small" style="font-size:.75rem">· <?= tgl_id($ans['waktu']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p style="margin:0;color:#15803d;font-size:.92rem"><?= nl2br(esc($ans['isi'] ?? '')) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('admin/qna/' . $p['id'] . '/jawab') ?>" style="display:flex;gap:.6rem;align-items:flex-start;margin-top:.8rem;flex-wrap:wrap">
            <?= token_field() ?>
            <input type="text" name="jawaban" required minlength="2" maxlength="1000" placeholder="Tulis jawaban admin untuk pertanyaan ini..." style="flex:1;min-width:220px">
            <button class="btn btn--sm" type="submit">Kirim Jawaban</button>
        </form>
    </div>
<?php endforeach; ?>

<?php if (! $items): ?>
    <p class="muted">Belum ada pertanyaan.</p>
<?php endif; ?>

<?= paginasi($page, $pages) ?>
<?= $this->endSection() ?>
