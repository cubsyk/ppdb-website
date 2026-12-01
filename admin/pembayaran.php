<?php
declare(strict_types=1);

$cssBase = '../';

require __DIR__ . '/../includes/auth.php';
require_admin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');

    if ($aksi === 'konfirmasi' && $id > 0) {
        $stmtPid = $pdo->prepare("SELECT pendaftaran_id FROM pembayaran WHERE id = ?");
        $stmtPid->execute([$id]);
        $pid = (int)$stmtPid->fetchColumn();

        $pdo->prepare("UPDATE pembayaran SET status = 'dikonfirmasi', catatan_admin = ? WHERE id = ?")
            ->execute([$catatan !== '' ? $catatan : null, $id]);

        if ($pid > 0) {
            $teksHasil = 'Selamat! Pembayaran telah dikonfirmasi dan ananda dinyatakan DITERIMA sebagai peserta didik baru TK Harapan Bunda.';
            $pdo->prepare("UPDATE pendaftaran SET status = 'diterima', hasil_seleksi = ? WHERE id = ?")
                ->execute([$teksHasil, $pid]);
        }

        flash('success', 'Pembayaran dikonfirmasi dan status siswa otomatis menjadi DITERIMA!');
        redirect('pembayaran.php');
    } elseif ($aksi === 'tolak' && $id > 0) {
        if ($catatan === '') {
            $errors[] = 'Tuliskan alasan mengapa bukti transfer ditolak.';
        } else {
            $pdo->prepare("UPDATE pembayaran SET status = 'ditolak', catatan_admin = ? WHERE id = ?")
                ->execute([$catatan, $id]);
            flash('success', 'Pembayaran ditolak dan pemberitahuan dikirim ke orang tua.');
            redirect('pembayaran.php');
        }
    }
}

$bayars = $pdo->query("
    SELECT pb.*, p.nomor_pendaftaran, p.program, cs.nama_lengkap, u.nama AS nama_user
    FROM pembayaran pb
    JOIN pendaftaran p ON p.id = pb.pendaftaran_id
    LEFT JOIN calon_siswa cs ON cs.pendaftaran_id = p.id
    JOIN users u ON u.id = p.user_id
    ORDER BY FIELD(pb.status, 'menunggu', 'ditolak', 'dikonfirmasi'), pb.created_at DESC
")->fetchAll();

$pageTitle = 'Cek Pembayaran - Admin';
$activePage = 'admin';

require __DIR__ . '/../includes/header.php';
?>

<style>
.ppdb-payment-page {
    --paper: #FBF7EF; --paper-line: #E7DFCE; --chalk: #2F4538; --leaf: #3E5A48;
    --ink: #262A20; --muted: #6B7060; --green: #3F7E52; --soft-green: #E7F1E4;
    --amber: #C6820E; --soft-amber: #FBF0DC; --berry: #B23C3C; --soft-berry: #F8E7E4;
    min-height: calc(100vh - 100px); background: var(--paper); padding: 28px 0 60px;
}
.ppdb-payment-page .container { max-width: 1150px; }
.payment-back { margin-bottom: 16px; }
.payment-back a {
    display: inline-flex; align-items: center; gap: 7px; padding: 10px 15px;
    border: 1px solid var(--paper-line); border-radius: 11px; background: #fff;
    color: var(--chalk); font-size: 14px; font-weight: 800; text-decoration: none;
}
.payment-hero { margin-bottom: 20px; }
.payment-hero h1 { margin: 0; color: var(--chalk); font-family: 'Fraunces', Georgia, serif; font-size: clamp(28px, 4vw, 38px); }
.payment-hero p { margin: 6px 0 0; color: var(--muted); font-size: 14px; }
.payment-alert { padding: 14px 18px; margin-bottom: 16px; border-radius: 13px; font-size: 14px; font-weight: 700; }
.payment-alert-success { background: var(--soft-green); border: 1px solid #CFE1CA; color: var(--green); }
.payment-alert-error { background: var(--soft-berry); border: 1px solid #EBCAC5; color: var(--berry); }
.payment-card { overflow: hidden; border: 1px solid var(--paper-line); border-radius: 18px; background: #fff; }
.payment-table-wrap { overflow-x: auto; }
.payment-table { width: 100%; min-width: 850px; border-collapse: collapse; }
.payment-table th {
    padding: 13px 16px; background: var(--paper); border-bottom: 1px solid var(--paper-line);
    color: var(--muted); font-size: 11px; font-weight: 900; text-transform: uppercase; text-align: left;
}
.payment-table td { padding: 15px 16px; border-bottom: 1px solid #F0EBDD; font-size: 14px; vertical-align: middle; }
.payment-status { display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 999px; font-size: 11px; font-weight: 900; }
.st-waiting { background: var(--soft-amber); color: var(--amber); }
.st-confirmed { background: var(--soft-green); color: var(--green); }
.st-rejected { background: var(--soft-berry); color: var(--berry); }
.btn-cek-bukti { padding: 10px 15px; border: 0; border-radius: 10px; background: var(--chalk); color: #fff; font-size: 13px; font-weight: 800; cursor: pointer; }
.pay-modal { position: fixed; inset: 0; z-index: 9999; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(25, 30, 24, .75); }
.pay-modal.active { display: flex; }
.pay-modal-box { width: 100%; max-width: 900px; max-height: 92vh; background: #fff; border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; }
.pay-modal-top { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; background: var(--chalk); color: #fff; }
.pay-modal-top h3 { margin: 0; font-size: 16px; }
.pay-modal-close { padding: 7px 14px; border: 0; border-radius: 9px; background: #fff; color: var(--chalk); font-weight: 900; cursor: pointer; }
.pay-modal-grid { display: grid; grid-template-columns: 1.2fr 1fr; overflow: auto; }
.pay-modal-img { background: #222; padding: 16px; display: flex; align-items: center; justify-content: center; min-height: 320px; }
.pay-modal-img img { max-width: 100%; max-height: 65vh; border-radius: 8px; }
.pay-modal-img iframe { width: 100%; height: 65vh; border: 0; background: #fff; }
.pay-modal-panel { padding: 20px; display: flex; flex-direction: column; justify-content: space-between; gap: 14px; }
.pay-info-box { background: var(--paper); padding: 13px; border-radius: 12px; font-size: 13px; line-height: 1.6; }
@media (max-width: 760px) { .pay-modal-grid { grid-template-columns: 1fr; } }
</style>

<div class="ppdb-payment-page">
    <div class="container">
        <div class="payment-back"><a href="index.php">&larr; Kembali ke Dashboard</a></div>

        <section class="payment-hero">
            <h1>Cek Pembayaran Orang Tua</h1>
            <p>Konfirmasi bukti transfer di bawah ini akan otomatis mengubah status anak menjadi <strong>Diterima</strong>.</p>
        </section>

        <?php if ($m = flash('success')): ?>
            <div class="payment-alert payment-alert-success">✓ <?= e($m) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="payment-alert payment-alert-error"><?php foreach ($errors as $err): ?><div>⚠ <?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <section class="payment-card">
            <?php if (!$bayars): ?>
                <div style="padding:45px; text-align:center; color:var(--muted);">Belum ada bukti pembayaran yang masuk.</div>
            <?php else: ?>
                <div class="payment-table-wrap">
                    <table class="payment-table">
                        <thead>
                            <tr>
                                <th>No. Daftar</th>
                                <th>Nama Anak</th>
                                <th>Pengirim Transfer</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($bayars as $b): ?>
                            <?php
                            $status = $b['status'] ?? 'menunggu';
                            $stClass = match ($status) {
                                'dikonfirmasi' => 'st-confirmed',
                                'ditolak' => 'st-rejected',
                                default => 'st-waiting'
                            };
                            $fileUrl = !empty($b['bukti_file']) ? '../' . ltrim((string)$b['bukti_file'], '/') : '';
                            $isPdf = str_ends_with(strtolower((string)$b['bukti_file']), '.pdf');
                            $nominalFmt = 'Rp ' . number_format((float)$b['nominal'], 0, ',', '.');
                            ?>
                            <tr>
                                <td><strong><?= e($b['nomor_pendaftaran']) ?></strong></td>
                                <td><strong><?= e($b['nama_lengkap'] ?? '-') ?></strong></td>
                                <td><?= e($b['nama_pengirim'] ?? $b['nama_user'] ?? '-') ?></td>
                                <td><strong style="color:var(--chalk);"><?= $nominalFmt ?></strong></td>
                                <td>
                                    <span class="payment-status <?= $stClass ?>">● <?= e(pembayaran_label($status)) ?></span>
                                    <?php if (!empty($b['catatan_admin'])): ?>
                                        <div style="font-size:12px; color:#B23C3C; margin-top:4px;">Catatan: <?= e($b['catatan_admin']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button
                                        type="button"
                                        class="btn-cek-bukti"
                                        onclick='bukaModalBayar(<?= json_encode([
                                            "id" => (int)$b["id"],
                                            "nomor" => $b["nomor_pendaftaran"],
                                            "anak" => $b["nama_lengkap"] ?? "-",
                                            "pengirim" => $b["nama_pengirim"] ?? $b["nama_user"] ?? "-",
                                            "nominal" => $nominalFmt,
                                            "catatanUser" => $b["catatan"] ?? "-",
                                            "status" => $status,
                                            "fileUrl" => $fileUrl,
                                            "isPdf" => $isPdf,
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                    >
                                        Periksa Bukti
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<div id="modalBayar" class="pay-modal" onclick="if(event.target===this) tutupModalBayar()">
    <div class="pay-modal-box">
        <div class="pay-modal-top">
            <h3 id="mbJudul">Periksa Bukti Pembayaran</h3>
            <button type="button" class="pay-modal-close" onclick="tutupModalBayar()">Tutup ✕</button>
        </div>
        <div class="pay-modal-grid">
            <div class="pay-modal-img" id="mbPreview"></div>
            <div class="pay-modal-panel">
                <div class="pay-info-box" id="mbInfo"></div>

                <div id="mbFormArea">
                    <form method="post" style="margin-bottom:12px;">
                        <input type="hidden" name="aksi" value="konfirmasi">
                        <input type="hidden" name="id" id="mbIdTerima">
                        <button type="submit" style="width:100%; padding:13px; border:0; border-radius:11px; background:#3F7E52; color:#fff; font-size:14px; font-weight:800; cursor:pointer;">
                            ✓ Terima Pembayaran & Nyatakan Siswa Diterima
                        </button>
                    </form>

                    <form method="post" style="border-top:1px solid #E7DFCE; padding-top:12px;">
                        <input type="hidden" name="aksi" value="tolak">
                        <input type="hidden" name="id" id="mbIdTolak">
                        <label style="display:block; font-size:12px; font-weight:800; color:#B23C3C; margin-bottom:6px;">
                            Jika bukti salah/buram, tulis alasannya lalu klik Tolak:
                        </label>
                        <input type="text" name="catatan" required placeholder="Contoh: Foto struk buram / nominal kurang" style="width:100%; box-sizing:border-box; padding:10px; border:1px solid #EBCAC5; border-radius:9px; margin-bottom:8px;">
                        <button type="submit" style="width:100%; padding:11px; border:0; border-radius:11px; background:#B23C3C; color:#fff; font-size:13px; font-weight:800; cursor:pointer;">
                            ✕ Tolak Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function bukaModalBayar(data) {
    document.getElementById('mbJudul').textContent = 'Bukti Transfer - ' + data.anak;
    document.getElementById('mbIdTerima').value = data.id;
    document.getElementById('mbIdTolak').value = data.id;

    const preview = document.getElementById('mbPreview');
    if (!data.fileUrl) {
        preview.innerHTML = '<span style="color:#fff;">Tidak ada file bukti</span>';
    } else if (data.isPdf) {
        preview.innerHTML = '<iframe src="' + data.fileUrl + '"></iframe>';
    } else {
        preview.innerHTML = '<img src="' + data.fileUrl + '" alt="Bukti Transfer">';
    }

    document.getElementById('mbInfo').innerHTML =
        '<div><strong>No. Daftar:</strong> ' + data.nomor + '</div>' +
        '<div><strong>Nama Anak:</strong> ' + data.anak + '</div>' +
        '<div><strong>Nama Pengirim:</strong> ' + data.pengirim + '</div>' +
        '<div><strong>Nominal:</strong> <span style="color:#3F7E52; font-weight:900;">' + data.nominal + '</span></div>' +
        '<div><strong>Catatan Orang Tua:</strong> ' + data.catatanUser + '</div>';

    document.getElementById('mbFormArea').style.display = (data.status === 'menunggu') ? 'block' : 'none';
    document.getElementById('modalBayar').classList.add('active');
}
function tutupModalBayar() {
    document.getElementById('modalBayar').classList.remove('active');
    document.getElementById('mbPreview').innerHTML = '';
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>