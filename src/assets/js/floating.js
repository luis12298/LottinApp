(function ($) {

    const ICON_MAP = {
        text: 'fa-solid fa-user',
        email: 'fa-solid fa-envelope',
        tel: 'fa-solid fa-phone',
        password: 'fa-solid fa-lock',
        search: 'fa-solid fa-magnifying-glass',
        url: 'fa-solid fa-link',
        number: 'fa-solid fa-hashtag',
        date: 'fa-solid fa-calendar',
        select: 'fa-solid fa-chevron-down',
    };
    // Interceptar jQuery .val() para refrescar automáticamente
    const originalVal = $.fn.val;
    $.fn.val = function (value) {
        const result = originalVal.apply(this, arguments);
        if (value !== undefined) {
            this.each(function () {
                const $wrap = $(this).closest('.floating-control');
                if (!$wrap.length) return;
                const tag = $(this).prop('tagName').toLowerCase();
                const val = originalVal.call($(this));
                const hasValue = tag === 'select' ? true : (val !== '' && val !== null);
                $wrap.toggleClass('has-value', hasValue);
            });
        }
        return result;
    };
    function initControl(wrap) {
        const $wrap = $(wrap);
        const $input = $wrap.find('.floating-input');
        const $label = $wrap.find('label');

        if (!$input.length || !$label.length) return;
        if ($wrap.data('fc-init')) return;
        $wrap.data('fc-init', true);

        const tag = $input.prop('tagName').toLowerCase();
        const type = tag === 'select' ? 'select' : ($input.attr('type') || 'text');

        const $existingIcon = $wrap.find('i').first();
        if ($existingIcon.length) {
            $existingIcon.addClass('fc-icon');
        } else {
            const iconClass = $wrap.data('icon') || ICON_MAP[type] || 'fa-solid fa-pen';
            $wrap.prepend(`<i class="${iconClass} fc-icon" aria-hidden="true"></i>`);
        }

        const check = () => {
            let hasValue;
            if (tag === 'select') {
                hasValue = true;
            } else {
                const val = $input.val();
                hasValue = val !== '' && val !== null && val !== undefined;
            }
            $wrap.toggleClass('has-value', hasValue);
        };

        $input.on('focus', () => $wrap.addClass('focused'));
        $input.on('blur', () => { $wrap.removeClass('focused'); check(); });

        if (tag === 'select') {
            $input.on('change', check);
        } else {
            $input.on('input', check);
        }

        check();

        if (type === 'password') {
            $wrap.addClass('is-password');
            $input.addClass('has-toggle');
            $wrap.append(`<button type="button" class="toggle-pw"><i class="fa-solid fa-eye"></i></button>`);
            $wrap.on('click', '.toggle-pw', function () {
                const show = $input.attr('type') === 'password';
                $input.attr('type', show ? 'text' : 'password');
                $(this).html(show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>');
            });
        }
    }

    $(document).ready(function () {
        $('.floating-control').each(function () { initControl(this); });
    });

    new MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
            m.addedNodes.forEach(function (node) {
                if (node.nodeType !== 1) return;
                $(node).find('.floating-control').addBack('.floating-control').each(function () {
                    initControl(this);
                });
            });
        });
    }).observe(document.body, { childList: true, subtree: true });

})(jQuery);