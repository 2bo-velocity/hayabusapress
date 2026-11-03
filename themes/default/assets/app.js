/*
 * HayabusaPress - Default theme script (mobile menu, comment thank-you note, color scheme).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 *
 * Embedded by {# inline_js 'app.js' #} in footer.tpl.php and allowed by its CSP hash, which
 * SecurityHeaderCompiler computes from the minified output. Run assets:rebuild after editing.
 * No inline event handlers (onclick=...): the hash-based CSP does not allow them.
 */
(function () {
    // "Thanks for your comment": the redirect after posting adds ?commented=1. Done here rather
    // than in the template because the page is served from the full-page cache to everyone.
    var thanks = document.getElementById('hbpCommentThanks');
    if (thanks && /(?:^|[?&])commented=1(?:&|$)/.test(location.search)) {
        thanks.hidden = false;
    }

    // Color scheme: auto (follow the OS) -> light -> dark -> auto. theme-init.js applied the
    // stored choice in <head>; this only drives the button. Labels come from data-* attributes
    // so they are translated at view-compile time like the rest of the page.
    var toggle = document.getElementById('hbpThemeToggle');
    if (toggle) {
        var root = document.documentElement;
        var order = ['system', 'light', 'dark'];
        var label = toggle.querySelector('.hbp-theme-label');
        var current = function () {
            var t = root.getAttribute('data-theme');
            return t === 'light' || t === 'dark' ? t : 'system';
        };
        var render = function (mode) {
            var name = toggle.getAttribute('data-label-' + mode) || mode;
            toggle.setAttribute('data-mode', mode);
            toggle.setAttribute('aria-label', toggle.getAttribute('data-label-aria') + ': ' + name);
            if (label) {
                label.textContent = name;
            }
        };
        toggle.addEventListener('click', function () {
            var next = order[(order.indexOf(current()) + 1) % order.length];
            if (next === 'system') {
                root.removeAttribute('data-theme');
            } else {
                root.setAttribute('data-theme', next);
            }
            try {
                if (next === 'system') {
                    localStorage.removeItem('hbp-theme');
                } else {
                    localStorage.setItem('hbp-theme', next);
                }
            } catch (e) {
                // Storage blocked: the choice lasts for this page only.
            }
            render(next);
        });
        render(current());
        toggle.hidden = false;
    }

    var btn = document.getElementById('hamburgerBtn');
    var menu = document.getElementById('spMenu');
    if (!btn || !menu) {
        return;
    }
    btn.addEventListener('click', function () {
        menu.hidden = !menu.hidden;
        btn.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
    });
})();
