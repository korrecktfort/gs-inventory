(function () {
    function setActiveDot(dotsList, dot) {
        dotsList.querySelectorAll('.item-preview-gallery-dot').forEach(function (button) {
            button.classList.remove('is-active');
        });
        dot.classList.add('is-active');
    }

    function showImageFromDot(gallery, dot) {
        var img = gallery.querySelector('.item-preview-image');
        if (!img || !dot) {
            return;
        }

        img.src = dot.getAttribute('data-full-src') || img.src;

        var srcset = dot.getAttribute('data-full-srcset') || '';
        if (srcset) {
            img.srcset = srcset;
        } else {
            img.removeAttribute('srcset');
        }

        img.alt = dot.getAttribute('data-full-alt') || img.alt;
    }

    document.addEventListener('click', function (event) {
        var dot = event.target.closest('.item-preview-gallery-dot');
        if (dot) {
            var gallery = dot.closest('.item-preview-gallery');
            var dotsList = dot.closest('.item-preview-gallery-dots');

            if (!gallery || !dotsList) {
                return;
            }

            showImageFromDot(gallery, dot);
            setActiveDot(dotsList, dot);
            return;
        }

        var arrow = event.target.closest('.item-preview-gallery-arrow');
        if (!arrow) {
            return;
        }

        var arrowGallery = arrow.closest('.item-preview-gallery');
        var arrowDotsList = arrowGallery ? arrowGallery.querySelector('.item-preview-gallery-dots') : null;

        if (!arrowGallery || !arrowDotsList) {
            return;
        }

        var dots = Array.prototype.slice.call( arrowDotsList.querySelectorAll('.item-preview-gallery-dot') );
        var activeIndex = dots.findIndex(function (button) {
            return button.classList.contains('is-active');
        });

        if (activeIndex === -1) {
            return;
        }

        var direction = arrow.classList.contains('item-preview-gallery-arrow--prev') ? -1 : 1;
        var nextDot = dots[ ( activeIndex + direction + dots.length ) % dots.length ];

        showImageFromDot(arrowGallery, nextDot);
        setActiveDot(arrowDotsList, nextDot);
    });
})();


