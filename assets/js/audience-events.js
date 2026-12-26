(function () {
    'use strict';

    var VIEW_DELAY = 1500;

    function post(fields) {
        var config = window.catAudience || {};
        var body = new FormData();
        Object.keys(fields).forEach(function (key) {
            body.append(key, fields[key]);
        });

        if (navigator.sendBeacon) {
            navigator.sendBeacon(config.ajaxUrl, body);
            return;
        }

        if (typeof fetch === 'function') {
            fetch(config.ajaxUrl, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                keepalive: true,
            });
        }
    }

    function sendEvent(name) {
        var config = window.catAudience || {};
        if (!config.ajaxUrl || !config.nonce || !name) {
            return;
        }
        post({ action: 'cat_audience_event', nonce: config.nonce, event: name });
    }

    // The visit counts once the page has stayed visible: robots that only download it send nothing.
    function watchView() {
        var config = window.catAudience || {};
        var timer = null;
        if (!config.ajaxUrl || !config.page || !config.pageNonce || navigator.webdriver) {
            return;
        }

        function update() {
            window.clearTimeout(timer);
            if (document.visibilityState !== 'visible') {
                return;
            }
            timer = window.setTimeout(function () {
                document.removeEventListener('visibilitychange', update);
                post({ action: 'cat_audience_view', nonce: config.pageNonce, page: config.page });
            }, VIEW_DELAY);
        }

        document.addEventListener('visibilitychange', update);
        update();
    }

    window.catSendAudienceEvent = sendEvent;
    watchView();

    document.addEventListener('DOMContentLoaded', function () {
        var button = document.querySelector('#creer-profil-btn');
        if (!button) {
            return;
        }
        button.addEventListener('click', function () {
            sendEvent('clic_creer_profil');
        });
    });
}());
