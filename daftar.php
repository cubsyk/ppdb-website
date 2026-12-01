<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($_SESSION['user'])) { header('Location: dashboard.php'); exit; }

require __DIR__ . '/config/database.php';

$cfgRaw = [];
try {
    $cfgRaw = $pdo->query("SELECT kunci, nilai FROM pengaturan_ppdb")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) {}

$tahunAktif = $cfgRaw['tahun_ajaran'] ?? '2026/2027';
$kuotaMax   = (int)($cfgRaw['kuota'] ?? 0);

if ($kuotaMax > 0) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran WHERE (tahun_ajaran = ? OR tahun_ajaran IS NULL) AND status != 'tidak_diterima'");
    $stmt->execute([$tahunAktif]);
    $jumlahTerisi = (int)$stmt->fetchColumn();

    if ($jumlahTerisi >= $kuotaMax) {
        $_SESSION['flash_success'] = "Mohon maaf, kuota pendaftaran PPDB tahun ajaran {$tahunAktif} sudah penuh ({$kuotaMax} siswa). Mohon menunggu apabila terdapat penambahan kuota dari pihak sekolah.";
        header('Location: index.php');
        exit;
    }
}

header('Location: register.php');
exit;
