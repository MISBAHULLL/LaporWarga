'use strict';

const openCreateComplaintModalButton = document.getElementById(
    'open-create-complaint-modal'
);
const createComplaintModal = document.getElementById(
    'create-complaint-modal'
);
const closeCreateComplaintModalButton = document.getElementById(
    'close-create-complaint-modal'
);
const cancelCreateComplaintButton = document.getElementById(
    'cancel-create-complaint'
);
const createComplaintForm = document.getElementById(
    'create-complaint-form'
);
const createComplaintMessage = document.getElementById(
    'create-complaint-message'
);
const createComplaintDateInput = document.getElementById(
    'create-complaint-date'
);
const createComplaintPhotoInput = document.getElementById(
    'create-complaint-photo'
);
const complaintsTableBody = document.getElementById(
    'complaints-table-body'
);

const complaintStatusClassNames = {
    Diajukan: 'complaint-status-submitted',
    Diverifikasi: 'complaint-status-verified',
    Diproses: 'complaint-status-processing',
    Selesai: 'complaint-status-completed',
    Ditolak: 'complaint-status-rejected',
};

function clearCreateComplaintFormState() {
    const errorElements = createComplaintForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        errorElement.textContent = '';
    });

    createComplaintMessage.textContent = '';
    createComplaintMessage.classList.remove('is-error', 'is-success');
    createComplaintMessage.hidden = true;
}

function showCreateComplaintMessage(message, type) {
    createComplaintMessage.textContent = message;
    createComplaintMessage.classList.remove('is-error', 'is-success');
    createComplaintMessage.classList.add(
        type === 'success' ? 'is-success' : 'is-error'
    );
    createComplaintMessage.hidden = false;
}

function showCreateComplaintErrors(errors) {
    const errorElements = createComplaintForm.querySelectorAll('.form-error');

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

function createComplaintTableCell(text, fieldName = null) {
    const cell = document.createElement('td');

    cell.textContent = text;

    if (fieldName !== null) {
        cell.dataset.complaintField = fieldName;
    }

    return cell;
}

function createComplaintStatusCell(status) {
    const cell = document.createElement('td');
    const badge = document.createElement('span');
    const statusClass = complaintStatusClassNames[status]
        ?? 'complaint-status-submitted';

    cell.dataset.complaintField = 'status';
    badge.classList.add('status-badge', statusClass);
    badge.textContent = status;
    cell.appendChild(badge);

    return cell;
}

function createComplaintActionCell(complaintId) {
    const cell = document.createElement('td');
    const actionContainer = document.createElement('div');
    const detailButton = document.createElement('button');
    const editButton = document.createElement('button');
    const deleteButton = document.createElement('button');

    actionContainer.classList.add('table-actions');
    detailButton.type = 'button';
    detailButton.classList.add(
        'action-button',
        'detail-action',
        'detail-complaint-button'
    );
    detailButton.dataset.complaintId = String(complaintId);
    detailButton.textContent = 'Detail';

    editButton.type = 'button';
    editButton.classList.add(
        'action-button',
        'edit-action',
        'edit-complaint-button'
    );
    editButton.dataset.complaintId = String(complaintId);
    editButton.textContent = 'Edit';

    deleteButton.type = 'button';
    deleteButton.classList.add(
        'action-button',
        'delete-action',
        'delete-complaint-button'
    );
    deleteButton.dataset.complaintId = String(complaintId);
    deleteButton.textContent = 'Hapus';

    actionContainer.appendChild(detailButton);
    actionContainer.appendChild(editButton);
    actionContainer.appendChild(deleteButton);
    cell.appendChild(actionContainer);

    return cell;
}

function createComplaintTableRow(complaint) {
    const row = document.createElement('tr');
    const numberCell = createComplaintTableCell('');

    row.dataset.complaintId = String(complaint.id);
    numberCell.dataset.complaintRowNumber = '';

    row.appendChild(numberCell);
    row.appendChild(
        createComplaintTableCell(
            complaint.complaint_code,
            'complaint_code'
        )
    );
    row.appendChild(
        createComplaintTableCell(complaint.citizen_name, 'citizen_name')
    );
    row.appendChild(createComplaintTableCell(complaint.title, 'title'));
    row.appendChild(createComplaintTableCell(complaint.category, 'category'));
    row.appendChild(createComplaintTableCell(complaint.location, 'location'));
    row.appendChild(
        createComplaintTableCell(
            complaint.complaint_date,
            'complaint_date'
        )
    );
    row.appendChild(createComplaintStatusCell(complaint.status));
    row.appendChild(createComplaintTableCell(complaint.created_at));
    row.appendChild(createComplaintActionCell(complaint.id));

    return row;
}

function renumberComplaintRows() {
    const complaintRows = complaintsTableBody.querySelectorAll(
        'tr[data-complaint-id]'
    );

    complaintRows.forEach(function (row, index) {
        const numberCell = row.querySelector('[data-complaint-row-number]');

        if (numberCell !== null) {
            numberCell.textContent = String(index + 1);
        }
    });
}

function createComplaintsEmptyRow() {
    const row = document.createElement('tr');
    const cell = document.createElement('td');

    row.id = 'complaints-empty-row';
    cell.colSpan = 10;
    cell.classList.add('empty-table');
    cell.textContent = 'Belum ada data pengaduan.';
    row.appendChild(cell);

    return row;
}

const detailComplaintModal = document.getElementById(
    'detail-complaint-modal'
);
const closeDetailComplaintModalButton = document.getElementById(
    'close-detail-complaint-modal'
);
const dismissDetailComplaintModalButton = document.getElementById(
    'dismiss-detail-complaint-modal'
);
const detailComplaintCode = document.getElementById('detail-complaint-code');
const detailComplaintCitizen = document.getElementById(
    'detail-complaint-citizen'
);
const detailComplaintIdentityNumber = document.getElementById(
    'detail-complaint-identity-number'
);
const detailComplaintTitle = document.getElementById(
    'detail-complaint-title'
);
const detailComplaintCategory = document.getElementById(
    'detail-complaint-category'
);
const detailComplaintLocation = document.getElementById(
    'detail-complaint-location'
);
const detailComplaintDate = document.getElementById('detail-complaint-date');
const detailComplaintStatus = document.getElementById(
    'detail-complaint-status'
);
const detailComplaintDescription = document.getElementById(
    'detail-complaint-description'
);
const detailComplaintResponse = document.getElementById(
    'detail-complaint-response'
);
const detailComplaintPhotoEmpty = document.getElementById(
    'detail-complaint-photo-empty'
);
const detailComplaintPhotoLink = document.getElementById(
    'detail-complaint-photo-link'
);
const detailComplaintPhoto = document.getElementById(
    'detail-complaint-photo'
);
const detailComplaintCreatedAt = document.getElementById(
    'detail-complaint-created-at'
);

function formatComplaintDate(dateValue, includeTime = false) {
    if (typeof dateValue !== 'string' || dateValue.trim() === '') {
        return '-';
    }

    const normalizedDate = dateValue.includes('T')
        ? dateValue
        : dateValue.replace(' ', 'T');
    const date = new Date(normalizedDate);

    if (Number.isNaN(date.getTime())) {
        return dateValue;
    }

    const options = includeTime
        ? { dateStyle: 'long', timeStyle: 'short' }
        : { dateStyle: 'long' };

    return new Intl.DateTimeFormat('id-ID', options).format(date);
}

function getSafeComplaintPhotoPath(photoPath) {
    if (typeof photoPath !== 'string') {
        return null;
    }

    const safePhotoPattern = /^uploads\/complaints\/[a-f0-9]{32}\.(jpg|png|webp)$/i;

    return safePhotoPattern.test(photoPath) ? photoPath : null;
}

// FLOW ASYNCHRONOUS DETAIL COMPLAINT:
// Mengambil detail pengaduan dan warga terkait melalui endpoint JSON.
async function fetchComplaintDetail(complaintId) {
    const response = await fetch(
        `api/complaints/detail.php?id=${encodeURIComponent(complaintId)}`,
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
        throw new Error('Sesi login telah berakhir.');
    }

    if (!response.ok || result.success !== true) {
        throw new Error(result.message || 'Detail pengaduan gagal diambil.');
    }

    if (result.data === null || typeof result.data !== 'object') {
        throw new Error('Data pengaduan dari server tidak valid.');
    }

    return result.data;
}

function fillDetailComplaintModal(complaint) {
    const safePhotoPath = getSafeComplaintPhotoPath(complaint.photo);

    detailComplaintCode.textContent = complaint.complaint_code;
    detailComplaintCitizen.textContent = complaint.citizen_name;
    detailComplaintIdentityNumber.textContent = complaint.identity_number ?? '-';
    detailComplaintTitle.textContent = complaint.title;
    detailComplaintCategory.textContent = complaint.category;
    detailComplaintLocation.textContent = complaint.location;
    detailComplaintDate.textContent = formatComplaintDate(
        complaint.complaint_date
    );
    detailComplaintDescription.textContent = complaint.description;
    detailComplaintResponse.textContent = complaint.response ?? '-';
    detailComplaintCreatedAt.textContent = formatComplaintDate(
        complaint.created_at,
        true
    );

    detailComplaintStatus.classList.remove(
        ...Object.values(complaintStatusClassNames)
    );
    detailComplaintStatus.classList.add(
        complaintStatusClassNames[complaint.status]
            ?? 'complaint-status-submitted'
    );
    detailComplaintStatus.textContent = complaint.status;

    if (safePhotoPath === null) {
        detailComplaintPhoto.removeAttribute('src');
        detailComplaintPhotoLink.href = '#';
        detailComplaintPhotoLink.hidden = true;
        detailComplaintPhotoEmpty.hidden = false;
    } else {
        detailComplaintPhoto.src = safePhotoPath;
        detailComplaintPhotoLink.href = safePhotoPath;
        detailComplaintPhotoLink.hidden = false;
        detailComplaintPhotoEmpty.hidden = true;
    }
}

function closeDetailComplaintModal() {
    if (detailComplaintModal.open) {
        detailComplaintModal.close();
    }
}

function closeCreateComplaintModal() {
    createComplaintModal.close();
}

function getComplaintPhotoError() {
    const photo = createComplaintPhotoInput.files[0];

    if (photo === undefined) {
        return null;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!allowedTypes.includes(photo.type)) {
        return 'Foto harus berformat JPEG, PNG, atau WebP.';
    }

    if (photo.size <= 0 || photo.size > 2 * 1024 * 1024) {
        return 'Ukuran foto maksimal 2 MB.';
    }

    return null;
}

if (
    openCreateComplaintModalButton !== null
    && createComplaintModal !== null
    && closeCreateComplaintModalButton !== null
    && cancelCreateComplaintButton !== null
    && createComplaintForm !== null
    && createComplaintMessage !== null
    && createComplaintDateInput !== null
    && createComplaintPhotoInput !== null
    && complaintsTableBody !== null
) {
    openCreateComplaintModalButton.addEventListener('click', function () {
        clearCreateComplaintFormState();

        if (createComplaintDateInput.value === '') {
            createComplaintDateInput.value = createComplaintDateInput.max;
        }

        createComplaintModal.showModal();

        const citizenInput = document.getElementById(
            'create-complaint-citizen'
        );

        if (citizenInput !== null) {
            citizenInput.focus();
        }
    });

    closeCreateComplaintModalButton.addEventListener('click', function () {
        closeCreateComplaintModal();
    });

    cancelCreateComplaintButton.addEventListener('click', function () {
        closeCreateComplaintModal();
    });

    createComplaintModal.addEventListener('click', function (event) {
        if (event.target === createComplaintModal) {
            closeCreateComplaintModal();
        }
    });

    createComplaintModal.addEventListener('close', function () {
        createComplaintForm.reset();
        clearCreateComplaintFormState();
    });

    // FLOW ASYNCHRONOUS CREATE COMPLAINT:
    // FormData juga membawa foto jika user mengunggah file.
    createComplaintForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!createComplaintForm.reportValidity()) {
            return;
        }

        clearCreateComplaintFormState();

        const photoError = getComplaintPhotoError();

        if (photoError !== null) {
            showCreateComplaintErrors({ photo: photoError });
            showCreateComplaintMessage(
                'Data pengaduan belum valid.',
                'error'
            );
            return;
        }

        const submitButton = createComplaintForm.querySelector(
            'button[type="submit"]'
        );

        if (submitButton === null) {
            return;
        }

        const originalButtonText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';
        createComplaintForm.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(createComplaintForm.action, {
                method: 'POST',
                body: new FormData(createComplaintForm),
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
                    showCreateComplaintErrors(result.errors);
                }

                showCreateComplaintMessage(
                    result.message || 'Pengaduan gagal ditambahkan.',
                    'error'
                );
                return;
            }

            if (result.data === null || typeof result.data !== 'object') {
                throw new Error('Data pengaduan dari server tidak valid.');
            }

            const emptyRow = document.getElementById('complaints-empty-row');
            const newRow = createComplaintTableRow(result.data);

            if (emptyRow !== null) {
                emptyRow.remove();
            }

            complaintsTableBody.prepend(newRow);
            renumberComplaintRows();
            createComplaintForm.reset();

            showCreateComplaintMessage(
                result.message || 'Pengaduan berhasil ditambahkan.',
                'success'
            );

            setTimeout(function () {
                if (createComplaintModal.open) {
                    closeCreateComplaintModal();
                }
            }, 800);
        } catch (error) {
            showCreateComplaintMessage(
                error.message || 'Tidak dapat terhubung ke server.',
                'error'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = originalButtonText;
            createComplaintForm.removeAttribute('aria-busy');
        }
    });
}

if (
    complaintsTableBody !== null
    && detailComplaintModal !== null
    && closeDetailComplaintModalButton !== null
    && dismissDetailComplaintModalButton !== null
    && detailComplaintCode !== null
    && detailComplaintCitizen !== null
    && detailComplaintIdentityNumber !== null
    && detailComplaintTitle !== null
    && detailComplaintCategory !== null
    && detailComplaintLocation !== null
    && detailComplaintDate !== null
    && detailComplaintStatus !== null
    && detailComplaintDescription !== null
    && detailComplaintResponse !== null
    && detailComplaintPhotoEmpty !== null
    && detailComplaintPhotoLink !== null
    && detailComplaintPhoto !== null
    && detailComplaintCreatedAt !== null
) {
    // FLOW ASYNCHRONOUS DELETE COMPLAINT:
    // API menghapus data, lalu JavaScript menghapus baris target dari DOM.
    complaintsTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const detailButton = event.target.closest(
            '.detail-complaint-button'
        );

        if (
            detailButton === null
            || !complaintsTableBody.contains(detailButton)
        ) {
            return;
        }

        const complaintId = detailButton.dataset.complaintId;

        if (complaintId === undefined || !/^\d+$/.test(complaintId)) {
            window.alert('ID pengaduan tidak valid. Muat ulang halaman.');
            return;
        }

        const originalButtonText = detailButton.textContent;

        detailButton.disabled = true;
        detailButton.textContent = 'Memuat...';

        try {
            const complaint = await fetchComplaintDetail(complaintId);

            fillDetailComplaintModal(complaint);
            detailComplaintModal.showModal();
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat mengambil detail pengaduan.'
            );
        } finally {
            detailButton.disabled = false;
            detailButton.textContent = originalButtonText;
        }
    });

    closeDetailComplaintModalButton.addEventListener(
        'click',
        closeDetailComplaintModal
    );

    dismissDetailComplaintModalButton.addEventListener(
        'click',
        closeDetailComplaintModal
    );

    detailComplaintModal.addEventListener('click', function (event) {
        if (event.target === detailComplaintModal) {
            closeDetailComplaintModal();
        }
    });

    detailComplaintModal.addEventListener('close', function () {
        detailComplaintPhoto.removeAttribute('src');
        detailComplaintPhotoLink.href = '#';
    });
}

const deleteComplaintModal = document.getElementById(
    'delete-complaint-modal'
);
const deleteComplaintTitle = document.getElementById(
    'delete-complaint-title'
);
const deleteComplaintSuccessModal = document.getElementById(
    'delete-complaint-success-modal'
);
const deleteComplaintSuccessMessage = document.getElementById(
    'delete-complaint-success-message'
);

function requestDeleteComplaintConfirmation(complaintTitle) {
    if (deleteComplaintModal === null || deleteComplaintTitle === null) {
        return Promise.resolve(false);
    }

    deleteComplaintTitle.textContent = complaintTitle;
    deleteComplaintModal.returnValue = 'cancel';
    deleteComplaintModal.showModal();

    return new Promise(function (resolve) {
        deleteComplaintModal.addEventListener(
            'close',
            function () {
                resolve(deleteComplaintModal.returnValue === 'confirm');
            },
            { once: true }
        );
    });
}

function showDeleteComplaintSuccessMessage(message) {
    if (
        deleteComplaintSuccessModal === null
        || deleteComplaintSuccessMessage === null
    ) {
        return;
    }

    deleteComplaintSuccessMessage.textContent = message;

    if (!deleteComplaintSuccessModal.open) {
        deleteComplaintSuccessModal.showModal();
    }
}

if (deleteComplaintModal !== null) {
    deleteComplaintModal.addEventListener('click', function (event) {
        if (event.target === deleteComplaintModal) {
            deleteComplaintModal.close('cancel');
        }
    });
}

if (deleteComplaintSuccessModal !== null) {
    deleteComplaintSuccessModal.addEventListener('click', function (event) {
        if (event.target === deleteComplaintSuccessModal) {
            deleteComplaintSuccessModal.close();
        }
    });
}

if (complaintsTableBody !== null) {
    complaintsTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const deleteButton = event.target.closest(
            '.delete-complaint-button'
        );

        if (
            deleteButton === null
            || !complaintsTableBody.contains(deleteButton)
            || deleteButton.disabled
        ) {
            return;
        }

        const complaintId = deleteButton.dataset.complaintId;

        if (complaintId === undefined || !/^\d+$/.test(complaintId)) {
            window.alert('ID pengaduan tidak valid. Muat ulang halaman.');
            return;
        }

        const complaintRow = deleteButton.closest(
            'tr[data-complaint-id]'
        );
        const titleCell = complaintRow?.querySelector(
            '[data-complaint-field="title"]'
        );
        const complaintTitle = titleCell?.textContent?.trim()
            || 'ini';
        const isConfirmed = await requestDeleteComplaintConfirmation(
            complaintTitle
        );

        if (!isConfirmed) {
            return;
        }

        const csrfToken = complaintsTableBody.dataset.csrfToken;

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
            formData.append('id', complaintId);

            const response = await fetch('api/complaints/delete.php', {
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
                    result.message || 'Pengaduan gagal dihapus.'
                );
            }

            complaintRow?.remove();
            renumberComplaintRows();

            if (
                complaintsTableBody.querySelector(
                    'tr[data-complaint-id]'
                ) === null
            ) {
                complaintsTableBody.appendChild(
                    createComplaintsEmptyRow()
                );
            }

            showDeleteComplaintSuccessMessage(
                result.message || 'Pengaduan berhasil dihapus.'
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

const editComplaintModal = document.getElementById('edit-complaint-modal');
const editComplaintForm = document.getElementById('edit-complaint-form');
const closeEditComplaintModalButton = document.getElementById(
    'close-edit-complaint-modal'
);
const cancelEditComplaintButton = document.getElementById(
    'cancel-edit-complaint'
);
const editComplaintMessage = document.getElementById(
    'edit-complaint-message'
);
const editComplaintIdInput = document.getElementById('edit-complaint-id');
const editComplaintCodeInput = document.getElementById(
    'edit-complaint-code'
);
const editComplaintCitizenInput = document.getElementById(
    'edit-complaint-citizen'
);
const editComplaintTitleInput = document.getElementById(
    'edit-complaint-title'
);
const editComplaintCategoryInput = document.getElementById(
    'edit-complaint-category'
);
const editComplaintLocationInput = document.getElementById(
    'edit-complaint-location'
);
const editComplaintDescriptionInput = document.getElementById(
    'edit-complaint-description'
);
const editComplaintDateInput = document.getElementById(
    'edit-complaint-date'
);
const editComplaintStatusInput = document.getElementById(
    'edit-complaint-status'
);
const editComplaintResponseInput = document.getElementById(
    'edit-complaint-response'
);
const editComplaintPhotoInput = document.getElementById(
    'edit-complaint-photo'
);
const editComplaintRemovePhotoInput = document.getElementById(
    'edit-complaint-remove-photo'
);
const editComplaintCurrentPhotoEmpty = document.getElementById(
    'edit-complaint-current-photo-empty'
);
const editComplaintCurrentPhotoLink = document.getElementById(
    'edit-complaint-current-photo-link'
);

function clearEditComplaintFormState() {
    const errorElements = editComplaintForm.querySelectorAll('.form-error');

    errorElements.forEach(function (errorElement) {
        errorElement.textContent = '';
    });

    editComplaintMessage.textContent = '';
    editComplaintMessage.classList.remove('is-error', 'is-success');
    editComplaintMessage.hidden = true;
}

function showEditComplaintMessage(message, type) {
    editComplaintMessage.textContent = message;
    editComplaintMessage.classList.remove('is-error', 'is-success');
    editComplaintMessage.classList.add(
        type === 'success' ? 'is-success' : 'is-error'
    );
    editComplaintMessage.hidden = false;
}

function showEditComplaintErrors(errors) {
    const errorElements = editComplaintForm.querySelectorAll('.form-error');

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

function fillEditComplaintForm(complaint) {
    const safePhotoPath = getSafeComplaintPhotoPath(complaint.photo);
    const removePhotoOption = editComplaintRemovePhotoInput.closest(
        '.complaint-remove-photo-option'
    );

    editComplaintIdInput.value = String(complaint.id);
    editComplaintCodeInput.value = complaint.complaint_code;
    editComplaintCitizenInput.value = String(complaint.citizen_id);
    editComplaintTitleInput.value = complaint.title;
    editComplaintCategoryInput.value = complaint.category;
    editComplaintLocationInput.value = complaint.location;
    editComplaintDescriptionInput.value = complaint.description;
    editComplaintDateInput.value = complaint.complaint_date;
    editComplaintStatusInput.value = complaint.status;
    editComplaintResponseInput.value = complaint.response ?? '';
    editComplaintPhotoInput.value = '';
    editComplaintRemovePhotoInput.checked = false;

    if (safePhotoPath === null) {
        editComplaintCurrentPhotoLink.href = '#';
        editComplaintCurrentPhotoLink.hidden = true;
        editComplaintCurrentPhotoEmpty.hidden = false;

        if (removePhotoOption !== null) {
            removePhotoOption.hidden = true;
        }
    } else {
        editComplaintCurrentPhotoLink.href = safePhotoPath;
        editComplaintCurrentPhotoLink.hidden = false;
        editComplaintCurrentPhotoEmpty.hidden = true;

        if (removePhotoOption !== null) {
            removePhotoOption.hidden = false;
        }
    }
}

function closeEditComplaintModal() {
    if (editComplaintModal.open) {
        editComplaintModal.close();
    }
}

function getEditComplaintPhotoError() {
    const photo = editComplaintPhotoInput.files[0];

    if (photo === undefined) {
        return null;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!allowedTypes.includes(photo.type)) {
        return 'Foto harus berformat JPEG, PNG, atau WebP.';
    }

    if (photo.size <= 0 || photo.size > 2 * 1024 * 1024) {
        return 'Ukuran foto maksimal 2 MB.';
    }

    return null;
}

function updateComplaintTableRow(complaint) {
    const row = complaintsTableBody.querySelector(
        `tr[data-complaint-id="${complaint.id}"]`
    );

    if (row === null) {
        return;
    }

    const textFields = [
        'complaint_code',
        'citizen_name',
        'title',
        'category',
        'location',
        'complaint_date',
    ];

    textFields.forEach(function (fieldName) {
        const cell = row.querySelector(
            `[data-complaint-field="${fieldName}"]`
        );

        if (cell !== null) {
            cell.textContent = complaint[fieldName];
        }
    });

    const statusCell = row.querySelector(
        '[data-complaint-field="status"]'
    );

    if (statusCell !== null) {
        const badge = document.createElement('span');
        badge.classList.add(
            'status-badge',
            complaintStatusClassNames[complaint.status]
                ?? 'complaint-status-submitted'
        );
        badge.textContent = complaint.status;
        statusCell.replaceChildren(badge);
    }
}

if (
    complaintsTableBody !== null
    && editComplaintModal !== null
    && editComplaintForm !== null
    && closeEditComplaintModalButton !== null
    && cancelEditComplaintButton !== null
    && editComplaintMessage !== null
    && editComplaintIdInput !== null
    && editComplaintCodeInput !== null
    && editComplaintCitizenInput !== null
    && editComplaintTitleInput !== null
    && editComplaintCategoryInput !== null
    && editComplaintLocationInput !== null
    && editComplaintDescriptionInput !== null
    && editComplaintDateInput !== null
    && editComplaintStatusInput !== null
    && editComplaintResponseInput !== null
    && editComplaintPhotoInput !== null
    && editComplaintRemovePhotoInput !== null
    && editComplaintCurrentPhotoEmpty !== null
    && editComplaintCurrentPhotoLink !== null
) {
    complaintsTableBody.addEventListener('click', async function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const editButton = event.target.closest('.edit-complaint-button');

        if (editButton === null || !complaintsTableBody.contains(editButton)) {
            return;
        }

        const complaintId = editButton.dataset.complaintId;

        if (complaintId === undefined || !/^\d+$/.test(complaintId)) {
            window.alert('ID pengaduan tidak valid. Muat ulang halaman.');
            return;
        }

        const originalButtonText = editButton.textContent;
        editButton.disabled = true;
        editButton.textContent = 'Memuat...';

        try {
            const complaint = await fetchComplaintDetail(complaintId);

            clearEditComplaintFormState();
            fillEditComplaintForm(complaint);
            editComplaintModal.showModal();
            editComplaintTitleInput.focus();
        } catch (error) {
            window.alert(
                error.message || 'Tidak dapat mengambil data pengaduan.'
            );
        } finally {
            editButton.disabled = false;
            editButton.textContent = originalButtonText;
        }
    });

    closeEditComplaintModalButton.addEventListener(
        'click',
        closeEditComplaintModal
    );
    cancelEditComplaintButton.addEventListener(
        'click',
        closeEditComplaintModal
    );

    editComplaintModal.addEventListener('click', function (event) {
        if (event.target === editComplaintModal) {
            closeEditComplaintModal();
        }
    });

    editComplaintModal.addEventListener('close', function () {
        editComplaintForm.reset();
        editComplaintCurrentPhotoLink.href = '#';
        clearEditComplaintFormState();
    });

    editComplaintPhotoInput.addEventListener('change', function () {
        if (editComplaintPhotoInput.files.length > 0) {
            editComplaintRemovePhotoInput.checked = false;
        }
    });

    editComplaintRemovePhotoInput.addEventListener('change', function () {
        if (editComplaintRemovePhotoInput.checked) {
            editComplaintPhotoInput.value = '';
        }
    });

    // FLOW ASYNCHRONOUS UPDATE COMPLAINT:
    // FormData membawa field pengaduan dan pilihan foto ke endpoint update.
    editComplaintForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!editComplaintForm.reportValidity()) {
            return;
        }

        clearEditComplaintFormState();

        const photoError = getEditComplaintPhotoError();

        if (photoError !== null) {
            showEditComplaintErrors({ photo: photoError });
            showEditComplaintMessage('Data pengaduan belum valid.', 'error');
            return;
        }

        const submitButton = editComplaintForm.querySelector(
            'button[type="submit"]'
        );

        if (submitButton === null) {
            return;
        }

        const originalButtonText = submitButton.textContent;
        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';
        editComplaintForm.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(editComplaintForm.action, {
                method: 'POST',
                body: new FormData(editComplaintForm),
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
                if (result.errors !== null && typeof result.errors === 'object') {
                    showEditComplaintErrors(result.errors);
                }

                showEditComplaintMessage(
                    result.message || 'Pengaduan gagal diperbarui.',
                    'error'
                );
                return;
            }

            if (result.data === null || typeof result.data !== 'object') {
                throw new Error('Data pengaduan dari server tidak valid.');
            }

            updateComplaintTableRow(result.data);
            fillEditComplaintForm(result.data);
            showEditComplaintMessage(
                result.message || 'Pengaduan berhasil diperbarui.',
                'success'
            );

            setTimeout(function () {
                if (editComplaintModal.open) {
                    closeEditComplaintModal();
                }
            }, 800);
        } catch (error) {
            showEditComplaintMessage(
                error.message || 'Tidak dapat terhubung ke server.',
                'error'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = originalButtonText;
            editComplaintForm.removeAttribute('aria-busy');
        }
    });
}
