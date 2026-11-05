<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/auth/auth-check.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];

// FLOW DATABASE:
// Menyiapkan query agregasi untuk menghitung total data utama dashboard.
$summaryStatement = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM citizens) AS total_citizens,
        (SELECT COUNT(*) FROM complaints) AS total_complaints'
);
$summaryStatement->execute();
// ARRAY PENTING:
// Menyimpan satu baris hasil COUNT sebelum nilainya dipakai oleh HTML dashboard.
$summary = $summaryStatement->fetch(PDO::FETCH_ASSOC);

if ($summary === false) {
    $summary = [
        'total_users' => 0,
        'total_citizens' => 0,
        'total_complaints' => 0,
    ];
}

$summary['total_users'] = (int) $summary['total_users'];
$summary['total_citizens'] = (int) $summary['total_citizens'];
$summary['total_complaints'] = (int) $summary['total_complaints'];

// ARRAY PENTING:
// Konfigurasi status menjadi key pemetaan count, class CSS, dan deskripsi.
$complaintStatuses = [
    'Diajukan' => [
        'class' => 'complaint-status-submitted',
        'description' => 'Menunggu pemeriksaan petugas',
    ],
    'Diverifikasi' => [
        'class' => 'complaint-status-verified',
        'description' => 'Laporan telah diverifikasi',
    ],
    'Diproses' => [
        'class' => 'complaint-status-processing',
        'description' => 'Sedang dalam penanganan',
    ],
    'Selesai' => [
        'class' => 'complaint-status-completed',
        'description' => 'Penanganan telah selesai',
    ],
    'Ditolak' => [
        'class' => 'complaint-status-rejected',
        'description' => 'Laporan tidak dapat diproses',
    ],
];

// ARRAY PENTING:
// Menyediakan semua status sejak awal agar status tanpa data tetap tampil bernilai 0.
$statusCounts = array_fill_keys(array_keys($complaintStatuses), 0);
// FLOW DATABASE:
// GROUP BY mengelompokkan status dan COUNT menghitung jumlah tiap kelompok.
$statusStatement = $pdo->prepare(
    'SELECT status, COUNT(*) AS total
     FROM complaints
     GROUP BY status'
);
$statusStatement->execute();

foreach ($statusStatement->fetchAll(PDO::FETCH_ASSOC) as $statusRow) {
    $status = $statusRow['status'];

    if (isset($statusCounts[$status])) {
        $statusCounts[$status] = (int) $statusRow['total'];
    }
}

$latestComplaintStatement = $pdo->prepare(
    'SELECT
        complaints.complaint_code,
        complaints.title,
        complaints.complaint_date,
        complaints.status,
        citizens.name AS citizen_name
     FROM complaints
     INNER JOIN citizens ON citizens.id = complaints.citizen_id
     ORDER BY
        complaints.created_at DESC,
        complaints.id DESC
     LIMIT 5'
);
$latestComplaintStatement->execute();
// ARRAY PENTING:
// Menyimpan maksimal lima pengaduan terbaru sebelum dirender dengan foreach.
$latestComplaints = $latestComplaintStatement->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="app-main">
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="app-content">
        <section class="dashboard-page">
            <div class="dashboard-hero">
                <div class="dashboard-hero-content">
                    <p class="dashboard-hero-eyebrow">Ringkasan hari ini</p>

                    <h2>
                        Selamat datang,
                        <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                    </h2>

                    <p>
                        Pantau data warga dan perkembangan pengaduan melalui
                        satu halaman yang ringkas.
                    </p>

                    <span class="dashboard-user-email">
                        <?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <a class="dashboard-hero-action" href="complaints.php">
                    Kelola Pengaduan
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="dashboard-stat-grid" aria-label="Statistik utama">
                <article class="dashboard-stat-card">
                    <div class="dashboard-stat-icon dashboard-stat-users" aria-hidden="true">
                        P
                    </div>

                    <div>
                        <p>Data Pengguna</p>
                        <strong><?= $summary['total_users'] ?></strong>
                        <span>Akun petugas terdaftar</span>
                    </div>
                </article>

                <article class="dashboard-stat-card">
                    <div class="dashboard-stat-icon dashboard-stat-citizens" aria-hidden="true">
                        W
                    </div>

                    <div>
                        <p>Data Warga</p>
                        <strong><?= $summary['total_citizens'] ?></strong>
                        <span>Warga telah didata</span>
                    </div>
                </article>

                <article class="dashboard-stat-card">
                    <div class="dashboard-stat-icon dashboard-stat-complaints" aria-hidden="true">
                        L
                    </div>

                    <div>
                        <p>Total Pengaduan</p>
                        <strong><?= $summary['total_complaints'] ?></strong>
                        <span>Semua laporan warga</span>
                    </div>
                </article>
            </div>

            <div class="dashboard-content-grid">
                <section class="dashboard-panel" aria-labelledby="complaint-status-title">
                    <div class="dashboard-panel-header">
                        <div>
                            <p class="dashboard-panel-eyebrow">Monitoring</p>
                            <h3 id="complaint-status-title">Status Pengaduan</h3>
                        </div>

                        <a href="complaints.php">Lihat semua</a>
                    </div>

                    <div class="dashboard-status-list">
                        <?php foreach ($complaintStatuses as $status => $statusConfig): ?>
                            <div class="dashboard-status-item">
                                <span
                                    class="dashboard-status-indicator <?= htmlspecialchars(
                                        $statusConfig['class'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    aria-hidden="true"
                                ></span>

                                <div>
                                    <strong>
                                        <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                    <small>
                                        <?= htmlspecialchars(
                                            $statusConfig['description'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </small>
                                </div>

                                <span class="dashboard-status-count">
                                    <?= $statusCounts[$status] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="dashboard-panel" aria-labelledby="quick-access-title">
                    <div class="dashboard-panel-header">
                        <div>
                            <p class="dashboard-panel-eyebrow">Navigasi</p>
                            <h3 id="quick-access-title">Akses Cepat</h3>
                        </div>
                    </div>

                    <nav class="dashboard-quick-links" aria-label="Akses cepat dashboard">
                        <a href="complaints.php">
                            <span class="dashboard-quick-icon" aria-hidden="true">+</span>
                            <span>
                                <strong>Kelola Pengaduan</strong>
                                <small>Tambah dan tindak lanjuti laporan</small>
                            </span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>

                        <a href="citizens.php">
                            <span class="dashboard-quick-icon" aria-hidden="true">W</span>
                            <span>
                                <strong>Data Warga</strong>
                                <small>Kelola informasi warga desa</small>
                            </span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>

                        <a href="users.php">
                            <span class="dashboard-quick-icon" aria-hidden="true">P</span>
                            <span>
                                <strong>Data Pengguna</strong>
                                <small>Kelola akun petugas aplikasi</small>
                            </span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </nav>
                </section>
            </div>

            <section class="dashboard-panel dashboard-recent-panel" aria-labelledby="recent-complaints-title">
                <div class="dashboard-panel-header">
                    <div>
                        <p class="dashboard-panel-eyebrow">Aktivitas terbaru</p>
                        <h3 id="recent-complaints-title">Pengaduan Terbaru</h3>
                    </div>

                    <a href="complaints.php">Buka data pengaduan</a>
                </div>

                <div class="table-responsive">
                    <table class="data-table dashboard-recent-table">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Warga</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($latestComplaints === []): ?>
                                <tr>
                                    <td colspan="5" class="empty-table">
                                        Belum ada pengaduan yang dicatat.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($latestComplaints as $complaint): ?>
                                    <?php
                                    $statusClass = $complaintStatuses[
                                        $complaint['status']
                                    ]['class'] ?? 'complaint-status-submitted';
                                    ?>

                                    <tr>
                                        <td>
                                            <?= htmlspecialchars(
                                                $complaint['complaint_code'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(
                                                $complaint['citizen_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
                                        <td class="dashboard-complaint-title">
                                            <?= htmlspecialchars(
                                                $complaint['title'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(
                                                date(
                                                    'd/m/Y',
                                                    strtotime($complaint['complaint_date'])
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
                                        <td>
                                            <span
                                                class="status-badge <?= htmlspecialchars(
                                                    $statusClass,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>"
                                            >
                                                <?= htmlspecialchars(
                                                    $complaint['status'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
