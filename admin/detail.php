<?php
declare(strict_types=1);

$cssBase = '../';

require __DIR__ . '/../includes/auth.php';
require_admin();

$adminUser = current_user();
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    redirect('pendaftar.php');
}

/* Helper ubah nomor HP 08... menjadi link WhatsApp 628... */
function format_wa_link(?string $phone, string $namaAnak): string
{
    $digits = preg_replace('/\D+/', '', (string)$phone);
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }
    $text = urlencode("Assalamualaikum Bapak/Ibu, kami dari Admin PPDB TK Harapan Bunda ingin menginformasikan terkait pendaftaran ananda {$namaAnak}.");
    return "https://wa.me/{$digits}?text={$text}";
}

$stmt = $pdo->prepare("
    SELECT
        p.*,
        cs.nama_lengkap, cs.nama_panggilan, cs.tempat_lahir, cs.tanggal_lahir,
        cs.nik, cs.nomor_kk, cs.agama, cs.anak_ke, cs.jumlah_saudara,
        cs.berat_badan, cs.tinggi_badan, cs.lingkar_kepala,
        cs.penghasilan_orang_tua, cs.jarak_sekolah, cs.alamat AS cs_alamat,
        cs.jenis_kelamin,
        ot.nama_ayah, ot.tempat_lahir_ayah, ot.tanggal_lahir_ayah, ot.nik_ayah,
        ot.agama_ayah, ot.pendidikan_ayah, ot.pekerjaan_ayah, ot.no_hp_ayah,
        ot.nama_ibu, ot.tempat_lahir_ibu, ot.tanggal_lahir_ibu, ot.nik_ibu,
        ot.agama_ibu, ot.pendidikan_ibu, ot.pekerjaan_ibu, ot.no_hp_ibu,
        u.nama AS nama_user, u.email AS email_user
    FROM pendaftaran p
    LEFT JOIN calon_siswa cs ON cs.pendaftaran_id = p.id
    LEFT JOIN orang_tua ot ON ot.pendaftaran_id = p.id
    LEFT JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    flash('success', 'Data tidak ditemukan.');
    redirect('pendaftar.php');
}

$doks = $pdo->prepare("SELECT * FROM dokumen WHERE pendaftaran_id = ? ORDER BY uploaded_at DESC");
$doks->execute([$id]);
$dokumen = $doks->fetchAll();

$logs = $pdo->prepare("
    SELECT v.*, u.nama AS admin_nama
    FROM verifikasi v
    JOIN users u ON u.id = v.admin_id
    WHERE v.pendaftaran_id = ?
    ORDER BY v.created_at DESC
");
$logs->execute([$id]);
$riwayat = $logs->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    $hasil = trim($_POST['hasil_seleksi'] ?? '');

    if ($aksi === 'dok_status') {
        $dokId = (int)($_POST['dok_id'] ?? 0);
        $dokStat = $_POST['dok_status'] ?? '';
        $alasan = trim($_POST['alasan'] ?? '');

        if (!in_array($dokStat, ['menunggu', 'valid', 'tidak_valid'], true)) {
            $errors[] = 'Status dokumen tidak valid.';
        } elseif ($dokStat === 'tidak_valid' && $alasan === '') {
            $errors[] = 'Tuliskan alasan mengapa dokumen ditolak (misal: Foto buram / terpotong).';
        } else {
            $pdo->prepare("UPDATE dokumen SET status = ?, alasan = ? WHERE id = ? AND pendaftaran_id = ?")
                ->execute([$dokStat, $dokStat === 'tidak_valid' ? $alasan : null, $dokId, $id]);

            flash('success', $dokStat === 'valid' ? 'Dokumen ditandai VALID.' : 'Dokumen ditandai TIDAK VALID.');
            redirect("detail.php?id=$id#bagian-dokumen");
        }
    } elseif ($aksi === 'setujui') {
        $pdo->prepare("UPDATE pendaftaran SET status = 'terverifikasi', catatan_admin = ? WHERE id = ?")
            ->execute([$catatan !== '' ? $catatan : null, $id]);
        $pdo->prepare("INSERT INTO verifikasi (pendaftaran_id, admin_id, aksi, catatan) VALUES (?, ?, 'setujui', ?)")
            ->execute([$id, $adminUser['id'], $catatan !== '' ? $catatan : null]);

        flash('success', 'Berkas pendaftaran anak berhasil disetujui.');
        redirect("detail.php?id=$id");
    } elseif ($aksi === 'perbaikan') {
        if ($catatan === '') {
            $errors[] = 'Tuliskan apa yang harus diperbaiki oleh orang tua di kolom catatan.';
        } else {
            $pdo->prepare("UPDATE pendaftaran SET status = 'perlu_perbaikan', catatan_admin = ? WHERE id = ?")
                ->execute([$catatan, $id]);
            $pdo->prepare("INSERT INTO verifikasi (pendaftaran_id, admin_id, aksi, catatan) VALUES (?, ?, 'perbaikan', ?)")
                ->execute([$id, $adminUser['id'], $catatan]);

            flash('success', 'Permintaan perbaikan sudah dikirim ke orang tua.');
            redirect("detail.php?id=$id");
        }
    } elseif ($aksi === 'diterima') {
        $teksHasil = $hasil !== '' ? $hasil : 'Selamat! Ananda dinyatakan DITERIMA sebagai calon peserta didik baru di TK Harapan Bunda. Silakan lanjutkan pembayaran dan daftar ulang.';
        $pdo->prepare("UPDATE pendaftaran SET status = 'diterima', catatan_admin = ?, hasil_seleksi = ? WHERE id = ?")
            ->execute([$catatan !== '' ? $catatan : null, $teksHasil, $id]);
        $pdo->prepare("INSERT INTO verifikasi (pendaftaran_id, admin_id, aksi, catatan) VALUES (?, ?, 'hasil', ?)")
            ->execute([$id, $adminUser['id'], $catatan !== '' ? $catatan : null]);

        flash('success', 'Anak berhasil dinyatakan DITERIMA.');
        redirect("detail.php?id=$id");
    } elseif ($aksi === 'tidak_diterima') {
        $pdo->prepare("UPDATE pendaftaran SET status = 'tidak_diterima', catatan_admin = ? WHERE id = ?")
            ->execute([$catatan !== '' ? $catatan : null, $id]);
        $pdo->prepare("INSERT INTO verifikasi (pendaftaran_id, admin_id, aksi, catatan) VALUES (?, ?, 'tolak', ?)")
            ->execute([$id, $adminUser['id'], $catatan !== '' ? $catatan : null]);

        flash('success', 'Status diubah menjadi Tidak Diterima.');
        redirect("detail.php?id=$id");
    } elseif ($aksi === 'tunggu') {
        $pdo->prepare("UPDATE pendaftaran SET status = 'daftar_tunggu', catatan_admin = ? WHERE id = ?")
            ->execute([$catatan !== '' ? $catatan : null, $id]);
        $pdo->prepare("INSERT INTO verifikasi (pendaftaran_id, admin_id, aksi, catatan) VALUES (?, ?, 'tunggu', ?)")
            ->execute([$id, $adminUser['id'], $catatan !== '' ? $catatan : null]);

        flash('success', 'Anak dimasukkan ke Daftar Tunggu.');
        redirect("detail.php?id=$id");
    } else {
        $errors[] = 'Pilih salah satu tombol keputusan terlebih dahulu.';
    }
}

$pageTitle = 'Periksa Pendaftaran - Admin';
$activePage = 'admin';

$namaAnak = $r['nama_lengkap'] ?? 'Calon Siswa';
$waAyah = format_wa_link($r['no_hp_ayah'] ?? '', $namaAnak);
$waIbu = format_wa_link($r['no_hp_ibu'] ?? '', $namaAnak);

require __DIR__ . '/../includes/header.php';
?>

<style>
.ppdb-detail-page {
    --paper: #FBF7EF;
    --paper-line: #E7DFCE;
    --chalk: #2F4538;
    --leaf: #3E5A48;
    --ink: #262A20;
    --muted: #6B7060;
    --green: #3F7E52;
    --soft-green: #E7F1E4;
    --amber: #C6820E;
    --soft-amber: #FBF0DC;
    --berry: #B23C3C;
    --soft-berry: #F8E7E4;
    --blue: #35618A;
    --soft-blue: #E5EEF5;
    background: var(--paper);
    min-height: calc(100vh - 100px);
    padding: 26px 0 70px;
}
.ppdb-detail-page .container { max-width: 1120px; }

.detail-back { margin-bottom: 16px; }
.detail-back a {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 15px; background: #fff; border: 1px solid var(--paper-line);
    border-radius: 12px; color: var(--chalk); font-size: 14px; font-weight: 800; text-decoration: none;
}
.detail-back a:hover { border-color: var(--chalk); }

.detail-hero {
    background: var(--chalk); border-radius: 20px; padding: 24px 28px;
    color: #fff; margin-bottom: 20px;
    display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
}
.detail-hero h1 { margin: 4px 0; font-family: 'Fraunces', Georgia, serif; font-size: clamp(24px, 3.5vw, 34px); color: #fff; }
.detail-number { margin: 0; color: #D9E5D7; font-size: 14px; }
.detail-status {
    padding: 10px 18px; border-radius: 999px; background: #fff; color: var(--chalk);
    font-size: 13px; font-weight: 900;
}

.detail-alert { border-radius: 14px; padding: 14px 18px; margin-bottom: 16px; font-size: 14px; font-weight: 700; }
.detail-alert-error { background: var(--soft-berry); color: var(--berry); border: 1px solid #EBCAC5; }
.detail-alert-success { background: var(--soft-green); color: var(--green); border: 1px solid #CFE1CA; }

.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.detail-card {
    background: #fff; border: 1px solid var(--paper-line); border-radius: 18px;
    padding: 22px; box-shadow: 0 5px 18px rgba(47,69,56,.04);
}
.detail-card.full { grid-column: 1 / -1; }
.detail-card-head {
    margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--paper-line);
}
.detail-card-head h2 { margin: 0; color: var(--chalk); font-family: 'Fraunces', Georgia, serif; font-size: 21px; }
.detail-card-head p { margin: 3px 0 0; color: var(--muted); font-size: 13px; }

.detail-table { width: 100%; border-collapse: collapse; }
.detail-table tr + tr { border-top: 1px solid #F0EBDD; }
.detail-table td { padding: 10px 4px; vertical-align: middle; font-size: 14px; }
.detail-table td:first-child { width: 42%; color: var(--muted); font-weight: 700; }
.detail-table td:last-child { color: var(--ink); font-weight: 700; }

/* Tombol WhatsApp */
.btn-wa {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 999px;
    background: #25D366; color: #fff; font-size: 12px; font-weight: 800;
    text-decoration: none; margin-left: 8px;
}
.btn-wa:hover { background: #1EBE5D; }

/* Kartu Dokumen Ramah Guru TK */
.doc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); gap: 14px; }
.doc-box {
    border: 2px solid var(--paper-line); border-radius: 16px; padding: 16px;
    background: #FFFDF9; display: flex; flex-direction: column; justify-content: space-between; gap: 12px;
}
.doc-box.is-valid { border-color: #B7D8BE; background: #F7FBF7; }
.doc-box.is-invalid { border-color: #EBCAC5; background: #FDF7F6; }

.doc-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
.doc-title { font-size: 15px; font-weight: 900; color: var(--chalk); }
.doc-badge { padding: 5px 10px; border-radius: 999px; font-size: 11px; font-weight: 900; color: #fff; }

.btn-preview {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    width: 100%; padding: 11px; border-radius: 11px;
    border: 1.5px solid var(--chalk); background: #fff; color: var(--chalk);
    font-size: 13px; font-weight: 800; cursor: pointer;
}
.btn-preview:hover { background: var(--chalk); color: #fff; }

.doc-actions-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.btn-valid-1click {
    padding: 10px; border: 0; border-radius: 10px;
    background: var(--green); color: #fff; font-size: 13px; font-weight: 800; cursor: pointer;
}
.btn-valid-1click:hover { opacity: .92; }
.btn-invalid-trigger {
    padding: 10px; border: 1px solid #EBCAC5; border-radius: 10px;
    background: var(--soft-berry); color: var(--berry); font-size: 13px; font-weight: 800; cursor: pointer;
}
.btn-invalid-trigger:hover { background: var(--berry); color: #fff; }

.reject-box { display: none; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #EBCAC5; }
.reject-box.open { display: block; }
.reject-box input {
    width: 100%; box-sizing: border-box; padding: 9px 11px; margin-bottom: 8px;
    border: 1px solid #EBCAC5; border-radius: 9px; font-size: 13px;
}

/* Kartu Keputusan Besar (Pengganti Dropdown) */
.decision-options {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; margin-bottom: 16px;
}
.decision-option input[type="radio"] { display: none; }
.decision-option label {
    display: flex; flex-direction: column; gap: 4px;
    padding: 14px; border: 2px solid var(--paper-line); border-radius: 14px;
    background: #FFFDF9; cursor: pointer; transition: .15s ease; height: 100%; box-sizing: border-box;
}
.decision-option label strong { font-size: 14px; color: var(--ink); }
.decision-option label span { font-size: 12px; color: var(--muted); line-height: 1.4; }

.decision-option input:checked + label.opt-green { border-color: var(--green); background: var(--soft-green); }
.decision-option input:checked + label.opt-amber { border-color: var(--amber); background: var(--soft-amber); }
.decision-option input:checked + label.opt-blue  { border-color: var(--blue);  background: var(--soft-blue); }
.decision-option input:checked + label.opt-berry { border-color: var(--berry); background: var(--soft-berry); }

.detail-textarea {
    width: 100%; box-sizing: border-box; padding: 12px;
    border: 1px solid var(--paper-line); border-radius: 12px;
    font-family: inherit; font-size: 14px; margin-top: 6px;
}
.btn-submit-decision {
    margin-top: 14px; padding: 13px 24px; border: 0; border-radius: 12px;
    background: var(--chalk); color: #fff; font-size: 14px; font-weight: 800; cursor: pointer;
}
.btn-submit-decision:hover { background: var(--leaf); }

/* Modal Preview Dokumen */
.doc-modal {
    position: fixed; inset: 0; z-index: 9999; display: none;
    align-items: center; justify-content: center; padding: 16px;
    background: rgba(25, 30, 24, .75);
}
.doc-modal.active { display: flex; }
.doc-modal-box {
    width: 100%; max-width: 820px; max-height: 92vh;
    background: #fff; border-radius: 18px; overflow: hidden;
    display: flex; flex-direction: column;
}
.doc-modal-top {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 20px; background: var(--chalk); color: #fff;
}
.doc-modal-top h3 { margin: 0; font-size: 16px; }
.doc-modal-close {
    padding: 7px 14px; border: 0; border-radius: 9px;
    background: #fff; color: var(--chalk); font-weight: 900; cursor: pointer;
}
.doc-modal-body {
    padding: 16px; overflow: auto; text-align: center; background: #222; flex: 1;
}
.doc-modal-body img { max-width: 100%; max-height: 72vh; border-radius: 8px; }
.doc-modal-body iframe { width: 100%; height: 72vh; border: 0; background: #fff; }

@media (max-width: 800px) {
    .detail-grid { grid-template-columns: 1fr; }
}
</style>

<div class="ppdb-detail-page">
    <div class="container">

        <div class="detail-back">
            <a href="pendaftar.php">&larr; Kembali ke Daftar Anak</a>
        </div>

        <section class="detail-hero">
            <div>
                <p class="detail-number">No. Pendaftaran: <strong><?= e($r['nomor_pendaftaran'] ?? '-') ?></strong> · Program: <strong><?= e($r['program'] ?? '-') ?></strong></p>
                <h1><?= e($namaAnak) ?></h1>
            </div>
            <span class="detail-status">Status: <?= e(status_label($r['status'] ?? 'draft')) ?></span>
        </section>

        <?php if ($errors): ?>
            <div class="detail-alert detail-alert-error">
                <?php foreach ($errors as $er): ?><div>⚠ <?= e($er) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($m = flash('success')): ?>
            <div class="detail-alert detail-alert-success">✓ <?= e($m) ?></div>
        <?php endif; ?>

        <div class="detail-grid">

            <!-- 1. DOKUMEN PENDAFTARAN (PALING ATAS AGAR LANGSUNG DICEK) -->
            <section class="detail-card full" id="bagian-dokumen">
                <div class="detail-card-head">
                    <h2>Langkah 1: Periksa Berkas Foto / Dokumen</h2>
                    <p>Klik <strong>Lihat Dokumen</strong> untuk mengecek foto, lalu klik <strong>Valid</strong> atau <strong>Tidak Valid</strong>.</p>
                </div>

                <?php if (!$dokumen): ?>
                    <p style="color:var(--muted); text-align:center; padding:20px;">Orang tua belum mengunggah berkas dokumen.</p>
                <?php else: ?>
                    <div class="doc-grid">
                        <?php foreach ($dokumen as $dok): ?>
                            <?php
                            $st = $dok['status'] ?? 'menunggu';
                            $boxClass = $st === 'valid' ? 'is-valid' : ($st === 'tidak_valid' ? 'is-invalid' : '');
                            $badgeColor = $st === 'valid' ? '#3F7E52' : ($st === 'tidak_valid' ? '#B23C3C' : '#C6820E');
                            $badgeText = $st === 'valid' ? '✓ Valid' : ($st === 'tidak_valid' ? '✕ Tidak Valid' : 'Menunggu Dicek');
                            $fileUrl = '/file.php?f=' . urlencode($dok['path_file']);
                            $isPdf = strtolower(pathinfo($dok['path_file'], PATHINFO_EXTENSION)) === 'pdf';
                            ?>
                            <div class="doc-box <?= $boxClass ?>">
                                <div>
                                    <div class="doc-header">
                                        <span class="doc-title"><?= e($dok['jenis']) ?></span>
                                        <span class="doc-badge" style="background:<?= $badgeColor ?>"><?= $badgeText ?></span>
                                    </div>
                                    <?php if (!empty($dok['alasan'])): ?>
                                        <p style="margin:8px 0 0; font-size:12px; color:#B23C3C;"><strong>Catatan:</strong> <?= e($dok['alasan']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <button
                                        type="button"
                                        class="btn-preview"
                                        onclick="bukaModalDok(
                                            <?= htmlspecialchars(json_encode($dok['jenis']), ENT_QUOTES, 'UTF-8') ?>,
                                            <?= htmlspecialchars(json_encode($fileUrl), ENT_QUOTES, 'UTF-8') ?>,
                                            <?= $isPdf ? 'true' : 'false' ?>
                                        )"
                                    >
                                        Lihat Dokumen
                                    </button>

                                    <div class="doc-actions-row" style="margin-top:8px;">
                                        <!-- Form 1-Klik Valid -->
                                        <form method="post" style="margin:0;">
                                            <input type="hidden" name="aksi" value="dok_status">
                                            <input type="hidden" name="dok_id" value="<?= (int)$dok['id'] ?>">
                                            <input type="hidden" name="dok_status" value="valid">
                                            <button type="submit" class="btn-valid-1click" style="width:100%;">✓ Valid</button>
                                        </form>

                                        <!-- Tombol Buka Alasan Tolak -->
                                        <button type="button" class="btn-invalid-trigger" onclick="toggleRejectBox(<?= (int)$dok['id'] ?>)">
                                            ✕ Tidak Valid
                                        </button>
                                    </div>

                                    <form method="post" id="reject-box-<?= (int)$dok['id'] ?>" class="reject-box">
                                        <input type="hidden" name="aksi" value="dok_status">
                                        <input type="hidden" name="dok_id" value="<?= (int)$dok['id'] ?>">
                                        <input type="hidden" name="dok_status" value="tidak_valid">
                                        <input type="text" name="alasan" placeholder="Tulis alasannya (misal: Foto buram)" value="<?= e($dok['alasan'] ?? '') ?>" required>
                                        <button type="submit" class="btn-invalid-trigger" style="width:100%; background:#B23C3C; color:#fff;">Simpan Penolakan</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- 2. KEPUTUSAN VERIFIKASI (TOMBOL KARTU BESAR) -->
            <section class="detail-card full">
                <div class="detail-card-head">
                    <h2>Langkah 2: Tentukan Status Pendaftaran Anak</h2>
                    <p>Pilih salah satu kotak keputusan di bawah ini, lalu klik tombol <strong>Simpan Keputusan</strong>.</p>
                </div>

                <form method="post">
                    <div class="decision-options">
                        <div class="decision-option">
                            <input type="radio" name="aksi" id="opt_setujui" value="setujui">
                            <label for="opt_setujui" class="opt-green">
                                <strong>1. Berkas Lengkap (Terverifikasi)</strong>
                                <span>Semua data & foto dokumen sudah benar dan sesuai.</span>
                            </label>
                        </div>

                        <div class="decision-option">
                            <input type="radio" name="aksi" id="opt_perbaikan" value="perbaikan">
                            <label for="opt_perbaikan" class="opt-amber">
                                <strong>2. Minta Perbaikan</strong>
                                <span>Ada foto buram/data salah, minta orang tua memperbaiki.</span>
                            </label>
                        </div>

                        <div class="decision-option">
                            <input type="radio" name="aksi" id="opt_diterima" value="diterima">
                            <label for="opt_diterima" class="opt-blue">
                                <strong>3. Nyatakan Diterima</strong>
                                <span>Anak diterima di TK & bisa lanjut bayar daftar ulang.</span>
                            </label>
                        </div>

                        <div class="decision-option">
                            <input type="radio" name="aksi" id="opt_tunggu" value="tunggu">
                            <label for="opt_tunggu" class="opt-amber">
                                <strong>4. Daftar Tunggu</strong>
                                <span>Kuota kelas penuh, masukkan ke antrean cadangan.</span>
                            </label>
                        </div>

                        <div class="decision-option">
                            <input type="radio" name="aksi" id="opt_tolak" value="tidak_diterima">
                            <label for="opt_tolak" class="opt-berry">
                                <strong>5. Tidak Diterima</strong>
                                <span>Pendaftaran tidak dapat diterima tahun ini.</span>
                            </label>
                        </div>
                    </div>

                    <label style="font-size:14px; font-weight:800; color:var(--ink);">
                        Pesan / Catatan untuk Orang Tua <span style="font-weight:500; color:var(--muted);">(Wajib diisi jika memilih Minta Perbaikan)</span>
                        <textarea name="catatan" rows="3" class="detail-textarea" placeholder="Contoh: Mohon unggah ulang foto Kartu Keluarga yang lebih jelas."><?= e($r['catatan_admin'] ?? '') ?></textarea>
                    </label>

                    <div id="boxHasilSeleksi" style="display:none; margin-top:12px;">
                        <label style="font-size:14px; font-weight:800; color:var(--ink);">
                            Ucapan Pengumuman Diterima <span style="font-weight:500; color:var(--muted);">(Boleh dibiarkan bawaan)</span>
                            <textarea name="hasil_seleksi" rows="2" class="detail-textarea">Selamat! Ananda dinyatakan DITERIMA di TK Harapan Bunda. Silakan lanjutkan pembayaran dan daftar ulang.</textarea>
                        </label>
                    </div>

                    <button type="submit" class="btn-submit-decision">Simpan Keputusan</button>
                </form>
            </section>

            <!-- 3. DATA CALON SISWA -->
            <section class="detail-card">
                <div class="detail-card-head">
                    <h2>Data Calon Siswa</h2>
                    <p>Identitas anak sesuai formulir</p>
                </div>
                <table class="detail-table">
                    <tr><td>Nama Lengkap</td><td><?= e($r['nama_lengkap'] ?? '-') ?></td></tr>
                    <tr><td>Nama Panggilan</td><td><?= e($r['nama_panggilan'] ?? '-') ?></td></tr>
                    <tr><td>Tempat, Tgl Lahir</td><td><?= e($r['tempat_lahir'] ?? '-') ?>, <?= !empty($r['tanggal_lahir']) ? date('d/m/Y', strtotime($r['tanggal_lahir'])) : '-' ?></td></tr>
                    <tr><td>Jenis Kelamin</td><td><?= e($r['jenis_kelamin'] ?? '-') ?></td></tr>
                    <tr><td>NIK Anak</td><td><?= e($r['nik'] ?? '-') ?></td></tr>
                    <tr><td>Nomor KK</td><td><?= e($r['nomor_kk'] ?? '-') ?></td></tr>
                    <tr><td>Agama</td><td><?= e($r['agama'] ?? '-') ?></td></tr>
                    <tr><td>Anak Ke / Saudara</td><td>Anak ke-<?= e($r['anak_ke'] ?? '-') ?> dari <?= e($r['jumlah_saudara'] ?? '-') ?> bersaudara</td></tr>
                    <tr><td>BB / TB / LK</td><td><?= e($r['berat_badan'] ?? '-') ?> kg / <?= e($r['tinggi_badan'] ?? '-') ?> cm / <?= e($r['lingkar_kepala'] ?? '-') ?> cm</td></tr>
                    <tr><td>Alamat Rumah</td><td><?= nl2br(e($r['cs_alamat'] ?? '-')) ?></td></tr>
                </table>
            </section>

            <!-- 4. DATA ORANG TUA + TOMBOL WHATSAPP -->
            <section class="detail-card">
                <div class="detail-card-head">
                    <h2>Kontak & Data Orang Tua</h2>
                    <p>Klik tombol hijau untuk langsung mengirim pesan WhatsApp</p>
                </div>
                <table class="detail-table">
                    <tr><td>Nama Ayah</td><td><?= e($r['nama_ayah'] ?? '-') ?></td></tr>
                    <tr>
                        <td>HP / WA Ayah</td>
                        <td>
                            <?= e($r['no_hp_ayah'] ?? '-') ?>
                            <?php if ($waAyah): ?>
                                <a href="<?= e($waAyah) ?>" target="_blank" rel="noopener" class="btn-wa">Chat WA</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr><td>Pekerjaan Ayah</td><td><?= e($r['pekerjaan_ayah'] ?? '-') ?></td></tr>
                    <tr><td>Nama Ibu</td><td><?= e($r['nama_ibu'] ?? '-') ?></td></tr>
                    <tr>
                        <td>HP / WA Ibu</td>
                        <td>
                            <?= e($r['no_hp_ibu'] ?? '-') ?>
                            <?php if ($waIbu): ?>
                                <a href="<?= e($waIbu) ?>" target="_blank" rel="noopener" class="btn-wa">Chat WA</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr><td>Pekerjaan Ibu</td><td><?= e($r['pekerjaan_ibu'] ?? '-') ?></td></tr>
                    <tr><td>Penghasilan Ortu</td><td><?= e($r['penghasilan_orang_tua'] ?? '-') ?></td></tr>
                    <tr><td>Akun Pendaftar</td><td><?= e($r['nama_user'] ?? '-') ?> (<?= e($r['email_user'] ?? '-') ?>)</td></tr>
                </table>
            </section>

        </div>
    </div>
</div>

<!-- POP-UP MODAL PREVIEW DOKUMEN -->
<div id="modalPreviewDok" class="doc-modal" onclick="if(event.target===this) tutupModalDok()">
    <div class="doc-modal-box">
        <div class="doc-modal-top">
            <h3 id="modalDokJudul">Preview Dokumen</h3>
            <button type="button" class="doc-modal-close" onclick="tutupModalDok()">Tutup ✕</button>
        </div>
        <div class="doc-modal-body" id="modalDokKonten"></div>
    </div>
</div>

<script>
function bukaModalDok(judul, url, isPdf) {
    document.getElementById('modalDokJudul').textContent = judul;

    const body = document.getElementById('modalDokKonten');
    body.innerHTML = '';

    if (isPdf) {
        const iframe = document.createElement('iframe');
        iframe.src = url;
        iframe.title = judul;
        body.appendChild(iframe);
    } else {
        const img = document.createElement('img');
        img.src = url;
        img.alt = judul;

        img.onerror = function () {
            body.innerHTML = '<p style="color:white;padding:30px">Foto gagal dimuat. Periksa file dokumen atau akses penyimpanan.</p>';
        };

        body.appendChild(img);
    }

    document.getElementById('modalPreviewDok').classList.add('active');
}

function tutupModalDok() {
    document.getElementById('modalPreviewDok').classList.remove('active');
    document.getElementById('modalDokKonten').innerHTML = '';
}

function toggleRejectBox(id) {
    const el = document.getElementById('reject-box-' + id);
    if (el) el.classList.toggle('open');
}

document.querySelectorAll('input[name="aksi"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        document.getElementById('boxHasilSeleksi').style.display = (this.value === 'diterima') ? 'block' : 'none';
    });
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
