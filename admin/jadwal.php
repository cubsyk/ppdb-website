<?php
declare(strict_types=1);

$cssBase = '../';

require __DIR__ . '/../includes/auth.php';
require_admin();

$errors = [];

$pdo->exec("
    CREATE TABLE IF NOT EXISTS pengaturan_ppdb (
        kunci VARCHAR(50) PRIMARY KEY,
        nilai VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kuotaVal = max(0, (int)($_POST['kuota'] ?? 0));
    $fields = [
        'tahun_ajaran' => trim($_POST['tahun_ajaran'] ?? ''),
        'gelombang_1'  => trim($_POST['gelombang_1'] ?? ''),
        'observasi'    => trim($_POST['observasi'] ?? ''),
        'pengumuman'   => trim($_POST['pengumuman'] ?? ''),
        'kuota'        => (string)$kuotaVal,
    ];

    if ($fields['tahun_ajaran'] === '' || $fields['gelombang_1'] === '' || $fields['observasi'] === '' || $fields['pengumuman'] === '') {
        $errors[] = 'Semua kolom jadwal dan tahun ajaran wajib diisi.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO pengaturan_ppdb (kunci, nilai)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)
        ");
        foreach ($fields as $k => $v) {
            $stmt->execute([$k, $v]);
        }

        flash('success', 'Jadwal dan kuota pendaftaran berhasil diperbarui.');
        redirect('jadwal.php');
    }
}

$raw = $pdo->query("SELECT kunci, nilai FROM pengaturan_ppdb")->fetchAll(PDO::FETCH_KEY_PAIR);
$cfg = [
    'tahun_ajaran' => $raw['tahun_ajaran'] ?? '2026/2027',
    'gelombang_1'  => $raw['gelombang_1']  ?? '1 Jan - 30 Apr 2026',
    'observasi'    => $raw['observasi']    ?? '2 - 10 Mei 2026',
    'pengumuman'   => $raw['pengumuman']   ?? '15 Mei 2026',
    'kuota'        => $raw['kuota']        ?? '30',
];

$pageTitle = 'Atur Jadwal & Kuota - Admin';
$activePage = 'admin';

require __DIR__ . '/../includes/header.php';
?>

<style>
.ppdb-jadwal-page { padding: 28px 0 70px; background: #FBF7EF; min-height: calc(100vh - 90px); }
.ppdb-jadwal-page .container { max-width: 1040px; }
.jadwal-back { margin-bottom: 16px; }
.jadwal-back a {
    display: inline-flex; align-items: center; gap: 7px; padding: 10px 15px;
    border: 1px solid #E7DFCE; border-radius: 11px; background: #fff;
    color: #2F4538; font-size: 14px; font-weight: 800; text-decoration: none;
}
.jadwal-hero { margin-bottom: 22px; }
.jadwal-hero h1 { margin: 0; font-family: 'Fraunces', Georgia, serif; font-size: clamp(26px, 4vw, 36px); color: #2F4538; }
.jadwal-hero p { margin: 6px 0 0; color: #6B7060; font-size: 14px; }
.jadwal-alert { padding: 14px 18px; margin-bottom: 18px; border-radius: 13px; font-size: 14px; font-weight: 700; }
.jadwal-alert-success { background: #E7F1E4; border: 1px solid #CFE1CA; color: #315F3E; }
.jadwal-alert-error { background: #F8E7E4; border: 1px solid #EBCAC5; color: #B23C3C; }
.jadwal-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 22px; align-items: start; }
.jadwal-card { background: #FFFDF8; border: 1px solid #E2DAC8; border-radius: 20px; padding: 24px; }
.jadwal-field { margin-bottom: 16px; }
.jadwal-field label { display: block; font-size: 14px; font-weight: 800; color: #262A20; margin-bottom: 6px; }
.jadwal-field small { display: block; margin-top: 5px; color: #6B7060; font-size: 12px; }
.jadwal-field input {
    width: 100%; box-sizing: border-box; padding: 11px 14px;
    border: 1.5px solid #DCD3C0; border-radius: 12px; background: #fff; font-size: 15px; color: #262A20;
}
.jadwal-field input:focus { outline: none; border-color: #2F4538; }
.btn-simpan-jadwal {
    width: 100%; padding: 14px; border: 0; border-radius: 12px;
    background: #2F4538; color: #fff; font-size: 15px; font-weight: 800; cursor: pointer;
}
.btn-simpan-jadwal:hover { background: #3E5A48; }
.preview-box { background: #2F4538; color: #FFFDF8; border-radius: 22px; padding: 28px; }
.preview-eyebrow { font-size: 11px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; color: #C7D8CA; }
.preview-title { margin: 6px 0 20px; font-family: 'Fraunces', Georgia, serif; font-size: 30px; color: #fff; }
.preview-row {
    display: flex; justify-content: space-between; align-items: center;
    padding: 14px 0; border-top: 1px solid rgba(255,255,255,.14); font-size: 15px;
}
.preview-row span:first-child { color: #DCE6DE; }
.preview-row strong { color: #fff; }
@media (max-width: 820px) { .jadwal-grid { grid-template-columns: 1fr; } }
</style>

<section class="ppdb-jadwal-page">
    <div class="container">
        <div class="jadwal-back"><a href="index.php">&larr; Kembali ke Dashboard</a></div>

        <div class="jadwal-hero">
            <h1>Atur Jadwal, Tahun Ajaran & Kuota</h1>
            <p>Jika kuota pendaftar sudah penuh, formulir pendaftaran di halaman orang tua akan otomatis tertutup.</p>
        </div>

        <?php if ($m = flash('success')): ?>
            <div class="jadwal-alert jadwal-alert-success">✓ <?= e($m) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="jadwal-alert jadwal-alert-error">
                <?php foreach ($errors as $er): ?><div>⚠ <?= e($er) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="jadwal-grid">
            <form method="post" class="jadwal-card">
                <div class="jadwal-field">
                    <label>Tahun Ajaran</label>
                    <input type="text" name="tahun_ajaran" id="inTahun" value="<?= e($cfg['tahun_ajaran']) ?>" required>
                </div>

                <div class="jadwal-field">
                    <label>Kuota Maksimal Pendaftar (Siswa)</label>
                    <input type="number" name="kuota" id="inKuota" min="0" value="<?= e($cfg['kuota']) ?>" required>
                    <small>Isi <strong>0</strong> jika kuota tidak dibatasi.</small>
                </div>

                <div class="jadwal-field">
                    <label>Tanggal Gelombang 1</label>
                    <input type="text" name="gelombang_1" id="inGel1" value="<?= e($cfg['gelombang_1']) ?>" required>
                </div>

                <div class="jadwal-field">
                    <label>Tanggal Observasi</label>
                    <input type="text" name="observasi" id="inObs" value="<?= e($cfg['observasi']) ?>" required>
                </div>

                <div class="jadwal-field">
                    <label>Tanggal Pengumuman</label>
                    <input type="text" name="pengumuman" id="inPeng" value="<?= e($cfg['pengumuman']) ?>" required>
                </div>

                <button type="submit" class="btn-simpan-jadwal">Simpan Perubahan</button>
            </form>

            <div>
                <p style="margin:0 0 10px; font-size:13px; font-weight:800; color:#6B7060;">Tampilan di Halaman Depan:</p>
                <div class="preview-box">
                    <div class="preview-eyebrow">INFORMASI PENDAFTARAN</div>
                    <div class="preview-title">PPDB <span id="pvTahun"><?= e($cfg['tahun_ajaran']) ?></span></div>
                    <div class="preview-row"><span>Gelombang 1</span><strong id="pvGel1"><?= e($cfg['gelombang_1']) ?></strong></div>
                    <div class="preview-row"><span>Observasi</span><strong id="pvObs"><?= e($cfg['observasi']) ?></strong></div>
                    <div class="preview-row"><span>Pengumuman</span><strong id="pvPeng"><?= e($cfg['pengumuman']) ?></strong></div>
                    <div class="preview-row"><span>Kuota Siswa</span><strong id="pvKuota"><?= (int)$cfg['kuota'] > 0 ? (int)$cfg['kuota'] . ' Siswa' : 'Tidak Dibatasi' ?></strong></div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById('inTahun').addEventListener('input', e => document.getElementById('pvTahun').textContent = e.target.value);
document.getElementById('inGel1').addEventListener('input', e => document.getElementById('pvGel1').textContent = e.target.value);
document.getElementById('inObs').addEventListener('input', e => document.getElementById('pvObs').textContent = e.target.value);
document.getElementById('inPeng').addEventListener('input', e => document.getElementById('pvPeng').textContent = e.target.value);
document.getElementById('inKuota').addEventListener('input', e => {
    const val = parseInt(e.target.value || '0', 10);
    document.getElementById('pvKuota').textContent = val > 0 ? val + ' Siswa' : 'Tidak Dibatasi';
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>