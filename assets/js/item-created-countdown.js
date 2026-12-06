(function () {
    var box = document.querySelector('[data-item-created-countdown]');

    if (!box) {
        return;
    }

    var countdownValue = box.querySelector('[data-countdown-value]');
    var redirectUrl = box.getAttribute('data-redirect-url');

    if (!countdownValue || !redirectUrl) {
        return;
    }

    var secondsLeft = parseInt(countdownValue.textContent, 10) || 2;

    var interval = setInterval(function () {
        secondsLeft -= 1;

        if (secondsLeft <= 0) {
            clearInterval(interval);
            window.location.href = redirectUrl;
            return;
        }

        countdownValue.textContent = String(secondsLeft);
    }, 1000);
})();
