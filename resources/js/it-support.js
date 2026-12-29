import { Modal } from 'bootstrap';
import './admin-jenjang.js';
import './admin-jenjang-user-management.js';
import './admin-jenjang-record-details.js';
import './academic-management.js';
import './assignment-management.js';
import './kkm-management.js';
import './report-settings-management.js';

const profileSettingsModal = document.getElementById('profileSettingsModal');

if (profileSettingsModal && profileSettingsModal.dataset.autoOpen === 'true') {
    Modal.getOrCreateInstance(profileSettingsModal).show();
}

const jabatanFormModal = document.getElementById('jabatanFormModal');

if (jabatanFormModal) {
    const form = document.getElementById('jabatan-form');
    const formMethod = document.getElementById('jabatan-form-method');
    const formMode = document.getElementById('jabatan-form-mode');
    const formId = document.getElementById('jabatan-form-id');
    const codeInput = document.getElementById('kode_jabatan');
    const nameInput = document.getElementById('nama_jabatan');
    const descriptionInput = document.getElementById('deskripsi');
    const title = document.getElementById('jabatanFormModalLabel');
    const submitButton = document.getElementById('jabatan-form-submit');

    jabatanFormModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const isEditing = trigger.dataset.mode === 'edit';
        const restoreInput = jabatanFormModal.dataset.restoreInput === 'true';

        form.reset();
        form.action = isEditing
            ? trigger.dataset.action
            : form.dataset.storeAction;
        formMethod.value = isEditing ? 'PUT' : 'POST';
        formMode.value = isEditing ? 'edit' : 'create';
        formId.value = isEditing ? trigger.dataset.editJabatanId : '';
        codeInput.value = restoreInput
            ? jabatanFormModal.dataset.oldKode
            : isEditing ? trigger.dataset.kodeJabatan : '';
        nameInput.value = restoreInput
            ? jabatanFormModal.dataset.oldNama
            : isEditing ? trigger.dataset.namaJabatan : '';
        descriptionInput.value = restoreInput
            ? jabatanFormModal.dataset.oldDeskripsi
            : isEditing ? trigger.dataset.deskripsi : '';

        if (! restoreInput) {
            form.querySelectorAll('.is-invalid').forEach((input) => {
                input.classList.remove('is-invalid');
            });
        }

        title.textContent = isEditing ? 'Ubah Jabatan' : 'Tambah Jabatan';
        submitButton.textContent = isEditing ? 'Simpan Perubahan' : 'Tambah Jabatan';
    });

    if (jabatanFormModal.dataset.restoreInput === 'true') {
        const isEditing = jabatanFormModal.dataset.oldMode === 'edit';
        const editTriggers = document.querySelectorAll('[data-edit-jabatan-id]');
        const trigger = isEditing
            ? Array.from(editTriggers).find((button) => (
                button.dataset.editJabatanId === jabatanFormModal.dataset.oldJabatanId
            ))
            : document.querySelector('[data-jabatan-form-trigger="create"]');

        if (trigger instanceof HTMLElement) {
            Modal.getOrCreateInstance(jabatanFormModal).show(trigger);
            jabatanFormModal.dataset.restoreInput = 'false';
        }
    }
}

const deleteJabatanModal = document.getElementById('deleteJabatanModal');

if (deleteJabatanModal) {
    const form = document.getElementById('delete-jabatan-form');
    const jabatanName = document.getElementById('delete-jabatan-name');

    deleteJabatanModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        form.action = trigger.dataset.action;
        jabatanName.textContent = trigger.dataset.jabatanName;
    });
}

const jenjangFormModal = document.getElementById('jenjangFormModal');

if (jenjangFormModal) {
    const form = document.getElementById('jenjang-form');
    const formMethod = document.getElementById('jenjang-form-method');
    const formMode = document.getElementById('jenjang-form-mode');
    const formId = document.getElementById('jenjang-form-id');
    const codeInput = document.getElementById('kode_jenjang');
    const nameInput = document.getElementById('nama_jenjang');
    const descriptionInput = document.getElementById('deskripsi');
    const title = document.getElementById('jenjangFormModalLabel');
    const submitButton = document.getElementById('jenjang-form-submit');

    jenjangFormModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const isEditing = trigger.dataset.mode === 'edit';
        const restoreInput = jenjangFormModal.dataset.restoreInput === 'true';

        form.reset();
        form.action = isEditing
            ? trigger.dataset.action
            : form.dataset.storeAction;
        formMethod.value = isEditing ? 'PUT' : 'POST';
        formMode.value = isEditing ? 'edit' : 'create';
        formId.value = isEditing ? trigger.dataset.editJenjangId : '';
        codeInput.value = restoreInput
            ? jenjangFormModal.dataset.oldKode
            : isEditing ? trigger.dataset.kodeJenjang : '';
        nameInput.value = restoreInput
            ? jenjangFormModal.dataset.oldNama
            : isEditing ? trigger.dataset.namaJenjang : '';
        descriptionInput.value = restoreInput
            ? jenjangFormModal.dataset.oldDeskripsi
            : isEditing ? trigger.dataset.deskripsi : '';

        if (! restoreInput) {
            form.querySelectorAll('.is-invalid').forEach((input) => {
                input.classList.remove('is-invalid');
            });
        }

        title.textContent = isEditing ? 'Ubah Jenjang' : 'Tambah Jenjang';
        submitButton.textContent = isEditing ? 'Simpan Perubahan' : 'Tambah Jenjang';
    });

    if (jenjangFormModal.dataset.restoreInput === 'true') {
        const isEditing = jenjangFormModal.dataset.oldMode === 'edit';
        const editTriggers = document.querySelectorAll('[data-edit-jenjang-id]');
        const trigger = isEditing
            ? Array.from(editTriggers).find((button) => (
                button.dataset.editJenjangId === jenjangFormModal.dataset.oldJenjangId
            ))
            : document.querySelector('[data-jenjang-form-trigger="create"]');

        if (trigger instanceof HTMLElement) {
            Modal.getOrCreateInstance(jenjangFormModal).show(trigger);
            jenjangFormModal.dataset.restoreInput = 'false';
        }
    }
}

const deleteJenjangModal = document.getElementById('deleteJenjangModal');

if (deleteJenjangModal) {
    const form = document.getElementById('delete-jenjang-form');
    const jenjangName = document.getElementById('delete-jenjang-name');

    deleteJenjangModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        form.action = trigger.dataset.action;
        jenjangName.textContent = trigger.dataset.jenjangName;
    });
}

const roleFormModal = document.getElementById('roleFormModal');

if (roleFormModal) {
    const form = document.getElementById('role-form');
    const formMethod = document.getElementById('role-form-method');
    const formMode = document.getElementById('role-form-mode');
    const formId = document.getElementById('role-form-id');
    const nameInput = document.getElementById('role-name');
    const descriptionInput = document.getElementById('role-description');
    const title = document.getElementById('roleFormModalLabel');
    const submitButton = document.getElementById('role-form-submit');
    const permissionCheckboxes = roleFormModal.querySelectorAll('.role-permission-checkbox');

    roleFormModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const isEditing = trigger.dataset.mode === 'edit';
        const isViewing = trigger.dataset.mode === 'view';
        const restoreInput = roleFormModal.dataset.restoreInput === 'true';
        const permissionIds = restoreInput
            ? roleFormModal.dataset.oldPermissions.split(',').filter(Boolean)
            : isEditing || isViewing ? trigger.dataset.rolePermissions.split(',').filter(Boolean) : [];

        form.reset();
        form.action = isEditing ? trigger.dataset.action : form.dataset.storeAction;
        formMethod.value = isEditing ? 'PUT' : 'POST';
        formMode.value = isViewing ? 'view' : isEditing ? 'edit' : 'create';
        formId.value = isEditing || isViewing ? trigger.dataset.roleId : '';
        nameInput.value = restoreInput
            ? roleFormModal.dataset.oldRoleName
            : isEditing || isViewing ? trigger.dataset.roleName : '';
        nameInput.readOnly = isViewing || isEditing && trigger.dataset.systemRole === 'true';
        descriptionInput.value = restoreInput
            ? roleFormModal.dataset.oldRoleDescription
            : isEditing || isViewing ? trigger.dataset.roleDescription : '';
        descriptionInput.readOnly = isViewing;

        permissionCheckboxes.forEach((checkbox) => {
            checkbox.checked = permissionIds.includes(checkbox.value);
            checkbox.disabled = isViewing || roleFormModal.dataset.canAssignPermissions !== 'true';
        });

        if (!restoreInput) {
            form.querySelectorAll('.is-invalid').forEach((input) => {
                input.classList.remove('is-invalid');
            });
        }

        title.textContent = isViewing ? 'Lihat Role' : isEditing ? 'Ubah Role' : 'Tambah Role';
        submitButton.hidden = isViewing || roleFormModal.dataset.canSubmit !== 'true';
        submitButton.disabled = isViewing || roleFormModal.dataset.canSubmit !== 'true';
        submitButton.textContent = isEditing ? 'Simpan Perubahan' : 'Tambah Role';
    });

    if (roleFormModal.dataset.restoreInput === 'true') {
        const isEditing = roleFormModal.dataset.oldMode === 'edit';
        const editTriggers = document.querySelectorAll('[data-mode="edit"][data-role-id]');
        const trigger = isEditing
            ? Array.from(editTriggers).find((button) => (
                button.dataset.roleId === roleFormModal.dataset.oldRoleId
            ))
            : document.querySelector('[data-role-form-trigger="create"]');

        if (trigger instanceof HTMLElement) {
            Modal.getOrCreateInstance(roleFormModal).show(trigger);
            roleFormModal.dataset.restoreInput = 'false';
        }
    }
}

const deleteRoleModal = document.getElementById('deleteRoleModal');

if (deleteRoleModal) {
    const form = document.getElementById('delete-role-form');
    const roleName = document.getElementById('delete-role-name');

    deleteRoleModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        form.action = trigger.dataset.action;
        roleName.textContent = trigger.dataset.roleName;
    });
}
