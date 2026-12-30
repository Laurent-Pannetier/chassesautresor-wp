<?php
/**
 * Team page: create, join, leave, and staff exclusion.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$bridge = ChassesAuTresor\Core\Passes\PassTeamBridge::class;
$invitation = class_exists($bridge) ? $bridge::invitation() : null;
// The guest sees the pass that comes with the seat.
$ticketHunt = $invitation !== null ? (int) $invitation['hunt_id'] : 0;
if ($ticketHunt > 0 && is_user_logged_in()) {
    $own = cat_team_service()->describe(cat_team_actor())['team'] ?? null;
    $ticketHunt = is_array($own) && (int) $own['id'] === (int) $invitation['id'] ? 0 : $ticketHunt;
}
if ($ticketHunt > 0) {
    echo '<div class="pass-page equipe-guest"><div class="pass-page__columns"><aside class="pass-page__ticket">';
    get_template_part('template-parts/pass/ticket', null, [
        'hunt_id' => $ticketHunt,
        'holder' => is_user_logged_in() ? wp_get_current_user()->display_name : '',
        'team' => $invitation['name'],
        'stamp' => (int) $invitation['left'] > 0 ? __('Offert', 'chassesautresor-com') : '',
    ]);
    echo '</aside><div class="equipe-guest__panel">';
}
$closeGuest = static function () use ($ticketHunt): void {
    echo $ticketHunt > 0 ? '</div></div></div>' : '';
};
if (!function_exists('is_user_logged_in') || !is_user_logged_in()) {
    if ($invitation !== null) {
        $back = $bridge::inviteUrl($invitation['code']);
        echo (new ChassesAuTresor\Core\Teams\TeamPageRenderer())->guestInvitation(
            $invitation,
            wp_login_url($back),
            function_exists('cat_social_auth_page_url')
                ? cat_social_auth_page_url($back, 'inscription')
                : wp_registration_url()
        );
        $closeGuest();
        return;
    }
    $login = function_exists('wp_login_url') && function_exists('home_url')
        ? wp_login_url(home_url('/equipe/'))
        : (function_exists('wp_login_url') ? wp_login_url() : '/wp-login.php');
    echo '<p class="equipe-note">';
    echo esc_html__('Connectez-vous pour créer ou rejoindre une équipe.', 'chassesautresor-com');
    echo ' <a href="' . esc_url($login) . '">' . esc_html__('Connexion', 'chassesautresor-com') . '</a>';
    echo '</p>';
    return;
}

if (!function_exists('cat_team_service') || !class_exists(ChassesAuTresor\Core\Teams\TeamPageRenderer::class)) {
    echo '<p class="equipe-note">';
    echo esc_html__('Les équipes ne sont pas disponibles pour le moment.', 'chassesautresor-com');
    echo '</p>';
    return;
}

$notice = isset($_GET['equipe_notice']) ? sanitize_key(wp_unslash((string) $_GET['equipe_notice'])) : '';
if ($invitation === null && class_exists($bridge) && isset($_GET[$bridge::INVITE_QUERY])) {
    $notice = 'invalid_code';
}
$action = function_exists('home_url') ? home_url('/equipe/') : '/equipe/';
$icon = function_exists('cta_shell_icon') ? cta_shell_icon('team') : '';
$imageUrl = static function (int $id): string {
    if ($id <= 0 || !function_exists('wp_get_attachment_image_url')) {
        return '';
    }
    $url = wp_get_attachment_image_url($id, 'medium');

    return is_string($url) ? $url : '';
};

$view = cat_team_service()->describe(cat_team_actor());
$view['open'] = isset($_GET['equipe']) ? absint(wp_unslash((string) $_GET['equipe'])) : 0;
$team = is_array($view['team'] ?? null) ? $view['team'] : null;
$userId = (int) get_current_user_id();
$hunts = function_exists('cta_shell_player_hunts') ? cta_shell_player_hunts($userId) : [];
$requestedHuntId = isset($_GET['chasse']) ? (int) $_GET['chasse'] : 0;
$huntId = 0;
foreach ($hunts as $hunt) {
    if ((int) ($hunt['id'] ?? 0) === $requestedHuntId) {
        $huntId = $requestedHuntId;
        break;
    }
}
if ($huntId <= 0 && $hunts !== []) {
    $huntId = (int) ($hunts[0]['id'] ?? 0);
}
$teamId = is_array($team) ? (int) ($team['id'] ?? 0) : 0;
$view['invitation'] = $invitation;
if ($teamId > 0 && class_exists($bridge)) {
    $pass = $bridge::view($teamId, $userId);
    $view['pass'] = $pass === null ? null : $pass + ['url' => $bridge::inviteUrl((string) $team['code'])];
}
if ($teamId > 0 && class_exists(ChassesAuTresor\Core\Discord\DiscordTeamCard::class)) {
    $view['salon'] = ChassesAuTresor\Core\Discord\DiscordTeamCard::html($userId, true);
}
// Before the opening, the progress table would give away the number of riddles.
$closed = function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor();
if (
    !$closed
    && $huntId > 0
    && $teamId > 0
    && class_exists(ChassesAuTresor\Core\Teams\TeamPerformanceApplicationService::class)
) {
    global $wpdb;
    $performance = (new ChassesAuTresor\Core\Teams\TeamPerformanceApplicationService(
        new ChassesAuTresor\Core\Teams\TeamPerformanceRepository($wpdb)
    ))->build($teamId, $huntId, 1, $userId);
    $teamHunts = [];
    foreach ($hunts as $hunt) {
        $id = (int) ($hunt['id'] ?? 0);
        $teamHunts[] = [
            'id' => $id,
            'title' => (string) ($hunt['title'] ?? ''),
            'url' => function_exists('add_query_arg')
                ? (string) add_query_arg('chasse', (string) $id, $action)
                : $action . '?chasse=' . $id,
        ];
    }
    $performance['hunts'] = $teamHunts;
    $rankingBase = '';
    if (
        function_exists('cta_shell_user_sees_classement')
        && cta_shell_user_sees_classement()
        && function_exists('cta_shell_location_url')
    ) {
        $rankingBase = cta_shell_location_url('classement');
    }
    $performance['ranking_url'] = $rankingBase !== '' && function_exists('add_query_arg')
        ? (string) add_query_arg(
            ['chasse' => (string) $huntId, 'vue' => 'equipes'],
            $rankingBase
        )
        : '';
    $view['performance'] = $performance;
}

echo (new ChassesAuTresor\Core\Teams\TeamPageRenderer())->render(
    $view,
    $notice,
    $action,
    $imageUrl,
    $icon
);
$closeGuest();
?>
<script>
(function () {
    document.querySelectorAll('[data-equipe-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var code = button.getAttribute('data-equipe-copy') || '';
            var done = function () {
                var previous = button.textContent;
                button.textContent = button.getAttribute('data-copied-label') || previous;
                window.setTimeout(function () {
                    button.textContent = previous;
                }, 1600);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done);
                return;
            }
            done();
        });
    });
    // The team picture: a photo from a phone is reduced first, or it would go over the size limit.
    var photo = document.querySelector('[data-equipe-photo]');
    if (photo) {
        photo.addEventListener('change', function () {
            var file = photo.files && photo.files[0];
            if (!file) {
                return;
            }
            photo.form.classList.add('is-sending');
            var send = function () {
                photo.form.submit();
            };
            if (file.size < 1500000 || !window.createImageBitmap || !window.DataTransfer) {
                send();
                return;
            }
            window.createImageBitmap(file).then(function (image) {
                var ratio = Math.min(1, 1024 / Math.max(image.width, image.height));
                var canvas = document.createElement('canvas');
                canvas.width = Math.round(image.width * ratio);
                canvas.height = Math.round(image.height * ratio);
                canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    if (blob) {
                        var files = new DataTransfer();
                        files.items.add(new File([blob], 'equipe.jpg', { type: 'image/jpeg' }));
                        photo.files = files.files;
                    }
                    send();
                }, 'image/jpeg', 0.88);
            }).catch(send);
        });
    }
    document.querySelectorAll('.equipe-image-picker .equipe-image-picker__input').forEach(function (input) {
        input.addEventListener('change', function () {
            var picker = input.closest('.equipe-image-picker');
            var file = input.files && input.files[0];
            if (!picker) {
                return;
            }
            picker.classList.toggle('has-file', !!file);
            if (file) {
                picker.setAttribute('title', file.name);
                return;
            }
            picker.removeAttribute('title');
        });
    });
    var search = document.querySelector('[data-equipe-recherche]');
    if (search) {
        var plain = function (text) {
            return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
        };
        var none = document.querySelector('[data-equipe-aucune]');
        var rows = Array.prototype.map.call(document.querySelectorAll('.equipe-ligne'), function (row) {
            return [row, plain(row.querySelector('.equipe-ligne__noms').textContent)];
        });
        search.hidden = false;
        search.addEventListener('input', function () {
            var wanted = plain(search.value);
            var found = 0;
            rows.forEach(function (row) {
                row[0].hidden = row[1].indexOf(wanted) === -1;
                found += row[0].hidden ? 0 : 1;
            });
            none.hidden = found > 0;
        });
    }
    document.querySelectorAll('form[data-equipe-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-equipe-confirm') || '';
            if (message !== '' && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();
</script>
