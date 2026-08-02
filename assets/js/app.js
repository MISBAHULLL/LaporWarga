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

function createTableCell(text) {
    const cell = document.createElement('td');

    cell.textContent = text;

    return cell;
}

function createUserActionCell(userId) {
    const actionCell = document.createElement('td');
    const actionContainer = document.createElement('div');
    const editButton = document.createElement('button');

    actionContainer.classList.add('table-actions');

    editButton.type = 'button';
    editButton.classList.add(
        'action-button',
        'edit-action',
        'edit-user-button'
    );
    editButton.dataset.userId = String(userId);
    editButton.textContent = 'Edit';

    actionContainer.appendChild(editButton);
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

    statusBadge.classList.add(
        'status-badge',
        isActive ? 'status-active' : 'status-inactive'
    );
    statusBadge.textContent = isActive ? 'Aktif' : 'Nonaktif';

    statusCell.appendChild(statusBadge);

    row.appendChild(numberCell);
    row.appendChild(createTableCell(user.name));
    row.appendChild(createTableCell(user.email));
    row.appendChild(createTableCell(user.phone ?? '-'));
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