document.documentElement.classList.add('js-enabled');

const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarOverlay = document.getElementById('sidebar-overlay');
const desktopMediaQuery = window.matchMedia('(min-width: 901px)');

function setSidebarOpen(isOpen) {
    document.body.classList.toggle('sidebar-open', isOpen);

    sidebarToggle.setAttribute(
        'aria-expanded',
        String(isOpen)
    );

    sidebarToggle.setAttribute(
        'aria-label',
        isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'
    );
}

// FLOW ASYNCHRONOUS UI:
// Event klik, Escape, dan perubahan viewport mengubah sidebar tanpa reload.
if (sidebarToggle !== null && sidebarOverlay !== null) {
    sidebarToggle.addEventListener('click', function () {
        const isOpen = document.body.classList.contains('sidebar-open');

        setSidebarOpen(!isOpen);
    });

    sidebarOverlay.addEventListener('click', function () {
        setSidebarOpen(false);
    });

    document.addEventListener('keydown', function (event) {
        const isOpen = document.body.classList.contains('sidebar-open');

        if (event.key === 'Escape' && isOpen) {
            setSidebarOpen(false);
            sidebarToggle.focus();
        }
    });

    desktopMediaQuery.addEventListener('change', function (event) {
        if (event.matches) {
            setSidebarOpen(false);
        }
    });
}

const openCreateUserModalButton = document.getElementById(
    'open-create-user-modal'
);
const createUserModal = document.getElementById('create-user-modal');
const closeCreateUserModalButton = document.getElementById(
    'close-create-user-modal'
);
const cancelCreateUserButton = document.getElementById(
    'cancel-create-user'
);
const createUserForm = document.getElementById('create-user-form');
const createUserMessage = document.getElementById(
    'create-user-message'
);

function clearCreateUserFormState() {
    const errorElements = createUserForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        errorElement.textContent = '';
    });

    createUserMessage.textContent = '';
    createUserMessage.classList.remove('is-error', 'is-success');
    createUserMessage.hidden = true;
}

function closeCreateUserModal() {
    createUserModal.close();
}

if (
    openCreateUserModalButton !== null
    && createUserModal !== null
    && closeCreateUserModalButton !== null
    && cancelCreateUserButton !== null
    && createUserForm !== null
    && createUserMessage !== null
) {
    openCreateUserModalButton.addEventListener('click', function () {
        clearCreateUserFormState();
        createUserModal.showModal();

        const nameInput = document.getElementById('create-user-name');

        if (nameInput !== null) {
            nameInput.focus();
        }
    });

    closeCreateUserModalButton.addEventListener('click', function () {
        closeCreateUserModal();
    });

    cancelCreateUserButton.addEventListener('click', function () {
        closeCreateUserModal();
    });

    createUserModal.addEventListener('click', function (event) {
        if (event.target === createUserModal) {
            closeCreateUserModal();
        }
    });

    createUserModal.addEventListener('close', function () {
        createUserForm.reset();
        clearCreateUserFormState();
    });
}

const usersTableBody = document.getElementById('users-table-body');

function showCreateUserMessage(message, type) {
    createUserMessage.textContent = message;
    createUserMessage.classList.remove('is-error', 'is-success');
    createUserMessage.classList.add(
        type === 'success' ? 'is-success' : 'is-error'
    );
    createUserMessage.hidden = false;
}

function showCreateUserErrors(errors) {
    const errorElements = createUserForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        const fieldName = errorElement.dataset.errorFor;

        if (
            fieldName !== undefined
            && Object.prototype.hasOwnProperty.call(errors, fieldName)
        ) {
            errorElement.textContent = errors[fieldName];
        }
    });
}

function createTableCell(text, fieldName = null) {
    const cell = document.createElement('td');

    cell.textContent = text;

    if (fieldName !== null) {
        cell.dataset.userField = fieldName;
    }

    return cell;
}

function createUserActionCell(userId) {
    const actionCell = document.createElement('td');
    const actionContainer = document.createElement('div');
    const detailButton = document.createElement('button');
    const editButton = document.createElement('button');
    const deleteButton = document.createElement('button');

    actionContainer.classList.add('table-actions');

    detailButton.type = 'button';
    detailButton.classList.add(
        'action-button',
        'detail-action',
        'detail-user-button'
    );
    detailButton.dataset.userId = String(userId);
    detailButton.textContent = 'Detail';

    editButton.type = 'button';
    editButton.classList.add(
        'action-button',
        'edit-action',
        'edit-user-button'
    );
    editButton.dataset.userId = String(userId);
    editButton.textContent = 'Edit';

    deleteButton.type = 'button';
    deleteButton.classList.add(
        'action-button',
        'delete-action',
        'delete-user-button'
    );
    deleteButton.dataset.userId = String(userId);
    deleteButton.textContent = 'Hapus';

    actionContainer.append(detailButton, editButton, deleteButton);
    actionCell.appendChild(actionContainer);

    return actionCell;
}

function createUserTableRow(user) {
    const row = document.createElement('tr');
    const numberCell = createTableCell('');
    const statusCell = document.createElement('td');
    const statusBadge = document.createElement('span');
    const isActive = user.status === 'active';

    row.dataset.userId = String(user.id);

    numberCell.dataset.rowNumber = '';
    statusCell.dataset.userField = 'status';

    statusBadge.classList.add(
        'status-badge',
        isActive ? 'status-active' : 'status-inactive'
    );
    statusBadge.textContent = isActive ? 'Aktif' : 'Nonaktif';

    statusCell.appendChild(statusBadge);

    row.appendChild(numberCell);
    row.appendChild(createTableCell(user.name, 'name'));
    row.appendChild(createTableCell(user.email, 'email'));
    row.appendChild(createTableCell(user.phone ?? '-', 'phone'));
    row.appendChild(statusCell);
    row.appendChild(createTableCell(user.created_at));
    row.appendChild(createUserActionCell(user.id));

    return row;
}

function renumberUserRows() {
    const userRows = usersTableBody.querySelectorAll('tr[data-user-id]');

    userRows.forEach(function (row, index) {
        const numberCell = row.querySelector('[data-row-number]');

        if (numberCell !== null) {
            numberCell.textContent = String(index + 1);
        }
    });
}

function createUsersEmptyRow() {
    const row = document.createElement('tr');
    const cell = document.createElement('td');

    row.id = 'users-empty-row';
    cell.colSpan = 7;
    cell.classList.add('empty-table');
    cell.textContent = 'Belum ada data pengguna.';
    row.appendChild(cell);

    return row;
}

// FLOW ASYNCHRONOUS CREATE USER:
// Submit form dicegah agar request dikirim melalui fetch tanpa refresh halaman.
if (createUserForm !== null && usersTableBody !== null) {
    createUserForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!createUserForm.reportValidity()) {
            return;
        }

        clearCreateUserFormState();

        const submitButton = createUserForm.querySelector(
            'button[type="submit"]'
        );

        if (submitButton === null) {
            return;
        }

        const originalButtonText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';
        createUserForm.setAttribute('aria-busy', 'true');

        try {
            // ASYNCHRONOUS:
            // FormData membawa input ke endpoint PHP melalui request POST.
            const formData = new FormData(createUserForm);

            const response = await fetch(createUserForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error('Respons server tidak berupa JSON yang valid.');
            }

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                if (
                    result.errors !== null
                    && typeof result.errors === 'object'
                ) {
                    showCreateUserErrors(result.errors);
                }

                showCreateUserMessage(
                    result.message || 'Pengguna gagal ditambahkan.',
                    'error'
                );

                return;
            }

            if (
                result.data === null
                || typeof result.data !== 'object'
            ) {
                throw new Error('Data pengguna dari server tidak valid.');
            }

            const emptyRow = document.getElementById('users-empty-row');
            const newRow = createUserTableRow(result.data);

            if (emptyRow !== null) {
                emptyRow.remove();
            }

            usersTableBody.prepend(newRow);
            renumberUserRows();

            createUserForm.reset();

            showCreateUserMessage(
                result.message || 'Pengguna berhasil ditambahkan.',
                'success'
            );

            setTimeout(function () {
                if (createUserModal.open) {
                    closeCreateUserModal();
                }           
            }, 800);
        } catch (error) {
            showCreateUserMessage(
                error.message || 'Tidak dapat terhubung ke server.',
                'error'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = originalButtonText;
            createUserForm.removeAttribute('aria-busy');
        }
    });
}

const detailUserModal = document.getElementById('detail-user-modal');
const closeDetailUserModalButton = document.getElementById(
    'close-detail-user-modal'
);
const dismissDetailUserModalButton = document.getElementById(
    'dismiss-detail-user-modal'
);
const detailUserName = document.getElementById('detail-user-name');
const detailUserEmail = document.getElementById('detail-user-email');
const detailUserPhone = document.getElementById('detail-user-phone');
const detailUserStatus = document.getElementById('detail-user-status');
const detailUserCreatedAt = document.getElementById(
    'detail-user-created-at'
);

function formatDateTime(dateValue) {
    if (typeof dateValue !== 'string' || dateValue.trim() === '') {
        return '-';
    }

    const normalizedDate = dateValue.replace(' ', 'T');
    const date = new Date(normalizedDate);

    if (Number.isNaN(date.getTime())) {
        return dateValue;
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(date);
}

function fillDetailUserModal(user) {
    const isActive = user.status === 'active';

    detailUserName.textContent = user.name;
    detailUserEmail.textContent = user.email;
    detailUserPhone.textContent = user.phone ?? '-';
    detailUserCreatedAt.textContent = formatDateTime(user.created_at);
    detailUserStatus.classList.remove('status-active', 'status-inactive');
    detailUserStatus.classList.add(
        isActive ? 'status-active' : 'status-inactive'
    );
    detailUserStatus.textContent = isActive ? 'Aktif' : 'Nonaktif';
}

function closeDetailUserModal() {
    if (detailUserModal.open) {
        detailUserModal.close();
    }
}

// FLOW ASYNCHRONOUS DETAIL USER:
// Event delegation pada tbody menangani tombol Detail yang ada maupun yang baru.
if (
    usersTableBody !== null
    && detailUserModal !== null
    && closeDetailUserModalButton !== null
    && dismissDetailUserModalButton !== null
    && detailUserName !== null
    && detailUserEmail !== null
    && detailUserPhone !== null
    && detailUserStatus !== null
    && detailUserCreatedAt !== null
) {
    usersTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const detailButton = event.target.closest('.detail-user-button');

        if (detailButton === null || !usersTableBody.contains(detailButton)) {
            return;
        }

        const userId = detailButton.dataset.userId;

        if (userId === undefined || !/^\d+$/.test(userId)) {
            window.alert('ID pengguna tidak valid. Muat ulang halaman.');
            return;
        }

        const originalButtonText = detailButton.textContent;

        detailButton.disabled = true;
        detailButton.textContent = 'Memuat...';

        try {
            // ASYNCHRONOUS:
            // Mengambil satu user berdasarkan ID tanpa memuat ulang halaman.
            const response = await fetch(
                `api/users/detail.php?id=${encodeURIComponent(userId)}`,
                {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }
            );

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error('Respons server tidak berupa JSON yang valid.');
            }

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                throw new Error(
                    result.message || 'Detail pengguna gagal diambil.'
                );
            }

            fillDetailUserModal(result.data);
            detailUserModal.showModal();
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat mengambil detail pengguna.'
            );
        } finally {
            detailButton.disabled = false;
            detailButton.textContent = originalButtonText;
        }
    });

    closeDetailUserModalButton.addEventListener(
        'click',
        closeDetailUserModal
    );

    dismissDetailUserModalButton.addEventListener(
        'click',
        closeDetailUserModal
    );

    detailUserModal.addEventListener('click', function (event) {
        if (event.target === detailUserModal) {
            closeDetailUserModal();
        }
    });
}

const editUserModal = document.getElementById('edit-user-modal');
const closeEditUserModalButton = document.getElementById(
    'close-edit-user-modal'
);
const cancelEditUserButton = document.getElementById('cancel-edit-user');
const editUserForm = document.getElementById('edit-user-form');
const editUserMessage = document.getElementById('edit-user-message');
const editUserIdInput = document.getElementById('edit-user-id');
const editUserNameInput = document.getElementById('edit-user-name');
const editUserEmailInput = document.getElementById('edit-user-email');
const editUserPhoneInput = document.getElementById('edit-user-phone');
const editUserStatusInput = document.getElementById('edit-user-status');

function clearEditUserFormState() {
    const errorElements = editUserForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        errorElement.textContent = '';
    });

    editUserMessage.textContent = '';
    editUserMessage.classList.remove('is-error', 'is-success');
    editUserMessage.hidden = true;
}

function showEditUserMessage(message, type) {
    editUserMessage.textContent = message;
    editUserMessage.classList.remove('is-error', 'is-success');
    editUserMessage.classList.add(
        type === 'success' ? 'is-success' : 'is-error'
    );
    editUserMessage.hidden = false;
}

function showEditUserErrors(errors) {
    const errorElements = editUserForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        const fieldName = errorElement.dataset.errorFor;

        if (
            fieldName !== undefined
            && Object.prototype.hasOwnProperty.call(errors, fieldName)
        ) {
            errorElement.textContent = errors[fieldName];
        }
    });
}

function fillEditUserForm(user) {
    editUserIdInput.value = String(user.id);
    editUserNameInput.value = user.name;
    editUserEmailInput.value = user.email;
    editUserPhoneInput.value = user.phone ?? '';
    editUserStatusInput.value = user.status;
}

function updateUserTableRow(user) {
    const row = usersTableBody.querySelector(
        `tr[data-user-id="${String(user.id)}"]`
    );

    if (row === null) {
        return;
    }

    const nameCell = row.querySelector('[data-user-field="name"]');
    const emailCell = row.querySelector('[data-user-field="email"]');
    const phoneCell = row.querySelector('[data-user-field="phone"]');
    const statusCell = row.querySelector('[data-user-field="status"]');
    const statusBadge = statusCell?.querySelector('.status-badge');
    const isActive = user.status === 'active';

    if (nameCell !== null) {
        nameCell.textContent = user.name;
    }

    if (emailCell !== null) {
        emailCell.textContent = user.email;
    }

    if (phoneCell !== null) {
        phoneCell.textContent = user.phone ?? '-';
    }

    if (statusBadge !== null && statusBadge !== undefined) {
        statusBadge.classList.remove('status-active', 'status-inactive');
        statusBadge.classList.add(
            isActive ? 'status-active' : 'status-inactive'
        );
        statusBadge.textContent = isActive ? 'Aktif' : 'Nonaktif';
    }

    if (user.is_current_user === true) {
        const navbarUserName = document.querySelector('.navbar-user-name');

        if (navbarUserName !== null) {
            navbarUserName.textContent = user.name;
        }
    }
}

function closeEditUserModal() {
    editUserModal.close();
}

// FLOW ASYNCHRONOUS UPDATE USER:
// Detail diambil, form diisi, lalu perubahan dikirim ke API.
if (
    usersTableBody !== null
    && editUserModal !== null
    && closeEditUserModalButton !== null
    && cancelEditUserButton !== null
    && editUserForm !== null
    && editUserMessage !== null
    && editUserIdInput !== null
    && editUserNameInput !== null
    && editUserEmailInput !== null
    && editUserPhoneInput !== null
    && editUserStatusInput !== null
) {
    usersTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const editButton = event.target.closest('.edit-user-button');

        if (editButton === null || !usersTableBody.contains(editButton)) {
            return;
        }

        const userId = editButton.dataset.userId;

        if (userId === undefined || !/^\d+$/.test(userId)) {
            window.alert('ID pengguna tidak valid.');
            return;
        }

        const originalButtonText = editButton.textContent;

        editButton.disabled = true;
        editButton.textContent = 'Memuat...';

        try {
            const response = await fetch(
                `api/users/detail.php?id=${encodeURIComponent(userId)}`,
                {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }
            );

            const result = await response.json();

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                throw new Error(
                    result.message || 'Detail pengguna gagal diambil.'
                );
            }

            clearEditUserFormState();
            fillEditUserForm(result.data);
            editUserModal.showModal();
            editUserNameInput.focus();
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat mengambil detail pengguna.'
            );
        } finally {
            editButton.disabled = false;
            editButton.textContent = originalButtonText;
        }
    });

    closeEditUserModalButton.addEventListener('click', function () {
        closeEditUserModal();
    });

    cancelEditUserButton.addEventListener('click', function () {
        closeEditUserModal();
    });

    editUserModal.addEventListener('click', function (event) {
        if (event.target === editUserModal) {
            closeEditUserModal();
        }
    });

    editUserModal.addEventListener('close', function () {
        editUserForm.reset();
        clearEditUserFormState();
    });

    // ASYNCHRONOUS UPDATE:
    // Submit normal dibatalkan dan baris tabel diperbarui setelah respons JSON.
    editUserForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!editUserForm.reportValidity()) {
            return;
        }

        clearEditUserFormState();

        const submitButton = editUserForm.querySelector(
            'button[type="submit"]'
        );

        if (submitButton === null) {
            return;
        }

        const originalButtonText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';
        editUserForm.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(editUserForm.action, {
                method: 'POST',
                body: new FormData(editUserForm),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error('Respons server tidak berupa JSON yang valid.');
            }

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                if (
                    result.errors !== null
                    && typeof result.errors === 'object'
                ) {
                    showEditUserErrors(result.errors);
                }

                showEditUserMessage(
                    result.message || 'Pengguna gagal diperbarui.',
                    'error'
                );
                return;
            }

            updateUserTableRow(result.data);
            showEditUserMessage(
                result.message || 'Pengguna berhasil diperbarui.',
                'success'
            );

            setTimeout(function () {
                if (editUserModal.open) {
                    closeEditUserModal();
                }
            }, 800);
        } catch (error) {
            showEditUserMessage(
                error.message || 'Tidak dapat terhubung ke server.',
                'error'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = originalButtonText;
            editUserForm.removeAttribute('aria-busy');
        }
    });
}

const deleteUserModal = document.getElementById('delete-user-modal');
const deleteUserName = document.getElementById('delete-user-name');
const deleteSuccessModal = document.getElementById('delete-success-modal');
const deleteSuccessMessage = document.getElementById(
    'delete-success-message'
);

function showDeleteSuccessMessage(message) {
    if (deleteSuccessModal === null || deleteSuccessMessage === null) {
        return;
    }

    deleteSuccessMessage.textContent = message;

    if (!deleteSuccessModal.open) {
        deleteSuccessModal.showModal();
    }
}

function requestDeleteConfirmation(userName) {
    if (deleteUserModal === null || deleteUserName === null) {
        return Promise.resolve(false);
    }

    deleteUserName.textContent = userName;
    deleteUserModal.returnValue = 'cancel';
    deleteUserModal.showModal();

    return new Promise(function (resolve) {
        deleteUserModal.addEventListener(
            'close',
            function () {
                resolve(deleteUserModal.returnValue === 'confirm');
            },
            { once: true }
        );
    });
}

if (deleteUserModal !== null) {
    deleteUserModal.addEventListener('click', function (event) {
        if (event.target === deleteUserModal) {
            deleteUserModal.close('cancel');
        }
    });
}

if (deleteSuccessModal !== null) {
    deleteSuccessModal.addEventListener('click', function (event) {
        if (event.target === deleteSuccessModal) {
            deleteSuccessModal.close();
        }
    });
}

// FLOW ASYNCHRONOUS DELETE USER:
// Konfirmasi dan request delete dilakukan tanpa reload; baris dihapus dari DOM.
if (usersTableBody !== null) {
    usersTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const deleteButton = event.target.closest('.delete-user-button');

        if (
            deleteButton === null
            || !usersTableBody.contains(deleteButton)
            || deleteButton.disabled
        ) {
            return;
        }

        const userId = deleteButton.dataset.userId;

        if (userId === undefined || !/^\d+$/.test(userId)) {
            window.alert('ID pengguna tidak valid. Muat ulang halaman.');
            return;
        }

        const userRow = deleteButton.closest('tr[data-user-id]');
        const nameCell = userRow?.querySelector('[data-user-field="name"]');
        const userName = nameCell?.textContent?.trim() || 'pengguna ini';
        const isConfirmed = await requestDeleteConfirmation(userName);

        if (!isConfirmed) {
            return;
        }

        const csrfToken = usersTableBody.dataset.csrfToken;

        if (csrfToken === undefined || csrfToken === '') {
            window.alert('Token keamanan tidak tersedia. Muat ulang halaman.');
            return;
        }

        const originalButtonText = deleteButton.textContent;

        deleteButton.disabled = true;
        deleteButton.textContent = 'Menghapus...';

        try {
            const formData = new FormData();

            formData.append('csrf_token', csrfToken);
            formData.append('id', userId);

            const response = await fetch('api/users/delete.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error('Respons server tidak berupa JSON yang valid.');
            }

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                throw new Error(
                    result.message || 'Pengguna gagal dihapus.'
                );
            }

            userRow?.remove();
            renumberUserRows();

            if (
                usersTableBody.querySelector('tr[data-user-id]') === null
            ) {
                usersTableBody.appendChild(createUsersEmptyRow());
            }

            showDeleteSuccessMessage(
                result.message || 'Pengguna berhasil dihapus.'
            );
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat terhubung ke server.'
            );
        } finally {
            if (deleteButton.isConnected) {
                deleteButton.disabled = false;
                deleteButton.textContent = originalButtonText;
            }
        }
    });
}

const openCreateCitizenModalButton = document.getElementById(
    'open-create-citizen-modal'
);
const createCitizenModal = document.getElementById('create-citizen-modal');
const closeCreateCitizenModalButton = document.getElementById(
    'close-create-citizen-modal'
);
const cancelCreateCitizenButton = document.getElementById(
    'cancel-create-citizen'
);
const createCitizenForm = document.getElementById('create-citizen-form');
const createCitizenMessage = document.getElementById(
    'create-citizen-message'
);
const citizensTableBody = document.getElementById('citizens-table-body');

function clearCreateCitizenFormState() {
    const errorElements = createCitizenForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        errorElement.textContent = '';
    });

    createCitizenMessage.textContent = '';
    createCitizenMessage.classList.remove('is-error', 'is-success');
    createCitizenMessage.hidden = true;
}

function showCreateCitizenMessage(message, type) {
    createCitizenMessage.textContent = message;
    createCitizenMessage.classList.remove('is-error', 'is-success');
    createCitizenMessage.classList.add(
        type === 'success' ? 'is-success' : 'is-error'
    );
    createCitizenMessage.hidden = false;
}

function showCreateCitizenErrors(errors) {
    const errorElements = createCitizenForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        const fieldName = errorElement.dataset.errorFor;

        if (
            fieldName !== undefined
            && Object.prototype.hasOwnProperty.call(errors, fieldName)
        ) {
            errorElement.textContent = errors[fieldName];
        }
    });
}

function createCitizenTableCell(text, fieldName = null) {
    const cell = document.createElement('td');

    cell.textContent = text;

    if (fieldName !== null) {
        cell.dataset.citizenField = fieldName;
    }

    return cell;
}

function createCitizenActionCell(citizenId) {
    const actionCell = document.createElement('td');
    const actionContainer = document.createElement('div');
    const detailButton = document.createElement('button');
    const editButton = document.createElement('button');
    const deleteButton = document.createElement('button');

    actionContainer.classList.add('table-actions');
    detailButton.type = 'button';
    detailButton.classList.add(
        'action-button',
        'detail-action',
        'detail-citizen-button'
    );
    detailButton.dataset.citizenId = String(citizenId);
    detailButton.textContent = 'Detail';

    editButton.type = 'button';
    editButton.classList.add(
        'action-button',
        'edit-action',
        'edit-citizen-button'
    );
    editButton.dataset.citizenId = String(citizenId);
    editButton.textContent = 'Edit';

    deleteButton.type = 'button';
    deleteButton.classList.add(
        'action-button',
        'delete-action',
        'delete-citizen-button'
    );
    deleteButton.dataset.citizenId = String(citizenId);
    deleteButton.textContent = 'Hapus';

    actionContainer.append(detailButton, editButton, deleteButton);
    actionCell.appendChild(actionContainer);

    return actionCell;
}

function createCitizenTableRow(citizen) {
    const row = document.createElement('tr');
    const numberCell = createCitizenTableCell('');

    row.dataset.citizenId = String(citizen.id);
    numberCell.dataset.citizenRowNumber = '';

    row.appendChild(numberCell);
    row.appendChild(
        createCitizenTableCell(
            citizen.identity_number ?? '-',
            'identity_number'
        )
    );
    row.appendChild(createCitizenTableCell(citizen.name, 'name'));
    row.appendChild(createCitizenTableCell(citizen.gender, 'gender'));
    row.appendChild(createCitizenTableCell(citizen.phone ?? '-', 'phone'));
    row.appendChild(createCitizenTableCell(citizen.hamlet ?? '-', 'hamlet'));
    row.appendChild(createCitizenTableCell(citizen.address, 'address'));
    row.appendChild(createCitizenTableCell(citizen.created_at));
    row.appendChild(createCitizenActionCell(citizen.id));

    return row;
}

function renumberCitizenRows() {
    const citizenRows = citizensTableBody.querySelectorAll(
        'tr[data-citizen-id]'
    );

    citizenRows.forEach(function (row, index) {
        const numberCell = row.querySelector('[data-citizen-row-number]');

        if (numberCell !== null) {
            numberCell.textContent = String(index + 1);
        }
    });
}

function createCitizensEmptyRow() {
    const row = document.createElement('tr');
    const cell = document.createElement('td');

    row.id = 'citizens-empty-row';
    cell.colSpan = 9;
    cell.classList.add('empty-table');
    cell.textContent = 'Belum ada data warga.';
    row.appendChild(cell);

    return row;
}

const detailCitizenModal = document.getElementById('detail-citizen-modal');
const closeDetailCitizenModalButton = document.getElementById(
    'close-detail-citizen-modal'
);
const dismissDetailCitizenModalButton = document.getElementById(
    'dismiss-detail-citizen-modal'
);
const detailCitizenIdentityNumber = document.getElementById(
    'detail-citizen-identity-number'
);
const detailCitizenName = document.getElementById('detail-citizen-name');
const detailCitizenGender = document.getElementById('detail-citizen-gender');
const detailCitizenPhone = document.getElementById('detail-citizen-phone');
const detailCitizenHamlet = document.getElementById('detail-citizen-hamlet');
const detailCitizenAddress = document.getElementById('detail-citizen-address');
const detailCitizenCreatedAt = document.getElementById(
    'detail-citizen-created-at'
);

async function fetchCitizenDetail(citizenId) {
    const response = await fetch(
        `api/citizens/detail.php?id=${encodeURIComponent(citizenId)}`,
        {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
        }
    );

    let result;

    try {
        result = await response.json();
    } catch (error) {
        throw new Error('Respons server tidak berupa JSON yang valid.');
    }

    if (response.status === 401) {
        window.location.href = 'login.php';
        return null;
    }

    if (!response.ok || result.success !== true) {
        throw new Error(result.message || 'Detail warga gagal diambil.');
    }

    if (result.data === null || typeof result.data !== 'object') {
        throw new Error('Data warga dari server tidak valid.');
    }

    return result.data;
}

function fillDetailCitizenModal(citizen) {
    detailCitizenIdentityNumber.textContent = citizen.identity_number ?? '-';
    detailCitizenName.textContent = citizen.name;
    detailCitizenGender.textContent = citizen.gender;
    detailCitizenPhone.textContent = citizen.phone ?? '-';
    detailCitizenHamlet.textContent = citizen.hamlet ?? '-';
    detailCitizenAddress.textContent = citizen.address;
    detailCitizenCreatedAt.textContent = formatDateTime(citizen.created_at);
}

function closeDetailCitizenModal() {
    if (detailCitizenModal.open) {
        detailCitizenModal.close();
    }
}

if (
    citizensTableBody !== null
    && detailCitizenModal !== null
    && closeDetailCitizenModalButton !== null
    && dismissDetailCitizenModalButton !== null
    && detailCitizenIdentityNumber !== null
    && detailCitizenName !== null
    && detailCitizenGender !== null
    && detailCitizenPhone !== null
    && detailCitizenHamlet !== null
    && detailCitizenAddress !== null
    && detailCitizenCreatedAt !== null
) {
    citizensTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const detailButton = event.target.closest('.detail-citizen-button');

        if (detailButton === null || !citizensTableBody.contains(detailButton)) {
            return;
        }

        const citizenId = detailButton.dataset.citizenId;

        if (citizenId === undefined || !/^\d+$/.test(citizenId)) {
            window.alert('ID warga tidak valid. Muat ulang halaman.');
            return;
        }

        const originalButtonText = detailButton.textContent;

        detailButton.disabled = true;
        detailButton.textContent = 'Memuat...';

        try {
            const citizen = await fetchCitizenDetail(citizenId);

            if (citizen === null) {
                return;
            }

            fillDetailCitizenModal(citizen);
            detailCitizenModal.showModal();
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat mengambil detail warga.'
            );
        } finally {
            detailButton.disabled = false;
            detailButton.textContent = originalButtonText;
        }
    });

    closeDetailCitizenModalButton.addEventListener(
        'click',
        closeDetailCitizenModal
    );

    dismissDetailCitizenModalButton.addEventListener(
        'click',
        closeDetailCitizenModal
    );

    detailCitizenModal.addEventListener('click', function (event) {
        if (event.target === detailCitizenModal) {
            closeDetailCitizenModal();
        }
    });
}

function closeCreateCitizenModal() {
    createCitizenModal.close();
}

if (
    openCreateCitizenModalButton !== null
    && createCitizenModal !== null
    && closeCreateCitizenModalButton !== null
    && cancelCreateCitizenButton !== null
    && createCitizenForm !== null
    && createCitizenMessage !== null
    && citizensTableBody !== null
) {
    openCreateCitizenModalButton.addEventListener('click', function () {
        clearCreateCitizenFormState();
        createCitizenModal.showModal();

        const nameInput = document.getElementById('create-citizen-name');

        if (nameInput !== null) {
            nameInput.focus();
        }
    });

    closeCreateCitizenModalButton.addEventListener('click', function () {
        closeCreateCitizenModal();
    });

    cancelCreateCitizenButton.addEventListener('click', function () {
        closeCreateCitizenModal();
    });

    createCitizenModal.addEventListener('click', function (event) {
        if (event.target === createCitizenModal) {
            closeCreateCitizenModal();
        }
    });

    createCitizenModal.addEventListener('close', function () {
        createCitizenForm.reset();
        clearCreateCitizenFormState();
    });

    // FLOW ASYNCHRONOUS CREATE CITIZEN:
    // Form warga dikirim ke API lalu baris baru dibuat pada DOM.
    createCitizenForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!createCitizenForm.reportValidity()) {
            return;
        }

        clearCreateCitizenFormState();

        const submitButton = createCitizenForm.querySelector(
            'button[type="submit"]'
        );

        if (submitButton === null) {
            return;
        }

        const originalButtonText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';
        createCitizenForm.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(createCitizenForm.action, {
                method: 'POST',
                body: new FormData(createCitizenForm),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error('Respons server tidak berupa JSON yang valid.');
            }

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                if (
                    result.errors !== null
                    && typeof result.errors === 'object'
                ) {
                    showCreateCitizenErrors(result.errors);
                }

                showCreateCitizenMessage(
                    result.message || 'Warga gagal ditambahkan.',
                    'error'
                );
                return;
            }

            if (result.data === null || typeof result.data !== 'object') {
                throw new Error('Data warga dari server tidak valid.');
            }

            const emptyRow = document.getElementById('citizens-empty-row');
            const newRow = createCitizenTableRow(result.data);

            if (emptyRow !== null) {
                emptyRow.remove();
            }

            citizensTableBody.prepend(newRow);
            renumberCitizenRows();
            createCitizenForm.reset();

            showCreateCitizenMessage(
                result.message || 'Warga berhasil ditambahkan.',
                'success'
            );

            setTimeout(function () {
                if (createCitizenModal.open) {
                    closeCreateCitizenModal();
                }
            }, 800);
        } catch (error) {
            showCreateCitizenMessage(
                error.message || 'Tidak dapat terhubung ke server.',
                'error'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = originalButtonText;
            createCitizenForm.removeAttribute('aria-busy');
        }
    });
}

const editCitizenModal = document.getElementById('edit-citizen-modal');
const closeEditCitizenModalButton = document.getElementById(
    'close-edit-citizen-modal'
);
const cancelEditCitizenButton = document.getElementById(
    'cancel-edit-citizen'
);
const editCitizenForm = document.getElementById('edit-citizen-form');
const editCitizenMessage = document.getElementById('edit-citizen-message');
const editCitizenIdInput = document.getElementById('edit-citizen-id');
const editCitizenIdentityNumberInput = document.getElementById(
    'edit-citizen-identity-number'
);
const editCitizenNameInput = document.getElementById('edit-citizen-name');
const editCitizenGenderInput = document.getElementById('edit-citizen-gender');
const editCitizenPhoneInput = document.getElementById('edit-citizen-phone');
const editCitizenHamletInput = document.getElementById('edit-citizen-hamlet');
const editCitizenAddressInput = document.getElementById('edit-citizen-address');

function clearEditCitizenFormState() {
    const errorElements = editCitizenForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        errorElement.textContent = '';
    });

    editCitizenMessage.textContent = '';
    editCitizenMessage.classList.remove('is-error', 'is-success');
    editCitizenMessage.hidden = true;
}

function showEditCitizenMessage(message, type) {
    editCitizenMessage.textContent = message;
    editCitizenMessage.classList.remove('is-error', 'is-success');
    editCitizenMessage.classList.add(
        type === 'success' ? 'is-success' : 'is-error'
    );
    editCitizenMessage.hidden = false;
}

function showEditCitizenErrors(errors) {
    const errorElements = editCitizenForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        const fieldName = errorElement.dataset.errorFor;

        if (
            fieldName !== undefined
            && Object.prototype.hasOwnProperty.call(errors, fieldName)
        ) {
            errorElement.textContent = errors[fieldName];
        }
    });
}

function fillEditCitizenForm(citizen) {
    editCitizenIdInput.value = String(citizen.id);
    editCitizenIdentityNumberInput.value = citizen.identity_number ?? '';
    editCitizenNameInput.value = citizen.name;
    editCitizenGenderInput.value = citizen.gender;
    editCitizenPhoneInput.value = citizen.phone ?? '';
    editCitizenHamletInput.value = citizen.hamlet ?? '';
    editCitizenAddressInput.value = citizen.address;
}

function updateCitizenTableRow(citizen) {
    const row = citizensTableBody.querySelector(
        `tr[data-citizen-id="${String(citizen.id)}"]`
    );

    if (row === null) {
        return;
    }

    const fields = {
        identity_number: citizen.identity_number ?? '-',
        name: citizen.name,
        gender: citizen.gender,
        phone: citizen.phone ?? '-',
        hamlet: citizen.hamlet ?? '-',
        address: citizen.address,
    };

    Object.entries(fields).forEach(function ([fieldName, value]) {
        const cell = row.querySelector(
            `[data-citizen-field="${fieldName}"]`
        );

        if (cell !== null) {
            cell.textContent = value;
        }
    });
}

function closeEditCitizenModal() {
    if (editCitizenModal.open) {
        editCitizenModal.close();
    }
}

if (
    citizensTableBody !== null
    && editCitizenModal !== null
    && closeEditCitizenModalButton !== null
    && cancelEditCitizenButton !== null
    && editCitizenForm !== null
    && editCitizenMessage !== null
    && editCitizenIdInput !== null
    && editCitizenIdentityNumberInput !== null
    && editCitizenNameInput !== null
    && editCitizenGenderInput !== null
    && editCitizenPhoneInput !== null
    && editCitizenHamletInput !== null
    && editCitizenAddressInput !== null
) {
    citizensTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const editButton = event.target.closest('.edit-citizen-button');

        if (editButton === null || !citizensTableBody.contains(editButton)) {
            return;
        }

        const citizenId = editButton.dataset.citizenId;

        if (citizenId === undefined || !/^\d+$/.test(citizenId)) {
            window.alert('ID warga tidak valid. Muat ulang halaman.');
            return;
        }

        const originalButtonText = editButton.textContent;

        editButton.disabled = true;
        editButton.textContent = 'Memuat...';

        try {
            const citizen = await fetchCitizenDetail(citizenId);

            if (citizen === null) {
                return;
            }

            clearEditCitizenFormState();
            fillEditCitizenForm(citizen);
            editCitizenModal.showModal();
            editCitizenNameInput.focus();
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat mengambil detail warga.'
            );
        } finally {
            editButton.disabled = false;
            editButton.textContent = originalButtonText;
        }
    });

    closeEditCitizenModalButton.addEventListener('click', function () {
        closeEditCitizenModal();
    });

    cancelEditCitizenButton.addEventListener('click', function () {
        closeEditCitizenModal();
    });

    editCitizenModal.addEventListener('click', function (event) {
        if (event.target === editCitizenModal) {
            closeEditCitizenModal();
        }
    });

    editCitizenModal.addEventListener('close', function () {
        editCitizenForm.reset();
        clearEditCitizenFormState();
    });

    // FLOW ASYNCHRONOUS UPDATE CITIZEN:
    // Perubahan warga dikirim tanpa refresh dan hasilnya mengganti sel tabel.
    editCitizenForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!editCitizenForm.reportValidity()) {
            return;
        }

        clearEditCitizenFormState();

        const submitButton = editCitizenForm.querySelector(
            'button[type="submit"]'
        );

        if (submitButton === null) {
            return;
        }

        const originalButtonText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';
        editCitizenForm.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(editCitizenForm.action, {
                method: 'POST',
                body: new FormData(editCitizenForm),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error('Respons server tidak berupa JSON yang valid.');
            }

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                if (
                    result.errors !== null
                    && typeof result.errors === 'object'
                ) {
                    showEditCitizenErrors(result.errors);
                }

                showEditCitizenMessage(
                    result.message || 'Warga gagal diperbarui.',
                    'error'
                );
                return;
            }

            if (result.data === null || typeof result.data !== 'object') {
                throw new Error('Data warga dari server tidak valid.');
            }

            updateCitizenTableRow(result.data);
            showEditCitizenMessage(
                result.message || 'Warga berhasil diperbarui.',
                'success'
            );

            setTimeout(function () {
                if (editCitizenModal.open) {
                    closeEditCitizenModal();
                }
            }, 800);
        } catch (error) {
            showEditCitizenMessage(
                error.message || 'Tidak dapat terhubung ke server.',
                'error'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = originalButtonText;
            editCitizenForm.removeAttribute('aria-busy');
        }
    });
}

const deleteCitizenModal = document.getElementById('delete-citizen-modal');
const deleteCitizenName = document.getElementById('delete-citizen-name');
const deleteCitizenSuccessModal = document.getElementById(
    'delete-citizen-success-modal'
);
const deleteCitizenSuccessMessage = document.getElementById(
    'delete-citizen-success-message'
);

function requestDeleteCitizenConfirmation(citizenName) {
    if (deleteCitizenModal === null || deleteCitizenName === null) {
        return Promise.resolve(false);
    }

    deleteCitizenName.textContent = citizenName;
    deleteCitizenModal.returnValue = 'cancel';
    deleteCitizenModal.showModal();

    return new Promise(function (resolve) {
        deleteCitizenModal.addEventListener(
            'close',
            function () {
                resolve(deleteCitizenModal.returnValue === 'confirm');
            },
            { once: true }
        );
    });
}

function showDeleteCitizenSuccessMessage(message) {
    if (
        deleteCitizenSuccessModal === null
        || deleteCitizenSuccessMessage === null
    ) {
        return;
    }

    deleteCitizenSuccessMessage.textContent = message;

    if (!deleteCitizenSuccessModal.open) {
        deleteCitizenSuccessModal.showModal();
    }
}

if (deleteCitizenModal !== null) {
    deleteCitizenModal.addEventListener('click', function (event) {
        if (event.target === deleteCitizenModal) {
            deleteCitizenModal.close('cancel');
        }
    });
}

if (deleteCitizenSuccessModal !== null) {
    deleteCitizenSuccessModal.addEventListener('click', function (event) {
        if (event.target === deleteCitizenSuccessModal) {
            deleteCitizenSuccessModal.close();
        }
    });
}

// FLOW ASYNCHRONOUS DELETE CITIZEN:
// Setelah delete berhasil, baris warga dihapus dari DOM.
if (citizensTableBody !== null) {
    citizensTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const deleteButton = event.target.closest('.delete-citizen-button');

        if (
            deleteButton === null
            || !citizensTableBody.contains(deleteButton)
            || deleteButton.disabled
        ) {
            return;
        }

        const citizenId = deleteButton.dataset.citizenId;

        if (citizenId === undefined || !/^\d+$/.test(citizenId)) {
            window.alert('ID warga tidak valid. Muat ulang halaman.');
            return;
        }

        const citizenRow = deleteButton.closest('tr[data-citizen-id]');
        const nameCell = citizenRow?.querySelector(
            '[data-citizen-field="name"]'
        );
        const citizenName = nameCell?.textContent?.trim() || 'warga ini';
        const isConfirmed = await requestDeleteCitizenConfirmation(
            citizenName
        );

        if (!isConfirmed) {
            return;
        }

        const csrfToken = citizensTableBody.dataset.csrfToken;

        if (csrfToken === undefined || csrfToken === '') {
            window.alert('Token keamanan tidak tersedia. Muat ulang halaman.');
            return;
        }

        const originalButtonText = deleteButton.textContent;

        deleteButton.disabled = true;
        deleteButton.textContent = 'Menghapus...';

        try {
            const formData = new FormData();

            formData.append('csrf_token', csrfToken);
            formData.append('id', citizenId);

            const response = await fetch('api/citizens/delete.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            let result;

            try {
                result = await response.json();
            } catch (error) {
                throw new Error('Respons server tidak berupa JSON yang valid.');
            }

            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }

            if (!response.ok || result.success !== true) {
                throw new Error(result.message || 'Warga gagal dihapus.');
            }

            citizenRow?.remove();
            renumberCitizenRows();

            if (
                citizensTableBody.querySelector('tr[data-citizen-id]') === null
            ) {
                citizensTableBody.appendChild(createCitizensEmptyRow());
            }

            showDeleteCitizenSuccessMessage(
                result.message || 'Warga berhasil dihapus.'
            );
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat terhubung ke server.'
            );
        } finally {
            if (deleteButton.isConnected) {
                deleteButton.disabled = false;
                deleteButton.textContent = originalButtonText;
            }
        }
    });
}
