<?php
declare(strict_types=1);

$cssBase = '../';

require __DIR__ . '/../includes/auth.php';
require_admin();

$user = current_user();

$stats = $pdo->query("
    SELECT
        COUNT(*) total,
        SUM(status='menunggu_verifikasi') menunggu,
        SUM(status='perlu_perbaikan') perbaikan,
        SUM(status='terverifikasi') terverifikasi,
        SUM(status='diterima') diterima,
        SUM(status='tidak_diterima') tidak_diterima,
        SUM(status='daftar_tunggu') tunggu,
        SUM(status='siswa_terdaftar') terdaftar
    FROM pendaftaran
")->fetch();

$pembayaranStats = $pdo->query("
    SELECT SUM(status='menunggu') menunggu
    FROM pembayaran
")->fetch();

$rows = $pdo->query("
    SELECT p.*, cs.nama_lengkap, u.nama AS nama_user
    FROM pendaftaran p
    LEFT JOIN calon_siswa cs ON cs.pendaftaran_id = p.id
    LEFT JOIN users u ON u.id = p.user_id
    ORDER BY p.updated_at DESC
    LIMIT 10
")->fetchAll();

$pageTitle = 'Dashboard Admin - TK Harapan Bunda';
$activePage = 'admin';

require __DIR__ . '/../includes/header.php';
?>

<style>
.ppdb-admin-page {
    padding: 28px 0 70px;
    background: #FBF7EF;
    min-height: calc(100vh - 90px);
}
.ppdb-admin-page .container {
    max-width: 1160px;
}

.admin-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 24px 28px;
    margin-bottom: 22px;
    border-radius: 20px;
    background: #2F4538;
    color: #FFFDF8;
    flex-wrap: wrap;
}
.admin-topbar-title span {
    display: block;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #C7D8CA;
    margin-bottom: 4px;
}
.admin-topbar-title h1 {
    margin: 0;
    font-family: "Fraunces", Georgia, serif;
    font-size: 28px;
    line-height: 1.15;
    color: #FFFDF8;
}
.admin-topbar-title p {
    margin: 5px 0 0;
    font-size: 13px;
    color: #DCE6DE;
}

.admin-nav-pills {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.admin-nav-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 16px;
    border-radius: 12px;
    background: rgba(255, 255, 255, .12);
    border: 1px solid rgba(255, 255, 255, .18);
    color: #FFFDF8;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;
    transition: .15s ease;
}
.admin-nav-btn:hover {
    background: rgba(255, 255, 255, .22);
}
.admin-nav-btn.highlight {
    background: #FFFDF8;
    color: #2F4538;
    border-color: #FFFDF8;
}
.admin-nav-btn.highlight:hover {
    background: #EEF4EC;
}
.admin-nav-btn.danger {
    background: rgba(178, 60, 60, .28);
    border-color: rgba(255, 180, 180, .3);
}
.admin-badge-notif {
    padding: 2px 7px;
    border-radius: 999px;
    background: #E1552E;
    color: #fff;
    font-size: 11px;
    font-weight: 900;
}

.admin-alert {
    padding: 13px 18px;
    margin-bottom: 20px;
    border-radius: 13px;
    background: #E7F1E4;
    border: 1px solid #CFE1D2;
    color: #315F3E;
    font-size: 14px;
    font-weight: 700;
}

.admin-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
.admin-kpi-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 20px;
    border-radius: 18px;
    background: #FFFDF8;
    border: 1.5px solid #E2DAC8;
    border-left: 5px solid var(--accent);
    text-decoration: none;
    transition: transform .15s ease, box-shadow .15s ease;
}
.admin-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(47, 69, 56, .07);
}
.admin-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.admin-kpi-label {
    font-size: 14px;
    font-weight: 800;
    color: #262A20;
}
.admin-kpi-tag {
    padding: 4px 9px;
    border-radius: 999px;
    background: var(--soft);
    color: var(--accent);
    font-size: 11px;
    font-weight: 800;
}
.admin-kpi-value {
    margin-top: 14px;
    font-family: "Fraunces", Georgia, serif;
    font-size: 34px;
    font-weight: 700;
    line-height: 1;
    color: var(--accent);
}

.admin-panel-card {
    background: #FFFDF8;
    border: 1px solid #E2DAC8;
    border-radius: 20px;
    overflow: hidden;
}
.admin-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 18px 22px;
    border-bottom: 1px solid #E7DFCE;
    flex-wrap: wrap;
}
.admin-panel-head h2 {
    margin: 0;
    font-family: "Fraunces", Georgia, serif;
    font-size: 20px;
    color: #2F4538;
}
.admin-panel-meta {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    font-size: 12px;
    color: #6B7060;
}
.admin-panel-meta a {
    color: #2F4538;
    font-weight: 800;
    text-decoration: none;
    padding: 6px 12px;
    border-radius: 9px;
    background: #F1F5EE;
}
.admin-panel-meta a:hover {
    background: #E2ECE0;
}

.admin-table-wrap {
    overflow-x: auto;
}
.admin-table {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
}
.admin-table th {
    padding: 12px 18px;
    background: #F7F2E7;
    border-bottom: 1px solid #E7DFCE;
    color: #6B7060;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .05em;
    text-align: left;
}
.admin-table td {
    padding: 14px 18px;
    border-bottom: 1px solid #EFE9DA;
    font-size: 13.5px;
    color: #262A20;
    vertical-align: middle;
}
.admin-table tbody tr:last-child td {
    border-bottom: 0;
}
.admin-table tbody tr:hover {
    background: #FCF9F2;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 800;
    white-space: nowrap;
}
.btn-periksa {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    background: #2F4538;
    color: #fff;
    font-size: 12.5px;
    font-weight: 800;
    text-decoration: none;
    white-space: nowrap;
}
.btn-periksa:hover {
    background: #3E5A48;
}

@media (max-width: 920px) {
    .admin-kpi-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 540px) {
    .admin-kpi-grid {
        grid-template-columns: 1fr;
    }
    .admin-topbar {
        padding: 20px;
    }
}
</style>

<section class="ppdb-admin-page">
    <div class="container">

        <div class="admin-topbar">
            <div class="admin-topbar-title">
                <span>Panel Admin PPDB</span>
                <h1>Halo, <?= e($user['nama']) ?></h1>
                <p>Total <?= (int)$stats['total'] ?> pendaftar · <?= (int)$stats['terverifikasi'] ?> berkas lengkap · <?= (int)$stats['tunggu'] ?> daftar tunggu</p>
            </div>

            <nav class="admin-nav-pills">
                <a href="pendaftar.php" class="admin-nav-btn highlight">Semua Pendaftar</a>
                <a href="pembayaran.php" class="admin-nav-btn">
                    Cek Pembayaran
                    <?php if ((int)$pembayaranStats['menunggu'] > 0): ?>
                        <span class="admin-badge-notif"><?= (int)$pembayaranStats['menunggu'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="jadwal.php" class="admin-nav-btn">Atur Jadwal</a>
                <a href="pengumuman.php" class="admin-nav-btn">Pengumuman</a>
                <a href="../logout.php" class="admin-nav-btn danger" onclick="return confirm('Keluar dari akun admin?')">Keluar</a>
            </nav>
        </div>

        <?php if ($m = flash('success')): ?>
            <div class="admin-alert">✓ <?= e($m) ?></div>
        <?php endif; ?>

        <div class="admin-kpi-grid">
            <a href="pendaftar.php?status=menunggu_verifikasi" class="admin-kpi-card" style="--accent:#C6820E; --soft:#FBF0DC;">
                <div class="admin-kpi-top">
                    <span class="admin-kpi-label">Perlu Dicek</span>
                    <span class="admin-kpi-tag">Baru</span>
                </div>
                <div class="admin-kpi-value"><?= (int)$stats['menunggu'] ?></div>
            </a>

            <a href="pendaftar.php?status=perlu_perbaikan" class="admin-kpi-card" style="--accent:#B23C3C; --soft:#F8E7E4;">
                <div class="admin-kpi-top">
                    <span class="admin-kpi-label">Perlu Perbaikan</span>
                    <span class="admin-kpi-tag">Revisi</span>
                </div>
                <div class="admin-kpi-value"><?= (int)$stats['perbaikan'] ?></div>
            </a>

            <a href="pendaftar.php?status=diterima" class="admin-kpi-card" style="--accent:#35618A; --soft:#E5EEF5;">
                <div class="admin-kpi-top">
                    <span class="admin-kpi-label">Diterima</span>
                    <span class="admin-kpi-tag">Lolos</span>
                </div>
                <div class="admin-kpi-value"><?= (int)$stats['diterima'] ?></div>
            </a>

            <a href="pendaftar.php?status=siswa_terdaftar" class="admin-kpi-card" style="--accent:#3F7E52; --soft:#E7F1E4;">
                <div class="admin-kpi-top">
                    <span class="admin-kpi-label">Siswa Resmi</span>
                    <span class="admin-kpi-tag">Selesai</span>
                </div>
                <div class="admin-kpi-value"><?= (int)$stats['terdaftar'] ?></div>
            </a>
        </div>

        <div class="admin-panel-card">
            <div class="admin-panel-head">
                <h2>Pendaftar Terbaru</h2>
                <div class="admin-panel-meta">
                    <span>Menampilkan 10 data terakhir</span>
                    <a href="pendaftar.php">Lihat Semua (<?= (int)$stats['total'] ?>) &rarr;</a>
                </div>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No. Daftar</th>
                            <th>Nama Anak</th>
                            <th>Program</th>
                            <th>Orang Tua</th>
                            <th>Status</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="6" style="text-align:center; padding:36px; color:#6B7060;">Belum ada data pendaftar.</td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $statusColors = [
                            'draft'               => ['text' => '#6B7060', 'bg' => '#F0EEE7'],
                            'menunggu_verifikasi' => ['text' => '#95650B', 'bg' => '#FBF0DC'],
                            'diterima'            => ['text' => '#35618A', 'bg' => '#E5EEF5'],
                            'tidak_diterima'      => ['text' => '#A83B3B', 'bg' => '#F8E7E4'],
                            'perlu_perbaikan'     => ['text' => '#A83B3B', 'bg' => '#F8E7E4'],
                            'siswa_terdaftar'     => ['text' => '#315F3E', 'bg' => '#E7F1E4'],
                            'terverifikasi'       => ['text' => '#356B45', 'bg' => '#E7F1E4'],
                            'daftar_tunggu'       => ['text' => '#95650B', 'bg' => '#FBF0DC'],
                        ];
                        ?>
                        <?php foreach ($rows as $r): ?>
                            <?php $st = $statusColors[$r['status']] ?? ['text' => '#6B7060', 'bg' => '#F0EEE7']; ?>
                            <tr>
                                <td><strong><?= e($r['nomor_pendaftaran']) ?></strong></td>
                                <td><strong><?= e($r['nama_lengkap'] ?? '-') ?></strong></td>
                                <td><?= e($r['program'] ?? '-') ?></td>
                                <td><?= e($r['nama_user'] ?? '-') ?></td>
                                <td>
                                    <span class="status-pill" style="color:<?= $st['text'] ?>; background:<?= $st['bg'] ?>;">
                                        ● <?= e(status_label($r['status'])) ?>
                                    </span>
                                </td>
                                <td style="text-align:right;">
                                    <a class="btn-periksa" href="detail.php?id=<?= (int)$r['id'] ?>">Periksa &rarr;</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>