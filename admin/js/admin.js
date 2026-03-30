/**
 * EMA Admin – global JavaScript helpers.
 * Per-page logic is inlined in each view for clarity.
 */
(function ($) {
    'use strict';

    // ── Auto-dismiss notices after 4 s ──────────────────────────────────────
    $(document).on('click', '.ema-notice', function () {
        $(this).fadeOut(200);
    });

    // ── Confirm links / buttons with data-confirm ───────────────────────────
    $(document).on('click', '[data-ema-confirm]', function (e) {
        var msg = $(this).data('ema-confirm') || EMA.strings.confirm_delete;
        if (!window.confirm(msg)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    });

    // ── Generic AJAX form helper (data-ema-ajax) ─────────────────────────────
    // Usage: <form data-ema-ajax="ema_action_name" data-ema-target="#result">
    $(document).on('submit', 'form[data-ema-ajax]', function (e) {
        e.preventDefault();
        var form    = $(this);
        var action  = form.data('ema-ajax');
        var target  = form.data('ema-target') || null;
        var payload = form.serializeArray();
        payload.push({ name: 'action', value: action });
        payload.push({ name: 'nonce',  value: EMA.nonce });

        $.post(EMA.ajax_url, payload, function (r) {
            if (!target) return;
            var cls = r.success ? 'ema-notice-success' : 'ema-notice-error';
            $(target)
                .removeClass('ema-notice-success ema-notice-error')
                .addClass(cls)
                .html(r.data ? r.data.message : 'Done.')
                .show();
        });
    });

    // ── Tooltip init (title attr → custom tooltip) ───────────────────────────
    $(document).on('mouseenter', '[title]', function () {
        var $el   = $(this);
        var title = $el.attr('title');
        if (!title) return;
        $el.attr('data-orig-title', title).removeAttr('title');

        var $tip = $('<div class="ema-tooltip">').text(title).appendTo('body');
        var pos  = $el.offset();
        $tip.css({
            top:  pos.top - $tip.outerHeight() - 6,
            left: pos.left + ($el.outerWidth() / 2) - ($tip.outerWidth() / 2),
        });
        $el.data('ema-tip', $tip);
    }).on('mouseleave', '[data-orig-title]', function () {
        var $el = $(this);
        if ($el.data('ema-tip')) $el.data('ema-tip').remove();
        $el.attr('title', $el.attr('data-orig-title')).removeAttr('data-orig-title');
    });

}(jQuery));
