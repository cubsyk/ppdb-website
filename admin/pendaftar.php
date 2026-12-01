<?php
declare(strict_types=1);

$cssBase = '../';

require __DIR__ . '/../includes/auth.php';
require_admin();

/* Pastikan kolom tahun_ajaran tersedia di tabel pendaftaran */
try {
    $pdo->exec("ALTER TABLE pendaftaran ADD COLUMN tahun_ajaran VARCHAR(20) NULL");
} catch (Throwable $e) {
    // Abaikan jika sudah ada
}

/* Ambil tahun ajaran aktif dari pengaturan */
$cfgRaw = [];
try {
    $cfgRaw = $pdo->query("SELECT kunci, nilai FROM pengaturan_ppdb")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) {}
$tahunAktif = $cfgRaw['tahun_ajaran'] ?? '2026/2027';

/* Isi otomatis data lama yang tahun_ajaran-nya masih kosong */
$pdo->prepare("UPDATE pendaftaran SET tahun_ajaran = ? WHERE tahun_ajaran IS NULL OR tahun_ajaran = ''")->execute([$tahunAktif]);

/* Daftar tahun ajaran yang tersedia */
$tahunList = $pdo->query("SELECT DISTINCT tahun_ajaran FROM pendaftaran WHERE tahun_ajaran IS NOT NULL AND tahun_ajaran != '' ORDER BY tahun_ajaran DESC")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($tahunAktif, $tahunList, true)) {
    array_unshift($tahunList, $tahunAktif);
}

$filterTahun  = trim($_GET['tahun'] ?? $tahunAktif);
$filterStatus = trim($_GET['status'] ?? '');
$cari         = trim($_GET['q'] ?? '');

/* Hitung rekap per tahun ajaran yang dipilih */
$rekapStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'menunggu_verifikasi') AS menunggu,
        SUM(status = 'perlu_perbaikan') AS perbaikan,
        SUM(status = 'terverifikasi') AS terverifikasi,
        SUM(status IN ('diterima', 'siswa_terdaftar')) AS diterima,
        SUM(status = 'tidak_diterima') AS ditolak
    FROM pendaftaran
    WHERE (? = 'semua' OR tahun_ajaran = ?)
");
$rekapStmt->execute([$filterTahun, $filterTahun]);
$rekap = $rekapStmt->fetch();

/* Query daftar siswa */
$sql = "
    SELECT p.*, cs.nama_lengkap, cs.jenis_kelamin, ot.nama_ayah, ot.nama_ibu, ot.no_hp_ayah, ot.no_hp_ibu, u.nama AS nama_user
    FROM pendaftaran p
    LEFT JOIN calon_siswa cs ON cs.pendaftaran_id = p.id
    LEFT JOIN orang_tua ot ON ot.pendaftaran_id = p.id
    LEFT JOIN users u ON u.id = p.user_id
    WHERE 1=1
";
$params = [];

if ($filterTahun !== '' && $filterTahun !== 'semua') {
    $sql .= " AND p.tahun_ajaran = ?";
    $params[] = $filterTahun;
}
if ($filterStatus !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $filterStatus;
}
if ($cari !== '') {
    $sql .= " AND (p.nomor_pendaftaran LIKE ? OR cs.nama_lengkap LIKE ? OR u.nama LIKE ?)";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}

$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Data Pendaftar & Rekap - Admin';
$activePage = 'admin';

require __DIR__ . '/../includes/header.php';
?>

<style>
.ppdb-rekap-page { padding: 28px 0 70px; background: #FBF7EF; min-height: calc(100vh - 90px); }
.ppdb-rekap-page .container { max-width: 1180px; }

.rekap-topbar {
    display: flex; justify-content: space-between; align-items: center; gap: 16px;
    flex-wrap: wrap; margin-bottom: 20px;
}
.btn-back-rekap {
    display: inline-flex; align-items: center; gap: 7px; padding: 10px 15px;
    border: 1px solid #E7DFCE; border-radius: 11px; background: #fff;
    color: #2F4538; font-size: 14px; font-weight: 800; text-decoration: none;
}
.btn-print-rekap {
    display: inline-flex; align-items: center; gap: 8px; padding: 11px 18px;
    border: 0; border-radius: 11px; background: #2F4538; color: #fff;
    font-size: 14px; font-weight: 800; cursor: pointer;
}
.btn-print-rekap:hover { background: #3E5A48; }

.rekap-hero { margin-bottom: 20px; }
.rekap-hero h1 { margin: 0; font-family: 'Fraunces', Georgia, serif; font-size: clamp(26px, 4vw, 36px); color: #2F4538; }
.rekap-hero p { margin: 5px 0 0; color: #6B7060; font-size: 14px; }

/* Kartu Rekapitulasi */
.rekap-summary-grid {
    display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 20px;
}
.rekap-box {
    background: #FFFDF8; border: 1px solid #E2DAC8; border-radius: 15px; padding: 16px;
}
.rekap-box small { display: block; font-size: 12px; font-weight: 700; color: #6B7060; margin-bottom: 6px; }
.rekap-box strong { font-family: 'Fraunces', Georgia, serif; font-size: 26px; color: #2F4538; }

/* Bar Filter */
.filter-bar {
    display: flex; gap: 10px; flex-wrap: wrap; align-items: center;
    background: #FFFDF8; border: 1px solid #E2DAC8; border-radius: 16px;
    padding: 16px; margin-bottom: 18px;
}
.filter-bar select, .filter-bar input {
    padding: 10px 13px; border: 1.5px solid #DCD3C0; border-radius: 10px;
    background: #fff; font-size: 14px; color: #262A20;
}
.filter-bar button {
    padding: 10px 18px; border: 0; border-radius: 10px;
    background: #E1552E; color: #fff; font-size: 14px; font-weight: 800; cursor: pointer;
}

.rekap-card { background: #fff; border: 1px solid #E2DAC8; border-radius: 18px; overflow: hidden; }
.rekap-table-wrap { overflow-x: auto; }
.rekap-table { width: 100%; border-collapse: collapse; }
.rekap-table th {
    padding: 13px 16px; background: #F7F2E7; border-bottom: 1px solid #E7DFCE;
    color: #6B7060; font-size: 11px; font-weight: 800; text-transform: uppercase; text-align: left;
}
.rekap-table td { padding: 13px 16px; border-bottom: 1px solid #EFE9DA; font-size: 13.5px; color: #262A20; }

.print-header-only { display: none; }

@media (max-width: 850px) {
    .rekap-summary-grid { grid-template-columns: repeat(2, 1fr); }
}

/* MODE CETAK / PRINT */
@media print {
    header, footer, .rekap-topbar, .filter-bar, .col-aksi { display: none !important; }
    .ppdb-rekap-page { background: #fff !important; padding: 0 !important; }
    .print-header-only {
        display: block !important; text-align: center; margin-bottom: 18px;
        border-bottom: 2px solid #222; padding-bottom: 12px;
    }
    .rekap-hero { display: none !important; }
    .rekap-box { border: 1px solid #999 !important; box-shadow: none !important; }
    .rekap-card { border: 1px solid #999 !important; border-radius: 0 !important; }
    .rekap-table th, .rekap-table td { border: 1px solid #999 !important; padding: 8px !important; font-size: 12px !important; }
}
</style>

<section class="ppdb-rekap-page">
    <div class="container">

        <div class="print-header-only">
            <h2 style="margin:0;">LAPORAN REKAPITULASI PENDAFTARAN PESERTA DIDIK BARU (PPDB)</h2>
            <h3 style="margin:4px 0;">TK HARAPAN BUNDA</h3>
            <p style="margin:4px 0 0; font-size:13px;">
                Tahun Ajaran: <strong><?= e($filterTahun === 'semua' ? 'Semua Tahun Ajaran' : $filterTahun) ?></strong>
                · Dicetak pada: <?= date('d/m/Y H:i') ?> WIB
            </p>
        </div>

        <div class="rekap-topbar">
            <a href="index.php" class="btn-back-rekap">&larr; Kembali ke Dashboard</a>
            <button type="button" class="btn-print-rekap" onclick="window.print()">🖨 Cetak Laporan Rekap</button>
        </div>

        <div class="rekap-hero">
            <h1>Data Pendaftar & Rekap Tahunan</h1>
            <p>Filter berdasarkan tahun ajaran untuk melihat rekap jumlah siswa dan mencetak laporan.</p>
        </div>

        <!-- RINGKASAN REKAP -->
        <div class="rekap-summary-grid">
            <div class="rekap-box">
                <small>Total Pendaftar</small>
                <strong><?= (int)$rekap['total'] ?></strong>
            </div>
            <div class="rekap-box">
                <small>Menunggu Verifikasi</small>
                <strong style="color:#C6820E;"><?= (int)$rekap['menunggu'] ?></strong>
            </div>
            <div class="rekap-box">
                <small>Terverifikasi (Siap Bayar)</small>
                <strong style="color:#35618A;"><?= (int)$rekap['terverifikasi'] ?></strong>
            </div>
            <div class="rekap-box">
                <small>Diterima (Lunas)</small>
                <strong style="color:#3F7E52;"><?= (int)$rekap['diterima'] ?></strong>
            </div>
            <div class="rekap-box">
                <small>Tidak Diterima</small>
                <strong style="color:#B23C3C;"><?= (int)$rekap['ditolak'] ?></strong>
            </div>
        </div>

        <!-- FILTER TAHUN AJARAN & STATUS -->
        <form method="get" class="filter-bar">
            <select name="tahun" onchange="this.form.submit()">
                <option value="semua" <?= $filterTahun === 'semua' ? 'selected' : '' ?>>Semua Tahun Ajaran</option>
                <?php foreach ($tahunList as $th): ?>
                    <option value="<?= e($th) ?>" <?= $filterTahun === $th ? 'selected' : '' ?>>Tahun Ajaran <?= e($th) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="status" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="menunggu_verifikasi" <?= $filterStatus === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                <option value="perlu_perbaikan" <?= $filterStatus === 'perlu_perbaikan' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                <option value="terverifikasi" <?= $filterStatus === 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi (Siap Bayar)</option>
                <option value="diterima" <?= $filterStatus === 'diterima' ? 'selected' : '' ?>>Diterima</option>
                <option value="tidak_diterima" <?= $filterStatus === 'tidak_diterima' ? 'selected' : '' ?>>Tidak Diterima</option>
            </select>

            <input type="text" name="q" value="<?= e($cari) ?>" placeholder="Cari nama anak / no. daftar...">
            <button type="submit">Tampilkan</button>
        </form>

        <!-- TABEL DATA -->
        <div class="rekap-card">
            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Daftar</th>
                            <th>Tahun Ajaran</th>
                            <th>Nama Lengkap Anak</th>
                            <th>L/P</th>
                            <th>Program</th>
                            <th>Orang Tua / HP</th>
                            <th>Status</th>
                            <th class="col-aksi" style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="9" style="text-align:center; padding:32px; color:#6B7060;">Tidak ada data pendaftar pada filter ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $idx => $r): ?>
                            <?php
                            $stLabel = match ($r['status']) {
                                'menunggu_verifikasi' => 'Menunggu Verifikasi',
                                'perlu_perbaikan'     => 'Perlu Perbaikan',
                                'terverifikasi'       => 'Terverifikasi (Siap Bayar)',
                                'diterima', 'siswa_terdaftar' => 'Diterima',
                                'tidak_diterima'      => 'Tidak Diterima',
                                default               => ucfirst((string)$r['status']),
                            };
                            ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><strong><?= e($r['nomor_pendaftaran']) ?></strong></td>
                                <td><?= e($r['tahun_ajaran'] ?? '-') ?></td>
                                <td><strong><?= e($r['nama_lengkap'] ?? '-') ?></strong></td>
                                <td><?= ($r['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'L' : (($r['jenis_kelamin'] ?? '') === 'Perempuan' ? 'P' : '-') ?></td>
                                <td><?= e($r['program'] ?? '-') ?></td>
                                <td>
                                    <?= e($r['nama_ibu'] ?: ($r['nama_ayah'] ?: ($r['nama_user'] ?? '-'))) ?><br>
                                    <small style="color:#6B7060;"><?= e($r['no_hp_ibu'] ?: ($r['no_hp_ayah'] ?? '-')) ?></small>
                                </td>
                                <td><strong><?= e($stLabel) ?></strong></td>
                                <td class="col-aksi" style="text-align:right;">
                                    <a href="detail.php?id=<?= (int)$r['id'] ?>" style="padding:7px 12px; border-radius:8px; background:#2F4538; color:#fff; font-size:12px; font-weight:800; text-decoration:none;">Periksa</a>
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