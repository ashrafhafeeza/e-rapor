<div
    class="modal fade"
    id="recordDetailModal"
    tabindex="-1"
    aria-labelledby="recordDetailModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="recordDetailModalLabel" data-record-detail-title>Detail Data</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <img
                        alt=""
                        class="rounded-circle border object-fit-cover"
                        width="96"
                        height="96"
                        data-record-detail-photo
                        hidden
                    >
                </div>
                <dl class="row g-3 mb-0" data-record-detail-fields></dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
