import { Modal } from 'bootstrap';

const kkmModal = document.querySelector('[data-kkm-modal]');

if (kkmModal instanceof HTMLElement) {
    const form = kkmModal.querySelector('[data-kkm-form]');
    const methodInput = kkmModal.querySelector('[data-kkm-method]');
    const modeInput = kkmModal.querySelector('[data-kkm-mode]');
    const recordIdInput = kkmModal.querySelector('[data-kkm-record-id]');
    const mapelSelect = kkmModal.querySelector('[data-kkm-mapel]');
    const rombelSelect = kkmModal.querySelector('[data-kkm-rombel]');
    const semesterSelect = kkmModal.querySelector('[data-kkm-semester]');
    const mapelHiddenInput = kkmModal.querySelector('[data-kkm-mapel-hidden]');
    const rombelHiddenInput = kkmModal.querySelector('[data-kkm-rombel-hidden]');
    const semesterHiddenInput = kkmModal.querySelector('[data-kkm-semester-hidden]');
    const valueInput = kkmModal.querySelector('[data-kkm-value]');
    const statusSelect = kkmModal.querySelector('[data-kkm-status]');
    const title = kkmModal.querySelector('[data-kkm-title]');
    const submitLabel = kkmModal.querySelector('[data-kkm-submit-label]');
    const submitButton = kkmModal.querySelector('[data-kkm-submit]');
    const contextFields = kkmModal.querySelectorAll('[data-kkm-context-field]');

    if (
        form instanceof HTMLFormElement
        && methodInput instanceof HTMLInputElement
        && modeInput instanceof HTMLInputElement
        && recordIdInput instanceof HTMLInputElement
        && mapelSelect instanceof HTMLSelectElement
        && rombelSelect instanceof HTMLSelectElement
        && semesterSelect instanceof HTMLSelectElement
        && mapelHiddenInput instanceof HTMLInputElement
        && rombelHiddenInput instanceof HTMLInputElement
        && semesterHiddenInput instanceof HTMLInputElement
        && valueInput instanceof HTMLInputElement
        && statusSelect instanceof HTMLSelectElement
        && title instanceof HTMLElement
        && submitLabel instanceof HTMLElement
        && submitButton instanceof HTMLButtonElement
    ) {
        const updateContextOptions = () => {
            const semesterId = semesterSelect.value;
            const selectedRombel = rombelSelect.selectedOptions[0];

            if (
                semesterId !== ''
                && selectedRombel instanceof HTMLOptionElement
                && selectedRombel.value !== ''
                && selectedRombel.dataset.semesterId !== semesterId
            ) {
                rombelSelect.value = '';
            }

            Array.from(rombelSelect.options).forEach((option, index) => {
                if (index === 0) {
                    return;
                }

                const matches = semesterId === '' || option.dataset.semesterId === semesterId;
                option.hidden = !matches;
                option.disabled = !matches;
            });

            const activeRombel = rombelSelect.selectedOptions[0];
            const rombelSemesterId = activeRombel instanceof HTMLOptionElement
                ? activeRombel.dataset.semesterId ?? ''
                : '';

            Array.from(semesterSelect.options).forEach((option, index) => {
                if (index === 0) {
                    return;
                }

                const matches = rombelSemesterId === '' || option.value === rombelSemesterId;
                option.hidden = !matches;
                option.disabled = !matches;
            });
        };

        const setMode = (isEditing, trigger = null, fallbackRecordId = '') => {
            const recordId = isEditing
                ? trigger instanceof HTMLElement ? trigger.dataset.kkmRecordId ?? fallbackRecordId : fallbackRecordId
                : '';
            const action = isEditing
                ? trigger instanceof HTMLElement
                    ? trigger.dataset.action ?? form.dataset.updateActionTemplate.replace('__MAPEL_ROMBEL_ID__', recordId)
                    : form.dataset.updateActionTemplate.replace('__MAPEL_ROMBEL_ID__', recordId)
                : form.dataset.storeAction;

            form.action = action;
            methodInput.value = isEditing ? 'PUT' : 'POST';
            modeInput.value = isEditing ? 'edit' : 'create';
            recordIdInput.value = recordId;
            title.textContent = isEditing ? 'Edit KKM' : 'Tambah KKM';
            submitLabel.textContent = isEditing ? 'Simpan Perubahan' : 'Simpan KKM';
            submitButton.disabled = !isEditing && kkmModal.dataset.canCreate !== 'true';
            contextFields.forEach((field) => {
                field.disabled = isEditing;
            });
            [mapelHiddenInput, rombelHiddenInput, semesterHiddenInput].forEach((field) => {
                field.disabled = !isEditing;
            });
        };

        kkmModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            const restoringInput = kkmModal.dataset.restoreInput === 'true';
            const isEditing = restoringInput
                ? kkmModal.dataset.oldMode === 'edit'
                : trigger instanceof HTMLElement && trigger.dataset.kkmMode === 'edit';
            const recordId = restoringInput
                ? kkmModal.dataset.oldId ?? ''
                : trigger instanceof HTMLElement ? trigger.dataset.kkmRecordId ?? '' : '';
            const editTrigger = isEditing
                ? Array.from(kkmModal.querySelectorAll('[data-kkm-mode="edit"]'))
                    .find((button) => button.dataset.kkmRecordId === recordId)
                : null;
            const activeTrigger = restoringInput ? editTrigger : trigger;

            if (!restoringInput && !(activeTrigger instanceof HTMLElement)) {
                return;
            }

            form.reset();
            contextFields.forEach((field) => {
                field.disabled = false;
            });
            setMode(isEditing, activeTrigger instanceof HTMLElement ? activeTrigger : null, recordId);

            if (isEditing && activeTrigger instanceof HTMLElement) {
                mapelSelect.value = activeTrigger.dataset.mapelId ?? '';
                rombelSelect.value = activeTrigger.dataset.rombelId ?? '';
                semesterSelect.value = activeTrigger.dataset.semesterId ?? '';
                valueInput.value = activeTrigger.dataset.nilaiKkm ?? '';
                statusSelect.value = activeTrigger.dataset.statusKkm ?? 'nonaktif';
            }

            if (restoringInput) {
                mapelSelect.value = kkmModal.dataset.oldMapelId ?? '';
                rombelSelect.value = kkmModal.dataset.oldRombelId ?? '';
                semesterSelect.value = kkmModal.dataset.oldSemesterId ?? '';
                valueInput.value = kkmModal.dataset.oldNilaiKkm ?? '';
                statusSelect.value = kkmModal.dataset.oldStatusKkm ?? 'aktif';
            }

            mapelHiddenInput.value = mapelSelect.value;
            rombelHiddenInput.value = rombelSelect.value;
            semesterHiddenInput.value = semesterSelect.value;
            updateContextOptions();

            if (!restoringInput) {
                form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            }

            kkmModal.dataset.restoreInput = 'false';
        });

        rombelSelect.addEventListener('change', updateContextOptions);
        semesterSelect.addEventListener('change', updateContextOptions);

        if (kkmModal.dataset.restoreInput === 'true') {
            const isEditing = kkmModal.dataset.oldMode === 'edit';
            const recordId = kkmModal.dataset.oldId ?? '';
            const trigger = isEditing
                ? Array.from(kkmModal.querySelectorAll('[data-kkm-mode="edit"]'))
                    .find((button) => button.dataset.kkmRecordId === recordId)
                : kkmModal.querySelector('[data-kkm-create-trigger]');

            if (trigger instanceof HTMLElement) {
                Modal.getOrCreateInstance(kkmModal).show(trigger);
            } else if (isEditing && recordId !== '') {
                Modal.getOrCreateInstance(kkmModal).show();
            }
        }
    }
}
