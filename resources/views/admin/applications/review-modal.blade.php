<div class="modal fade" id="rejectApplicationModal" tabindex="-1" aria-labelledby="rejectApplicationTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="rejectApplicationForm" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <input type="hidden" name="rejection_application" value="">
            <input type="hidden" name="review_action" value="">
            <div class="modal-header">
                <h2 class="modal-title h5" id="rejectApplicationTitle">Reject application</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted" id="rejectApplicationFarmer"></p>
                <div id="applicationRejectionFields">
                    <label class="form-label" for="applicationRejectionReason">Reason for rejection <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="remarks" id="applicationRejectionReason"
                        rows="4" maxlength="2000" required></textarea>
                    @error('remarks', 'applicationRejection')
                        <p class="small text-danger mt-2 mb-0" id="applicationRejectionError" hidden>{{ $message }}</p>
                    @enderror
                </div>
                <div id="reviewDecisionAttachmentFields" class="mt-3" hidden>
                    <label class="form-label" for="reviewDecisionAttachment">Decision document or photo <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" id="reviewDecisionAttachment" name="decision_attachment"
                        accept=".pdf,.jpg,.jpeg,.png,.webp" aria-describedby="reviewDecisionAttachmentHelp">
                    <span id="reviewDecisionAttachmentHelp" class="form-text">Attach the document or photo explaining the decision. PDF, JPG, PNG or WebP, up to 5 MB.</span>
                    @error('decision_attachment', 'applicationRejection')
                        <p class="small text-danger mt-2 mb-0" id="reviewDecisionAttachmentError" hidden>{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Reject Application</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('rejectApplicationModal');
    const form = document.getElementById('rejectApplicationForm');
    const reason = form.elements.remarks;
    const error = document.getElementById('applicationRejectionError');
    const attachment = form.elements.decision_attachment;
    const attachmentError = document.getElementById('reviewDecisionAttachmentError');
    const submit = form.querySelector('[type="submit"]');
    const oldAction = {{ Js::from((string) old('review_action', 'reject')) }};
    const oldId = {{ Js::from((string) old('rejection_application', '')) }};
    const oldReason = {{ Js::from((string) old('remarks', '')) }};

    modal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        if (!button?.dataset.reviewUrl) {
            event.preventDefault();
            return;
        }

        const action = button.dataset.reviewAction;
        const rejecting = action === 'reject';
        const requiresAttachment = button.dataset.requiresAttachment === '1';
        const failed = button.dataset.applicationId === oldId && action === oldAction;
        form.action = button.dataset.reviewUrl;
        form.elements.review_action.value = action;
        document.getElementById('rejectApplicationTitle').textContent = rejecting ? 'Reject application' : 'Approve application';
        document.getElementById('applicationRejectionFields').hidden = !rejecting;
        document.getElementById('reviewDecisionAttachmentFields').hidden = !requiresAttachment;
        submit.textContent = rejecting ? 'Reject Application' : 'Approve Application';
        submit.classList.toggle('btn-danger', rejecting);
        submit.classList.toggle('btn-success', !rejecting);
        reason.required = rejecting;
        reason.disabled = !rejecting;
        attachment.required = requiresAttachment;
        attachment.disabled = !requiresAttachment;
        attachment.value = '';
        attachment.classList.toggle('is-invalid', Boolean(attachmentError && failed));
        if (attachmentError) attachmentError.hidden = !failed;
        form.elements.rejection_application.value = button.dataset.applicationId;
        document.getElementById('rejectApplicationFarmer').textContent = button.dataset.farmerName;
        reason.value = failed ? oldReason : '';
        reason.setCustomValidity('');
        reason.classList.toggle('is-invalid', Boolean(error && failed));
        if (error) error.hidden = !failed;
    });

    modal.addEventListener('shown.bs.modal', () => {
        const firstField = !reason.disabled ? reason : !attachment.disabled ? attachment : submit;
        firstField.focus();
    });
    reason.addEventListener('input', () => {
        reason.setCustomValidity(reason.value && !reason.value.trim() ? 'Enter a reason for rejection.' : '');
        reason.classList.remove('is-invalid');
        if (error) error.hidden = true;
    });

    if ((error || attachmentError) && oldId) {
        const trigger = [...document.querySelectorAll('[data-review-url]')]
            .find(button => button.dataset.applicationId === oldId && button.dataset.reviewAction === oldAction);
        if (trigger) bootstrap.Modal.getOrCreateInstance(modal).show(trigger);
    }
});
</script>
