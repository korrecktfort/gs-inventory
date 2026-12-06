const gsItemModalHtmlCache = new Map();

// Maps the view field name (data-item-field) to the edit control (data-item-edit-field)
// and the POST key expected by gs_update_item_fields.
const GS_ITEM_EDIT_FIELDS = [
    { view: 'name', edit: 'name', post: 'item_title' },
    { view: 'stock', edit: 'stock', post: 'stock_total' },
    { view: 'condition', edit: 'condition', post: 'condition' },
    { view: 'storage_location', edit: 'storage_location', post: 'storage_location' },
    { view: 'tags', edit: 'tags', post: 'tags' },
    { view: 'acquisition_year', edit: 'acquisition_year', post: 'acquisition_year' },
    { view: 'acquisition_value', edit: 'acquisition_value', post: 'acquisition_value' },
    { view: 'acquisition_method', edit: 'acquisition_method', post: 'acquisition_method' },
    { view: 'notes', edit: 'notes', post: 'notes' },
];

// Image galleries use their own view/edit field names (no simple post value - handled as files + removed ids).
const GS_ITEM_GALLERY_TOGGLE_FIELDS = [
    { view: 'image', edit: 'images' },
    { view: 'receipts', edit: 'receipts' },
];

const GS_ITEM_GALLERY_FIELDS = ['images', 'receipts'];

function gsGetModal() {
    return document.getElementById('item-modal-trigger');
}

function gsSetModalOpenState(isOpen) {
    const modal = gsGetModal();
    if (!modal) {
        return;
    }

    modal.hidden = !isOpen;
    document.body.classList.toggle('item-modal-open', isOpen);
}

function gsGetModalHost() {
    const modal = gsGetModal();
    return modal ? modal.querySelector('[data-item-modal-host]') : null;
}

function gsGetModalDialog() {
    const host = gsGetModalHost();
    return host ? host.querySelector('.item-modal-dialog') : null;
}

function gsIsStockBelowMin(stockField) {
    return !!stockField && Number(stockField.value) < Number(stockField.min);
}

function gsUpdateStockWarning(dialog) {
    const stockField = dialog.querySelector('[data-item-edit-field="stock"]');
    const warning = dialog.querySelector('[data-item-stock-warning]');

    if (!warning) {
        return false;
    }

    const isBelowMin = gsIsStockBelowMin(stockField);
    warning.hidden = !isBelowMin;
    return isBelowMin;
}

function gsGetItemTagPickerRoot(target) {
    return target.closest('[data-item-tag-picker]');
}

function gsRenderItemTagPickerPills(root) {
    const pillsContainer = root.querySelector('[data-item-tag-picker-pills]');
    const checkboxes = root.querySelectorAll('.item-tag-picker-checkboxes input[type="checkbox"]');

    if (!pillsContainer) {
        return;
    }

    pillsContainer.innerHTML = '';

    checkboxes.forEach(function (checkbox) {
        if (!checkbox.checked) {
            return;
        }

        const option = root.querySelector('.filter-tags-option[data-term-id="' + checkbox.value + '"]');
        const name = option ? option.textContent.trim() : checkbox.value;

        const pill = document.createElement('span');
        pill.className = 'filter-tags-pill filter-tags-pill--item-tag';
        pill.dataset.termId = checkbox.value;
        pill.setAttribute('role', 'button');
        pill.setAttribute('tabindex', '0');
        pill.setAttribute('aria-label', 'Remove ' + name);

        const nameEl = document.createElement('span');
        nameEl.className = 'filter-tags-pill-name';
        nameEl.textContent = name;
        pill.appendChild(nameEl);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'filter-tags-pill-remove ui-button';
        removeBtn.innerHTML = '&times;';
        removeBtn.setAttribute('aria-label', 'Remove ' + name);
        pill.appendChild(removeBtn);

        pillsContainer.appendChild(pill);
    });
}

function gsFilterItemTagPickerOptions(root) {
    const searchInput = root.querySelector('[data-item-tag-picker-search]');
    const query = searchInput ? searchInput.value.trim().toLowerCase() : '';

    root.querySelectorAll('.filter-tags-option').forEach(function (option) {
        const text = option.textContent.trim().toLowerCase();
        const matches = query.length === 0 || text.includes(query);
        const checkbox = root.querySelector('.item-tag-picker-checkboxes input[value="' + option.dataset.termId + '"]');
        const selected = !!checkbox && checkbox.checked;
        option.hidden = !matches || selected;
    });
}

// Pills are client-rendered from checkbox state, so they need a pass whenever dialog HTML is (re)inserted.
function gsInitItemTagPickers(dialog) {
    if (!dialog) {
        return;
    }

    dialog.querySelectorAll('[data-item-tag-picker]').forEach(function (root) {
        gsRenderItemTagPickerPills(root);
        gsFilterItemTagPickerOptions(root);
    });
}

function gsInitModalGalleryEditors(dialog) {
    if (!dialog || typeof window.gsInitImageUploadWidget !== 'function') {
        return;
    }

    dialog.querySelectorAll('[data-item-image-upload]').forEach(function (wrap) {
        window.gsInitImageUploadWidget(wrap);
    });
}

function gsSetItemModalEditing(dialog, isEditing) {
    if (!dialog) {
        return;
    }

    dialog.classList.toggle('is-editing', isEditing);

    GS_ITEM_EDIT_FIELDS.concat(GS_ITEM_GALLERY_TOGGLE_FIELDS).forEach(function (fieldMap) {
        dialog.querySelectorAll('[data-item-field="' + fieldMap.view + '"]').forEach(function (el) {
            el.hidden = isEditing;
        });
        dialog.querySelectorAll('[data-item-edit-field="' + fieldMap.edit + '"]').forEach(function (el) {
            el.hidden = !isEditing;
        });
    });

    const editButton = dialog.querySelector('.item-modal-edit');
    if (editButton) {
        editButton.textContent = isEditing ? 'Save' : 'Edit';
    }
}

function gsCollectItemEditValues(dialog) {
    const values = {};

    GS_ITEM_EDIT_FIELDS.forEach(function (fieldMap) {
        if (fieldMap.edit === 'tags') {
            const checked = dialog.querySelectorAll('[data-item-edit-field="tags"] input[type="checkbox"]:checked');
            values[fieldMap.post] = Array.from(checked).map(function (checkbox) {
                return checkbox.value;
            });
            return;
        }

        const field = dialog.querySelector('[data-item-edit-field="' + fieldMap.edit + '"]');
        values[fieldMap.post] = field ? field.value : '';
    });

    return values;
}

async function gsSaveItemEdits(itemId, dialog) {
    const values = gsCollectItemEditValues(dialog);
    const formData = new FormData();
    formData.set('action', 'gs_update_item_fields');
    formData.set('nonce', window.gsItemModalConfig.editNonce);
    formData.set('item_id', String(itemId));

    Object.keys(values).forEach(function (key) {
        if (key === 'tags') {
            return;
        }
        formData.set(key, values[key]);
    });

    (values.tags || []).forEach(function (tagId) {
        formData.append('tags[]', tagId);
    });

    GS_ITEM_GALLERY_FIELDS.forEach(function (fieldName) {
        const editor = dialog.querySelector('[data-item-gallery-editor="' + fieldName + '"]');
        if (!editor) {
            return;
        }

        const removedIds = (editor.dataset.removedIds || '').split(',').filter(Boolean);
        formData.set(fieldName + '_removed_ids', removedIds.join(','));

        const masterInput = editor.querySelector('[data-item-image-master]');
        if (masterInput && masterInput.files) {
            Array.prototype.forEach.call(masterInput.files, function (file) {
                formData.append(fieldName + '[]', file);
            });
        }
    });

    const response = await fetch(window.gsItemModalConfig.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData,
    });

    return response.json();
}

async function gsFetchModalHtml(itemId) {
    if (gsItemModalHtmlCache.has(itemId)) {
        return gsItemModalHtmlCache.get(itemId);
    }

    const body = new URLSearchParams();
    body.set('action', 'gs_get_item_modal_html');
    body.set('item_id', String(itemId));
    body.set('nonce', window.gsItemModalConfig.nonce);

    const response = await fetch(window.gsItemModalConfig.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        },
        body: body.toString(),
    });

    const payload = await response.json();
    const html = payload.data.html || '';
    gsItemModalHtmlCache.set(itemId, html);
    return html;
}

document.addEventListener('click', async function (event) {
    document.querySelectorAll('[data-item-tag-picker-list]').forEach(function (list) {
        const root = gsGetItemTagPickerRoot(list);
        if (root && !root.contains(event.target)) {
            list.hidden = true;
        }
    });

    const tagPickerOption = event.target.closest('.filter-tags-option');
    const tagPickerPill = event.target.closest('.filter-tags-pill');

    if (tagPickerOption) {
        const root = gsGetItemTagPickerRoot(tagPickerOption);
        const checkbox = root ? root.querySelector('.item-tag-picker-checkboxes input[value="' + tagPickerOption.dataset.termId + '"]') : null;

        if (checkbox) {
            checkbox.checked = true;
            gsRenderItemTagPickerPills(root);
            gsFilterItemTagPickerOptions(root);

            const searchInput = root.querySelector('[data-item-tag-picker-search]');
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
        }

        return;
    }

    if (tagPickerPill) {
        const root = gsGetItemTagPickerRoot(tagPickerPill);
        const checkbox = root ? root.querySelector('.item-tag-picker-checkboxes input[value="' + tagPickerPill.dataset.termId + '"]') : null;

        if (checkbox) {
            checkbox.checked = false;
            gsRenderItemTagPickerPills(root);
            gsFilterItemTagPickerOptions(root);
        }

        return;
    }

    const openButton = event.target.closest('.open-item-modal');
    const closeButton = event.target.closest('.item-modal-close');
    const backdrop = event.target.closest('.item-modal-backdrop');
    const editButton = event.target.closest('.item-modal-edit');
    const existingRemoveButton = event.target.closest('.item-gallery-existing-remove');

    if (openButton) {
        const itemId = Number.parseInt(openButton.dataset.itemId, 10);
        gsSetModalOpenState(true);

        const html = await gsFetchModalHtml(itemId);
        const host = gsGetModalHost();

        if (host) {
            host.innerHTML = html;
            gsInitModalGalleryEditors(gsGetModalDialog());
            gsInitItemTagPickers(gsGetModalDialog());
        }

        return;
    }

    if (existingRemoveButton) {
        const editor = existingRemoveButton.closest('[data-item-gallery-editor]');
        const listItem = existingRemoveButton.closest('li');

        if (editor && listItem) {
            const removedIds = (editor.dataset.removedIds || '').split(',').filter(Boolean);
            removedIds.push(listItem.dataset.existingId);
            editor.dataset.removedIds = removedIds.join(',');
            listItem.remove();
        }

        return;
    }

    if (editButton) {
        const dialog = editButton.closest('.item-modal-dialog');
        if (!dialog) {
            return;
        }

        if (!dialog.classList.contains('is-editing')) {
            gsSetItemModalEditing(dialog, true);
            return;
        }

        if (gsUpdateStockWarning(dialog)) {
            return;
        }

        const itemId = Number.parseInt(dialog.dataset.itemId, 10);
        editButton.disabled = true;

        try {
            const payload = await gsSaveItemEdits(itemId, dialog);

            if (payload && payload.success && payload.data && payload.data.html) {
                gsItemModalHtmlCache.set(itemId, payload.data.html);
                const host = gsGetModalHost();
                if (host) {
                    host.innerHTML = payload.data.html;
                    gsInitModalGalleryEditors(gsGetModalDialog());
                    gsInitItemTagPickers(gsGetModalDialog());
                }
            } else {
                window.alert((payload && payload.data && payload.data.message) || 'Item could not be saved.');
                editButton.disabled = false;
            }
        } catch (error) {
            window.alert('Item could not be saved.');
            editButton.disabled = false;
        }

        return;
    }

    if (closeButton || backdrop) {
        const dialog = gsGetModalDialog();

        if (closeButton && dialog && dialog.classList.contains('is-editing')) {
            const itemId = Number.parseInt(dialog.dataset.itemId, 10);
            const cachedHtml = gsItemModalHtmlCache.get(itemId);
            const host = gsGetModalHost();

            if (host && cachedHtml) {
                host.innerHTML = cachedHtml;
                gsInitModalGalleryEditors(gsGetModalDialog());
                gsInitItemTagPickers(gsGetModalDialog());
            }

            return;
        }

        gsSetModalOpenState(false);
    }
});

document.addEventListener('input', function (event) {
    const tagPickerSearch = event.target.closest('[data-item-tag-picker-search]');
    if (tagPickerSearch) {
        const root = gsGetItemTagPickerRoot(tagPickerSearch);
        if (root) {
            gsFilterItemTagPickerOptions(root);
        }
        return;
    }

    const stockField = event.target.closest('[data-item-edit-field="stock"]');
    if (!stockField) {
        return;
    }

    const dialog = stockField.closest('.item-modal-dialog');
    if (dialog) {
        gsUpdateStockWarning(dialog);
    }
});

document.addEventListener('focusin', function (event) {
    const searchInput = event.target.closest('[data-item-tag-picker-search]');
    if (!searchInput) {
        return;
    }

    const root = gsGetItemTagPickerRoot(searchInput);
    const list = root ? root.querySelector('[data-item-tag-picker-list]') : null;

    if (root && list) {
        list.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
        gsFilterItemTagPickerOptions(root);
    }
});

// The number input's spinner/arrow-key decrement clamps at min without firing an
// input event, so the attempt itself is detected here instead of via value changes.
document.addEventListener('keydown', function (event) {
    const stockField = event.target.closest('[data-item-edit-field="stock"]');
    if (!stockField || event.key !== 'ArrowDown') {
        return;
    }

    if (Number(stockField.value) <= Number(stockField.min)) {
        const dialog = stockField.closest('.item-modal-dialog');
        const warning = dialog ? dialog.querySelector('[data-item-stock-warning]') : null;
        if (warning) {
            warning.hidden = false;
        }
    }
});

document.addEventListener('mousedown', function (event) {
    const stockField = event.target.closest('[data-item-edit-field="stock"]');
    if (!stockField || Number(stockField.value) > Number(stockField.min)) {
        return;
    }

    const valueBefore = stockField.value;
    setTimeout(function () {
        if (stockField.value === valueBefore) {
            const dialog = stockField.closest('.item-modal-dialog');
            const warning = dialog ? dialog.querySelector('[data-item-stock-warning]') : null;
            if (warning) {
                warning.hidden = false;
            }
        }
    }, 0);
});

document.addEventListener('keydown', function (event) {
    const modal = gsGetModal();

    if (!modal || modal.hidden) {
        return;
    }

    if (event.key === 'Escape') {
        const dialog = gsGetModalDialog();

        if (dialog && dialog.classList.contains('is-editing')) {
            const itemId = Number.parseInt(dialog.dataset.itemId, 10);
            const cachedHtml = gsItemModalHtmlCache.get(itemId);
            const host = gsGetModalHost();

            if (host && cachedHtml) {
                host.innerHTML = cachedHtml;
                gsInitModalGalleryEditors(gsGetModalDialog());
            }

            return;
        }

        modal.hidden = true;
        document.body.classList.remove('item-modal-open');
    }
});

