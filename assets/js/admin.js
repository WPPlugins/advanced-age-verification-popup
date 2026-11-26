/* Advanced Age Verification Popup — settings screen (tabs, live preview, colour styles, save bar, setup wizard). */
jQuery(function ($) {
    'use strict';
    var A = window.avpAdmin || {};
    var T = A.i18n || {};
    var $form = $('#avpf-form');
    if (!$form.length) { return; }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function field(n) { return $form.find('[name="' + n + '"]'); }
    function val(n) {
        var $f = field(n);
        if ($f.is(':radio')) { return $f.filter(':checked').val(); }
        if ($f.is(':checkbox')) { return $f.is(':checked') ? '1' : '0'; }
        return $f.val();
    }

    /* ---------- Tabs ---------- */
    var TABS = $('.avpf-pane').map(function () { return $(this).data('pane'); }).get();
    function showTab(id) {
        if (TABS.indexOf(id) === -1) { id = 'general'; }
        var noSave = id === 'pro' || $('.avpf-pane[data-pane="' + id + '"]').hasClass('avpf-pane-locked');
        $('.avpf-savebar').prop('hidden', noSave);
        $('.avpf-pane').prop('hidden', true).filter('[data-pane="' + id + '"]').prop('hidden', false);
        $('.avpf-nav-link').removeClass('is-on').attr('aria-current', null).filter('[data-tab="' + id + '"]').addClass('is-on').attr('aria-current', 'page');
        $form.find('[name="_wp_http_referer"]').val(function (i, v) { return String(v).split('#')[0] + '#tab-' + id; });
        try { history.replaceState(null, '', '#tab-' + id); } catch (e) {}
    }
    $(document).on('click', '.avpf-nav-link, [data-tab-link]', function (e) {
        e.preventDefault();
        closeUnlock();
        showTab($(this).data('tab') || $(this).data('tab-link'));
        $('html, body').scrollTop(0);
    });
    showTab((location.hash || '').replace('#tab-', ''));
    $(window).on('hashchange', function () {
        var id = (location.hash || '').replace('#tab-', '');
        if (TABS.indexOf(id) !== -1 && !$('.avpf-pane[data-pane="' + id + '"]').is(':visible')) { closeUnlock(); showTab(id); $('html, body').scrollTop(0); }
    });

    /* ---------- Pro previews: the unlock window (nothing in a Pro preview is saved) ---------- */
    var PRO = A.pro || {}, $um = $('.avpf-umodal'), umLast = null;
    function closeUnlock() {
        if (!$um.length || $um.prop('hidden')) { return; }
        $um.prop('hidden', true);
        $(document).off('keydown.avpfum');
        if (umLast) { $(umLast).trigger('focus'); umLast = null; }
    }
    function openUnlock(tab, feature, from) {
        var d = PRO[tab];
        if (!d || !$um.length) { return; }
        umLast = from || document.activeElement;
        $um.find('#avpf-um-title').text(feature || d.t);
        $um.find('.avpf-um-desc').text(d.d);
        $um.find('.avpf-um-list').empty().append($.map(d.b || [], function (b) { return $('<li></li>').text(b); }));
        $um.find('.avpf-um-go').attr('href', d.u + '&utm_content=' + encodeURIComponent(tab + '-card'));
        $um.prop('hidden', false);
        $um.find('.avpf-um-go').trigger('focus');
        $(document).on('keydown.avpfum', function (e) {
            if (e.key === 'Escape') { closeUnlock(); return; }
            if (e.key === 'Tab') {
                var $f = $um.find('a, button').filter(':visible'), first = $f.first()[0], last = $f.last()[0];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }
    $(document).on('click', '[data-pro-card]', function (e) {
        if ($(e.target).closest('a').length) { return; }
        var $c = $(this), tab = $c.closest('.avpf-pane').data('pane');
        var name = $.trim($c.children('h3').clone().children().remove().end().text());
        openUnlock(tab, name, $c.find('.avpf-lock-cta')[0]);
    });
    $um.on('click', function (e) { if (e.target === this) { closeUnlock(); } });
    $um.on('click', '.avpf-um-x', closeUnlock);

    try { localStorage.removeItem('avpf_spot_min'); } catch (e) {} // left over from the removed Pro banner

    /* ---------- Review request ---------- */
    $(document).on('click', '[data-review]', function () {
        var choice = $(this).data('review');
        $.post(A.ajaxUrl, { action: 'avp_free_review', nonce: A.nonce, choice: choice });
        $('.avpf-review').slideUp(200);
    });

    /* ---------- Under-age page picker ---------- */
    var $rp = $('#avpf-redirect-page'), $ru = field('avp_redirect_url');
    function trim(u) { return String(u || '').replace(/\/+$/, ''); }
    function syncPage() {
        var u = trim($ru.val()), hit = '';
        $rp.find('option').each(function () { if (this.value && trim(this.value) === u) { hit = this.value; return false; } });
        $rp.val(hit);
        $ru.toggleClass('is-page', !!hit);
    }
    $rp.on('change', function () { if (this.value) { $ru.val(this.value).trigger('change'); } else { $ru.val('').trigger('focus'); } syncPage(); });
    $ru.on('input change', syncPage);
    syncPage();

    /* ---------- One-click "Sorry" page ---------- */
    $('.avpf-sorry-create').on('click', function () {
        var $b = $(this), label = $b.html();
        $b.prop('disabled', true).text(T.creating || 'Creating…');
        $.post(A.ajaxUrl, { action: 'avp_free_sorry_page', nonce: A.nonce }).done(function (r) {
            if (!r || !r.success) { toast(T.sorryFail || 'Error', false); return; }
            var d = r.data;
            if (!$rp.find('option').filter(function () { return trim(this.value) === trim(d.url); }).length) {
                $rp.append($('<option></option>').val(d.url).text(d.title));
            }
            $ru.val(d.url).trigger('change');
            if (!$('.avpf-pages input[value="' + parseInt(d.id, 10) + '"]').length) {
                $('.avpf-pages').append($('<li></li>').append($('<label></label>').append($('<input type="checkbox" name="avp_exempt_pages[]" checked>').val(d.id), ' ', $('<span></span>').text(d.title))));
            } else {
                $('.avpf-pages input[value="' + parseInt(d.id, 10) + '"]').prop('checked', true);
            }
            markDirty();
            toast(T.sorryOk || 'Page created.', true);
        }).fail(function () { toast(T.sorryFail || 'Error', false); }).always(function () { $b.prop('disabled', false).html(label); });
    });

    /* ---------- Pages without the popup: search ---------- */
    $('.avpf-page-search').on('input', function () {
        var q = $.trim(this.value).toLowerCase(), shown = 0;
        $('.avpf-pages li').each(function () { var on = !q || $(this).text().toLowerCase().indexOf(q) !== -1; $(this).toggle(on); if (on) { shown++; } });
        $('.avpf-pages-empty').prop('hidden', shown > 0);
    });

    /* ---------- Method cards ---------- */
    $form.on('change', 'input[name="avp_verification_method"]', function () {
        $('.avpf-method').removeClass('is-on'); $(this).closest('.avpf-method').addClass('is-on');
    });

    /* ---------- Colours & styles ---------- */
    var COLS = { bg: 'avp_color_popup_bg', pri: 'avp_color_primary', txt: 'avp_color_text', mut: 'avp_color_text_muted' };
    var STYLES = $.isArray(A.styles) ? A.styles : [];
    var $styles = $('.avpf-styles');
    $styles.html(STYLES.map(function (s) {
        return '<button type="button" class="avpf-style" data-style="' + esc(s.id) + '" style="--b:' + esc(s.bg) + ';--p:' + esc(s.pri) + ';--t:' + esc(s.txt) + '"><span class="avpf-swatch"><i></i><i></i><i></i></span><b>' + esc(s.name) + '</b><small>' + esc(s.desc) + '</small></button>';
    }).join('') + '<button type="button" class="avpf-style avpf-style-custom" data-style="custom"><span class="avpf-swatch"><i></i><i></i><i></i></span><b>' + esc(T.custom || 'Custom') + '</b><small>' + esc(T.customD || 'Your own colours below') + '</small></button>');
    function colors() { var c = {}; $.each(COLS, function (k, n) { c[k] = String(field(n).val() || '').toLowerCase(); }); return c; }
    function activeStyle() {
        var c = colors(), id = 'custom';
        $.each(STYLES, function (i, s) { if (s.bg === c.bg && s.pri === c.pri && s.txt === c.txt && s.mut === c.mut) { id = s.id; return false; } });
        return id;
    }
    function syncStyles() {
        var id = activeStyle(), c = colors();
        $('.avpf-style').each(function () { $(this).toggleClass('is-on', $(this).data('style') === id).attr('aria-pressed', $(this).data('style') === id ? 'true' : 'false'); });
        $('.avpf-style-custom').css({ '--b': c.bg, '--p': c.pri, '--t': c.txt });
    }
    function setColor(n, v) {
        var $f = field(n);
        if ($f.hasClass('wp-color-picker') && $.fn.wpColorPicker) { $f.wpColorPicker('color', v); }
        $f.val(v).trigger('change');
    }
    function applyStyle(id) {
        $.each(STYLES, function (i, s) { if (s.id === id) { $.each(COLS, function (k, n) { setColor(n, s[k]); }); } });
        syncStyles(); render(); markDirty();
    }
    $styles.on('click', '.avpf-style', function () {
        var id = $(this).data('style');
        if (id === 'custom') { field('avp_color_popup_bg').closest('.avpf-color').find('.wp-color-result').trigger('focus'); return; }
        applyStyle(id);
    });
    if ($.fn.wpColorPicker) {
        $('.avpf-color-picker').wpColorPicker({ change: function () { setTimeout(function () { syncStyles(); render(); markDirty(); }, 0); }, clear: function () { setTimeout(render, 0); } });
    }
    syncStyles();

    /* ---------- Logo ---------- */
    var frame;
    $('.avpf-logo-pick').on('click', function (e) {
        e.preventDefault();
        if (!window.wp || !wp.media) { return; }
        if (!frame) {
            frame = wp.media({ title: T.chooseLogo || 'Choose logo', button: { text: T.useLogo || 'Use this image' }, library: { type: 'image' }, multiple: false });
            frame.on('select', function () {
                var a = frame.state().get('selection').first().toJSON();
                field('avp_logo').val(a.url).trigger('change');
                $('.avpf-logo-preview').prop('hidden', false).find('img').attr('src', a.url);
                $('.avpf-logo-clear').prop('hidden', false);
            });
        }
        frame.open();
    });
    $('.avpf-logo-clear').on('click', function (e) {
        e.preventDefault();
        field('avp_logo').val('').trigger('change');
        $('.avpf-logo-preview').prop('hidden', true).find('img').attr('src', '');
        $(this).prop('hidden', true);
    });

    /* ---------- Links in the subtitle / warning line ---------- */
var LINK_OK = { A: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, BR: 1, SPAN: 1 };
/* Same rules as the site: {terms} / {privacy} smart links, line breaks and a few safe tags. */
function rich(s) {
var TK = A.tokens || {};
s = String(s == null ? '' : s).replace(/\{([a-z_]+)(?:\|([^{}]*))?\}/gi, function (m, k, label) {
var t = TK[String(k).toLowerCase()];
if (!t) { return m; }
label = $.trim(label || '') || t.label;
return t.url ? '<a href="' + esc(t.url) + '">' + esc(label) + '</a>' : esc(label);
});
var doc = new DOMParser().parseFromString('<body>' + s.replace(/\r?\n/g, '<br>') + '</body>', 'text/html');
var box = document.createElement('div');
(function copy(from, to) {
$.each(from.childNodes, function (i, n) {
if (n.nodeType === 3) { to.appendChild(document.createTextNode(n.nodeValue)); return; }
if (n.nodeType !== 1) { return; }
if (!LINK_OK[n.tagName]) { copy(n, to); return; }
var el = document.createElement(n.tagName);
if (n.tagName === 'A') {
var h = $.trim(n.getAttribute('href') || '');
if (h && !/^(javascript|data|vbscript):/i.test(h)) { el.setAttribute('href', h); }
el.setAttribute('target', '_blank'); el.setAttribute('rel', 'noopener');
}
copy(n, el); to.appendChild(el);
});
})(doc.body, box);
return box.innerHTML;
}
$form.on('click', '[data-insert], [data-insert-link]', function () {
var el = field($(this).closest('.avpf-insert').data('for'))[0];
if (!el) { return; }
var v = el.value, a = el.selectionStart || 0, b = el.selectionEnd || 0, sel = v.slice(a, b), ins, from, to;
if (document.activeElement !== el && a === 0 && b === 0) { a = b = v.length; sel = ''; }
var pre = a > 0 && !/\s$/.test(v.slice(0, a)) ? ' ' : '';
if ($(this).is('[data-insert-link]')) {
ins = '<a href="https://">' + (sel || (A.linkText || 'link text')) + '</a>';
from = a + pre.length + 9; to = from + 8;
} else {
var tok = String($(this).data('insert'));
ins = sel ? tok.replace('}', '|' + sel + '}') : tok;
from = to = a + pre.length + ins.length;
}
el.value = v.slice(0, a) + pre + ins + v.slice(b);
el.focus();
try { el.setSelectionRange(from, to); } catch (e) {}
$(el).trigger('input');
});
/* ---------- Live preview ---------- */
    var $pv = $('.avpf-pv');
    function render() {
        if (!$pv.length) { return; }
        var m = val('avp_verification_method') || 'yesno';
        var c = colors();
        var html = '<div class="avpf-pv-popup" style="--pb:' + esc(c.bg) + ';--pp:' + esc(c.pri) + ';--pt:' + esc(c.txt) + ';--pm:' + esc(c.mut) + '">';
        if (val('avp_logo')) { html += '<img class="avpf-pv-logo" src="' + esc(val('avp_logo')) + '" alt="">'; }
        if (val('avp_title')) { html += '<p class="avpf-pv-title">' + esc(val('avp_title')) + '</p>'; }
        if (val('avp_subtitle')) { html += '<p class="avpf-pv-sub">' + rich(val('avp_subtitle')) + '</p>'; }
        if (m === 'yesno' || m === 'both') { html += '<span class="avpf-pv-btn">' + esc(val('avp_enter_text')) + '</span><span class="avpf-pv-btn is-ghost">' + esc(val('avp_exit_text')) + '</span>'; }
        if (m === 'both') { html += '<p class="avpf-pv-or">' + esc(T.or || 'OR') + '</p>'; }
        if (m === 'dob' || m === 'both') { html += '<div class="avpf-pv-dob"><span>' + esc(T.month || 'Month') + '</span><span>DD</span><span>YYYY</span></div><span class="avpf-pv-btn">' + esc(T.verifyAge || 'Verify Age') + '</span>'; }
        if (val('avp_show_remember_me') === '1') { html += '<p class="avpf-pv-rem">☑ ' + esc(T.remember || 'Remember me') + '</p>'; }
        if (val('avp_warning_text')) { html += '<p class="avpf-pv-warn">⚠ ' + rich(val('avp_warning_text')) + '</p>'; }
        $pv.html(html + '</div>');
    }
    $('.avpf-devices').on('click', 'button', function () {
        $('.avpf-devices button').removeClass('is-on'); $(this).addClass('is-on');
        $('.avpf-stage').toggleClass('is-mobile', $(this).data('dev') === 'mobile');
    });
    $form.on('input change', render);
    render();

    /* ---------- Save bar ---------- */
    var dirty = false;
    function snapshot() { return $form.find(':input').not('[name="_wpnonce"],[name="_wp_http_referer"],[name="option_page"],[name="action"]').serialize(); }
    var base = snapshot();
    function markDirty() {
        var d = snapshot() !== base;
        if (d === dirty) { return; }
        dirty = d;
        $('.avpf-state').attr('data-state', d ? 'dirty' : 'saved').find('em').text(d ? (T.unsaved || 'Unsaved changes') : (T.saved || 'All changes saved'));
    }
    $form.on('input change', markDirty);
    $(window).on('beforeunload', function () { if (dirty) { return T.leave || 'You have unsaved changes.'; } });
    $(document).on('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); $form.trigger('submit'); } });

    function toast(msg, ok) {
        $('.avpf-toast').remove();
        var $t = $('<div class="avpf-toast" role="status"></div>').toggleClass('is-err', !ok).text(msg).appendTo('body');
        setTimeout(function () { $t.addClass('is-on'); }, 10);
        setTimeout(function () { $t.removeClass('is-on'); setTimeout(function () { $t.remove(); }, 300); }, 2600);
    }
    /* Status tile on the General tab follows the saved test-mode setting. */
    function syncStatus() {
        var test = val('avp_pro_test_mode') === '1', $s = $('.avpf-stat-status');
        $s.find('.avpf-stat-ic').toggleClass('is-warn', test).toggleClass('is-ok', !test);
        $s.find('.avpf-stat-value').text(test ? (T.statusTest || 'Test mode') : (T.statusLive || 'Live'));
        $s.find('.avpf-stat-sub').text(test ? (T.subTest || 'Only administrators see the gate') : (T.subLive || 'Visitors see the gate'));
    }
    function save() {
        var data = {};
        $.each($form.serializeArray(), function (i, f) {
            if (f.name.indexOf('avp_') !== 0) { return; }
            if (f.name.slice(-2) === '[]') { var k = f.name.slice(0, -2); (data[k] = data[k] || []).push(f.value); }
            else { data[f.name] = f.value; }
        });
        var $b = $('.avpf-save').prop('disabled', true).text(T.saving || 'Saving…');
        return $.post(A.ajaxUrl, { action: 'avp_free_save', nonce: A.nonce, settings: data }).done(function (r) {
            if (r && r.success) { base = snapshot(); dirty = true; markDirty(); syncStatus(); toast(T.saveOk || 'Settings saved.', true); }
            else { toast((r && r.data && r.data.message) || T.saveFail, false); }
        }).fail(function () { toast(T.saveFail, false); }).always(function () { $b.prop('disabled', false).text($b.data('label')); });
    }
    $('.avpf-save').data('label', $('.avpf-save').text());
    $form.on('submit', function (e) { e.preventDefault(); save(); });

    /* ---------- Setup wizard ---------- */
    var W = A.wz || {}, D = {"steps_age": "Age", "steps_design": "Design", "steps_live": "Go live", "wizard": "Setup wizard", "close": "Close", "h1": "Who is allowed in?", "p1": "Pick the legal age for your site and how visitors confirm it.", "custom": "Custom", "m_yesno": "Yes / No buttons", "m_yesno_d": "Fastest. Best for most sites.", "m_dob": "Date of birth", "m_dob_d": "Day / Month / Year picker. Stronger check for alcohol, vape & CBD stores.", "m_both": "Both", "m_both_d": "Yes / No buttons with a date-of-birth option.", "pro_q": "Need real ID checks or a different check per country?", "pro_a": "That's in Pro ↗", "h2": "Make it yours", "p2": "Choose a colour style and the words visitors will see.", "title": "Title", "subtitle": "Subtitle", "enter": "Enter button", "exit": "Exit button", "h3": "Rules & go live", "p3": "How long visitors stay verified, where under-age visitors go, and whether the gate is live.", "days": "Remember visitors for (days)", "redirect": "Send under-age visitors to", "loggedin": "Skip the popup for logged-in users", "seo": "Let search engines crawl without the popup (SEO)", "live": "Show the age gate to visitors now", "live_d": "Go live as soon as you click Finish.", "test": "Keep test mode", "test_d": "Only administrators see the gate until you turn test mode off.", "done": "You're all set!", "cache": "Clear your page cache (WP Rocket, LiteSpeed, Cloudflare…) so visitors get the new popup.", "tune": "Fine-tune texts and colours in the other tabs at any time.", "preview": "Preview on site ↗", "docs": "Read the docs ↗", "skip": "Skip setup", "back": "Back", "next": "Continue", "finish": "Finish & save", "yes_t": "I am %d or older", "no_t": "I am under %d", "done_live": "Your age gate is live. Visitors now have to confirm they are %d or older.", "done_test": "Your settings are saved. Test mode is on, so only administrators see the gate for now."};
    function t(k) { return esc(W[k] || D[k] || k); }
    function tr(k, n) { return (W[k] || D[k]).replace('%d', n); }
    function openWizard() {
        if ($('.avpf-wz').length) { return; }
        var age = String(val('avp_min_age') || '18'), method = val('avp_verification_method') || 'yesno', test = val('avp_pro_test_mode') === '1';
        var steps = [t('steps_age'), t('steps_design'), t('steps_live')];
        var methods = [['yesno', t('m_yesno'), t('m_yesno_d')], ['dob', t('m_dob'), t('m_dob_d')], ['both', t('m_both'), t('m_both_d')]];
        var h = '<div class="avpf-wz" role="dialog" aria-modal="true" aria-label="' + t('wizard') + '"><div class="avpf-wz-card">' +
            '<div class="avpf-wz-top"><div class="avpf-wz-steps">' + steps.map(function (s, i) { return '<span class="' + (i === 0 ? 'is-on' : '') + '">' + (i + 1) + ' · ' + s + '</span>'; }).join('') + '</div><button type="button" class="avpf-wz-x" aria-label="' + t('close') + '">×</button></div>' +
            '<section data-step="0"><h2>' + t('h1') + '</h2><p>' + t('p1') + '</p>' +
            '<div class="avpf-wz-ages">' + ['18', '19', '21', '25'].map(function (a) { return '<button type="button" data-age="' + a + '" class="' + (a === age ? 'is-on' : '') + '">' + a + '+</button>'; }).join('') + '<label>' + t('custom') + ' <input type="number" min="1" max="120" class="avpf-wz-age" value="' + esc(age) + '"></label></div>' +
            '<div class="avpf-wz-opts">' + methods.map(function (m) { return '<label class="' + (m[0] === method ? 'is-on' : '') + '"><input type="radio" name="avpf_wz_m" value="' + m[0] + '"' + (m[0] === method ? ' checked' : '') + '><b>' + m[1] + '</b><span>' + m[2] + '</span></label>'; }).join('') + '</div>' +
            '<p class="avpf-wz-note">'+t('pro_q')+' <a href="' + esc(A.proUrl) + '" target="_blank" rel="noopener">'+t('pro_a')+'</a></p></section>' +
            '<section data-step="1" hidden><h2>' + t('h2') + '</h2><p>' + t('p2') + '</p>' +
            '<div class="avpf-wz-styles">' + STYLES.map(function (s) { return '<button type="button" data-style="' + esc(s.id) + '" style="--b:' + esc(s.bg) + ';--p:' + esc(s.pri) + '"><i></i>' + esc(s.name) + '</button>'; }).join('') + '</div>' +
            '<label class="avpf-wz-f">' + t('title') + '<input type="text" class="avpf-wz-title"></label><label class="avpf-wz-f">' + t('subtitle') + '<input type="text" class="avpf-wz-sub"></label>' +
            '<div class="avpf-wz-2"><label class="avpf-wz-f">' + t('enter') + '<input type="text" class="avpf-wz-yes"></label><label class="avpf-wz-f">' + t('exit') + '<input type="text" class="avpf-wz-no"></label></div></section>' +
            '<section data-step="2" hidden><h2>' + t('h3') + '</h2><p>' + t('p3') + '</p>' +
            '<div class="avpf-wz-2"><label class="avpf-wz-f">' + t('days') + '<input type="number" min="1" max="3650" class="avpf-wz-days"></label><label class="avpf-wz-f">' + t('redirect') + '<input type="url" class="avpf-wz-redirect"></label></div>' +
            '<label class="avpf-wz-check"><input type="checkbox" class="avpf-wz-loggedin"> ' + t('loggedin') + '</label><label class="avpf-wz-check"><input type="checkbox" class="avpf-wz-seo"> ' + t('seo') + '</label>' +
            '<div class="avpf-wz-opts"><label class="' + (!test ? 'is-on' : '') + '"><input type="radio" name="avpf_wz_live" value="live"' + (!test ? ' checked' : '') + '><b>' + t('live') + '</b><span>' + t('live_d') + '</span></label><label class="' + (test ? 'is-on' : '') + '"><input type="radio" name="avpf_wz_live" value="test"' + (test ? ' checked' : '') + '><b>' + t('test') + '</b><span>' + t('test_d') + '</span></label></div></section>' +
            '<section data-step="done" hidden class="avpf-wz-done"><div class="avpf-wz-tick">✓</div><h2>' + t('done') + '</h2><p class="avpf-wz-done-text"></p>' +
            '<ul><li>' + t('cache') + '</li><li>' + t('tune') + '</li></ul>' +
            '<div class="avpf-wz-btns"><a class="avpf-btn-primary" href="' + esc(A.previewUrl) + '" target="_blank" rel="noopener">' + t('preview') + '</a><a class="avpf-btn-ghost" href="' + esc(A.docsUrl) + '" target="_blank" rel="noopener">' + t('docs') + '</a></div></section>' +
            '<div class="avpf-wz-nav"><button type="button" class="avpf-wz-skip">' + t('skip') + '</button><span></span><button type="button" class="avpf-btn-ghost avpf-wz-back" hidden>' + t('back') + '</button><button type="button" class="avpf-btn-primary avpf-wz-go">' + t('next') + '</button></div>' +
            '</div></div>';
        var $w = $(h).appendTo('body'), step = 0;
        $w.find('.avpf-wz-title').val(val('avp_title')); $w.find('.avpf-wz-sub').val(val('avp_subtitle'));
        $w.find('.avpf-wz-yes').val(val('avp_enter_text')); $w.find('.avpf-wz-no').val(val('avp_exit_text'));
        $w.find('.avpf-wz-days').val(val('avp_cookie_duration') || 30); $w.find('.avpf-wz-redirect').val(val('avp_redirect_url'));
        $w.find('.avpf-wz-loggedin').prop('checked', val('avp_bypass_logged_in') === '1'); $w.find('.avpf-wz-seo').prop('checked', val('avp_bypass_crawlers') === '1');
        $w.find('[data-style="' + activeStyle() + '"]').addClass('is-on');
        function go(n) {
            step = n;
            $w.find('section').prop('hidden', true).filter('[data-step="' + n + '"]').prop('hidden', false);
            $w.find('.avpf-wz-steps span').each(function (i) { $(this).toggleClass('is-on', i <= n); });
            $w.find('.avpf-wz-back').prop('hidden', n === 0);
            $w.find('.avpf-wz-go').text(n === 2 ? W.finish || 'Finish & save' : W.next || 'Continue');
        }
        function done() { $.post(A.ajaxUrl, { action: 'avp_free_wizard_done', nonce: A.nonce }); }
        function close() { $w.remove(); $(document).off('keydown.avpfwz'); }
        $w.on('click', '[data-age]', function () {
            var a = $(this).data('age');
            $w.find('[data-age]').removeClass('is-on'); $(this).addClass('is-on'); $w.find('.avpf-wz-age').val(a);
            $w.find('.avpf-wz-yes').val(tr('yes_t', a)); $w.find('.avpf-wz-no').val(tr('no_t', a));
        });
        $w.on('change', 'input[type="radio"]', function () { $(this).closest('.avpf-wz-opts').find('label').removeClass('is-on'); $(this).closest('label').addClass('is-on'); });
        $w.on('click', '[data-style]', function () { $w.find('[data-style]').removeClass('is-on'); $(this).addClass('is-on'); $w.data('style', $(this).data('style')); });
        $w.on('click', '.avpf-wz-back', function () { go(step - 1); });
        $w.on('click', '.avpf-wz-x, .avpf-wz-skip', function () { done(); close(); });
        $w.on('click', '.avpf-wz-go', function () {
            if ($(this).hasClass('avpf-wz-close')) { close(); return; }
            if (step < 2) { go(step + 1); return; }
            var a = parseInt($w.find('.avpf-wz-age').val(), 10) || 18;
            field('avp_min_age').val(a);
            field('avp_verification_method').filter('[value="' + ($w.find('input[name="avpf_wz_m"]:checked').val() || 'yesno') + '"]').prop('checked', true).trigger('change');
            field('avp_title').val($w.find('.avpf-wz-title').val()); field('avp_subtitle').val($w.find('.avpf-wz-sub').val());
            field('avp_enter_text').val($w.find('.avpf-wz-yes').val()); field('avp_exit_text').val($w.find('.avpf-wz-no').val());
            if ($w.data('style')) { applyStyle($w.data('style')); }
            field('avp_cookie_duration').val(parseInt($w.find('.avpf-wz-days').val(), 10) || 30);
            field('avp_redirect_url').val($w.find('.avpf-wz-redirect').val() || 'https://www.google.com').trigger('change');
            field('avp_bypass_logged_in').prop('checked', $w.find('.avpf-wz-loggedin').is(':checked'));
            field('avp_bypass_crawlers').prop('checked', $w.find('.avpf-wz-seo').is(':checked'));
            var live = $w.find('input[name="avpf_wz_live"]:checked').val() === 'live';
            field('avp_pro_test_mode').prop('checked', !live);
            render(); markDirty(); done(); save();
            $w.find('.avpf-wz-steps span').addClass('is-on');
            $w.find('section').prop('hidden', true).filter('[data-step="done"]').prop('hidden', false);
            $w.find('.avpf-wz-done-text').text(live ? tr('done_live', a) : (W.done_test || D.done_test));
            $w.find('.avpf-wz-skip, .avpf-wz-back').remove();
            $(this).addClass('avpf-wz-close').text(W.close || 'Close');
        });
        $(document).on('keydown.avpfwz', function (e) { if (e.key === 'Escape') { $w.find('.avpf-wz-x').trigger('click'); } });
        go(0);
    }
    $(document).on('click', '.avpf-wizard-launch', openWizard);
    if (A.showWizard) { setTimeout(openWizard, 300); }
});
