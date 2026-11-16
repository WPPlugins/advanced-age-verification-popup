/* Advanced Age Verification Popup — front end. */
jQuery(function ($) {
    'use strict';
    var $overlay = $('#avp-overlay');
    if (!$overlay.length) { return; }
    var d = window.avpData || {};
    var cookieName = d.cookieName || 'age_verified';

    // Cache friendly: the page may come from a page cache, so the cookie is checked here in the browser.
    if (!d.preview && document.cookie.split('; ').indexOf(cookieName + '=yes') !== -1) {
        $overlay.remove();
        return;
    }

    var lastFocus = document.activeElement;
    $('body').append($overlay);
    $('html').addClass('avp-locked');
    setTimeout(function () { $overlay.removeClass('avp-hidden').addClass('avp-show'); }, 30);

    // Keep keyboard focus inside the dialog.
    var $popup = $('#avp-popup');
    var focusable = 'button, input, select, textarea, a[href], [tabindex]:not([tabindex="-1"])';
    setTimeout(function () {
        var $first = $popup.find('.avp-btn, input, select').filter(':visible').first(); // Buttons first: a link in the subtitle should not grab the focus.
if (!$first.length) { $first = $popup.find(focusable).filter(':visible').first(); }
        try { ($first.length ? $first[0] : $popup[0]).focus({ preventScroll: true }); } catch (e) {}
    }, 400);
    $(document).on('keydown.avp', function (e) {
        if (e.key !== 'Tab' || !$overlay.hasClass('avp-show')) { return; }
        var $f = $popup.find(focusable).filter(':visible');
        if (!$f.length) { return; }
        var first = $f[0], last = $f[$f.length - 1], active = document.activeElement;
        if (!$popup[0].contains(active)) { e.preventDefault(); first.focus(); }
        else if (e.shiftKey && active === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && active === last) { e.preventDefault(); first.focus(); }
    });

    // Anonymous pass / under-age counter shown in the admin (this site only, no personal data).
    var counted = false;
    function stat(r) {
        if (d.preview || !d.statsUrl || counted) { return; }
        counted = true;
        try {
            var fd = new FormData(); fd.append('action', 'avp_free_stat'); fd.append('r', r);
            if (navigator.sendBeacon) { navigator.sendBeacon(d.statsUrl, fd); } else { $.post(d.statsUrl, { action: 'avp_free_stat', r: r }); }
        } catch (e) {}
    }

    function setCookie(remember) {
        var parts = [cookieName + '=yes', 'path=' + (d.cookiePath || '/'), 'SameSite=Lax'];
        if (remember) { parts.push('max-age=' + (parseInt(d.cookieDuration, 10) || 30) * 86400); }
        if (location.protocol === 'https:') { parts.push('Secure'); }
        document.cookie = parts.join('; ');
    }

    function closePopup() {
        var remember = $('#avp-remember-me').length ? $('#avp-remember-me').is(':checked') : true;
        if (!d.preview) { setCookie(remember); }
        stat('pass');
        $overlay.removeClass('avp-show').addClass('avp-hiding');
        $('html').removeClass('avp-locked');
        $(document).off('keydown.avp');
        setTimeout(function () {
            $overlay.remove();
            try { if (lastFocus && lastFocus.focus) { lastFocus.focus({ preventScroll: true }); } } catch (e) {}
        }, 350);
    }

    function showError(message) {
        $('#avp-error').text(message).hide().slideDown(200);
    }

    function leave() {
        stat('fail');
        if (d.preview) { showError(d.previewLeave || 'Preview: visitors would now be sent to your redirect page.'); return; }
        if (d.redirectUrl) { window.location.href = d.redirectUrl; }
    }

    $('#avp-yes').on('click', function (e) { e.preventDefault(); closePopup(); });
    $('#avp-no').on('click', function (e) { e.preventDefault(); leave(); });

    /* Date of birth: separate Day / Month / Year fields in the visitor's own order and language. */
    var $dob = $('#avp-dob');
    if ($dob.length) {
        var lang = document.documentElement.lang || navigator.language || 'en-US';
        var thisYear = new Date().getFullYear();
        var monthNames = [];
        for (var i = 0; i < 12; i++) {
            var nm = '';
            try { nm = new Intl.DateTimeFormat(lang, { month: window.innerWidth < 480 ? 'short' : 'long' }).format(new Date(2000, i, 15)); } catch (e) {}
            monthNames.push(nm || ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][i]);
        }
        var order = ['day', 'month', 'year'];
        try {
            var parts = new Intl.DateTimeFormat(lang).formatToParts(new Date(2000, 11, 31)).map(function (p) { return p.type; })
                .filter(function (t) { return t === 'day' || t === 'month' || t === 'year'; });
            if (parts.length === 3) { order = parts; }
        } catch (e) {}
        var labels = { day: d.dobDay || 'Day', month: d.dobMonth || 'Month', year: d.dobYear || 'Year' };
        var holders = { day: 'DD', month: d.dobMonthPh || 'Month', year: 'YYYY' };
        var $wrap = $('<div class="avp-dob-fields" role="group"></div>').attr('aria-label', d.dobLegend || 'Date of birth');
        var sel = {};
        order.forEach(function (part) {
            var id = 'avp-dob-' + part;
            var $f = $('<div class="avp-dob-field"></div>').addClass('avp-dob-' + part);
            var $s = $('<select class="avp-input avp-dob-sel"></select>').attr('id', id);
            $f.append($('<label></label>').attr('for', id).text(labels[part]));
            $s.append($('<option value=""></option>').text(holders[part]));
            if (part === 'day') { for (var x = 1; x <= 31; x++) { $s.append($('<option></option>').val(x).text(x)); } }
            if (part === 'month') { monthNames.forEach(function (n, k) { $s.append($('<option></option>').val(k + 1).text(n)); }); }
            if (part === 'year') { for (var y = thisYear; y >= thisYear - 110; y--) { $s.append($('<option></option>').val(y).text(y)); } }
            $f.append($s).append('<span class="avp-dob-chev" aria-hidden="true"></span>');
            sel[part] = $s;
            $wrap.append($f);
        });
        $dob.closest('.avp-input-group').before($wrap).addClass('avp-dob-legacy');
        $dob.attr({ type: 'hidden', tabindex: '-1' }).val('');

        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        var sync = function () {
            var y = parseInt(sel.year.val(), 10), m = parseInt(sel.month.val(), 10), dv = parseInt(sel.day.val(), 10);
            var max = (m && y) ? new Date(y, m, 0).getDate() : (m ? new Date(2000, m, 0).getDate() : 31);
            if (dv > max) { sel.day.val(String(max)); dv = max; }
            sel.day.find('option').each(function () { var v = parseInt(this.value, 10); if (v) { this.disabled = v > max; this.hidden = v > max; } });
            $wrap.find('.avp-dob-sel').each(function () { $(this).toggleClass('avp-filled', !!this.value).removeClass('avp-dob-missing'); });
            $dob.val((y && m && dv) ? y + '-' + pad(m) + '-' + pad(dv) : '');
            if ($dob.val()) { $('#avp-error').slideUp(200); }
        };
        var touch = ('ontouchstart' in window) || navigator.maxTouchPoints > 0;
        order.forEach(function (part, idx) {
            sel[part].on('change', function () {
                sync();
                var next = order[idx + 1];
                if (!touch && this.value && next && !sel[next].val()) { try { sel[next][0].focus({ preventScroll: true }); } catch (e) {} }
            });
        });

        $('#avp-verify').on('click', function (e) {
            e.preventDefault();
            var dob = $dob.val();
            if (!dob) {
                $wrap.find('.avp-dob-sel').each(function () { if (!this.value) { $(this).addClass('avp-dob-missing'); } });
                showError(d.errorSelectDate);
                return;
            }
            var p = dob.split('-');
            var birth = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
            var today = new Date();
            var age = today.getFullYear() - birth.getFullYear();
            var md = today.getMonth() - birth.getMonth();
            if (md < 0 || (md === 0 && today.getDate() < birth.getDate())) { age--; }
            if (age >= (parseInt(d.minAge, 10) || 18)) {
                closePopup();
            } else {
                showError(d.errorUnderage);
                setTimeout(leave, 1500);
            }
        });
    }
});
