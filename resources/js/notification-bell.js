import $ from 'jquery';

$(function () {
    const $root = $('[data-bell]');
    if (!$root.length) return;
    const $panel = $root.find('[data-bell-panel]');
    const $count = $root.find('[data-bell-count]');
    const $list = $root.find('[data-bell-list]');
    const $empty = $root.find('[data-bell-empty]');
    const $error = $root.find('[data-bell-error]');
    const $toggle = $root.find('[data-bell-toggle]');
    const tone = { warn: 'text-amber-700', info: 'text-indigo-700' };
    const REFRESH_MS = 5 * 60 * 1000;
    let loading = false;

    function render(data) {
        $list.empty();
        data.items.forEach(function (i) {
            const $a = $('<a>').attr('href', i.url).addClass('block px-4 py-3 hover:bg-slate-50');
            $a.append($('<span>').addClass('block text-sm font-semibold ' + (tone[i.level] || 'text-slate-900')).text(i.title));
            $a.append($('<span>').addClass('mt-0.5 block text-xs text-slate-600').text(i.text));
            $list.append($('<li>').append($a));
        });
        $error.addClass('hidden');
        $empty.toggleClass('hidden', data.items.length > 0);
        $toggle.attr('aria-label', data.count > 0 ? 'Notifications, ' + data.count + (data.count === 1 ? ' reminder' : ' reminders') : 'Notifications');
        $count.text(data.count).toggleClass('hidden', data.count === 0);
    }

    function load() {
        if (loading) { return; }
        loading = true;
        $.ajax({ url: $root.data('feed'), method: 'GET', dataType: 'json', headers: { Accept: 'application/json' } })
            .done(render)
            .fail(function () {
                $list.empty();
                $empty.addClass('hidden');
                $error.removeClass('hidden');
            })
            .always(function () { loading = false; });
    }

    $toggle.on('click', function (e) {
        e.stopPropagation();
        const open = $panel.hasClass('hidden');
        $panel.toggleClass('hidden', !open);
        $toggle.attr('aria-expanded', open ? 'true' : 'false');
        if (open) load();
    });
    $(document).on('click', function (e) { if (!$(e.target).closest('[data-bell]').length) { $panel.addClass('hidden'); $toggle.attr('aria-expanded', 'false'); } });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && !$panel.hasClass('hidden')) {
            $panel.addClass('hidden');
            $toggle.attr('aria-expanded', 'false').trigger('focus');
        }
    });

    // Keep the badge fresh without a page reload; skip while the tab is hidden.
    window.setInterval(function () {
        if (document.visibilityState === 'visible') { load(); }
    }, REFRESH_MS);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') { load(); }
    });
    load();
});
