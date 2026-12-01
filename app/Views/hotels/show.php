<?= $this->extend('layout') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$u      = session('user');
$isFav  = in_array((int) $h['id'], favorit_ids(), true);
?>
<section class="detail__hero <?= ! empty($h['foto']) ? 'detail__hero--has-cover' : '' ?>" style="--h: <?= hue_hotel($h) ?><?= ! empty($h['foto']) ? '; background-image: linear-gradient(to bottom, rgba(10,46,42,0.7), rgba(10,46,42,0.92)), url(\'' . foto_url($h['foto']) . '\'); background-size: cover; background-position: center;' : '' ?>">
    <div class="wrap">
        <a class="back" href="<?= site_url('penginapan') ?>">← Semua penginapan</a>
        <?php if (! empty($h['kecamatan'])): ?><p class="eyebrow eyebrow--gold"><?= esc($h['kecamatan']) ?>, Medan</p><?php endif; ?>
        <h1><?= esc($h['nama']) ?></h1>
        <div class="detail__badges">
            <?= rating_label($h['rating']) ?>
            <?php if ($h['jumlah_ulasan'] !== null): ?><span class="chip"><?= number_format((int) $h['jumlah_ulasan'], 0, ',', '.') ?> ulasan</span><?php endif; ?>
            <span class="chip"><?= $h['sarapan'] === 'Tidak' ? 'Tanpa sarapan' : ($h['sarapan'] === 'All-in' ? 'All-inclusive' : 'Termasuk sarapan') ?></span>
        </div>
    </div>
</section>

<div class="wrap detail">
    <div class="detail__main">
        <section class="panel" id="panel-lokasi" data-hotel-lat="<?= $h['latitude'] ?? '' ?>" data-hotel-lng="<?= $h['longitude'] ?? '' ?>">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem">
                <h2 style="margin:0">Alamat &amp; Lokasi</h2>
                <span id="hotel-user-dist" style="display:none;background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;padding:3px 10px;border-radius:99px;font-size:.82rem;font-weight:700">
                    📍 <span id="dist-km-val"></span> dari lokasi Anda
                </span>
            </div>
            <p class="addr"><?= esc($h['alamat']) ?>, Medan, Sumatera Utara</p>
            <?php if (! empty($h['latitude']) && ! empty($h['longitude'])): ?>
                <p class="small muted" style="margin-top:-.4rem;margin-bottom:.8rem">
                    Koordinat GPS: <code><?= number_format((float) $h['latitude'], 6) ?>, <?= number_format((float) $h['longitude'], 6) ?></code>
                </p>
            <?php endif; ?>
            <?php if (! empty($h['latitude']) && ! empty($h['longitude'])): ?>
                <div id="hotel-map" style="width:100%;height:280px;border-radius:14px;border:1px solid #e2e8f0;margin:0 0 1.1rem;background:#eee8d8;overflow:hidden;"></div>
            <?php else: ?>
                <div style="width:100%;height:120px;border-radius:14px;border:1px dashed #cbd5e1;background:#f8fafc;display:flex;align-items:center;justify-content:center;margin:0 0 1.1rem">
                    <span class="muted small">Koordinat belum tersedia untuk hotel ini.</span>
                </div>
            <?php endif; ?>
            <div class="actions" style="margin-top:.8rem;display:flex;flex-wrap:wrap;gap:.6rem">
                <a class="btn" href="<?= esc(peta_url($h), 'attr') ?>" target="_blank" rel="noopener">Buka di Google Maps</a>
                <button type="button" id="btn-cek-jarak-hotel" class="btn btn--gps btn--sm" onclick="cekJarakKeHotel()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/><circle cx="12" cy="12" r="7"/></svg>
                    <span>Cek Jarak &amp; Rute dari Saya</span>
                </button>
                <a id="btn-rute-maps" class="btn btn--sm btn--ghost" style="display:none;color:#0284c7;border-color:#bae6fd" href="#" target="_blank" rel="noopener">
                    🧭 Buka Navigasi Rute Langsung
                </a>
                <?php if ($h['link_tripadvisor']): ?>
                    <a class="btn btn--ghost" href="<?= esc($h['link_tripadvisor'], 'attr') ?>" target="_blank" rel="noopener nofollow">Lihat di Tripadvisor</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel" id="fasilitas">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem">
                <h2 style="margin:0">📸 Foto &amp; Fasilitas Hotel</h2>
                <?php 
                $adminFasilitas = ! empty($h['foto_fasilitas']) ? (json_decode($h['foto_fasilitas'], true) ?: []) : [];
                $semuaFasilitas = [];
                foreach ($adminFasilitas as $af) {
                    if (! empty($af['url'])) {
                        $semuaFasilitas[] = [
                            'url'     => $af['url'],
                            'type'    => 'image',
                            'caption' => $af['caption'] ?? ('Fasilitas ' . $h['nama']),
                        ];
                    }
                }
                ?>
                <?php if (! empty($semuaFasilitas)): ?>
                    <span class="chip"><?= count($semuaFasilitas) ?> foto fasilitas</span>
                <?php endif; ?>
            </div>
            <p class="muted small" style="margin-top:0;margin-bottom:1rem">Dokumentasi foto fasilitas resmi (kamar, sarapan, kolam renang, toilet, dsb.) dari pihak pengelola hotel.</p>
            
            <?php if (! empty($semuaFasilitas)): ?>
                <div class="media-gallery">
                    <?php foreach ($semuaFasilitas as $sf): ?>
                        <div class="media-gallery__item">
                            <a href="<?= foto_url($sf['url']) ?>" class="media-img-link js-lightbox" data-gallery="fasilitas-utama" data-caption="Fasilitas <?= esc($h['nama']) ?> · <?= esc($sf['caption']) ?>" title="Klik untuk melihat foto">
                                <img src="<?= foto_url($sf['url']) ?>" alt="Fasilitas <?= esc($h['nama']) ?>" loading="lazy" onerror="this.style.display='none'">
                                <span class="media-badge media-badge--hotel">🏢 Pihak Hotel</span>
                            </a>
                            <div class="media-gallery__caption">
                                <span class="media-author">Dokumentasi Resmi</span>
                                <span class="badge" style="background:#e0f2fe;color:#0369a1;font-size:0.72rem;font-weight:700">Resmi</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background:#faf8f2;border:1.5px dashed var(--line);border-radius:12px;padding:1.2rem;text-align:center">
                    <p class="muted" style="margin:0">Belum ada foto fasilitas resmi yang ditambahkan untuk hotel ini.</p>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel" id="ulasan">
            <h2>Ulasan tamu</h2>
            <?php if ($h['reviewer']): ?>
                <p class="eyebrow">Dari Tripadvisor</p>
                <blockquote class="quote">
                    <p>“<?= esc($h['judul_ulasan']) ?>”</p>
                    <footer>
                        <?= esc($h['reviewer']) ?>
                        <?php if ($h['rating_ulasan']): ?> · <span class="stars"><?= str_repeat('★', (int) $h['rating_ulasan']) ?></span><?php endif; ?>
                        <?php if ($h['tanggal_ulasan']): ?> · <?= esc($h['tanggal_ulasan']) ?><?php endif; ?>
                    </footer>
                </blockquote>
            <?php endif; ?>

            <p class="eyebrow" style="margin-top:1.5rem">Dari pengunjung Singgah Medan
                <?php if ($ringkasan['jumlah']): ?>· <?= number_format($ringkasan['rata'], 1) ?> ★ (<?= $ringkasan['jumlah'] ?>)<?php endif; ?></p>
            <?php if ($ulasan): ?>
                <?php foreach ($ulasan as $r): ?>
                    <div class="rev">
                        <div class="rev__top">
                            <strong><?= esc($r['penulis']) ?></strong>
                            <span class="stars"><?= str_repeat('★', (int) $r['rating']) ?><span class="stars--off"><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></span>
                            <span class="muted small"><?= tgl_id($r['created_at']) ?></span>
                        </div>
                        <?php if ($r['judul']): ?><p class="rev__t"><?= esc($r['judul']) ?></p><?php endif; ?>
                        <p><?= nl2br(esc($r['isi'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="muted">Belum ada ulasan dari pengunjung. Jadilah yang pertama!</p>
            <?php endif; ?>

            <div style="margin-top:2rem;border-top:1px solid var(--line);padding-top:1.5rem">
            <?php if ($u): ?>
                <?php if ($ulasanSaya): ?>
                    <!-- Kartu ulasan milik pengguna (Hanya 1 ulasan) -->
                    <div class="my-review-card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.7rem">
                            <div>
                                <span class="chip" style="background:#0f766e;color:#fff;font-weight:700">✓ Ulasan Anda</span>
                                <p class="muted small" style="margin:.4rem 0 0">Setiap pengguna hanya dapat memberikan 1 ulasan untuk penginapan ini. Anda dapat mengedit ulasan ini kapan saja.</p>
                            </div>
                            <div style="display:flex;gap:.5rem;align-items:center">
                                <button type="button" class="btn btn--sm" onclick="toggleEditUlasan()">✏️ Edit Ulasan</button>
                                <form method="post" action="<?= site_url('penginapan/' . $h['id'] . '/ulasan/hapus') ?>" onsubmit="return confirm('Apakah Anda yakin ingin menghapus ulasan ini?')">
                                    <?= token_field() ?>
                                    <button type="submit" class="btn btn--sm btn--ghost" style="color:#dc2626;border-color:#fca5a5">🗑️ Hapus</button>
                                </form>
                            </div>
                        </div>

                        <div style="margin-top:1rem;background:#fff;border-radius:10px;padding:1rem;border:1px solid #bbf7d0">
                            <div class="rev__top">
                                <strong><?= esc($u['nama']) ?></strong>
                                <span class="stars"><?= str_repeat('★', (int) $ulasanSaya['rating']) ?><span class="stars--off"><?= str_repeat('★', 5 - (int) $ulasanSaya['rating']) ?></span></span>
                                <span class="muted small"><?= tgl_id($ulasanSaya['created_at']) ?></span>
                            </div>
                            <?php if (! empty($ulasanSaya['judul'])): ?>
                                <p class="rev__t"><?= esc($ulasanSaya['judul']) ?></p>
                            <?php endif; ?>
                            <p><?= nl2br(esc($ulasanSaya['isi'])) ?></p>
                        </div>
                    </div>

                    <!-- Formulir Edit Ulasan (Toggle) -->
                    <form id="form-edit-ulasan" class="form" method="post" action="<?= site_url('penginapan/' . $h['id'] . '/ulasan') ?>" style="display:<?= session('error') ? 'flex' : 'none' ?>;background:#fbfbfb;border:1.5px solid var(--teal);padding:1.3rem;border-radius:14px">
                        <?= token_field() ?>
                        <div style="display:flex;justify-content:space-between;align-items:center">
                            <h3 style="margin:0;color:var(--teal)">Edit Ulasan Anda</h3>
                            <button type="button" class="btn btn--sm btn--ghost" onclick="toggleEditUlasan()">✕ Batal</button>
                        </div>
                        <?php $rt = (int) (old('rating') ?: ($ulasanSaya['rating'] ?? 0)); ?>
                        <label>Rating Bintang
                            <div class="starpick" role="radiogroup" aria-label="Rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" id="st_edit_<?= $i ?>" name="rating" value="<?= $i ?>" <?= $rt === $i ? 'checked' : '' ?> required><label for="st_edit_<?= $i ?>" title="<?= $i ?> bintang">★</label>
                                <?php endfor; ?>
                            </div>
                        </label>
                        <label>Judul Ulasan (opsional)
                            <input type="text" name="judul" maxlength="150" value="<?= esc(old('judul', $ulasanSaya['judul'] ?? '')) ?>" placeholder="Contoh: Menginap yang sangat nyaman!">
                        </label>
                        <label>Isi Ulasan Pengalaman Menginap
                            <textarea name="isi" rows="4" minlength="10" maxlength="2000" required><?= esc(old('isi', $ulasanSaya['isi'] ?? '')) ?></textarea>
                        </label>

                        <div style="display:flex;gap:.7rem;margin-top:.5rem">
                            <button class="btn" type="submit">Simpan Perubahan Ulasan</button>
                            <button class="btn btn--ghost" type="button" onclick="toggleEditUlasan()">Batal</button>
                        </div>
                    </form>
                <?php else: ?>
                    <!-- Formulir Tulis Ulasan Baru -->
                    <form class="form" method="post" action="<?= site_url('penginapan/' . $h['id'] . '/ulasan') ?>">
                        <?= token_field() ?>
                        <h3>Tulis Ulasan Pengalaman Menginap</h3>
                        <p class="muted small" style="margin-top:-.3rem">Bagikan pengalaman menginapmu untuk membantu wisatawan lain.</p>
                        <?php $rt = (int) old('rating', 0); ?>
                        <label>Rating Bintang
                            <div class="starpick" role="radiogroup" aria-label="Rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" id="st<?= $i ?>" name="rating" value="<?= $i ?>" <?= $rt === $i ? 'checked' : '' ?> required><label for="st<?= $i ?>" title="<?= $i ?> bintang">★</label>
                                <?php endfor; ?>
                            </div>
                        </label>
                        <label>Judul Ulasan (opsional)
                            <input type="text" name="judul" maxlength="150" value="<?= esc(old('judul')) ?>" placeholder="Contoh: Kamar luas, sarapan enak!">
                        </label>
                        <label>Ceritakan Pengalamanmu
                            <textarea name="isi" rows="4" minlength="10" maxlength="2000" placeholder="Bagaimana kondisi kamar, pelayanan, dan fasilitas hotel selama kamu menginap?" required><?= esc(old('isi')) ?></textarea>
                        </label>
                        <div>
                            <button class="btn" type="submit">Kirim Ulasan</button>
                        </div>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted"><a class="link" href="<?= site_url('masuk') ?>">Masuk</a> atau <a class="link" href="<?= site_url('daftar') ?>">daftar</a> untuk menulis ulasan.</p>
            <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.4rem">
                <h2 style="margin:0">Kuliner Terdekat di Sekitar Hotel</h2>
                <?php if ($kuliner): ?>
                    <span class="chip" style="background:#ffedd5;color:#9a3412;font-size:.78rem;font-weight:700"><?= count($kuliner) ?> Tempat Rekomendasi</span>
                <?php endif; ?>
            </div>
            <p class="muted small" style="margin-top:0;margin-bottom:1.1rem">
                Tempat makan terdekat dari hotel <?= esc($h['nama']) ?><?= ! empty($h['latitude']) ? ' dihitung dari jarak koordinat lokasi GPS' : ' di kawasan ' . esc($h['kecamatan'] ?? '') ?>:
            </p>
            <?php if ($kuliner): ?>
                <div class="food"><?php foreach ($kuliner as $k) { echo kuliner_card($k); } ?></div>
                <p style="margin-top:1.2rem"><a class="link" href="<?= site_url('kuliner' . (! empty($h['kecamatan']) ? '?kecamatan=' . rawurlencode($h['kecamatan']) : '')) ?>">Lihat semua kuliner di kecamatan ini →</a></p>
            <?php else: ?>
                <p class="muted"><?= $kulinerAktif
                    ? 'Belum ada data kuliner untuk kecamatan ini, atau server kelompok kuliner belum dapat dihubungi.'
                    : 'Bagian ini akan terisi otomatis setelah API kelompok kuliner dihubungkan (lihat halaman API).' ?></p>
            <?php endif; ?>
        </section>

        <section class="panel" id="tanya">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem">
                <h2 style="margin:0">💬 Tanya Jawab Seputar Hotel</h2>
                <?php if (! empty($inquiries)): ?>
                    <span class="chip"><?= count($inquiries) ?> Pertanyaan</span>
                <?php endif; ?>
            </div>
            <p class="muted small" style="margin-top:0;margin-bottom:1.2rem">Punya pertanyaan seputar fasilitas, jam operasional, atau aturan hotel? Tanyakan di sini dan pihak hotel atau sesama pengunjung dapat menjawab!</p>

            <!-- Form Ajukan Pertanyaan Baru -->
            <form id="form-tanya" class="form" method="post" action="<?= site_url('penginapan/' . $h['id'] . '/tanya') ?>" style="background:#f8fafc;padding:1.2rem;border-radius:12px;border:1px solid #e2e8f0;margin-bottom:1.8rem">
                <?= token_field() ?>
                <input type="hidden" name="submit_token" value="<?= esc(bin2hex(random_bytes(16))) ?>">
                <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                <h3 style="margin-top:0;font-size:1.05rem;color:var(--teal)">Ajukan Pertanyaan Baru</h3>
                <?php if (! $u): ?>
                    <p class="muted small" style="margin:0 0 .6rem">Mengajukan pertanyaan sebagai <strong>Anonymous</strong> (Tamu).</p>
                <?php endif; ?>
                <label style="margin-bottom:.6rem">Pertanyaan Anda
                    <textarea name="pertanyaan" rows="2" minlength="5" maxlength="1000" required placeholder="Contoh: Apakah sarapan pagi tersedia menu halal? Jam berapa kolam renang buka?"><?= old('pertanyaan') ?></textarea>
                </label>
                <div>
                    <button id="btn-kirim-tanya" class="btn btn--sm" type="submit">Kirim Pertanyaan</button>
                </div>
            </form>

            <!-- Daftar Pertanyaan & Jawaban (Q&A) -->
            <?php if (! empty($inquiries)): ?>
                <div class="qna-list" style="display:flex;flex-direction:column;gap:1.2rem">
                    <?php foreach ($inquiries as $inq): ?>
                        <?php 
                        $jawabanList = json_decode($inq['jawaban'] ?? '[]', true) ?: [];
                        // Sertakan juga balasan_admin legasi jika belum tercatat di array jawaban
                        if (! empty($inq['balasan_admin'])) {
                            $alreadyInList = false;
                            foreach ($jawabanList as $jl) {
                                if (($jl['isi'] ?? '') === $inq['balasan_admin']) {
                                    $alreadyInList = true;
                                    break;
                                }
                            }
                            if (! $alreadyInList) {
                                array_unshift($jawabanList, [
                                    'id'         => 'admin_legacy',
                                    'user_id'    => null,
                                    'nama'       => 'Pengelola Hotel / Admin',
                                    'role'       => 'admin',
                                    'isi'        => $inq['balasan_admin'],
                                    'created_at' => $inq['dibalas_at'] ?? $inq['updated_at'],
                                ]);
                            }
                        }
                        ?>
                        <?php 
                        $canManageInq = $u && ((int) ($inq['user_id'] ?? 0) === (int) $u['id'] || ($u['role'] ?? '') === 'admin');
                        ?>
                        <article class="qna-item" style="border:1px solid #e2e8f0;border-radius:12px;padding:1.1rem;background:#ffffff">
                            <div style="display:flex;align-items:flex-start;gap:.8rem;margin-bottom:.6rem">
                                <div style="width:36px;height:36px;border-radius:50%;background:#e0f2fe;color:#0369a1;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;flex-shrink:0">
                                    <?= esc(strtoupper(substr($inq['nama'], 0, 1) ?: 'Q')) ?>
                                </div>
                                <div style="flex:1">
                                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.3rem">
                                        <strong style="color:var(--text)"><?= esc($inq['nama']) ?></strong>
                                        <div style="display:flex;align-items:center;gap:.4rem">
                                            <span class="muted small"><?= tgl_id($inq['created_at']) ?></span>
                                            <?php if ($canManageInq): ?>
                                                <button type="button" class="btn btn--xs btn--ghost" onclick="toggleEditInq(<?= $inq['id'] ?>)" title="Edit Pertanyaan">✏️ Edit</button>
                                                <form method="post" action="<?= site_url('tanya/' . $inq['id'] . '/hapus') ?>" style="display:inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pertanyaan ini?')">
                                                    <?= token_field() ?>
                                                    <button type="submit" class="btn btn--xs btn--ghost" style="color:#dc2626;border-color:#fca5a5" title="Hapus Pertanyaan">🗑️ Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <p id="inq-text-<?= $inq['id'] ?>" style="margin:.3rem 0 0;font-size:.98rem;color:#1e293b;font-weight:500;line-height:1.45"><?= nl2br(esc($inq['pesan'] ?: '(Pertanyaan kosong)')) ?></p>
                                    <?php if ($canManageInq): ?>
                                        <form id="edit-inq-<?= $inq['id'] ?>" method="post" action="<?= site_url('tanya/' . $inq['id'] . '/edit') ?>" style="display:none;margin-top:.6rem;background:#f8fafc;padding:.7rem;border-radius:8px;border:1px solid #cbd5e1">
                                            <?= token_field() ?>
                                            <label style="font-size:.85rem;font-weight:600;display:block;margin-bottom:.3rem;color:var(--teal)">Edit Pertanyaan:</label>
                                            <textarea name="pertanyaan" rows="2" required minlength="5" maxlength="1000" style="width:100%;font-size:.9rem;padding:.5rem;border-radius:6px;border:1px solid #cbd5e1"><?= esc($inq['pesan']) ?></textarea>
                                            <div style="display:flex;justify-content:flex-end;gap:.4rem;margin-top:.4rem">
                                                <button type="button" class="btn btn--xs btn--ghost" onclick="toggleEditInq(<?= $inq['id'] ?>)">Batal</button>
                                                <button type="submit" class="btn btn--xs">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Daftar Jawaban -->
                            <?php if (! empty($jawabanList)): ?>
                                <div class="qna-answers" style="margin-left:2.8rem;margin-top:.8rem;display:flex;flex-direction:column;gap:.6rem;border-left:2px solid #cbd5e1;padding-left:1rem">
                                    <?php foreach ($jawabanList as $jw): ?>
                                        <?php 
                                        $isAdminJw = ($jw['role'] ?? '') === 'admin';
                                        $canManageJw = $u && ((int) ($jw['user_id'] ?? 0) === (int) $u['id'] || ($u['role'] ?? '') === 'admin');
                                        $jwKey = esc($jw['id'] ?? 'admin_legacy', 'attr');
                                        ?>
                                        <div style="background:<?= $isAdminJw ? '#f0fdf4' : '#f8fafc' ?>;border:1px solid <?= $isAdminJw ? '#bbf7d0' : '#e2e8f0' ?>;padding:.7rem .9rem;border-radius:8px">
                                            <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.2rem;flex-wrap:wrap">
                                                <strong style="font-size:.88rem;color:<?= $isAdminJw ? '#15803d' : '#334155' ?>"><?= esc($jw['nama']) ?></strong>
                                                <?php if ($isAdminJw): ?>
                                                    <span class="badge" style="background:#22c55e;color:#fff;font-size:.7rem;padding:.15rem .45rem">Admin / Pengelola</span>
                                                <?php else: ?>
                                                    <span class="badge" style="background:#64748b;color:#fff;font-size:.7rem;padding:.15rem .45rem">Pengunjung</span>
                                                <?php endif; ?>
                                                <?php if (! empty($jw['created_at'])): ?>
                                                    <span class="muted small" style="margin-left:auto"><?= tgl_id($jw['created_at']) ?></span>
                                                <?php endif; ?>
                                                <?php if ($canManageJw): ?>
                                                    <div style="display:inline-flex;gap:.3rem;margin-left:<?= empty($jw['created_at']) ? 'auto' : '.3rem' ?>">
                                                        <button type="button" class="btn btn--xs btn--ghost" onclick="toggleEditAns('<?= $jwKey ?>')" title="Edit Jawaban" style="padding:.1rem .35rem;font-size:.72rem">✏️ Edit</button>
                                                        <form method="post" action="<?= site_url('tanya/' . $inq['id'] . '/jawab/' . ($jw['id'] ?? 'admin_legacy') . '/hapus') ?>" style="display:inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jawaban ini?')">
                                                            <?= token_field() ?>
                                                            <button type="submit" class="btn btn--xs btn--ghost" style="padding:.1rem .35rem;font-size:.72rem;color:#dc2626;border-color:#fca5a5" title="Hapus Jawaban">🗑️</button>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <p id="ans-text-<?= $jwKey ?>" style="margin:0;font-size:.92rem;color:<?= $isAdminJw ? '#14532d' : '#1e293b' ?>;line-height:1.4"><?= nl2br(esc($jw['isi'])) ?></p>
                                            <?php if ($canManageJw): ?>
                                                <form id="edit-ans-<?= $jwKey ?>" method="post" action="<?= site_url('tanya/' . $inq['id'] . '/jawab/' . ($jw['id'] ?? 'admin_legacy') . '/edit') ?>" style="display:none;margin-top:.5rem;background:#ffffff;padding:.6rem;border-radius:6px;border:1px solid #cbd5e1">
                                                    <?= token_field() ?>
                                                    <label style="font-size:.82rem;font-weight:600;display:block;margin-bottom:.3rem;color:var(--teal)">Edit Jawaban:</label>
                                                    <textarea name="jawaban" rows="2" required minlength="3" maxlength="1500" style="width:100%;font-size:.88rem;padding:.4rem;border-radius:4px;border:1px solid #cbd5e1"><?= esc($jw['isi']) ?></textarea>
                                                    <div style="display:flex;justify-content:flex-end;gap:.3rem;margin-top:.4rem">
                                                        <button type="button" class="btn btn--xs btn--ghost" onclick="toggleEditAns('<?= $jwKey ?>')">Batal</button>
                                                        <button type="submit" class="btn btn--xs">Simpan Jawaban</button>
                                                    </div>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Formulir Jawab Pertanyaan -->
                            <div style="margin-left:2.8rem;margin-top:.8rem">
                                <?php if ($u): ?>
                                    <details style="margin-top:.4rem">
                                        <summary style="cursor:pointer;font-size:.85rem;font-weight:600;color:var(--teal)">💬 Beri Jawaban / Tanggapan</summary>
                                        <form method="post" action="<?= site_url('tanya/' . $inq['id'] . '/jawab') ?>" style="margin-top:.6rem;display:flex;flex-direction:column;gap:.4rem">
                                            <?= token_field() ?>
                                            <textarea name="jawaban" rows="2" required placeholder="Tulis jawabanmu untuk membantu penanya..." style="font-size:.9rem;padding:.5rem;border-radius:6px;border:1px solid #cbd5e1;width:100%"></textarea>
                                            <div style="display:flex;justify-content:flex-end">
                                                <button class="btn btn--sm" type="submit">Kirim Jawaban</button>
                                            </div>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    <p class="muted small" style="margin:0"><a class="link" href="<?= site_url('masuk') ?>">Masuk</a> untuk menjawab pertanyaan ini.</p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align:center;padding:2rem 1rem;background:#f8fafc;border-radius:12px;border:1px dashed #cbd5e1">
                    <p style="margin:0;font-size:1.05rem;color:#475569">Belum ada pertanyaan seputar hotel ini.</p>
                    <p class="muted small" style="margin:.3rem 0 0">Jadilah yang pertama mengajukan pertanyaan di formulir atas!</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="detail__side">
        <div class="panel panel--tight">
            <form method="post" action="<?= site_url('favorit/' . $h['id']) ?>">
                <?= token_field() ?>
                <button class="btn btn--block <?= $isFav ? '' : 'btn--ghost' ?>" type="submit"><?= $isFav ? '♥ Tersimpan di favorit' : '♡ Simpan ke favorit' ?></button>
            </form>
        </div>
        <?php if ($serupa): ?>
            <h2>Di kecamatan yang sama</h2>
            <?php foreach ($serupa as $s) { echo hotel_card($s); } ?>
        <?php endif; ?>
    </aside>
</div>

<!-- Modal Lightbox Galeri Foto -->
<div id="lightbox" class="lightbox" role="dialog" aria-modal="true" aria-hidden="true">
    <button class="lightbox__btn lightbox__close" id="lb-close" aria-label="Tutup pratinjau">✕</button>
    <div class="lightbox__counter" id="lb-counter"></div>
    <button class="lightbox__btn lightbox__prev" id="lb-prev" aria-label="Foto sebelumnya">❮</button>
    <div class="lightbox__content">
        <img class="lightbox__img" id="lb-img" src="" alt="Pratinjau foto fasilitas">
        <div class="lightbox__caption" id="lb-caption"></div>
    </div>
    <button class="lightbox__btn lightbox__next" id="lb-next" aria-label="Foto berikutnya">❯</button>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/leaflet/leaflet.js') ?>"></script>
<script>
// === Peta Hotel (Leaflet) ===
(function () {
    var mapEl = document.getElementById('hotel-map');
    if (!mapEl) return;
    var lat = parseFloat(mapEl.closest('[data-hotel-lat]')
        ? mapEl.closest('[data-hotel-lat]').getAttribute('data-hotel-lat')
        : '<?= (float) ($h['latitude'] ?? 0) ?>');
    var lng = parseFloat(mapEl.closest('[data-hotel-lat]')
        ? mapEl.closest('[data-hotel-lat]').getAttribute('data-hotel-lng')
        : '<?= (float) ($h['longitude'] ?? 0) ?>');
    if (!isFinite(lat) || !isFinite(lng) || (lat === 0 && lng === 0)) return;

    var hMap = L.map('hotel-map', { zoomControl: true, scrollWheelZoom: false }).setView([lat, lng], 16);

    var osmTile = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    });
    var cartoTile = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap &copy; CARTO'
    });

    // Coba OSM dulu, fallback ke Carto jika tile error
    var errCount = 0;
    osmTile.on('tileerror', function () {
        errCount++;
        if (errCount >= 3) { hMap.removeLayer(osmTile); cartoTile.addTo(hMap); }
    });
    osmTile.addTo(hMap);

    var hotelIcon = L.divIcon({
        className: '',
        html: '<div style="background:#0f766e;color:#fff;width:36px;height:36px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,.35);border:2px solid #fff"><span style="transform:rotate(45deg);font-size:17px;line-height:1">🏨</span></div>',
        iconSize: [36, 36],
        iconAnchor: [18, 36],
        popupAnchor: [0, -38]
    });

    L.marker([lat, lng], { icon: hotelIcon })
        .addTo(hMap)
        .bindPopup('<strong><?= esc($h['nama']) ?></strong><br><small><?= esc($h['alamat'] ?? '') ?></small>')
        .openPopup();

    setTimeout(function () { hMap.invalidateSize(); }, 300);
})();
function toggleEditUlasan() {
    var form = document.getElementById('form-edit-ulasan');
    if (!form) return;
    if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'flex';
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
        form.style.display = 'none';
    }
}

// Interaktif Lightbox Foto Fasilitas
(function () {
    var lb = document.getElementById('lightbox');
    if (!lb) return;
    var lbImg = document.getElementById('lb-img');
    var lbCaption = document.getElementById('lb-caption');
    var lbCounter = document.getElementById('lb-counter');
    var lbPrev = document.getElementById('lb-prev');
    var lbNext = document.getElementById('lb-next');
    var lbClose = document.getElementById('lb-close');

    var currentGallery = [];
    var currentIndex = 0;

    function openLightbox(galleryItems, index) {
        if (!galleryItems.length) return;
        currentGallery = galleryItems;
        currentIndex = index;
        updateLightbox();
        lb.classList.add('is-open');
        lb.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        lb.classList.remove('is-open');
        lb.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        lbImg.src = '';
    }

    function updateLightbox() {
        if (!currentGallery.length) return;
        var item = currentGallery[currentIndex];
        lbImg.style.opacity = '0';
        setTimeout(function () {
            lbImg.src = item.src;
            lbImg.alt = item.caption || 'Foto Fasilitas';
            lbImg.onload = function () {
                lbImg.style.opacity = '1';
            };
        }, 60);

        lbCaption.textContent = item.caption || '';

        if (currentGallery.length > 1) {
            lbCounter.style.display = 'block';
            lbCounter.textContent = (currentIndex + 1) + ' / ' + currentGallery.length;
            lbPrev.style.display = 'grid';
            lbNext.style.display = 'grid';
        } else {
            lbCounter.style.display = 'none';
            lbPrev.style.display = 'none';
            lbNext.style.display = 'none';
        }
    }

    function prevImage() {
        if (currentGallery.length <= 1) return;
        currentIndex = (currentIndex - 1 + currentGallery.length) % currentGallery.length;
        updateLightbox();
    }

    function nextImage() {
        if (currentGallery.length <= 1) return;
        currentIndex = (currentIndex + 1) % currentGallery.length;
        updateLightbox();
    }

    // Sambungkan ke semua tautan berkelas js-lightbox dengan deduplikasi URL
    document.querySelectorAll('.js-lightbox').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var gName = el.getAttribute('data-gallery') || 'default';
            var groupElements = Array.from(document.querySelectorAll('.js-lightbox[data-gallery="' + gName + '"]'));
            
            var items = [];
            var seen = new Set();
            var targetSrc = el.getAttribute('href');
            var targetIdx = 0;

            groupElements.forEach(function (elem) {
                var s = elem.getAttribute('href');
                if (!seen.has(s)) {
                    seen.add(s);
                    if (s === targetSrc) {
                        targetIdx = items.length;
                    }
                    items.push({
                        src: s,
                        caption: elem.getAttribute('data-caption') || ''
                    });
                }
            });

            openLightbox(items, targetIdx);
        });
    });

    lbClose.addEventListener('click', closeLightbox);
    lbPrev.addEventListener('click', function (e) { e.stopPropagation(); prevImage(); });
    lbNext.addEventListener('click', function (e) { e.stopPropagation(); nextImage(); });

    // Klik di area gelap luar gambar untuk menutup
    lb.addEventListener('click', function (e) {
        if (e.target === lb || e.target.classList.contains('lightbox__content')) {
            closeLightbox();
        }
    });

    // Navigasi keyboard (Panah Kiri, Panah Kanan, Escape)
    window.addEventListener('keydown', function (e) {
        if (!lb.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeLightbox();
        else if (e.key === 'ArrowLeft') prevImage();
        else if (e.key === 'ArrowRight') nextImage();
    });
})();

function toggleEditInq(id) {
    var form = document.getElementById('edit-inq-' + id);
    var text = document.getElementById('inq-text-' + id);
    if (!form) return;
    var isHidden = form.style.display === 'none' || form.style.display === '';
    form.style.display = isHidden ? 'block' : 'none';
    if (text) text.style.display = isHidden ? 'none' : 'block';
}

function toggleEditAns(id) {
    var form = document.getElementById('edit-ans-' + id);
    var text = document.getElementById('ans-text-' + id);
    if (!form) return;
    var isHidden = form.style.display === 'none' || form.style.display === '';
    form.style.display = isHidden ? 'block' : 'none';
    if (text) text.style.display = isHidden ? 'none' : 'block';
}

function cekJarakKeHotel() {
    var panel = document.getElementById('panel-lokasi');
    if (!panel) return;
    var hLat = parseFloat(panel.getAttribute('data-hotel-lat'));
    var hLng = parseFloat(panel.getAttribute('data-hotel-lng'));
    if (isNaN(hLat) || isNaN(hLng)) {
        alert('Hotel ini belum memiliki titik koordinat GPS.');
        return;
    }

    var btn = document.getElementById('btn-cek-jarak-hotel');
    var origText = btn.innerHTML;
    btn.innerHTML = '<span>Mendeteksi GPS...</span>';

    window.SinggahGPS.getLocation(function(pos) {
        btn.innerHTML = '<span>📍 Lokasi Terdeteksi</span>';
        var d = window.SinggahGPS.distance(pos.lat, pos.lng, hLat, hLng);
        var distEl = document.getElementById('hotel-user-dist');
        var valEl  = document.getElementById('dist-km-val');
        var ruteBtn = document.getElementById('btn-rute-maps');
        if (distEl && valEl) {
            valEl.textContent = window.SinggahGPS.formatDistance(d);
            distEl.style.display = 'inline-block';
        }
        if (ruteBtn) {
            ruteBtn.href = 'https://www.google.com/maps/dir/?api=1&origin=' + pos.lat + ',' + pos.lng + '&destination=' + hLat + ',' + hLng;
            ruteBtn.style.display = 'inline-flex';
        }
    }, function(err) {
        btn.innerHTML = origText;
        alert('Gagal mendeteksi lokasi GPS: ' + err.message);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    var formTanya = document.getElementById('form-tanya');
    if (formTanya) {
        formTanya.addEventListener('submit', function (e) {
            if (formTanya.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            formTanya.dataset.submitting = '1';
            var btn = document.getElementById('btn-kirim-tanya');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Mengirim...';
            }
        });
    }

    var cached = window.SinggahGPS.getCachedLocation();
    var panel  = document.getElementById('panel-lokasi');
    if (cached && panel) {
        var hLat = parseFloat(panel.getAttribute('data-hotel-lat'));
        var hLng = parseFloat(panel.getAttribute('data-hotel-lng'));
        if (!isNaN(hLat) && !isNaN(hLng)) {
            var d = window.SinggahGPS.distance(cached.lat, cached.lng, hLat, hLng);
            var distEl = document.getElementById('hotel-user-dist');
            var valEl  = document.getElementById('dist-km-val');
            var ruteBtn = document.getElementById('btn-rute-maps');
            if (distEl && valEl) {
                valEl.textContent = window.SinggahGPS.formatDistance(d);
                distEl.style.display = 'inline-block';
            }
            if (ruteBtn) {
                ruteBtn.href = 'https://www.google.com/maps/dir/?api=1&origin=' + cached.lat + ',' + cached.lng + '&destination=' + hLat + ',' + hLng;
                ruteBtn.style.display = 'inline-flex';
            }
        }
    }
});
</script>
<?= $this->endSection() ?>
