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