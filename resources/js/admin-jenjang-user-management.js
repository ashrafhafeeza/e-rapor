import { Modal } from 'bootstrap';

const userFormModal = document.getElementById('jenjangUserFormModal');

if (userFormModal) {
    const form = document.getElementById('jenjang-user-form');
    const methodInput = document.getElementById('jenjang-user-form-method');
    const modeInput = document.getElementById('jenjang-user-form-mode');
    const idInput = document.getElementById('jenjang-user-form-id');
    const title = document.getElementById('jenjangUserFormModalLabel');
    const submitButton = document.getElementById('jenjang-user-form-submit');
    const nameInput = document.getElementById('jenjang-user-nama');
    const usernameInput = document.getElementById('jenjang-user-username');
    const emailInput = document.getElementById('jenjang-user-email');
    const statusInput = document.getElementById('jenjang-user-form-status');
    const passwordInput = document.getElementById('jenjang-user-password');
    const passwordConfirmation = document.getElementById('jenjang-user-password-confirmation');
    const passwordRequiredMarkers = userFormModal.querySelectorAll('[data-password-required]');
    const passwordHelp = userFormModal.querySelector('[data-password-help]');
    const photoPreview = userFormModal.querySelector('[data-user-photo-preview]');
    const roleCheckboxes = userFormModal.querySelectorAll('[data-jenjang-user-role]');

    userFormModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const isEditing = trigger.dataset.mode === 'edit';
        const restoreInput = userFormModal.dataset.restoreInput === 'true';
        const oldRoleIds = restoreInput
            ? userFormModal.dataset.oldRoleIds.split(',').filter(Boolean)
            : [];
        const selectedRoleIds = restoreInput
            ? oldRoleIds
            : isEditing ? trigger.dataset.userRoleIds.split(',').filter(Boolean) : [];

        form.reset();
        form.action = isEditing ? trigger.dataset.action : form.dataset.storeAction;
        methodInput.value = isEditing ? 'PUT' : 'POST';
        modeInput.value = isEditing ? 'edit' : 'create';
        idInput.value = isEditing ? trigger.dataset.userId : '';
        nameInput.value = restoreInput ? userFormModal.dataset.oldNama : isEditing ? trigger.dataset.userNama : '';
        usernameInput.value = restoreInput ? userFormModal.dataset.oldUsername : isEditing ? trigger.dataset.userUsername : '';
        emailInput.value = restoreInput ? userFormModal.dataset.oldEmail : isEditing ? trigger.dataset.userEmail : '';
        statusInput.value = restoreInput ? userFormModal.dataset.oldStatus : isEditing ? trigger.dataset.userStatus : 'aktif';
        passwordInput.required = !isEditing;
        passwordConfirmation.required = !isEditing;
        passwordRequiredMarkers.forEach((marker) => {
            marker.hidden = isEditing;
        });
        passwordHelp.hidden = !isEditing;
        photoPreview.src = isEditing ? trigger.dataset.userPhoto : '';
        photoPreview.alt = isEditing ? `Foto profil ${trigger.dataset.userNama}` : '';
        photoPreview.hidden = !isEditing || !trigger.dataset.userPhoto;
        roleCheckboxes.forEach((checkbox) => {
            checkbox.checked = selectedRoleIds.includes(checkbox.value);
        });

        if (!restoreInput) {
            form.querySelectorAll('.is-invalid').forEach((input) => {
                input.classList.remove('is-invalid');
            });
        }

        title.textContent = isEditing ? 'Ubah Data User' : 'Tambah User';
        submitButton.textContent = isEditing ? 'Simpan Perubahan' : 'Tambah User';
    });

    if (userFormModal.dataset.restoreInput === 'true') {
        const isEditing = userFormModal.dataset.oldMode === 'edit';
        const triggers = document.querySelectorAll('[data-mode="edit"][data-user-id]');
        const trigger = isEditing
            ? Array.from(triggers).find((button) => button.dataset.userId === userFormModal.dataset.oldId)
            : document.querySelector('[data-jenjang-user-form-trigger="create"]');

        if (trigger instanceof HTMLElement) {
            Modal.getOrCreateInstance(userFormModal).show(trigger);
            userFormModal.dataset.restoreInput = 'false';
        }
    }
}

const deleteUserModal = document.getElementById('deleteJenjangUserModal');

if (deleteUserModal) {
    const form = document.getElementById('delete-jenjang-user-form');
    const userName = document.getElementById('delete-jenjang-user-name');

    deleteUserModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        form.action = trigger.dataset.action;
        userName.textContent = trigger.dataset.deleteName;
    });
}

document.querySelectorAll('[data-jenjang-role-modal][data-auto-open="true"]').forEach((modal) => {
    Modal.getOrCreateInstance(modal).show();
    modal.dataset.autoOpen = 'false';
});
