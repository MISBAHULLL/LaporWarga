<?php

declare(strict_types=1);

require_once __DIR__ . '/auth/auth-check.php';
require_once __DIR__ . '/config/database.php';

$statement = $pdo->prepare(
    'SELECT
        complaints.id,
        complaints.complaint_code,
        complaints.title,
        complaints.category,
        complaints.location,
        complaints.complaint_date,
        complaints.status,
        complaints.created_at,
        citizens.name AS citizen_name
     FROM complaints
     INNER JOIN citizens
         ON citizens.id = complaints.citizen_id
     ORDER BY
        complaints.complaint_date DESC,
        complaints.created_at DESC'
);

$statement->execute();

$complaints = $statement->fetchAll(PDO::FETCH_ASSOC);

$statusClassNames = [
    'Diajukan' => 'complaint-status-submitted',
    'Diverifikasi' => 'complaint-status-verified',
    'Diproses' => 'complaint-status-processing',
    'Selesai' => 'complaint-status-completed',
    'Ditolak' => 'complaint-status-rejected',
];

$pageTitle = 'Data Pengaduan';
$activePage = 'complaints';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="app-main">
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="app-content">
        <section class="page-section">
            <div class="page-heading">
                <div>
                    <h2>Data Pengaduan</h2>

                    <p>
                        Daftar laporan dan pengaduan yang disampaikan warga.
                    </p>
                </div>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">No.</th>
                                <th scope="col">Kode</th>
                                <th scope="col">Warga</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Lokasi</th>
                                <th scope="col">Tanggal Pengaduan</th>
                                <th scope="col">Status</th>
                                <th scope="col">Tanggal Dibuat</th>
                            </tr>
                        </thead>

                        <tbody id="complaints-table-body">
                            <?php if ($complaints === []): ?>
                                <tr id="complaints-empty-row">
                                    <td colspan="9" class="empty-table">
                                        Belum ada data pengaduan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($complaints as $index => $complaint): ?>
                                    <?php
                                    $statusClass = $statusClassNames[
                                        $complaint['status']
                                    ] ?? 'complaint-status-submitted';
                                    ?>

                                    <tr
                                        data-complaint-id="<?= (int) $complaint['id'] ?>"
                                    >
                                        <td><?= $index + 1 ?></td>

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

                                        <td>
                                            <?= htmlspecialchars(
                                                $complaint['title'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $complaint['category'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $complaint['location'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $complaint['complaint_date'],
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

                                        <td>
                                            <?= htmlspecialchars(
                                                $complaint['created_at'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
