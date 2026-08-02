<?php

declare(strict_types=1);

require_once __DIR__ . '/auth/auth-check.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/csrf.php';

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
$csrfToken = getCsrfToken();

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

                <button
                    type="button"
                    class="primary-button"
                    id="open-create-citizen-modal"
                >
                    Tambah Warga
                </button>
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
                                        <td data-citizen-row-number>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td data-citizen-field="identity_number">
                                            <?= htmlspecialchars(
                                                $citizen['identity_number'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-citizen-field="name">
                                            <?= htmlspecialchars(
                                                $citizen['name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-citizen-field="gender">
                                            <?= htmlspecialchars(
                                                $citizen['gender'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-citizen-field="phone">
                                            <?= htmlspecialchars(
                                                $citizen['phone'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-citizen-field="hamlet">
                                            <?= htmlspecialchars(
                                                $citizen['hamlet'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-citizen-field="address">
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

            <dialog class="form-modal" id="create-citizen-modal">
                <div class="modal-header">
                    <div>
                        <h2>Tambah Warga</h2>
                        <p>Daftarkan data warga baru ke WargaLapor.</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close-button"
                        id="close-create-citizen-modal"
                        aria-label="Tutup modal"
                    >
                        &times;
                    </button>
                </div>

                <form
                    action="api/citizens/create.php"
                    method="POST"
                    class="modal-form"
                    id="create-citizen-form"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <div
                        class="form-message"
                        id="create-citizen-message"
                        hidden
                    ></div>

                    <div class="form-group">
                        <label for="create-citizen-identity-number">NIK</label>

                        <input
                            type="text"
                            id="create-citizen-identity-number"
                            name="identity_number"
                            maxlength="30"
                            autocomplete="off"
                        >

                        <small
                            class="form-error"
                            data-error-for="identity_number"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-citizen-name">Nama</label>

                        <input
                            type="text"
                            id="create-citizen-name"
                            name="name"
                            minlength="3"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >

                        <small
                            class="form-error"
                            data-error-for="name"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-citizen-gender">Jenis Kelamin</label>

                        <select
                            id="create-citizen-gender"
                            name="gender"
                            required
                        >
                            <option value="" selected disabled>
                                Pilih jenis kelamin
                            </option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>

                        <small
                            class="form-error"
                            data-error-for="gender"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-citizen-phone">Nomor Telepon</label>

                        <input
                            type="tel"
                            id="create-citizen-phone"
                            name="phone"
                            maxlength="20"
                            autocomplete="tel"
                        >

                        <small
                            class="form-error"
                            data-error-for="phone"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-citizen-hamlet">Dusun</label>

                        <input
                            type="text"
                            id="create-citizen-hamlet"
                            name="hamlet"
                            maxlength="100"
                        >

                        <small
                            class="form-error"
                            data-error-for="hamlet"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-citizen-address">Alamat</label>

                        <textarea
                            id="create-citizen-address"
                            name="address"
                            rows="4"
                            maxlength="1000"
                            required
                        ></textarea>

                        <small
                            class="form-error"
                            data-error-for="address"
                        ></small>
                    </div>

                    <div class="modal-actions">
                        <button
                            type="button"
                            class="secondary-button"
                            id="cancel-create-citizen"
                        >
                            Batal
                        </button>

                        <button type="submit" class="primary-button">
                            Simpan Warga
                        </button>
                    </div>
                </form>
            </dialog>
        </section>
    </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
