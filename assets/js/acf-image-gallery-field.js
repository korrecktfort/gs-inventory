(function () {
    function parseIds(input) {
        return (input.value || '')
            .split(',')
            .map(function (id) { return parseInt(id, 10); })
            .filter(function (id) { return id > 0; });
    }

    function updateHiddenInput(wrap) {
        var input = wrap.querySelector('.gs-image-gallery-value');
        var ids = Array.prototype.map.call(
            wrap.querySelectorAll('.gs-image-gallery-item'),
            function (item) { return item.getAttribute('data-id'); }
        );
        input.value = ids.join(',');
    }

    function addItem(wrap, attachment) {
        var existingIds = parseIds(wrap.querySelector('.gs-image-gallery-value'));
        if (existingIds.indexOf(attachment.id) !== -1) {
            return;
        }

        var item = document.createElement('li');
        item.className = 'gs-image-gallery-item';
        item.setAttribute('data-id', attachment.id);

        var img = document.createElement('img');
        img.src = (attachment.sizes && attachment.sizes.thumbnail) ? attachment.sizes.thumbnail.url : attachment.url;
        img.alt = '';
        item.appendChild(img);

        var removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'gs-image-gallery-remove';
        removeBtn.setAttribute('aria-label', 'Remove image');
        removeBtn.textContent = '\u00d7';
        item.appendChild(removeBtn);

        wrap.querySelector('.gs-image-gallery-list').appendChild(item);
        updateHiddenInput(wrap);
    }

    document.addEventListener('click', function (event) {
        var addBtn = event.target.closest('.gs-image-gallery-add');
        if (addBtn) {
            event.preventDefault();

            if (!window.wp || !wp.media) {
                return;
            }

            var wrap = addBtn.closest('.gs-image-gallery-field');
            var frame = wp.media({
                title: 'Select images',
                multiple: true,
                library: { type: 'image' }
            });

            frame.on('select', function () {
                frame.state().get('selection').each(function (attachment) {
                    addItem(wrap, attachment.toJSON());
                });
            });

            frame.open();
            return;
        }

        var removeBtn = event.target.closest('.gs-image-gallery-remove');
        if (removeBtn) {
            event.preventDefault();
            var wrap = removeBtn.closest('.gs-image-gallery-field');
            removeBtn.closest('.gs-image-gallery-item').remove();
            updateHiddenInput(wrap);
        }
    });
})();
