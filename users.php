<?php

declare(strict_types=1);

require_once __DIR__ . '/auth/auth-check.php';
require_once __DIR__ . '/config/database.php';

$statement = $pdo->prepare(
    'SELECT id, name, email, phone, status, created_at
     FROM users
     ORDER BY created_at DESC'
);

$statement->execute();

$users = $statement->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Data Pengguna';
$activePage = 'users';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="app-main">
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="app-content">
        <section class="page-section">
            <div class="page-heading">
                <div>
                    <h2>Data Pengguna</h2>

                    <p>
                        Kelola akun petugas yang dapat mengakses WargaLapor.
                    </p>
                </div>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">No.</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Email</th>
                                <th scope="col">Telepon</th>
                                <th scope="col">Status</th>
                                <th scope="col">Tanggal Dibuat</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($users === []): ?>
                                <tr>
                                    <td colspan="6" class="empty-table">
                                        Belum ada data pengguna.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $index => $user): ?>
                                    <?php
                                    $isActive = $user['status'] === 'active';
                                    $statusLabel = $isActive ? 'Aktif' : 'Nonaktif';
                                    ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $user['name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $user['email'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $user['phone'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span
                                                class="status-badge <?= $isActive
                                                    ? 'status-active'
                                                    : 'status-inactive' ?>"
                                            >
                                                <?= $statusLabel ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $user['created_at'],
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