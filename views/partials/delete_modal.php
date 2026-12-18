<dialog id="ae-delete-modal" class="ae-modal" aria-labelledby="ae-delete-modal-title" aria-describedby="ae-delete-modal-warning">
    <div class="ae-modal-header">
        <h2 id="ae-delete-modal-title">Confirm Deletion</h2>
        <button type="button" class="ae-toast-close" id="ae-delete-modal-close-x" aria-label="Close modal">&times;</button>
    </div>
    <form method="post" action="" id="ae-delete-modal-form" novalidate>
        <div class="ae-modal-body">
            <div class="alert alert-warning" role="alert" id="ae-delete-modal-warning" style="margin-top:0;">
                Are you sure you want to permanently delete this item? This action cannot be undone.
            </div>
            <dl class="meta-list" id="ae-delete-modal-meta"></dl>
            <input type="hidden" name="csrf_token" id="ae-delete-modal-csrf" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" id="ae-delete-modal-id" value="">
            <div id="ae-delete-modal-extras"></div>
        </div>
        <div class="ae-modal-footer">
            <button type="button" class="btn btn-outline" id="ae-delete-modal-cancel">Cancel</button>
            <button type="submit" class="btn btn-danger" id="ae-delete-modal-confirm">
                <span class="ae-spinner" aria-hidden="true"></span>
                <span>Confirm delete</span>
            </button>
        </div>
    </form>
</dialog>
