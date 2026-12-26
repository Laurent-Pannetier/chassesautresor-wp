(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-share-url]');
        if (!button) {
            return;
        }

        var url = button.getAttribute('data-share-url') || window.location.href;
        var title = button.getAttribute('data-share-title') || document.title;
        if (navigator.share) {
            event.preventDefault();
            navigator.share({ title: title, url: url }).catch(function () {});
            return;
        }

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            event.preventDefault();
            navigator.clipboard.writeText(url);
        }
    });
}());
