<?= $this->extend('layout') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$foto = $k['foto'] ?? '';
$menus = is_array($liveDetail['menu'] ?? ($liveDetail['menus'] ?? null))
    ? ($liveDetail['menu'] ?? $liveDetail['menus'])
    : [];
$deskripsi = (string) ($liveDetail['deskripsi'] ?? '');
$telepon   = (string) ($liveDetail['telepon'] ?? ($liveDetail['no_hp'] ?? ''));
$infoHalal = (string) ($liveDetail['info_halal'] ?? '');
$jenis     = (string) ($liveDetail['jenis_masakan'] ?? '');
$gmapsUrl  = (string) ($liveDetail['google_maps_url'] ?? ($liveDetail['link_maps'] ?? ''));
if ($gmapsUrl === '') {
    $qMap     = ! empty($k['latitude']) && ! empty($k['longitude'])
        ? $k['latitude'] . ',' . $k['longitude']
        : $k['nama'] . ', ' . ($k['alamat'] ?? 'Medan');
    $gmapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($qMap);
}
?>

<section class="detail__hero <?= $foto !== '' ? 'detail__hero--has-cover' : '' ?>" style="--h: 158<?= $foto !== '' ? '; background-image: linear-gradient(to bottom, rgba(10,46,42,0.72), rgba(10,46,42,0.92)), url(\'' . esc($foto, 'attr') . '\'); background-size: cover; background-position: center;' : '' ?>">
    <div class="wrap">
        <a class="back" href="<?= site_url('kuliner') ?>">← Semua kuliner Medan</a>
        <?php if (! empty($k['kecamatan'])): ?><p class="eyebrow eyebrow--gold"><?= esc($k['kecamatan']) ?>, Medan</p><?php endif; ?>
        <h1><?= esc($k['nama']) ?></h1>
        <div class="detail__badges">
            <?php if ($k['rating'] !== null): ?><?= rating_label($k['rating']) ?><?php endif; ?>
            <?php if (! empty($k['kategori'])): ?><span class="chip"><?= esc($k['kategori']) ?></span><?php endif; ?>
            <?php if (! empty($k['harga'])): ?><span class="chip"><?= esc($k['harga']) ?></span><?php endif; ?>
            <?php if ($infoHalal !== ''): ?><span class="chip" style="background:#dcfce7;color:#166534"><?= esc($infoHalal) ?></span><?php endif; ?>
        </div>
    </div>
</section>

<div class="wrap detail">
    <div class="detail__main">
        <section class="panel">
            <h2 style="margin-top:0">Alamat &amp; Lokasi Restoran</h2>
            <p class="addr"><?= esc($k['alamat'] ?: 'Kota Medan, Sumatera Utara') ?></p>
            <?php if (! empty($k['latitude']) && ! empty($k['longitude'])): ?>
                <p class="small muted" style="margin-top:-.4rem;margin-bottom:.8rem">
                    Koordinat GPS: <code><?= number_format((float) $k['latitude'], 6) ?>, <?= number_format((float) $k['longitude'], 6) ?></code>
                </p>
                <div id="kuliner-map" data-lat="<?= (float) $k['latitude'] ?>" data-lng="<?= (float) $k['longitude'] ?>" style="width:100%;height:280px;border-radius:14px;border:1px solid #e2e8f0;margin:0 0 1rem;background:#eee8d8;overflow:hidden;"></div>
            <?php else: ?>
                <div style="width:100%;height:120px;border-radius:14px;border:1px dashed #cbd5e1;background:#f8fafc;display:flex;align-items:center;justify-content:center;margin:0 0 1rem">
                    <span class="muted small">Koordinat GPS belum tersedia untuk tempat kuliner ini.</span>
                </div>
            <?php endif; ?>
            <div class="actions" style="margin-top:.8rem;display:flex;flex-wrap:wrap;gap:.6rem">
                <a class="btn" href="<?= esc($gmapsUrl, 'attr') ?>" target="_blank" rel="noopener">Buka di Google Maps</a>
                <?php if (! empty($k['url'])): ?>
                    <a class="btn btn--ghost" href="<?= esc($k['url'], 'attr') ?>" target="_blank" rel="noopener">Lihat di Web Kelompok Kuliner ↗</a>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($deskripsi !== '' || ! empty($menus)): ?>
            <section class="panel">
                <h2 style="margin-top:0">🍽️ Informasi &amp; Daftar Menu</h2>
                <?php if ($deskripsi !== ''): ?>
                    <p style="line-height:1.65"><?= nl2br(esc($deskripsi)) ?></p>
                <?php endif; ?>
                <?php if (! empty($menus)): ?>
                    <div class="tblwrap" style="margin-top:1rem">
                        <table class="tbl">
                            <tr><th>Menu</th><th>Kategori</th><th>Harga</th></tr>
                            <?php foreach ($menus as $mn): ?>
                                <tr>
                                    <td><strong><?= esc($mn['nama'] ?? '-') ?></strong><?php if (! empty($mn['deskripsi'])): ?><br><span class="small muted"><?= esc($mn['deskripsi']) ?></span><?php endif; ?></td>
                                    <td><?= esc($mn['kategori'] ?? '-') ?></td>
                                    <td><?= isset($mn['harga']) && is_numeric($mn['harga']) ? 'Rp ' . number_format((int) $mn['harga'], 0, ',', '.') : esc($mn['harga'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="panel">
            <h2 style="margin-top:0">⭐ Ulasan Pengunjung Restoran<?= ! empty($ulasan) ? ' (' . count($ulasan) . ')' : '' ?></h2>
            <?php if (! empty($ulasan)): ?>
                <div class="reviews">
                    <?php foreach ($ulasan as $u): ?>
                        <article class="rev">
                            <div class="rev__top">
                                <strong><?= esc($u['pengguna'] ?? 'Pengunjung') ?></strong>
                                <span><?= rating_label($u['rating'] ?? null) ?></span>
                            </div>
                            <?php if (! empty($u['komentar'])): ?>
                                <p style="margin:.4rem 0 0"><?= nl2br(esc($u['komentar'])) ?></p>
                            <?php endif; ?>
                            <?php if (! empty($u['dibuat'])): ?>
                                <p class="small muted" style="margin:.35rem 0 0"><?= esc($u['dibuat']) ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php elseif (! empty($ulasanError)): ?>
                <p class="muted small" style="margin:0">Ulasan restoran belum dapat dimuat karena server Kelompok Kuliner sedang tidak aktif atau lambat merespons (<?= esc($ulasanError) ?>).</p>
            <?php else: ?>
                <p class="muted small" style="margin:0">Belum ada ulasan pengunjung untuk restoran ini di server Kelompok Kuliner.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.4rem">
                <h2 style="margin:0">🏨 Penginapan Terdekat di Sekitar Kuliner Ini</h2>
                <?php if ($hotels): ?>
                    <span class="chip"><?= count($hotels) ?> Hotel</span>
                <?php endif; ?>
            </div>
            <p class="muted small" style="margin-top:0;margin-bottom:1.1rem">
                Rekomendasi penginapan terdekat<?= ! empty($k['kecamatan']) ? ' di kawasan ' . esc($k['kecamatan']) : '' ?>:
            </p>
            <?php if ($hotels): ?>
                <div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(230px,1fr))">
                    <?php foreach ($hotels as $h): echo hotel_card($h); endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted">Belum ada penginapan terdekat yang tercatat di kawasan ini.</p>
            <?php endif; ?>
        </section>
    </div>

    <aside class="detail__side">
        <div class="panel">
            <h3 style="margin-top:0">Ringkasan Kuliner</h3>
            <dl style="display:grid;gap:.65rem;margin:0;font-size:.92rem">
                <div><dt class="small muted">Kategori</dt><dd style="margin:0;font-weight:600"><?= esc($k['kategori'] ?: '-') ?></dd></div>
                <?php if ($jenis !== ''): ?><div><dt class="small muted">Jenis Masakan</dt><dd style="margin:0;font-weight:600"><?= esc($jenis) ?></dd></div><?php endif; ?>
                <div><dt class="small muted">Kisaran Harga</dt><dd style="margin:0;font-weight:600"><?= esc($k['harga'] ?: '-') ?></dd></div>
                <div><dt class="small muted">Kecamatan</dt><dd style="margin:0;font-weight:600"><?= esc($k['kecamatan'] ?: '-') ?></dd></div>
                <?php if ($telepon !== ''): ?><div><dt class="small muted">Telepon</dt><dd style="margin:0;font-weight:600"><?= esc($telepon) ?></dd></div><?php endif; ?>
                <div><dt class="small muted">Sumber Data</dt><dd style="margin:0"><span class="chip">API Kelompok Kuliner</span></dd></div>
                <?php if (! empty($k['synced_at'])): ?><div><dt class="small muted">Terakhir Disinkronkan</dt><dd style="margin:0" class="small"><?= tgl_id($k['synced_at']) ?></dd></div><?php endif; ?>
            </dl>
        </div>
    </aside>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/leaflet/leaflet.js') ?>"></script>
<script>
(function () {
    var mapEl = document.getElementById('kuliner-map');
    if (!mapEl) return;
    var lat = parseFloat(mapEl.getAttribute('data-lat'));
    var lng = parseFloat(mapEl.getAttribute('data-lng'));
    if (!isFinite(lat) || !isFinite(lng) || (lat === 0 && lng === 0)) return;

    var kMap = L.map('kuliner-map', { zoomControl: true, scrollWheelZoom: false }).setView([lat, lng], 16);

    var osmTile = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    });
    var cartoTile = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap &copy; CARTO'
    });

    var errCount = 0;
    osmTile.on('tileerror', function () {
        errCount++;
        if (errCount >= 3) { kMap.removeLayer(osmTile); cartoTile.addTo(kMap); }
    });
    osmTile.addTo(kMap);

    var kulinerIcon = L.divIcon({
        className: '',
        html: '<div style="background:#b45309;color:#fff;width:36px;height:36px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,.35);border:2px solid #fff"><span style="transform:rotate(45deg);font-size:17px;line-height:1">🍽️</span></div>',
        iconSize: [36, 36],
        iconAnchor: [18, 36],
        popupAnchor: [0, -38]
    });

    L.marker([lat, lng], { icon: kulinerIcon })
        .addTo(kMap)
        .bindPopup('<strong><?= esc($k['nama'], 'js') ?></strong><br><small><?= esc($k['alamat'] ?? '', 'js') ?></small>')
        .openPopup();

    setTimeout(function () { kMap.invalidateSize(); }, 300);
})();
</script>
<?= $this->endSection() ?>

