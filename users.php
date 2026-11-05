<?php

declare(strict_types=1);

require_once __DIR__ . '/auth/auth-check.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/csrf.php';

// FLOW DATABASE:
// Mengambil data pengguna terbaru dari MySQL untuk ditampilkan pada tabel.
$statement = $pdo->prepare(
    'SELECT id, name, email, phone, status, created_at
     FROM users
     ORDER BY created_at DESC'
);

$statement->execute();

# array hasil database
// ARRAY PENTING:
// Semua hasil query disimpan dahulu dalam array sebelum foreach merender tabel.
$users = $statement->fetchAll(PDO::FETCH_ASSOC);
$csrfToken = getCsrfToken();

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

                <button            
                    type="button"
                    class="primary-button"
                    id="open-create-user-modal"
                >
                    Tambah Pengguna
                </button>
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
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>

                        <tbody
                            id="users-table-body"
                            data-csrf-token="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                            <?php if ($users === []): ?>
                                <tr id="users-empty-row">
                                    <td colspan="7" class="empty-table">
                                        Belum ada data pengguna.
                                    </td>
                                </tr>
                            <?php else: ?> 
                                <?php foreach ($users as $index => $user): ?>
                                    <?php
                                    $isActive = $user['status'] === 'active';
                                    $isCurrentUser =
                                        (int) $user['id'] === $_SESSION['user_id'];
                                    $statusLabel = $isActive ? 'Aktif' : 'Nonaktif';
                                    ?>
                                    <tr data-user-id="<?= (int) $user['id'] ?>">
                                        <td data-row-number><?= $index + 1 ?></td>

                                        <td data-user-field="name">
                                            <?= htmlspecialchars(
                                                $user['name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-user-field="email">
                                            <?= htmlspecialchars(
                                                $user['email'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-user-field="phone">
                                            <?= htmlspecialchars(
                                                $user['phone'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-user-field="status">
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
                                        <td>
                                            <div class="table-actions">
                                                <button
                                                    type="button"
                                                    class="action-button detail-action detail-user-button"
                                                    data-user-id="<?= (int) $user['id'] ?>"
                                                >
                                                    Detail
                                                </button>

                                                <button
                                                    type="button"
                                                    class="action-button edit-action edit-user-button"
                                                    data-user-id="<?= (int) $user['id'] ?>"
                                                >
                                                    Edit
                                                </button>

                                                <button
                                                    type="button"
                                                    class="action-button delete-action delete-user-button"
                                                    data-user-id="<?= (int) $user['id'] ?>"
                                                    <?= $isCurrentUser
                                                        ? 'disabled aria-disabled="true"'
                                                        : '' ?>
                                                    title="<?= $isCurrentUser
                                                        ? 'Akun yang sedang digunakan tidak dapat dihapus'
                                                        : 'Hapus pengguna' ?>"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <dialog class="form-modal" id="create-user-modal">
    <div class="modal-header">
        <div>
            <h2>Tambah Pengguna</h2>
            <p>Buat akun baru untuk petugas WargaLapor.</p>
        </div>

        <button
            type="button"
            class="modal-close-button"
            id="close-create-user-modal"
            aria-label="Tutup modal"
        >
            &times;
        </button>
    </div>

    <form
        action="api/users/create.php"
        method="POST"
        class="modal-form"
        id="create-user-form"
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

        <div class="form-message" id="create-user-message" hidden></div>

        <div class="form-group">
            <label for="create-user-name">Nama</label>

            <input
                type="text"
                id="create-user-name"
                name="name"
                minlength="3"
                maxlength="100"
                autocomplete="name"
                required
            >

            <small class="form-error" data-error-for="name"></small>
        </div>

        <div class="form-group">
            <label for="create-user-email">Email</label>

            <input
                type="email"
                id="create-user-email"
                name="email"
                maxlength="100"
                autocomplete="email"
                required
            >

            <small class="form-error" data-error-for="email"></small>
        </div>

        <div class="form-group">
            <label for="create-user-phone">Nomor Telepon</label>

            <input
                type="tel"
                id="create-user-phone"
                name="phone"
                maxlength="20"
                autocomplete="tel"
            >

            <small class="form-error" data-error-for="phone"></small>
        </div>

        <div class="form-group">
            <label for="create-user-password">Password</label>

            <input
                type="password"
                id="create-user-password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <small class="form-error" data-error-for="password"></small>
        </div>

        <div class="form-group">
            <label for="create-user-password-confirmation">
                Konfirmasi Password
            </label>

            <input
                type="password"
                id="create-user-password-confirmation"
                name="password_confirmation"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <small
                class="form-error"
                data-error-for="password_confirmation"
            ></small>
        </div>

        <div class="form-group">
            <label for="create-user-status">Status</label>

            <select
                id="create-user-status"
                name="status"
                required
            >
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>

            <small class="form-error" data-error-for="status"></small>
        </div>

        <div class="modal-actions">
            <button
                type="button"
                class="secondary-button"
                id="cancel-create-user"
            >
                Batal
            </button>

            <button type="submit" class="primary-button">
                Simpan Pengguna
            </button>
        </div>
    </form>
</dialog>

<dialog class="form-modal" id="edit-user-modal">
    <div class="modal-header">
        <div>
            <h2>Edit Pengguna</h2>
            <p>Perbarui informasi akun petugas WargaLapor.</p>
        </div>

        <button
            type="button"
            class="modal-close-button"
            id="close-edit-user-modal"
            aria-label="Tutup modal"
        >
            &times;
        </button>
    </div>

    <form
        action="api/users/update.php"
        method="POST"
        class="modal-form"
        id="edit-user-form"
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

        <input type="hidden" name="id" id="edit-user-id">

        <div class="form-message" id="edit-user-message" hidden></div>

        <div class="form-group">
            <label for="edit-user-name">Nama</label>

            <input
                type="text"
                id="edit-user-name"
                name="name"
                minlength="3"
                maxlength="100"
                autocomplete="name"
                required
            >

            <small class="form-error" data-error-for="name"></small>
        </div>

        <div class="form-group">
            <label for="edit-user-email">Email</label>

            <input
                type="email"
                id="edit-user-email"
                name="email"
                maxlength="100"
                autocomplete="email"
                required
            >

            <small class="form-error" data-error-for="email"></small>
        </div>

        <div class="form-group">
            <label for="edit-user-phone">Nomor Telepon</label>

            <input
                type="tel"
                id="edit-user-phone"
                name="phone"
                maxlength="20"
                autocomplete="tel"
            >

            <small class="form-error" data-error-for="phone"></small>
        </div>

        <div class="form-group">
            <label for="edit-user-status">Status</label>

            <select
                id="edit-user-status"
                name="status"
                required
            >
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>

            <small class="form-error" data-error-for="status"></small>
        </div>

        <div class="modal-actions">
            <button
                type="button"
                class="secondary-button"
                id="cancel-edit-user"
            >
                Batal
            </button>

            <button type="submit" class="primary-button">
                Simpan Perubahan
            </button>
        </div>
    </form>
</dialog>

<dialog
    class="form-modal detail-modal"
    id="detail-user-modal"
    aria-labelledby="detail-user-modal-title"
>
    <div class="modal-header">
        <div>
            <h2 id="detail-user-modal-title">Detail Pengguna</h2>
            <p>Informasi lengkap akun petugas WargaLapor.</p>
        </div>

        <button
            type="button"
            class="modal-close-button"
            id="close-detail-user-modal"
            aria-label="Tutup detail pengguna"
        >
            &times;
        </button>
    </div>

    <div class="user-detail-content">
        <dl class="user-detail-list">
            <div class="user-detail-item">
                <dt>Nama</dt>
                <dd id="detail-user-name">-</dd>
            </div>

            <div class="user-detail-item">
                <dt>Email</dt>
                <dd id="detail-user-email">-</dd>
            </div>

            <div class="user-detail-item">
                <dt>Nomor Telepon</dt>
                <dd id="detail-user-phone">-</dd>
            </div>

            <div class="user-detail-item">
                <dt>Status</dt>
                <dd>
                    <span
                        class="status-badge status-inactive"
                        id="detail-user-status"
                    >
                        -
                    </span>
                </dd>
            </div>

            <div class="user-detail-item">
                <dt>Tanggal Dibuat</dt>
                <dd id="detail-user-created-at">-</dd>
            </div>
        </dl>

        <div class="modal-actions user-detail-actions">
            <button
                type="button"
                class="primary-button"
                id="dismiss-detail-user-modal"
            >
                Tutup
            </button>
        </div>
    </div>
</dialog>

<dialog
    class="form-modal confirm-modal"
    id="delete-user-modal"
    aria-labelledby="delete-user-modal-title"
    aria-describedby="delete-user-modal-description"
>
    <form method="dialog" class="delete-confirmation">
        <button
            type="submit"
            class="modal-close-button delete-modal-close"
            value="cancel"
            aria-label="Tutup konfirmasi hapus"
        >
            &times;
        </button>

        <div class="delete-confirmation-icon" aria-hidden="true">!</div>

        <h2 id="delete-user-modal-title">Hapus Pengguna?</h2>

        <p id="delete-user-modal-description">
            Anda akan menghapus
            <strong id="delete-user-name">pengguna ini</strong>.
            Data yang sudah dihapus tidak dapat dipulihkan.
        </p>

        <div class="modal-actions delete-confirmation-actions">
            <button
                type="submit"
                class="secondary-button"
                value="cancel"
                autofocus
            >
                Batal
            </button>

            <button
                type="submit"
                class="danger-button"
                value="confirm"
            >
                Ya, Hapus
            </button>
        </div>
    </form>
</dialog>

<dialog
    class="form-modal delete-success-modal"
    id="delete-success-modal"
    aria-labelledby="delete-success-modal-title"
    aria-describedby="delete-success-message"
>
    <form method="dialog" class="delete-success">
        <button
            type="submit"
            class="modal-close-button delete-success-close"
            value="close"
            aria-label="Tutup pemberitahuan"
        >
            &times;
        </button>

        <div class="delete-success-icon" aria-hidden="true">&#10003;</div>

        <h2 id="delete-success-modal-title">
            Pengguna Berhasil Dihapus
        </h2>

        <p id="delete-success-message">
            Data pengguna sudah dihapus dari sistem WargaLapor.
        </p>

        <div class="modal-actions delete-success-actions">
            <button
                type="submit"
                class="primary-button"
                value="close"
                autofocus
            >
                Oke
            </button>
        </div>
    </form>
</dialog>

        </section>
    </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
