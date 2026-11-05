<?php

declare(strict_types=1);

require_once __DIR__ . '/auth/auth-check.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/csrf.php';

// FLOW DATABASE:
// Mengambil pengaduan sekaligus nama warga melalui INNER JOIN.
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

// ARRAY PENTING:
// Menyimpan daftar pengaduan sebelum dirender menjadi baris tabel.
$complaints = $statement->fetchAll(PDO::FETCH_ASSOC);

$citizenStatement = $pdo->prepare(
    'SELECT id, identity_number, name
     FROM citizens
     ORDER BY name ASC'
);

$citizenStatement->execute();


// Menyimpan pilihan warga untuk select citizen_id pada form pengaduan.
$citizens = $citizenStatement->fetchAll(PDO::FETCH_ASSOC);
$hasCitizens = $citizens !== [];
$csrfToken = getCsrfToken();
$today = date('Y-m-d');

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

                <button
                    type="button"
                    class="primary-button"
                    id="open-create-complaint-modal"
                    <?= $hasCitizens ? '' : 'disabled aria-disabled="true"' ?>
                    title="<?= $hasCitizens
                        ? 'Tambah pengaduan'
                        : 'Tambahkan data warga terlebih dahulu' ?>"
                >
                    Tambah Pengaduan
                </button>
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
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>

                        <tbody
                            id="complaints-table-body"
                            data-csrf-token="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                            <?php if ($complaints === []): ?>
                                <tr id="complaints-empty-row">
                                    <td colspan="10" class="empty-table">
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
                                        <td data-complaint-row-number>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td data-complaint-field="complaint_code">
                                            <?= htmlspecialchars(
                                                $complaint['complaint_code'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-complaint-field="citizen_name">
                                            <?= htmlspecialchars(
                                                $complaint['citizen_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-complaint-field="title">
                                            <?= htmlspecialchars(
                                                $complaint['title'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-complaint-field="category">
                                            <?= htmlspecialchars(
                                                $complaint['category'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-complaint-field="location">
                                            <?= htmlspecialchars(
                                                $complaint['location'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-complaint-field="complaint_date">
                                            <?= htmlspecialchars(
                                                $complaint['complaint_date'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td data-complaint-field="status">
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

                                        <td>
                                            <div class="table-actions">
                                                <button
                                                    type="button"
                                                    class="action-button detail-action detail-complaint-button"
                                                    data-complaint-id="<?= (int) $complaint['id'] ?>"
                                                >
                                                    Detail
                                                </button>

                                                <button
                                                    type="button"
                                                    class="action-button edit-action edit-complaint-button"
                                                    data-complaint-id="<?= (int) $complaint['id'] ?>"
                                                >
                                                    Edit
                                                </button>

                                                <button
                                                    type="button"
                                                    class="action-button delete-action delete-complaint-button"
                                                    data-complaint-id="<?= (int) $complaint['id'] ?>"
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

            <dialog class="form-modal" id="create-complaint-modal">
                <div class="modal-header">
                    <div>
                        <h2>Tambah Pengaduan</h2>
                        <p>Catat laporan baru yang disampaikan warga.</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close-button"
                        id="close-create-complaint-modal"
                        aria-label="Tutup modal"
                    >
                        &times;
                    </button>
                </div>

                <form
                    action="api/complaints/create.php"
                    method="POST"
                    enctype="multipart/form-data"
                    class="modal-form"
                    id="create-complaint-form"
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
                        id="create-complaint-message"
                        hidden
                    ></div>

                    <div class="form-group">
                        <label for="create-complaint-citizen">Warga</label>

                        <select
                            id="create-complaint-citizen"
                            name="citizen_id"
                            required
                        >
                            <option value="" selected disabled>
                                Pilih warga pelapor
                            </option>

                            <?php foreach ($citizens as $citizen): ?>
                                <option value="<?= (int) $citizen['id'] ?>">
                                    <?= htmlspecialchars(
                                        $citizen['identity_number'] !== null
                                            ? $citizen['identity_number'] . ' - ' . $citizen['name']
                                            : $citizen['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <small
                            class="form-error"
                            data-error-for="citizen_id"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-complaint-title">Judul</label>

                        <input
                            type="text"
                            id="create-complaint-title"
                            name="title"
                            maxlength="150"
                            required
                        >

                        <small
                            class="form-error"
                            data-error-for="title"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-complaint-category">Kategori</label>

                        <input
                            type="text"
                            id="create-complaint-category"
                            name="category"
                            maxlength="100"
                            required
                        >

                        <small
                            class="form-error"
                            data-error-for="category"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-complaint-location">Lokasi</label>

                        <input
                            type="text"
                            id="create-complaint-location"
                            name="location"
                            maxlength="200"
                            required
                        >

                        <small
                            class="form-error"
                            data-error-for="location"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-complaint-description">
                            Deskripsi
                        </label>

                        <textarea
                            id="create-complaint-description"
                            name="description"
                            rows="5"
                            maxlength="5000"
                            required
                        ></textarea>

                        <small
                            class="form-error"
                            data-error-for="description"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-complaint-date">
                            Tanggal Pengaduan
                        </label>

                        <input
                            type="date"
                            id="create-complaint-date"
                            name="complaint_date"
                            max="<?= htmlspecialchars(
                                $today,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            required
                        >

                        <small
                            class="form-error"
                            data-error-for="complaint_date"
                        ></small>
                    </div>

                    <div class="form-group">
                        <label for="create-complaint-photo">
                            Foto Pendukung
                        </label>

                        <input
                            type="file"
                            id="create-complaint-photo"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small class="form-hint">
                            Opsional. JPEG, PNG, atau WebP, maksimal 2 MB.
                        </small>

                        <small
                            class="form-error"
                            data-error-for="photo"
                        ></small>
                    </div>

                    <div class="modal-actions">
                        <button
                            type="button"
                            class="secondary-button"
                            id="cancel-create-complaint"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="primary-button"
                            <?= $hasCitizens ? '' : 'disabled' ?>
                        >
                            Simpan Pengaduan
                        </button>
                    </div>
                </form>
            </dialog>

            <dialog
                class="form-modal detail-modal complaint-detail-modal"
                id="detail-complaint-modal"
                aria-labelledby="detail-complaint-modal-title"
            >
                <div class="modal-header">
                    <div>
                        <h2 id="detail-complaint-modal-title">
                            Detail Pengaduan
                        </h2>
                        <p>Informasi lengkap laporan yang disampaikan warga.</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close-button"
                        id="close-detail-complaint-modal"
                        aria-label="Tutup detail pengaduan"
                    >
                        &times;
                    </button>
                </div>

                <div class="user-detail-content">
                    <dl class="user-detail-list">
                        <div class="user-detail-item">
                            <dt>Kode</dt>
                            <dd id="detail-complaint-code">-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Warga</dt>
                            <dd id="detail-complaint-citizen">-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>NIK</dt>
                            <dd id="detail-complaint-identity-number">-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Judul</dt>
                            <dd id="detail-complaint-title">-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Kategori</dt>
                            <dd id="detail-complaint-category">-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Lokasi</dt>
                            <dd id="detail-complaint-location">-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Tanggal Pengaduan</dt>
                            <dd id="detail-complaint-date">-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Status</dt>
                            <dd>
                                <span
                                    class="status-badge complaint-status-submitted"
                                    id="detail-complaint-status"
                                >
                                    -
                                </span>
                            </dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Deskripsi</dt>
                            <dd
                                class="complaint-detail-text"
                                id="detail-complaint-description"
                            >-</dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Respons</dt>
                            <dd
                                class="complaint-detail-text"
                                id="detail-complaint-response"
                            >-</dd>
                        </div>

                        <div class="user-detail-item complaint-photo-item">
                            <dt>Foto Pendukung</dt>
                            <dd>
                                <span id="detail-complaint-photo-empty">-</span>

                                <a
                                    id="detail-complaint-photo-link"
                                    href="#"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    hidden
                                >
                                    <img
                                        class="complaint-detail-photo"
                                        id="detail-complaint-photo"
                                        alt="Foto pendukung pengaduan"
                                    >
                                </a>
                            </dd>
                        </div>

                        <div class="user-detail-item">
                            <dt>Tanggal Dibuat</dt>
                            <dd id="detail-complaint-created-at">-</dd>
                        </div>
                    </dl>

                    <div class="modal-actions user-detail-actions">
                        <button
                            type="button"
                            class="primary-button"
                            id="dismiss-detail-complaint-modal"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </dialog>

            <dialog
                class="form-modal complaint-edit-modal"
                id="edit-complaint-modal"
                aria-labelledby="edit-complaint-modal-title"
            >
                <div class="modal-header">
                    <div>
                        <h2 id="edit-complaint-modal-title">
                            Ubah Pengaduan
                        </h2>
                        <p>Perbarui isi, status, respons, atau foto laporan.</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close-button"
                        id="close-edit-complaint-modal"
                        aria-label="Tutup form ubah pengaduan"
                    >
                        &times;
                    </button>
                </div>

                <form
                    action="api/complaints/update.php"
                    method="POST"
                    enctype="multipart/form-data"
                    class="modal-form"
                    id="edit-complaint-form"
                >
                    <input type="hidden" name="id" id="edit-complaint-id">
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
                        id="edit-complaint-message"
                        hidden
                    ></div>

                    <div class="form-group">
                        <label for="edit-complaint-code">Kode Pengaduan</label>
                        <input
                            type="text"
                            id="edit-complaint-code"
                            disabled
                        >
                        <small class="form-hint">
                            Kode dibuat sistem dan tidak dapat diubah.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-citizen">Warga</label>
                        <select
                            id="edit-complaint-citizen"
                            name="citizen_id"
                            required
                        >
                            <?php foreach ($citizens as $citizen): ?>
                                <option value="<?= (int) $citizen['id'] ?>">
                                    <?= htmlspecialchars(
                                        $citizen['identity_number'] !== null
                                            ? $citizen['identity_number'] . ' - ' . $citizen['name']
                                            : $citizen['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-error" data-error-for="citizen_id"></small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-title">Judul</label>
                        <input
                            type="text"
                            id="edit-complaint-title"
                            name="title"
                            maxlength="150"
                            required
                        >
                        <small class="form-error" data-error-for="title"></small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-category">Kategori</label>
                        <input
                            type="text"
                            id="edit-complaint-category"
                            name="category"
                            maxlength="100"
                            required
                        >
                        <small class="form-error" data-error-for="category"></small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-location">Lokasi</label>
                        <input
                            type="text"
                            id="edit-complaint-location"
                            name="location"
                            maxlength="200"
                            required
                        >
                        <small class="form-error" data-error-for="location"></small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-description">Deskripsi</label>
                        <textarea
                            id="edit-complaint-description"
                            name="description"
                            rows="5"
                            maxlength="5000"
                            required
                        ></textarea>
                        <small class="form-error" data-error-for="description"></small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-date">Tanggal Pengaduan</label>
                        <input
                            type="date"
                            id="edit-complaint-date"
                            name="complaint_date"
                            max="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                        <small class="form-error" data-error-for="complaint_date"></small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-status">Status</label>
                        <select id="edit-complaint-status" name="status" required>
                            <?php foreach (array_keys($statusClassNames) as $status): ?>
                                <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-error" data-error-for="status"></small>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-response">Respons Petugas</label>
                        <textarea
                            id="edit-complaint-response"
                            name="response"
                            rows="4"
                            maxlength="5000"
                        ></textarea>
                        <small class="form-hint">
                            Opsional. Isi tindak lanjut atau jawaban kepada warga.
                        </small>
                        <small class="form-error" data-error-for="response"></small>
                    </div>

                    <div class="form-group complaint-current-photo">
                        <span class="form-label">Foto Saat Ini</span>
                        <span id="edit-complaint-current-photo-empty">Tidak ada foto.</span>
                        <a
                            id="edit-complaint-current-photo-link"
                            href="#"
                            target="_blank"
                            rel="noopener noreferrer"
                            hidden
                        >
                            Lihat foto saat ini
                        </a>
                    </div>

                    <div class="form-group">
                        <label for="edit-complaint-photo">Ganti Foto</label>
                        <input
                            type="file"
                            id="edit-complaint-photo"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp"
                        >
                        <small class="form-hint">
                            Kosongkan agar foto lama tetap dipakai. Maksimal 2 MB.
                        </small>
                        <small class="form-error" data-error-for="photo"></small>
                    </div>

                    <label class="complaint-remove-photo-option" hidden>
                        <input
                            type="checkbox"
                            name="remove_photo"
                            value="1"
                            id="edit-complaint-remove-photo"
                        >
                        Hapus foto lama tanpa menggantinya
                    </label>

                    <div class="modal-actions">
                        <button
                            type="button"
                            class="secondary-button"
                            id="cancel-edit-complaint"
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
                class="form-modal confirm-modal"
                id="delete-complaint-modal"
                aria-labelledby="delete-complaint-modal-title"
                aria-describedby="delete-complaint-modal-description"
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

                    <div class="delete-confirmation-icon" aria-hidden="true">
                        !
                    </div>

                    <h2 id="delete-complaint-modal-title">
                        Hapus Pengaduan?
                    </h2>

                    <p id="delete-complaint-modal-description">
                        Anda akan menghapus pengaduan
                        <strong id="delete-complaint-title">ini</strong>.
                        Data dan foto yang dihapus tidak dapat dipulihkan.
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
                id="delete-complaint-success-modal"
                aria-labelledby="delete-complaint-success-title"
                aria-describedby="delete-complaint-success-message"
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

                    <div class="delete-success-icon" aria-hidden="true">
                        &#10003;
                    </div>

                    <h2 id="delete-complaint-success-title">
                        Pengaduan Berhasil Dihapus
                    </h2>

                    <p id="delete-complaint-success-message">
                        Data pengaduan sudah dihapus dari sistem WargaLapor.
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

<script src="assets/js/complaints.js" defer></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
