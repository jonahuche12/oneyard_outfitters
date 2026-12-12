import $ from 'jquery';

/*
 * Navigation spinner.
 *
 *   <a data-nav-spinner href="...">
 *
 * On a normal click that will leave the page, the link's icon is replaced by a
 * spinner and the link is marked busy so it cannot be clicked twice. Clicks that
 * stay on the page (new tab, modified keys, anchors, downloads) are ignored.
 * The link is restored when the page is shown from the back/forward cache.
 */
const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function spinner(cls) {
    return '<svg class="' + cls + '" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-nav-spinner-icon>' +
        '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/>' +
        '<path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round">' +
        (reduced ? '' : '<animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur="0.8s" repeatCount="indefinite"/>') +
        '</path></svg>';
}

function restore($link) {
    const html = $link.data('original-html');

    if (html !== undefined) {
        $link.html(html);
    }

    $link.removeData('original-html').removeAttr('aria-busy data-nav-busy');
    window.clearTimeout($link.data('nav-timer'));
}

$(function () {
    $(document).on('click', 'a[data-nav-spinner]', function (event) {
        const $link = $(this);
        const href = $link.attr('href') || '';

        if (event.isDefaultPrevented() || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        if (($link.attr('target') || '_self') !== '_self' || $link.is('[download]') || href === '' || href.charAt(0) === '#') {
            return;
        }

        if ($link.attr('data-nav-busy') !== undefined) {
            event.preventDefault();

            return;
        }

        const $icon = $link.children('svg').first();
        const cls = $icon.length ? ($icon.attr('class') || 'h-4 w-4') : 'h-4 w-4';

        $link.data('original-html', $link.html()).attr({ 'data-nav-busy': '', 'aria-busy': 'true' });

        if ($icon.length) {
            $icon.replaceWith(spinner(cls));
        } else {
            $link.prepend(spinner(cls + ' mr-2 inline-block'));
        }

        $link.data('nav-timer', window.setTimeout(function () {
            restore($link);
        }, 15000));
    });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            $('a[data-nav-busy]').each(function () {
                restore($(this));
            });
        }
    });
});
