const recordDetailModal = document.getElementById('recordDetailModal');

if (recordDetailModal) {
    const title = recordDetailModal.querySelector('[data-record-detail-title]');
    const photo = recordDetailModal.querySelector('[data-record-detail-photo]');
    const details = recordDetailModal.querySelector('[data-record-detail-fields]');

    recordDetailModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;

        if (!(trigger instanceof HTMLElement)) {
            return;
        }

        const fields = JSON.parse(trigger.dataset.recordDetails);

        title.textContent = trigger.dataset.recordTitle;
        if (trigger.dataset.recordPhoto) {
            photo.src = trigger.dataset.recordPhoto;
            photo.alt = `Foto ${trigger.dataset.recordTitle}`;
        } else {
            photo.removeAttribute('src');
            photo.alt = '';
        }
        photo.hidden = !trigger.dataset.recordPhoto;
        details.replaceChildren();

        fields.forEach(({ label, value }) => {
            const item = document.createElement('div');
            const name = document.createElement('dt');
            const content = document.createElement('dd');

            item.className = 'col-12 col-sm-6';
            name.className = 'small text-secondary mb-1';
            name.textContent = label;
            content.className = 'mb-0 text-break';
            content.textContent = value || '—';
            item.append(name, content);
            details.append(item);
        });
    });
}
