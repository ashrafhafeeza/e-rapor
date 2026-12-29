import { Modal } from 'bootstrap';

const pascalCase = (value) => value
    .split('_')
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
    .join('');

const setFieldValue = (form, fieldName, value) => {
    const field = form.elements.namedItem(fieldName);

    if (
        !(field instanceof HTMLInputElement)
        && !(field instanceof HTMLSelectElement)
        && !(field instanceof HTMLTextAreaElement)
    ) {
        return;
    }

    if (field instanceof HTMLInputElement && field.type === 'file') {
        return;
    }

    field.value = value ?? '';
};

const initializeResourceModal = ({
    prefix,
    modalId,
    formId,
    titleId,
    storeTitle,
    updateTitle,
    fields,
    linkedAccountField = null,
}) => {
    const modal = document.getElementById(modalId);

    if (!modal) {
        return;
    }

    const form = document.getElementById(formId);
    const title = document.getElementById(titleId);
    const submitButton = form.querySelector('[data-submit-button]');

    modal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const isEditing = trigger.dataset.mode === 'edit';
        const restoreInput = modal.dataset.restoreInput === 'true';
        const idFieldName = `_${prefix}_id`;
        const resourceIdKey = `${prefix}Id`;

        form.reset();
        form.action = isEditing ? trigger.dataset.action : form.dataset.storeAction;
        form.elements.namedItem('_method').value = isEditing ? 'PUT' : 'POST';
        form.elements.namedItem('_form_mode').value = isEditing ? 'edit' : 'create';
        form.elements.namedItem(idFieldName).value = isEditing ? trigger.dataset[resourceIdKey] : '';

        fields.forEach((fieldName) => {
            const value = restoreInput
                ? modal.dataset[`old${pascalCase(fieldName)}`]
                : isEditing ? trigger.dataset[`${prefix}${pascalCase(fieldName)}`] : '';

            setFieldValue(form, fieldName, value);
        });

        if (linkedAccountField) {
            const select = form.elements.namedItem(linkedAccountField);
            const currentProfileId = isEditing ? trigger.dataset[resourceIdKey] : '';

            Array.from(select.options).forEach((option) => {
                const profileId = option.dataset.guruProfileId;
                option.disabled = Boolean(profileId) && profileId !== currentProfileId;
            });
        }

        if (!restoreInput) {
            form.querySelectorAll('.is-invalid').forEach((field) => {
                field.classList.remove('is-invalid');
            });
        }

        title.textContent = isEditing ? updateTitle : storeTitle;
        submitButton.textContent = isEditing ? 'Simpan Perubahan' : storeTitle;
    });

    if (modal.dataset.restoreInput === 'true') {
        const isEditing = modal.dataset.oldMode === 'edit';
        const idKey = `${prefix}Id`;
        const triggers = document.querySelectorAll(`[data-${prefix}-id]`);
        const trigger = isEditing
            ? Array.from(triggers).find((button) => button.dataset[idKey] === modal.dataset.oldId)
            : document.querySelector(`[data-${prefix}-create-trigger]`);

        if (trigger instanceof HTMLElement) {
            Modal.getOrCreateInstance(modal).show(trigger);
            modal.dataset.restoreInput = 'false';
        }
    }
};

const initializeDeleteModal = (modalId) => {
    const modal = document.getElementById(modalId);

    if (!modal) {
        return;
    }

    modal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        modal.querySelector('form').action = trigger.dataset.action;
        modal.querySelector('[data-delete-name]').textContent = trigger.dataset.deleteName;
    });
};

initializeResourceModal({
    prefix: 'school',
    modalId: 'schoolFormModal',
    formId: 'school-form',
    titleId: 'schoolFormModalLabel',
    storeTitle: 'Tambah Sekolah',
    updateTitle: 'Ubah Sekolah',
    fields: [
        'nama_sekolah', 'npsn', 'alamat', 'kelurahan', 'kecamatan', 'kabupaten',
        'kota', 'provinsi', 'kode_pos', 'telepon', 'email', 'website', 'status',
    ],
});

initializeResourceModal({
    prefix: 'guru',
    modalId: 'teacherFormModal',
    formId: 'teacher-form',
    titleId: 'teacherFormModalLabel',
    storeTitle: 'Tambah Guru',
    updateTitle: 'Ubah Guru',
    fields: [
        'user_id', 'sekolah_id', 'nip', 'nuptk', 'nama', 'gelar_depan',
        'gelar_belakang', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'agama', 'alamat', 'no_hp', 'email', 'pendidikan_terakhir',
        'status_kepegawaian',
    ],
    linkedAccountField: 'user_id',
});

initializeResourceModal({
    prefix: 'siswa',
    modalId: 'studentFormModal',
    formId: 'student-form',
    titleId: 'studentFormModalLabel',
    storeTitle: 'Tambah Siswa',
    updateTitle: 'Ubah Siswa',
    fields: [
        'sekolah_id', 'nis', 'nisn', 'nama', 'jenis_kelamin', 'tempat_lahir',
        'tanggal_lahir', 'agama', 'alamat', 'no_hp', 'email', 'nama_ayah',
        'nama_ibu', 'nama_wali', 'pekerjaan_ayah', 'pekerjaan_ibu', 'status',
        'status_santri',
    ],
});

initializeDeleteModal('deleteSchoolModal');
initializeDeleteModal('deleteTeacherModal');
initializeDeleteModal('deleteStudentModal');
