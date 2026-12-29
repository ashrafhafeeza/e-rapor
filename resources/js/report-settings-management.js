import { Modal } from 'bootstrap';

const reportSettingsModal = document.querySelector('[data-report-settings-modal]');

if (reportSettingsModal instanceof HTMLElement) {
    const form = reportSettingsModal.querySelector('[data-report-settings-form]');
    const schoolIdInput = reportSettingsModal.querySelector('[data-report-school-id]');
    const schoolNameInput = reportSettingsModal.querySelector('[data-report-school-name]');
    const headmasterNameInput = reportSettingsModal.querySelector('[data-report-kepala-sekolah]');
    const headmasterNipInput = reportSettingsModal.querySelector('[data-report-nip-kepala-sekolah]');
    const publicationPlaceInput = reportSettingsModal.querySelector('[data-report-tempat-terbit]');
    const publicationDateInput = reportSettingsModal.querySelector('[data-report-tanggal-terbit]');
    const logoInput = reportSettingsModal.querySelector('[data-report-logo-input]');
    const logoContainer = reportSettingsModal.querySelector('[data-report-logo-container]');
    const logoPreview = reportSettingsModal.querySelector('[data-report-logo-preview]');
    const title = reportSettingsModal.querySelector('[data-report-settings-title]');

    if (
        form instanceof HTMLFormElement
        && schoolIdInput instanceof HTMLInputElement
        && schoolNameInput instanceof HTMLInputElement
        && headmasterNameInput instanceof HTMLInputElement
        && headmasterNipInput instanceof HTMLInputElement
        && publicationPlaceInput instanceof HTMLInputElement
        && publicationDateInput instanceof HTMLInputElement
        && logoInput instanceof HTMLInputElement
        && logoContainer instanceof HTMLElement
        && logoPreview instanceof HTMLImageElement
        && title instanceof HTMLElement
    ) {
        let previewObjectUrl = null;

        const showLogo = (url) => {
            logoPreview.src = url;
            logoContainer.hidden = url === '';
        };

        reportSettingsModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;

            if (!(trigger instanceof HTMLElement)) {
                return;
            }

            const restoringInput = reportSettingsModal.dataset.restoreInput === 'true';
            const schoolId = restoringInput
                ? reportSettingsModal.dataset.oldSchoolId ?? ''
                : trigger.dataset.reportSettingsSchoolId ?? '';
            const selectedTrigger = restoringInput
                ? Array.from(document.querySelectorAll('[data-report-settings-school-id]'))
                    .find((button) => button.dataset.reportSettingsSchoolId === schoolId)
                : trigger;

            if (!(selectedTrigger instanceof HTMLElement)) {
                return;
            }

            form.reset();
            form.action = selectedTrigger.dataset.action
                ?? form.dataset.updateActionTemplate.replace('__SEKOLAH_ID__', schoolId);
            schoolIdInput.value = schoolId;
            schoolNameInput.value = selectedTrigger.dataset.schoolName ?? '';
            headmasterNameInput.value = restoringInput
                ? reportSettingsModal.dataset.oldKepalaSekolah ?? ''
                : selectedTrigger.dataset.kepalaSekolah ?? '';
            headmasterNipInput.value = restoringInput
                ? reportSettingsModal.dataset.oldNipKepalaSekolah ?? ''
                : selectedTrigger.dataset.nipKepalaSekolah ?? '';
            publicationPlaceInput.value = restoringInput
                ? reportSettingsModal.dataset.oldTempatTerbit ?? ''
                : selectedTrigger.dataset.tempatTerbit ?? '';
            publicationDateInput.value = restoringInput
                ? reportSettingsModal.dataset.oldTanggalTerbit ?? ''
                : selectedTrigger.dataset.tanggalTerbit ?? '';
            title.textContent = selectedTrigger.dataset.mode === 'edit'
                ? 'Edit Pengaturan Rapor'
                : 'Atur Pengaturan Rapor';

            if (previewObjectUrl !== null) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }

            showLogo(selectedTrigger.dataset.logoUrl ?? '');

            if (!restoringInput) {
                form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
            }

            reportSettingsModal.dataset.restoreInput = 'false';
        });

        logoInput.addEventListener('change', () => {
            if (previewObjectUrl !== null) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }

            const [file] = logoInput.files ?? [];

            if (file instanceof File) {
                previewObjectUrl = URL.createObjectURL(file);
                showLogo(previewObjectUrl);
            }
        });

        if (reportSettingsModal.dataset.restoreInput === 'true') {
            const schoolId = reportSettingsModal.dataset.oldSchoolId ?? '';
            const trigger = Array.from(document.querySelectorAll('[data-report-settings-school-id]'))
                .find((button) => button.dataset.reportSettingsSchoolId === schoolId);

            if (trigger instanceof HTMLElement) {
                Modal.getOrCreateInstance(reportSettingsModal).show(trigger);
            }
        }
    }
}
