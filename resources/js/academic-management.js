import { Modal } from 'bootstrap';

function datasetKey(fieldName) {
    return fieldName.replace(/_([a-z])/g, (_, letter) => letter.toUpperCase());
}

document.querySelectorAll('[data-academic-form-modal]').forEach((modal) => {
    const form = modal.querySelector('[data-academic-form]');
    const methodInput = form.querySelector('[data-form-method]');
    const modeInput = form.querySelector('[data-form-mode]');
    const recordIdInput = form.querySelector('[data-record-id]');
    const title = modal.querySelector('[data-form-title]');
    const submitButton = modal.querySelector('[data-form-submit]');

    modal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const isEditing = trigger.dataset.mode === 'edit';
        const restoreInput = modal.dataset.restoreInput === 'true';
        const fields = form.querySelectorAll('[data-form-field]');

        form.reset();
        form.action = isEditing ? trigger.dataset.action : form.dataset.storeAction;
        methodInput.value = isEditing ? 'PUT' : 'POST';
        modeInput.value = isEditing ? 'edit' : 'create';
        recordIdInput.value = isEditing ? trigger.dataset.recordId : '';

        modal.querySelectorAll('[data-create-only]').forEach((element) => {
            element.hidden = isEditing;
        });
        modal.querySelectorAll('[data-edit-only]').forEach((element) => {
            element.hidden = !isEditing;
        });
        modal.querySelectorAll('[data-edit-value]').forEach((element) => {
            element.textContent = trigger.dataset[element.dataset.editValue] ?? '';
        });

        fields.forEach((field) => {
            const fieldName = field.dataset.formField;
            const key = datasetKey(fieldName);
            const oldValue = modal.dataset[`old${key.charAt(0).toUpperCase()}${key.slice(1)}`];
            const triggerValue = trigger.dataset[key];

            if (restoreInput && oldValue !== undefined) {
                field.value = oldValue;
            } else if (triggerValue !== undefined) {
                field.value = triggerValue;
            }

            field.disabled = isEditing && field.dataset.updateReadonly === 'true';
            if (!restoreInput) {
                field.classList.remove('is-invalid');
            }
        });

        if (title) {
            title.textContent = isEditing ? modal.dataset.titleUpdate : modal.dataset.titleCreate;
        }
        if (submitButton) {
            submitButton.textContent = isEditing ? modal.dataset.submitUpdate : modal.dataset.submitCreate;
        }

        modal.querySelector('[data-rombel-year-select]')?.dispatchEvent(new Event('change'));
    });

    if (modal.dataset.restoreInput === 'true') {
        const isEditing = modal.dataset.oldMode === 'edit';
        const trigger = isEditing
            ? Array.from(modal.querySelectorAll('[data-mode="edit"][data-record-id]'))
                .find((button) => button.dataset.recordId === modal.dataset.oldId)
            : modal.querySelector('[data-create-trigger]');

        if (trigger instanceof HTMLElement) {
            Modal.getOrCreateInstance(modal).show(trigger);
            modal.dataset.restoreInput = 'false';
        }
    }
});

document.querySelectorAll('[data-academic-delete-modal]').forEach((modal) => {
    const form = modal.querySelector('form');
    const recordName = modal.querySelector('[data-delete-name]');

    modal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        form.action = trigger.dataset.action;
        recordName.textContent = trigger.dataset.deleteName;
    });
});

document.querySelectorAll('[data-rombel-year-select]').forEach((yearSelect) => {
    const modal = yearSelect.closest('[data-academic-form-modal]');
    const semesterSelect = modal.querySelector('[data-rombel-semester-select]');
    const teacherSelect = modal.querySelector('[data-rombel-teacher-select]');

    const filterOptions = (select, dataAttribute, selectedId) => {
        Array.from(select.options).forEach((option, index) => {
            if (index === 0) {
                return;
            }

            const isAvailable = option.dataset[dataAttribute] === selectedId;
            option.hidden = !isAvailable;
            option.disabled = !isAvailable;
        });

        if (
            select.selectedOptions.length === 0
            || select.selectedOptions[0].disabled
        ) {
            select.value = '';
        }
    };

    const updateRelatedOptions = () => {
        const selectedYear = yearSelect.selectedOptions[0];
        filterOptions(semesterSelect, 'tahunAjaranId', yearSelect.value);
        filterOptions(teacherSelect, 'sekolahId', selectedYear?.dataset.sekolahId ?? '');
    };

    yearSelect.addEventListener('change', updateRelatedOptions);
});
