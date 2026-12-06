(function () {
    function createPickerInput(options) {
        var input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.hidden = true;

        if (options.multiple) {
            input.multiple = true;
        }

        if (options.capture) {
            input.capture = options.capture;
        }

        document.body.appendChild(input);
        return input;
    }

    function mergeFiles(masterInput, newFiles) {
        var dataTransfer = new DataTransfer();

        Array.prototype.forEach.call(masterInput.files, function (file) {
            dataTransfer.items.add(file);
        });

        Array.prototype.forEach.call(newFiles, function (file) {
            dataTransfer.items.add(file);
        });

        masterInput.files = dataTransfer.files;
    }

    function removeFileAt(masterInput, indexToRemove) {
        var dataTransfer = new DataTransfer();

        Array.prototype.forEach.call(masterInput.files, function (file, index) {
            if (index !== indexToRemove) {
                dataTransfer.items.add(file);
            }
        });

        masterInput.files = dataTransfer.files;
    }

    function renderPreviews(wrap, masterInput) {
        var previewList = wrap.querySelector('[data-item-image-preview]');
        if (!previewList) {
            return;
        }

        previewList.innerHTML = '';

        Array.prototype.forEach.call(masterInput.files, function (file, index) {
            var objectUrl = URL.createObjectURL(file);

            var item = document.createElement('li');
            item.className = 'item-image-upload-preview-item';
            item.innerHTML = '<img src="' + objectUrl + '" alt="">' +
                '<button type="button" class="item-image-upload-remove" data-remove-index="' + index + '" aria-label="Remove image">&times;</button>';

            previewList.appendChild(item);
        });
    }

    function initImageUpload(wrap) {
        var masterInput = wrap.querySelector('[data-item-image-master]');
        var uploadButton = wrap.querySelector('[data-item-image-trigger="upload"]');
        var cameraButton = wrap.querySelector('[data-item-image-trigger="camera"]');

        if (!masterInput || !uploadButton || !cameraButton) {
            return;
        }

        function handlePicked(files) {
            if (!files || !files.length) {
                return;
            }

            mergeFiles(masterInput, files);
            renderPreviews(wrap, masterInput);
            masterInput.dispatchEvent(new Event('change', { bubbles: true }));
        }

        uploadButton.addEventListener('click', function () {
            var pickerInput = createPickerInput({ multiple: true });

            pickerInput.addEventListener('change', function () {
                handlePicked(pickerInput.files);
                pickerInput.remove();
            });

            pickerInput.click();
        });

        cameraButton.addEventListener('click', function () {
            // Reopening on each successful shot lets the user keep snapping; canceling the camera fires no change event, so the loop just stops.
            function openCamera() {
                var pickerInput = createPickerInput({ capture: 'environment' });

                pickerInput.addEventListener('change', function () {
                    var files = pickerInput.files;
                    pickerInput.remove();
                    handlePicked(files);

                    if (files && files.length) {
                        openCamera();
                    }
                });

                pickerInput.click();
            }

            openCamera();
        });

        wrap.addEventListener('click', function (event) {
            var removeButton = event.target.closest('.item-image-upload-remove');
            if (!removeButton) {
                return;
            }

            var index = parseInt(removeButton.getAttribute('data-remove-index'), 10);
            if (isNaN(index)) {
                return;
            }

            removeFileAt(masterInput, index);
            renderPreviews(wrap, masterInput);
            masterInput.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    function initAll() {
        document.querySelectorAll('[data-item-image-upload]').forEach(initImageUpload);
    }

    // Exposed so dynamically injected widgets (e.g. the item modal's edit mode) can be wired up on demand.
    window.gsInitImageUploadWidget = initImageUpload;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
