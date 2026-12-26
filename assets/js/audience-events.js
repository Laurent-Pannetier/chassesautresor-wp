(function () {
    'use strict';

    function sendEvent(name) {
        var config = window.catAudience || {};
        if (!config.ajaxUrl || !config.nonce || !name) {
            return;
        }

        var body = new FormData();
        body.append('action', 'cat_audience_event');
        body.append('nonce', config.nonce);
        body.append('event', name);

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

    window.catSendAudienceEvent = sendEvent;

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
