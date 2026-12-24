(function () {
    var nodes = document.querySelectorAll('[data-showcase-countdown]');
    if (!nodes.length) {
        return;
    }

    function pad(value) {
        return String(value);
    }

    function label(state) {
        if (state.open) {
            return 'C’est ouvert.';
        }
        if (state.unit === 'days') {
            return state.days === 1 ? '- 1 jour' : '- ' + state.days + ' jours';
        }
        return '- ' + pad(state.hours) + ' h et ' + pad(state.minutes) + ' min';
    }

    function stateFor(launch) {
        var now = new Date();
        if (now >= launch) {
            return { open: true, unit: 'open', days: 0, hours: 0, minutes: 0 };
        }
        var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        var launchDay = new Date(launch.getFullYear(), launch.getMonth(), launch.getDate());
        if (today < launchDay) {
            var days = Math.round((launchDay - today) / 86400000);
            return { open: false, unit: 'days', days: Math.max(1, days), hours: 0, minutes: 0 };
        }
        var seconds = Math.max(0, Math.floor((launch - now) / 1000));
        return {
            open: false,
            unit: 'clock',
            days: 0,
            hours: Math.floor(seconds / 3600),
            minutes: Math.floor((seconds % 3600) / 60)
        };
    }

    function refresh() {
        nodes.forEach(function (node) {
            var launch = new Date(node.getAttribute('data-launch') || '');
            var remain = node.querySelector('[data-showcase-countdown-remain]');
            if (!remain || Number.isNaN(launch.getTime())) {
                return;
            }
            remain.textContent = label(stateFor(launch));
        });
    }

    refresh();
    window.setInterval(refresh, 30000);
})();
