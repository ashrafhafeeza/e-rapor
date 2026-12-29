import { Modal } from 'bootstrap';

const teacherAssignmentModal = document.querySelector('[data-teacher-assignment-modal]');

if (teacherAssignmentModal instanceof HTMLElement) {
    const form = teacherAssignmentModal.querySelector('[data-teacher-assignment-form]');
    const guruSelect = teacherAssignmentModal.querySelector('[data-assignment-guru]');
    const yearSelect = teacherAssignmentModal.querySelector('[data-assignment-year]');
    const semesterSelect = teacherAssignmentModal.querySelector('[data-assignment-semester]');
    const rombelSelect = teacherAssignmentModal.querySelector('[data-assignment-rombel]');
    const mapelSelect = teacherAssignmentModal.querySelector('[data-assignment-mapel]');
    const statusSelect = teacherAssignmentModal.querySelector('[data-assignment-status]');
    const methodInput = teacherAssignmentModal.querySelector('[data-assignment-method]');
    const modeInput = teacherAssignmentModal.querySelector('[data-assignment-mode]');
    const recordIdInput = teacherAssignmentModal.querySelector('[data-assignment-record-id]');
    const title = teacherAssignmentModal.querySelector('[data-assignment-title]');
    const submitLabel = teacherAssignmentModal.querySelector('[data-assignment-submit-label]');
    const submitButton = teacherAssignmentModal.querySelector('[data-assignment-submit]');

    if (
        form instanceof HTMLFormElement
        && guruSelect instanceof HTMLSelectElement
        && yearSelect instanceof HTMLSelectElement
        && semesterSelect instanceof HTMLSelectElement
        && rombelSelect instanceof HTMLSelectElement
        && mapelSelect instanceof HTMLSelectElement
        && statusSelect instanceof HTMLSelectElement
        && methodInput instanceof HTMLInputElement
        && modeInput instanceof HTMLInputElement
        && recordIdInput instanceof HTMLInputElement
    ) {
        let preserveValuesOnShow = false;
        let editingValues = null;

        const resetSelect = (select) => {
            select.selectedIndex = 0;

            Array.from(select.options).forEach((option, index) => {
                if (index > 0) {
                    option.hidden = false;
                    option.disabled = false;
                }
            });
        };

        const resetSelects = () => {
            [guruSelect, yearSelect, semesterSelect, rombelSelect, mapelSelect, statusSelect].forEach(resetSelect);
        };

        const filterSelect = (select, attribute, value) => {
            let selectedOptionIsVisible = false;

            Array.from(select.options).forEach((option, index) => {
                if (index === 0) {
                    return;
                }

                const matches = value === '' || option.dataset[attribute] === value;
                option.hidden = !matches;
                option.disabled = !matches;

                if (matches && option.selected) {
                    selectedOptionIsVisible = true;
                }
            });

            if (!selectedOptionIsVisible) {
                select.selectedIndex = 0;
            }
        };

        const updateOptions = () => {
            const selectedGuru = guruSelect.selectedOptions[0];
            const schoolId = selectedGuru?.dataset.sekolahId ?? '';
            const jenjangId = selectedGuru?.dataset.jenjangId ?? '';

            filterSelect(yearSelect, 'sekolahId', schoolId);

            const yearId = yearSelect.selectedOptions[0]?.value ?? '';
            filterSelect(semesterSelect, 'tahunAjaranId', yearId);

            const semesterId = semesterSelect.selectedOptions[0]?.value ?? '';
            filterSelect(rombelSelect, 'semesterId', semesterId);
            filterSelect(mapelSelect, 'jenjangId', jenjangId);

            [
                [guruSelect, editingValues?.guruId],
                [rombelSelect, editingValues?.rombelId],
                [mapelSelect, editingValues?.mapelId],
            ].forEach(([select, currentValue]) => {
                Array.from(select.options).forEach((option, index) => {
                    if (index === 0) {
                        return;
                    }

                    const isCurrentValue = editingValues !== null && option.value === currentValue;
                    const isSelectable = option.dataset.status === 'aktif' || isCurrentValue;
                    option.disabled = option.disabled || !isSelectable;

                    if (!isSelectable && option.selected) {
                        select.selectedIndex = 0;
                    }
                });
            });
        };

        const restoreField = (name, value) => {
            if (value !== '') {
                const field = form.elements.namedItem(name);

                if (field instanceof HTMLSelectElement) {
                    field.value = value;
                }

                updateOptions();
            }
        };

        const setFormMode = (isEditing, action = '', recordId = '', values = null) => {
            editingValues = isEditing ? values : null;
            form.action = isEditing ? action : form.dataset.storeAction;
            methodInput.value = isEditing ? 'PUT' : 'POST';
            modeInput.value = isEditing ? 'edit' : 'create';
            recordIdInput.value = isEditing ? recordId : '';
            title.textContent = isEditing ? 'Ubah Penugasan Guru' : 'Tambah Penugasan Guru';
            submitLabel.textContent = isEditing ? 'Simpan Perubahan' : 'Simpan Penugasan';

            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = !isEditing && teacherAssignmentModal.dataset.canCreate !== 'true';
            }
        };

        teacherAssignmentModal.addEventListener('show.bs.modal', (event) => {
            if (preserveValuesOnShow) {
                preserveValuesOnShow = false;

                return;
            }

            const trigger = event.relatedTarget;
            const isEditing = trigger instanceof HTMLElement && trigger.dataset.mode === 'edit';

            form.reset();
            resetSelects();

            if (trigger instanceof HTMLElement) {
                setFormMode(isEditing, trigger.dataset.action ?? '', trigger.dataset.recordId ?? '', trigger.dataset);
            }

            if (isEditing && trigger instanceof HTMLElement) {
                guruSelect.value = trigger.dataset.guruId ?? '';
                updateOptions();
                yearSelect.value = trigger.dataset.tahunAjaranId ?? '';
                updateOptions();
                semesterSelect.value = trigger.dataset.semesterId ?? '';
                updateOptions();
                rombelSelect.value = trigger.dataset.rombelId ?? '';
                mapelSelect.value = trigger.dataset.mapelId ?? '';
                statusSelect.value = trigger.dataset.status ?? 'aktif';
                updateOptions();
            } else {
                updateOptions();
            }

            if (teacherAssignmentModal.dataset.restoreInput !== 'true') {
                form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            }
        });

        if (teacherAssignmentModal.dataset.restoreInput === 'true') {
            const isEditing = teacherAssignmentModal.dataset.oldMode === 'edit';
            const oldId = teacherAssignmentModal.dataset.oldId ?? '';
            const trigger = isEditing
                ? Array.from(teacherAssignmentModal.querySelectorAll('[data-mode="edit"][data-record-id]'))
                    .find((button) => button.dataset.recordId === oldId)
                : teacherAssignmentModal.querySelector('[data-create-trigger]');

            if (trigger instanceof HTMLElement) {
                preserveValuesOnShow = true;
                Modal.getOrCreateInstance(teacherAssignmentModal).show(trigger);
                setFormMode(isEditing, trigger.dataset.action ?? '', trigger.dataset.recordId ?? '', trigger.dataset);
            } else if (isEditing && oldId !== '') {
                preserveValuesOnShow = true;
                form.reset();
                resetSelects();
                setFormMode(
                    true,
                    form.dataset.updateActionTemplate.replace('__MENGAJAR_ID__', oldId),
                    oldId,
                    {
                        guruId: teacherAssignmentModal.dataset.oldGuruId ?? '',
                        rombelId: teacherAssignmentModal.dataset.oldRombelId ?? '',
                        mapelId: teacherAssignmentModal.dataset.oldMapelId ?? '',
                    },
                );
                updateOptions();
                Modal.getOrCreateInstance(teacherAssignmentModal).show();
            }

            if (trigger instanceof HTMLElement || (isEditing && oldId !== '')) {
                restoreField('guru_id', teacherAssignmentModal.dataset.oldGuruId ?? '');
                restoreField('tahun_ajaran_id', teacherAssignmentModal.dataset.oldTahunAjaranId ?? '');
                restoreField('semester_id', teacherAssignmentModal.dataset.oldSemesterId ?? '');
                restoreField('rombel_id', teacherAssignmentModal.dataset.oldRombelId ?? '');
                restoreField('mapel_id', teacherAssignmentModal.dataset.oldMapelId ?? '');
                restoreField('status', teacherAssignmentModal.dataset.oldStatus ?? 'aktif');
                teacherAssignmentModal.dataset.restoreInput = 'false';
            }
        }

        guruSelect.addEventListener('change', () => updateOptions());
        yearSelect.addEventListener('change', () => updateOptions());
        semesterSelect.addEventListener('change', () => updateOptions());
    }
}

const teacherAssignmentDeleteModal = document.querySelector('[data-teacher-assignment-delete-modal]');

if (teacherAssignmentDeleteModal instanceof HTMLElement) {
    const form = teacherAssignmentDeleteModal.querySelector('form');
    const assignmentName = teacherAssignmentDeleteModal.querySelector('[data-assignment-delete-name]');

    teacherAssignmentDeleteModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        form.action = trigger.dataset.action ?? '';
        assignmentName.textContent = trigger.dataset.deleteName ?? '';
    });
}

const waliYearFilter = document.querySelector('[data-wali-year-filter]');
const waliSemesterFilter = document.querySelector('[data-wali-semester-filter]');

if (waliYearFilter instanceof HTMLSelectElement && waliSemesterFilter instanceof HTMLSelectElement) {
    const updateSemesters = () => {
        const yearId = waliYearFilter.value;
        let selectedSemesterIsVisible = false;

        Array.from(waliSemesterFilter.options).forEach((option, index) => {
            if (index === 0) {
                return;
            }

            const matches = yearId === '' || option.dataset.tahunAjaranId === yearId;
            option.hidden = !matches;
            option.disabled = !matches;

            if (matches && option.selected) {
                selectedSemesterIsVisible = true;
            }
        });

        if (!selectedSemesterIsVisible) {
            waliSemesterFilter.selectedIndex = 0;
        }
    };

    waliYearFilter.addEventListener('change', updateSemesters);
    updateSemesters();
}
