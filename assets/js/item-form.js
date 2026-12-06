function initItemFormChecklist() {
    const form = document.querySelector('.item-form');

    if (!form) {
        return;
    }

    const submitButton = form.querySelector('.btn-submit');
    const missingList = form.querySelector('.loan-form-missing-list');
    const requirementsBox = form.querySelector('.loan-form-requirements');
    const titleInput = form.querySelector('#item_title');
    const stockInput = form.querySelector('#stock_total');
    const imagePreview = form.querySelector('[data-item-image-preview]');

    if (!submitButton || !missingList || !requirementsBox || !titleInput || !stockInput) {
        return;
    }

    function hasImages() {
        return !!imagePreview && imagePreview.children.length > 0;
    }

    function getRequirements() {
        return [
            {
                label: 'Item name',
                complete: titleInput.value.trim() !== '',
                focusTarget: titleInput,
            },
            {
                label: 'Stock total',
                complete: (stockInput.value || '').trim() !== '',
                focusTarget: stockInput,
            },
            {
                label: 'At least one image',
                complete: hasImages(),
                focusTarget: null,
            },
        ];
    }

    function renderFormRequirements() {
        const requirements = getRequirements();
        const anyComplete = requirements.some((item) => item.complete === true);

        submitButton.disabled = !anyComplete;
        requirementsBox.hidden = false;
        missingList.innerHTML = requirements
            .map((item) => '<li class="' + (item.complete ? 'is-complete' : 'is-missing') + '">' + item.label + '</li>')
            .join('');
    }

    form.addEventListener('submit', function (event) {
        const requirements = getRequirements();
        const anyComplete = requirements.some((item) => item.complete === true);

        if (anyComplete) {
            return;
        }

        event.preventDefault();
        renderFormRequirements();
        titleInput.focus();
    });

    form.addEventListener('input', renderFormRequirements);
    form.addEventListener('change', renderFormRequirements);
    renderFormRequirements();
}


if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initItemFormChecklist);
} else {
    initItemFormChecklist();
}
