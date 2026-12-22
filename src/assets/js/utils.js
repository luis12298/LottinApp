(function ($) {
    'use strict';

    /* ──────────────────────────────────────────────────────
       SIDEBAR TOGGLES
    ────────────────────────────────────────────────────── */
    $('#sidebarToggle').on('click', () => $('body').toggleClass('sidebar-collapsed'));
    $('#mobileToggle').on('click', () => $('body').toggleClass('mobile-open'));
    $('#sidebarOverlay').on('click', () => $('body').removeClass('mobile-open'));

    /* ──────────────────────────────────────────────────────
       DROPDOWN DEL SIDEBAR
    ────────────────────────────────────────────────────── */
    $(document).on('click', '.nav-link[data-dropdown]', function (e) {
        e.preventDefault();
        const key = $(this).data('dropdown');
        const $sub = $(`#sub-${key}`);
        $(this).toggleClass('open');
        $sub.toggleClass('open');
    });

    /* ──────────────────────────────────────────────────────
       RELOJ EN TOPBAR
    ────────────────────────────────────────────────────── */
    function updateClock() {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        $('#topbarTime').text(
            `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`
        );
    }
    updateClock();
    setInterval(updateClock, 1000);

})(jQuery);