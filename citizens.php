<?php

declare(strict_types=1);

require_once __DIR__ . '/auth/auth-check.php';
require_once __DIR__ . '/config/database.php';

$statement = $pdo->prepare(
    'SELECT
        id,
        identity_number,
        name,
        gender,
        phone,
        hamlet,
        address,
        created_at
     FROM citizens
     ORDER BY created_at DESC'
);

$statement->execute();

$citizens = $statement->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Data Warga';
$activePage = 'citizens';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="app-main">
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="app-content">
        <section class="page-section">
            <div class="page-heading">
                <div>
                    <h2>Data Warga</h2>

                    <p>
                        Daftar warga yang terdaftar pada sistem WargaLapor.
                    </p>
                </div>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">No.</th>
                                <th scope="col">NIK</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Jenis Kelamin</th>
                                <th scope="col">Telepon</th>
                                <th scope="col">Dusun</th>
                                <th scope="col">Alamat</th>
                                <th scope="col">Tanggal Dibuat</th>
                            </tr>
                        </thead>

                        <tbody id="citizens-table-body">
                            <?php if ($citizens === []): ?>
                                <tr id="citizens-empty-row">
                                    <td colspan="8" class="empty-table">
                                        Belum ada data warga.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($citizens as $index => $citizen): ?>
                                    <tr data-citizen-id="<?= (int) $citizen['id'] ?>">
                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $citizen['identity_number'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $citizen['name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $citizen['gender'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $citizen['phone'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $citizen['hamlet'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $citizen['address'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $citizen['created_at'],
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
