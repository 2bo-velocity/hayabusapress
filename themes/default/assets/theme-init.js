/*
 * HayabusaPress - Default theme: restore the visitor's color scheme before the first paint.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 *
 * Embedded in <head> by {# inline_js 'theme-init.js' #} (header.tpl.php), above the stylesheet,
 * so a page never flashes light before turning dark. Allowed by its CSP hash, which
 * SecurityHeaderCompiler computes for every {# inline_js #} in the active theme.
 *
 * Stored value (localStorage "hbp-theme"): "light" or "dark". Nothing stored = follow the OS,
 * done by the stylesheet's prefers-color-scheme alone. The button lives in app.js.
 */
(function () {
    try {
        var mode = localStorage.getItem('hbp-theme');
        if (mode === 'light' || mode === 'dark') {
            document.documentElement.setAttribute('data-theme', mode);
        }
    } catch (e) {
        // Storage blocked (private mode, disabled cookies): follow the OS.
    }
})();
