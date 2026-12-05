<?php
/**
 * HayabusaPress - Manifest-driven static hook-registry plugin manager.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

/**
 * Manifest-driven, static hook-registry plugin manager
 *
 * manifest.json declares metadata + hooks. rebuildCache() precompiles
 * plugins.cache.php (the master registry) and hooks.cache.php (the sorted hook map).
 *
 * Static page snippets ("snippets": {"head": ..., "body_end": ...}) are concatenated into
 * plugin_snippets.cache.php at the same time. Themes print them with snippet(), so they are baked
 * into the full-page cache and cost nothing per request. A slot names either a file of the plugin
 * or (1.10.0) a method that returns the snippet: the method runs here, never on a public page.
 *
 * A manifest may say which HayabusaPress and PHP it needs ("requires": {"hbp": "1.10.0"}). A plugin
 * whose needs are not met cannot be activated, and an active one is not compiled. Keys, types and
 * slots this version does not know are reported (they used to be ignored without a word, so a
 * plugin written for a newer HayabusaPress silently lost a feature).
 */
class PluginManager
{
    private const ACTIVE_FILE    = STORAGE_PATH . '/plugins/active.php';
    private const PLUGINS_CACHE  = STORAGE_PATH . '/cache/plugins.cache.php';
    private const HOOKS_CACHE    = STORAGE_PATH . '/cache/hooks.cache.php';
    private const ROUTES_CACHE   = STORAGE_PATH . '/cache/plugin_routes.cache.php';
    /** Admin pages of enabled plugins (extension point #7): pages per plugin + the menu entries. */
    private const ADMIN_CACHE    = STORAGE_PATH . '/cache/plugin_admin.cache.php';
    /** An admin page's path inside the plugin's area: '/' or one segment. */
    private const ADMIN_PATH_RE  = '#^/(?:[a-z0-9][a-z0-9-]*)?$#';
    /**
     * Class prefixes enabled plugins declared ("content_classes"): the sanitizer keeps class
     * names starting with one of them in post bodies (HtmlSanitizer reads this file itself).
     */
    public const CONTENT_CACHE   = STORAGE_PATH . '/cache/plugin_content.cache.php';
    /** A declared class prefix: a letter, letters/digits, ending with "-" ("catalog-"). */
    private const CLASS_PREFIX_RE = '/^[a-z][a-z0-9]{1,30}-$/';
    private const PLUGINS_DIR    = ROOT_PATH    . '/plugins';
    /** Compiled plugin catalogs, one file per locale: plugin_lang_{code}.cache.php */
    private const LANG_CACHE_FMT = STORAGE_PATH . '/cache/plugin_lang_%s.cache.php';
    /** Concatenated static page snippets of enabled plugins. Also read by SecurityHeaderCompiler. */
    public const SNIPPETS_CACHE  = STORAGE_PATH . '/cache/plugin_snippets.cache.php';
    /** Where a snippet may be printed. The theme decides the exact position. */
    public const SNIPPET_SLOTS   = ['head', 'body_end'];
    /** Upper bound per snippet file: a snippet is a fragment, not a page. */
    private const SNIPPET_MAX_BYTES = 65536;
    /**
     * The last good output of each generated snippet: plugin => slot => HTML. When a method fails
     * (the database is down for a moment during system:init), its previous output is used instead
     * of dropping the snippet and baking pages without it.
     */
    private const PARTS_CACHE    = STORAGE_PATH . '/cache/plugin_snippet_parts.cache.php';
    /** The keys of manifest.json this version reads. Any other key is reported. */
    public const MANIFEST_KEYS   = ['id', 'name', 'version', 'author', 'description', 'license', 'status',
                                    'hooks', 'routes', 'page_template', 'template_route', 'snippets',
                                    'admin_pages', 'content_classes', 'files', 'requires'];
    /** What "requires" may name, with the value it is compared with. */
    private const REQUIRES_KEYS  = ['hbp', 'php'];
    /** A version in "requires": 1, 1.10 or 1.10.0. */
    private const REQUIRES_RE    = '/^[0-9]+(?:\.[0-9]+){0,2}$/';
    /** Per-plugin state for the admin panel (compile warnings), keyed by directory name. */
    private const STATE_FILE     = STORAGE_PATH . '/plugins/state.php';
    /** The events the core and the bundled plugins fire. A hook on any other name never runs. */
    public const EVENTS          = ['before_comment_create', 'before_contact_send', 'post_saved', 'content_render'];

    /**
     * Warnings found by the rebuild in progress: dir name => [[message key, params], ...].
     * Messages are stored as keys so the admin panel shows them in the viewer's language.
     */
    private static array $warnings = [];

    /** @var array<string,string>|null request-local memo for snippet() */
    private static ?array $snippets = null;

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    /**
     * Scan all manifests and recompile the registry + hook map.
     * Called when a plugin is added, enabled, disabled, or its manifest changes.
     */
    public static function rebuildCache(): void
    {
        $active       = self::loadActive();
        $plugins      = [];
        $hooks        = [];
        $pluginRoutes = [];
        $snippets     = array_fill_keys(self::SNIPPET_SLOTS, []);
        $adminPages   = [];
        $adminMenu    = [];
        $classPrefix  = [];
        $unmet        = [];
        $previousParts = self::loadParts();
        $parts        = [];
        self::$warnings = [];
        // Plugins whose files changed outside the admin panel and that the last check stopped
        // (a file that does not parse, or PLUGIN_MODIFIED_ACTION=disable). active.php is not touched:
        // acknowledging the change brings them back.
        require_once CORE_PATH . '/Integrity.php';
        $stopped = Integrity::disabledPlugins();

        $dirs = glob(self::PLUGINS_DIR . '/*/manifest.json') ?: [];

        foreach ($dirs as $manifestFile) {
            $dir  = dirname($manifestFile);
            $name = basename($dir);
            if ($name[0] === '_') {
                continue;   // plugins/_incoming/ and work directories are not plugins
            }

            $json = file_get_contents($manifestFile);
            $meta = $json === false ? null : json_decode($json, true);
            if (!is_array($meta)) {
                self::warn($name, 'pw_manifest_invalid', [], 'manifest.json is not valid JSON; the plugin was not loaded.');
                continue;
            }

            $isActive = in_array($name, $active, true) && !in_array($name, $stopped, true);
            self::checkDeclarations($name, $meta);
            $problems = self::requirementProblems($meta);

            $plugins[$name] = [
                'id'            => $meta['id']            ?? $name,
                'name'          => $meta['name']           ?? $name,
                'version'       => $meta['version']        ?? '0.0.0',
                'author'        => $meta['author']         ?? '',
                'description'   => $meta['description']    ?? '',
                'license'       => $meta['license']        ?? '',
                'status'        => $isActive ? 'enabled' : 'disabled',
                'dir_name'      => $name,
                'active'        => $isActive,
                'hooks'         => $meta['hooks']          ?? [],
                'routes'        => $meta['routes']         ?? [],
                'page_template' => $meta['page_template']  ?? null,
                'snippets'      => $meta['snippets']       ?? [],
                'admin_pages'   => $meta['admin_pages']    ?? [],
                'content_classes' => $meta['content_classes'] ?? [],
                'requires'      => self::requirementLabel($meta),
                'requires_unmet' => $problems === [] ? '' : self::requirementMessage((string)($meta['name'] ?? $name), $problems),
            ];

            // Compile only enabled plugins
            if (!$isActive) continue;

            // An enabled plugin this HayabusaPress or PHP is too old for (the core was put back to
            // an older version, or the plugin was replaced over FTP): registered as nothing until
            // the versions match. It stays enabled, so the next rebuild after an upgrade brings it back.
            if ($problems !== []) {
                $unmet[] = $name;
                self::warn($name, 'pw_requires_unmet', ['need' => self::problemLabel($problems), 'have' => self::platformLabel()],
                    'needs ' . self::problemLabel($problems) . ' -- not loaded.');
                continue;
            }

            // Hook compilation
            foreach (is_array($meta['hooks'] ?? null) ? $meta['hooks'] : [] as $eventName => $hookDef) {
                if (!in_array($eventName, self::EVENTS, true)) {
                    self::warn($name, 'pw_unknown_event', ['event' => $eventName], "hook '{$eventName}' is not an event HayabusaPress fires; it never runs.");
                }
                $absFile = self::resolveCodeFile($dir, $hookDef['file'] ?? '');
                if ($absFile === null) {
                    continue;
                }

                $hooks[$eventName][] = [
                    'file'     => $absFile,
                    'class'    => $hookDef['class']    ?? '',
                    'method'   => $hookDef['method']   ?? '',
                    'priority' => (int)($hookDef['priority'] ?? 10),
                ];
            }

            // Static route compilation (from the routes declaration in manifest.json)
            foreach (is_array($meta['routes'] ?? null) ? $meta['routes'] : [] as $routePath => $routeDef) {
                $absFile = self::resolveCodeFile($dir, $routeDef['file'] ?? '');
                if ($absFile === null) {
                    continue;
                }

                $pluginRoutes[$routePath] = [
                    'plugin_id' => $name,      // Referenced by RouterCompiler and handlePlugin()
                    'file'      => $absFile,
                    'class'     => $routeDef['class']  ?? '',
                    'method'    => $routeDef['method'] ?? '',
                ];
            }

            // Page-template route info (RouterCompiler matches it against the page_template column)
            if (!empty($meta['page_template'])) {
                $templateKey = $meta['page_template'];
                // Save the route definition under the page_template key
                if (isset($meta['template_route'])) {
                    $routeDef = $meta['template_route'];
                    $absFile  = self::resolveCodeFile($dir, $routeDef['file'] ?? '');
                    if ($absFile !== null) {
                        $pluginRoutes['__template__' . $templateKey] = [
                            'file'   => $absFile,
                            'class'  => $routeDef['class']  ?? '',
                            'method' => $routeDef['method'] ?? '',
                        ];
                    }
                }
            }

            // Admin pages (extension point #7)
            [$pages, $menu] = self::compileAdminPages($name, $dir, $meta['admin_pages'] ?? []);
            if ($pages !== []) {
                $adminPages[$name] = $pages;
            }
            array_push($adminMenu, ...$menu);

            // Class prefixes kept by the sanitizer in post bodies (for markup a content_render
            // listener adds). Never the core's own ("hbp-") or the code-block hint ("language-").
            foreach ((array)($meta['content_classes'] ?? []) as $prefix) {
                if (!is_string($prefix) || preg_match(self::CLASS_PREFIX_RE, $prefix) !== 1 || in_array($prefix, ['hbp-', 'language-'], true)) {
                    self::warn($name, 'pw_content_class', ['prefix' => is_string($prefix) ? $prefix : ''], 'content_classes: a prefix is letters and digits ending with "-", not "hbp-" -- ignored.');
                    continue;
                }
                $classPrefix[$prefix] = true;
            }

            // Page snippets (read or generated now, so nothing is touched at request time)
            self::collectSnippets($name, $dir, $meta, $snippets, $previousParts, $parts);
        }

        // Sort each event's hooks by ascending priority
        foreach ($hooks as $eventName => &$eventHooks) {
            usort($eventHooks, fn($a, $b) => $a['priority'] <=> $b['priority']);
        }
        unset($eventHooks);

        // plugins.cache.php (master registry: for the admin UI)
        $export = var_export($plugins, true);
        self::writeCache(self::PLUGINS_CACHE, 'HBP Plugin Registry', $export);

        // hooks.cache.php (sorted static hook registry: for runtime)
        $export = var_export($hooks, true);
        self::writeCache(self::HOOKS_CACHE, 'HBP Hook Registry', $export);

        // plugin_routes.cache.php (static plugin routes + template route definitions)
        $export = var_export($pluginRoutes, true);
        self::writeCache(self::ROUTES_CACHE, 'HBP Plugin Routes', $export);

        // plugin_admin.cache.php (admin pages + their menu entries: for the admin panel)
        $export = var_export(['pages' => $adminPages, 'menu' => $adminMenu], true);
        self::writeCache(self::ADMIN_CACHE, 'HBP Plugin Admin Pages', $export);

        // plugin_content.cache.php (class prefixes for the sanitizer)
        $export = var_export(array_keys($classPrefix), true);
        self::writeCache(self::CONTENT_CACHE, 'HBP Plugin Content Classes', $export);
        if (class_exists('HtmlSanitizer', false)) {
            HtmlSanitizer::forgetPluginClasses();
        }

        self::writeParts($parts);
        self::compileSnippets($snippets);
        self::compileLanguagePacks(array_values(array_diff($active, $unmet)));
        self::writeState();
    }

    /**
     * Rebuild the page snippets only, for a plugin that has just saved a setting its generated
     * snippet depends on. Cheaper than rebuildCache(), which also recompiles the language packs and
     * so clears every compiled view. Produces exactly what rebuildCache() would.
     *
     * When the snippets changed, every cached page and the CSP are refreshed (as for a change of
     * the menus or the SEO settings).
     *
     * @return bool whether the snippets changed
     */
    public static function recompileSnippets(): bool
    {
        require_once CORE_PATH . '/Integrity.php';
        $active  = self::loadActive();
        $stopped = Integrity::disabledPlugins();
        $snippets = array_fill_keys(self::SNIPPET_SLOTS, []);
        $previousParts = self::loadParts();
        $parts   = [];
        self::$warnings = [];

        foreach (glob(self::PLUGINS_DIR . '/*/manifest.json') ?: [] as $manifestFile) {
            $dir  = dirname($manifestFile);
            $name = basename($dir);
            if ($name[0] === '_' || !in_array($name, $active, true) || in_array($name, $stopped, true)) {
                continue;
            }
            $meta = json_decode((string)file_get_contents($manifestFile), true);
            if (!is_array($meta) || self::requirementProblems($meta) !== []) {
                continue;   // the last full rebuild reported it
            }
            self::collectSnippets($name, $dir, $meta, $snippets, $previousParts, $parts);
        }

        self::writeParts($parts);
        $changed = self::compileSnippets($snippets);
        self::mergeSnippetWarnings();
        return $changed;
    }

    // ----------------------------------------------------------------
    // Requirements ("requires") and declaration checks (1.10.0)
    // ----------------------------------------------------------------

    /**
     * What a manifest's "requires" asks for that this site does not have.
     * Values that are not a version are reported by checkDeclarations() and not compared here.
     *
     * @return list<array{what: string, need: string, have: string}>
     */
    public static function requirementProblems(array $meta): array
    {
        $req = $meta['requires'] ?? null;
        if (!is_array($req)) {
            return [];
        }
        $have = self::platform();
        $out  = [];
        foreach (self::REQUIRES_KEYS as $what) {
            $need = $req[$what] ?? null;
            if (is_string($need) && preg_match(self::REQUIRES_RE, $need) === 1 && version_compare($have[$what], $need, '<')) {
                $out[] = ['what' => $what, 'need' => $need, 'have' => $have[$what]];
            }
        }
        return $out;
    }

    /** The message that explains why a plugin cannot run here, in the viewer's language. */
    public static function requirementMessage(string $plugin, array $problems): string
    {
        return HbpLocale::t('err_plugin_requires', ':plugin needs :need (this site has :have).',
            ['plugin' => $plugin, 'need' => self::problemLabel($problems), 'have' => self::platformLabel()]);
    }

    /** "HayabusaPress 1.10.0+, PHP 8.1+" for a manifest's "requires", or '' when it asks for nothing. */
    public static function requirementLabel(array $meta): string
    {
        $req = is_array($meta['requires'] ?? null) ? $meta['requires'] : [];
        $out = [];
        foreach (self::REQUIRES_KEYS as $what) {
            if (is_string($req[$what] ?? null) && preg_match(self::REQUIRES_RE, $req[$what]) === 1) {
                $out[] = self::productName($what) . ' ' . $req[$what] . '+';
            }
        }
        return implode(', ', $out);
    }

    /** @return array<string,string> what => the version this site runs */
    private static function platform(): array
    {
        require_once CORE_PATH . '/Version.php';
        return ['hbp' => HbpVersion::VERSION, 'php' => PHP_VERSION];
    }

    private static function productName(string $what): string
    {
        return $what === 'hbp' ? 'HayabusaPress' : 'PHP';
    }

    private static function problemLabel(array $problems): string
    {
        return implode(', ', array_map(static fn(array $p): string => self::productName($p['what']) . ' ' . $p['need'], $problems));
    }

    private static function platformLabel(): string
    {
        $have = self::platform();
        return 'HayabusaPress ' . $have['hbp'] . ', PHP ' . $have['php'];
    }

    /**
     * Report what this version does not understand in a manifest: unknown keys (often a feature
     * of a newer HayabusaPress), values of the wrong type, unknown snippet slots and unreadable
     * "requires". Only warns: what is registered and what is skipped do not change.
     */
    private static function checkDeclarations(string $name, array $meta): void
    {
        foreach (array_keys($meta) as $key) {
            if (!in_array($key, self::MANIFEST_KEYS, true)) {
                self::warn($name, 'pw_unknown_key', ['key' => (string)$key], "manifest key '{$key}' is not one this version of HayabusaPress reads -- ignored.");
            }
        }

        // key => what it must be (objects and lists are both PHP arrays once decoded)
        $types = ['id' => 'string', 'name' => 'string', 'version' => 'string', 'author' => 'string',
                  'description' => 'string', 'license' => 'string', 'status' => 'string',
                  'page_template' => 'string', 'template_route' => 'object', 'hooks' => 'object',
                  'routes' => 'object', 'snippets' => 'object', 'admin_pages' => 'list',
                  'content_classes' => 'list', 'files' => 'object', 'requires' => 'object'];
        foreach ($types as $key => $type) {
            if (array_key_exists($key, $meta) && !self::isType($meta[$key], $type)) {
                self::warn($name, 'pw_bad_type', ['key' => $key, 'type' => $type], "manifest key '{$key}' must be a {$type} -- ignored.");
            }
        }
        foreach (['hooks', 'routes'] as $key) {
            foreach (is_array($meta[$key] ?? null) ? $meta[$key] : [] as $entry => $def) {
                if (!is_array($def)) {
                    self::warn($name, 'pw_bad_type', ['key' => $key . '.' . $entry, 'type' => 'object'], "manifest key '{$key}.{$entry}' must be an object -- ignored.");
                }
            }
        }

        foreach (is_array($meta['snippets'] ?? null) ? $meta['snippets'] : [] as $slot => $def) {
            if (!in_array($slot, self::SNIPPET_SLOTS, true)) {
                self::warn($name, 'pw_unknown_slot', ['slot' => (string)$slot, 'slots' => implode(', ', self::SNIPPET_SLOTS)], "snippet slot '{$slot}' is not one this version knows -- ignored.");
            } elseif (!is_string($def) && !is_array($def)) {
                self::warn($name, 'pw_bad_type', ['key' => 'snippets.' . $slot, 'type' => 'file or method'], "snippet '{$slot}' must be a file name or a method -- ignored.");
            }
        }

        if (is_array($meta['requires'] ?? null)) {
            foreach ($meta['requires'] as $what => $need) {
                if (!in_array($what, self::REQUIRES_KEYS, true)) {
                    self::warn($name, 'pw_requires_key', ['key' => (string)$what], "requires.{$what} is not something this version can check -- ignored.");
                } elseif (!is_string($need) || preg_match(self::REQUIRES_RE, $need) !== 1) {
                    self::warn($name, 'pw_requires_invalid', ['key' => $what, 'value' => is_scalar($need) ? (string)$need : ''], "requires.{$what} is not a version such as 1.10.0 -- not checked.");
                }
            }
        }
    }

    private static function isType(mixed $value, string $type): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'object' => is_array($value) && ($value === [] || array_keys($value) !== range(0, count($value) - 1)),
            'list'   => is_array($value) && ($value === [] || array_keys($value) === range(0, count($value) - 1)),
            default  => true,
        };
    }

    // ----------------------------------------------------------------
    // Page snippets: files and generated (1.10.0)
    // ----------------------------------------------------------------

    /**
     * Add one plugin's snippets to $bySlot, in the order of its declaration.
     *
     * @param array<string,string[]>               $bySlot   snippets per slot (in/out)
     * @param array<string,array<string,string>>   $previous last good generated output
     * @param array<string,array<string,string>>   $parts    generated output of this run (out)
     */
    private static function collectSnippets(string $name, string $dir, array $meta, array &$bySlot, array $previous, array &$parts): void
    {
        $decl = $meta['snippets'] ?? [];
        if (!is_array($decl)) {
            return;
        }
        foreach ($decl as $slot => $def) {
            if (!isset($bySlot[$slot])) {
                continue;   // reported by checkDeclarations()
            }
            if (is_string($def)) {
                $html = self::readSnippet($dir, $def);
                if ($html !== null) {
                    $bySlot[$slot][] = $html;
                }
            } elseif (is_array($def)) {
                $html = self::generateSnippet($name, $dir, (string)$slot, $def, $previous[$name][$slot] ?? null);
                if ($html !== null) {
                    $parts[$name][$slot] = $html;
                    if ($html !== '') {
                        $bySlot[$slot][] = $html;
                    }
                }
            }
        }
    }

    /**
     * Run a snippet method: public static function x(string $slot): string.
     *
     * A declaration that cannot work (a file outside the plugin, a missing class or method) gives no
     * snippet. A method that throws, returns something other than a string, or returns too much
     * gives its previous output, so a passing failure does not strip the snippet from every page.
     *
     * @return string|null the snippet ('' = none), or null when there is nothing to use
     */
    private static function generateSnippet(string $name, string $dir, string $slot, array $def, ?string $previous): ?string
    {
        $file   = self::resolveCodeFile($dir, $def['file'] ?? '');
        $class  = $def['class']  ?? '';
        $method = $def['method'] ?? '';
        if ($file === null) {
            return null;
        }
        if (!is_string($class) || !is_string($method) || $class === '' || $method === '') {
            self::warn($name, 'pw_snippet_method', ['slot' => $slot], "snippet '{$slot}' names no class and method -- skipped.");
            return null;
        }

        $failed = static function (string $why) use ($name, $slot, $previous): ?string {
            $why = class_exists('PluginErrors') ? PluginErrors::clean($why) : $why;
            if ($previous !== null) {
                self::warn($name, 'pw_snippet_failed_kept', ['slot' => $slot, 'message' => $why], "snippet '{$slot}' could not be generated ({$why}) -- the previous one is used.");
            } else {
                self::warn($name, 'pw_snippet_failed', ['slot' => $slot, 'message' => $why], "snippet '{$slot}' could not be generated ({$why}) -- none is used.");
            }
            return $previous;
        };

        ob_start();
        try {
            require_once $file;
            if (!class_exists($class, false) || !method_exists($class, $method)) {
                self::warn($name, 'pw_snippet_method', ['slot' => $slot], "snippet '{$slot}': {$class}::{$method} does not exist -- skipped.");
                return null;
            }
            $out = $class::$method($slot);
        } catch (Throwable $e) {
            return $failed($e->getMessage());
        } finally {
            ob_end_clean();   // anything the method printed is not the snippet
        }

        if (!is_string($out)) {
            return $failed('returned ' . get_debug_type($out) . ', not a string');
        }
        $out = trim(str_replace(["\r\n", "\r"], "\n", $out));
        if (strlen($out) > self::SNIPPET_MAX_BYTES) {
            return $failed('larger than ' . self::SNIPPET_MAX_BYTES . ' bytes');
        }
        return $out;
    }

    /** @return array<string,array<string,string>> */
    private static function loadParts(): array
    {
        $data = is_file(self::PARTS_CACHE) ? @include self::PARTS_CACHE : [];
        return is_array($data) ? $data : [];
    }

    private static function writeParts(array $parts): void
    {
        if ($parts === [] && !is_file(self::PARTS_CACHE)) {
            return;
        }
        self::writeCache(self::PARTS_CACHE, 'HBP Generated Snippets (last good output)', var_export($parts, true));
    }

    /**
     * After recompileSnippets(): replace the snippet warnings in state.php with this run's and keep
     * the rest of what the last full rebuild found.
     */
    private static function mergeSnippetWarnings(): void
    {
        $state = self::state();
        foreach ($state as $plugin => $st) {
            $state[$plugin]['warnings'] = array_values(array_filter($st['warnings'] ?? [],
                static fn(array $w): bool => !str_starts_with((string)$w[0], 'pw_snippet')));
        }
        foreach (self::$warnings as $plugin => $list) {
            foreach ($list as $w) {
                if (!in_array($w, $state[$plugin]['warnings'] ?? [], true)) {
                    $state[$plugin]['warnings'][] = $w;
                }
            }
        }
        $state = array_filter($state, static fn(array $st): bool => ($st['warnings'] ?? []) !== []);
        self::writeCache(self::STATE_FILE, 'HBP Plugin State', var_export($state, true));
    }

    /**
     * Validate one plugin's "admin_pages" declaration.
     *
     * Each page names a permission that already exists in the static matrix (a plugin cannot add
     * one), a code file inside its own directory, and optionally a language key for the side menu.
     * Anything else is skipped with a warning, as for hooks and routes.
     *
     * @return array{0: list<array<string,string>>, 1: list<array<string,string>>} pages, menu entries
     */
    private static function compileAdminPages(string $name, string $dir, mixed $decl): array
    {
        if (!is_array($decl) || $decl === []) {
            return [[], []];
        }
        $permissions = array_keys((require CORE_PATH . '/permissions.php')['administrator'] ?? []);
        $pages = [];
        $menu  = [];
        foreach ($decl as $def) {
            $path = is_array($def) ? ($def['path'] ?? null) : null;
            if (!is_string($path) || !preg_match(self::ADMIN_PATH_RE, $path)) {
                self::warn($name, 'pw_admin_path', ['path' => is_string($path) ? $path : ''], 'admin page path must be "/" or "/{segment}" (a-z, 0-9, -) -- skipped.');
                continue;
            }
            if (isset($pages[$path])) {
                self::warn($name, 'pw_admin_duplicate', ['path' => $path], "admin page '{$path}' is declared twice -- the second was skipped.");
                continue;
            }
            $permission = $def['permission'] ?? null;
            if (!is_string($permission) || !in_array($permission, $permissions, true)) {
                self::warn($name, 'pw_admin_permission', ['path' => $path, 'permission' => is_string($permission) ? $permission : ''], "admin page '{$path}' needs a permission from the core's permission table -- skipped.");
                continue;
            }
            $absFile = self::resolveCodeFile($dir, $def['file'] ?? '');
            if ($absFile === null) {
                continue;
            }
            $pages[$path] = [
                'path'       => $path,
                'permission' => $permission,
                'file'       => $absFile,
                'class'      => (string)($def['class']  ?? ''),
                'method'     => (string)($def['method'] ?? ''),
            ];
            $label = $def['menu'] ?? null;
            if ($label === null) {
                continue;   // a page without a menu entry (reached by links from the plugin's other pages)
            }
            if (!is_string($label) || !str_starts_with($label, $name . '.')) {
                self::warn($name, 'pw_admin_menu', ['path' => $path], "admin page '{$path}': the menu label must be a language key starting with '{$name}.' -- no menu entry.");
                continue;
            }
            $menu[] = ['plugin' => $name, 'path' => $path, 'label' => $label, 'permission' => $permission];
        }
        // Longest path first, so '/{segment}' is matched before '/'
        uksort($pages, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
        return [array_values($pages), $menu];
    }

    /**
     * The admin page for a request under /{ADMIN_PATH}/ext/{plugin}, or null.
     *
     * @return array{page: array<string,string>, sub: string}|null the page and the rest of the path
     *         after the page's own path ('/' when nothing is left)
     */
    public static function findAdminPage(string $plugin, string $rest): ?array
    {
        $pages = self::adminCache()['pages'][$plugin] ?? [];
        $rest  = '/' . ltrim($rest, '/');
        foreach ($pages as $page) {
            $p = $page['path'];
            if ($p === '/') {
                return ['page' => $page, 'sub' => $rest];
            }
            if ($rest === $p || str_starts_with($rest, $p . '/')) {
                return ['page' => $page, 'sub' => '/' . ltrim(substr($rest, strlen($p)), '/')];
            }
        }
        return null;
    }

    /**
     * Side-menu entries of enabled plugins' admin pages that the signed-in user may open.
     *
     * @return list<array{plugin:string,path:string,label:string,permission:string}>
     */
    public static function adminMenu(): array
    {
        $menu = [];
        foreach (self::adminCache()['menu'] ?? [] as $entry) {
            if (Gate::can($entry['permission'])) {
                $menu[] = $entry;
            }
        }
        return $menu;
    }

    /** plugin_admin.cache.php, memoized for the request. Auto-Healing if it is missing. */
    private static function adminCache(): array
    {
        static $cache = null;
        if ($cache === null) {
            if (!is_file(self::ADMIN_CACHE)) {
                self::rebuildCache();
            }
            $data  = is_file(self::ADMIN_CACHE) ? require self::ADMIN_CACHE : [];
            $cache = is_array($data) ? $data : [];
        }
        return $cache;
    }

    /**
     * Per-plugin state for the admin panel: dir name => ['warnings' => [[key, params], ...]].
     * Rebuilt by every rebuildCache(); empty before the first one.
     */
    public static function state(): array
    {
        if (!is_file(self::STATE_FILE)) {
            return [];
        }
        $state = require self::STATE_FILE;
        return is_array($state) ? $state : [];
    }

    /** Note a problem the rebuild skipped over: for the error log and for the plugins screen. */
    private static function warn(string $plugin, string $key, array $params, string $logMessage): void
    {
        error_log("[HBP WARNING] plugin {$plugin}: {$logMessage}");
        self::$warnings[$plugin][] = [$key, $params];
    }

    private static function writeState(): void
    {
        $state = [];
        foreach (self::$warnings as $plugin => $list) {
            $state[$plugin]['warnings'] = $list;
        }
        self::writeCache(self::STATE_FILE, 'HBP Plugin State', var_export($state, true));
    }

    /**
     * Static page snippet for a slot ('head' / 'body_end'), for themes to print.
     *
     * Called while a page is rendered, which on the public side means only when the full-page cache
     * is generated: the result is baked into the cached HTML. Auto-Healing if the cache is missing.
     */
    public static function snippet(string $slot): string
    {
        if (self::$snippets === null) {
            if (!is_file(self::SNIPPETS_CACHE)) {
                self::rebuildCache();
            }
            $data = is_file(self::SNIPPETS_CACHE) ? require self::SNIPPETS_CACHE : [];
            self::$snippets = is_array($data) ? $data : [];
        }
        return self::$snippets[$slot] ?? '';
    }

    /**
     * Read one snippet file declared in a manifest. Returns null (and logs) when the path leaves the
     * plugin directory, the file is missing, or it is too large.
     *
     * Line endings are normalized to LF: the browser hashes an inline script after the HTML parser
     * has done the same, so a CRLF file would otherwise never match its CSP hash.
     */
    /**
     * Resolve the "file" of a hook / route / template_route to an absolute path, or null.
     *
     * The manifest writes it relative to the install root ("/plugins/{id}/plugin.php"). It must
     * be a .php file inside the plugin's own directory: the entry is require'd at request time,
     * so a path to another plugin, the core or a non-PHP file such as .env (whose contents
     * require would print to the visitor) is refused.
     */
    private static function resolveCodeFile(string $pluginDir, mixed $relFile): ?string
    {
        if (!is_string($relFile) || $relFile === '') {
            return null;
        }
        $base = realpath($pluginDir);
        $path = realpath(ROOT_PATH . '/' . ltrim($relFile, '/'));
        if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR)
            || !is_file($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'php') {
            self::warn(basename($pluginDir), 'pw_file_skipped', ['file' => $relFile], "plugin file '{$relFile}' is missing, not a .php file or outside the plugin directory -- skipped.");
            return null;
        }
        return $path;
    }

    private static function readSnippet(string $pluginDir, string $relFile): ?string
    {
        $base = realpath($pluginDir);
        $path = realpath($pluginDir . '/' . ltrim($relFile, '/'));
        if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            self::warn(basename($pluginDir), 'pw_snippet_skipped', ['file' => $relFile], "plugin snippet '{$relFile}' is missing or outside the plugin directory -- skipped.");
            return null;
        }
        if (filesize($path) > self::SNIPPET_MAX_BYTES) {
            self::warn(basename($pluginDir), 'pw_snippet_too_big', ['file' => $relFile, 'max' => self::SNIPPET_MAX_BYTES], "plugin snippet '{$relFile}' exceeds " . self::SNIPPET_MAX_BYTES . ' bytes -- skipped.');
            return null;
        }
        $html = file_get_contents($path);
        if ($html === false) {
            return null;
        }
        return trim(str_replace(["\r\n", "\r"], "\n", $html));
    }

    /**
     * Write plugin_snippets.cache.php. When the output changed, every cached page carries the old
     * snippets and the CSP carries the old hashes, so both are refreshed here.
     *
     * @param array<string,string[]> $bySlot snippets per slot, in plugin directory order
     * @return bool whether the output changed
     */
    private static function compileSnippets(array $bySlot): bool
    {
        $new = [];
        foreach (self::SNIPPET_SLOTS as $slot) {
            $new[$slot] = implode("\n", $bySlot[$slot] ?? []);
        }

        $old = is_file(self::SNIPPETS_CACHE) ? require self::SNIPPETS_CACHE : null;
        if (!is_array($old)) {
            $old = array_fill_keys(self::SNIPPET_SLOTS, '');
        }

        $export = var_export($new, true);
        self::writeCache(self::SNIPPETS_CACHE, 'HBP Plugin Snippets', $export);
        self::$snippets = $new;

        if ($old === $new) {
            return false;
        }
        require_once CORE_PATH . '/CacheManager.php';
        require_once CORE_PATH . '/SecurityHeaderCompiler.php';
        CacheManager::purgeAll();
        SecurityHeaderCompiler::compile();
        return true;
    }

    /**
     * Merge the language packs of enabled plugins into one compiled catalog per locale.
     *
     * Reading plugins/{id}/lang/{code}.php at request time would be exactly the runtime directory
     * scan the plugin contract forbids, so the merge happens here and HbpLocale only ever requires
     * the resulting file. Locales are discovered from the packs themselves, so a plugin may ship a
     * language the core does not have.
     *
     * Keys are expected to be namespaced as '{plugin-id}.key'. A key that is not namespaced, or that
     * collides with another plugin, is skipped: a plugin must not be able to silently redefine
     * another plugin's wording. Collisions with core keys are resolved at load time (core wins).
     *
     * @param string[] $active enabled plugin directory names
     */
    private static function compileLanguagePacks(array $active): void
    {
        $byLocale = [];
        $owner    = [];

        foreach ($active as $dirName) {
            if (!is_string($dirName) || $dirName === '' || str_contains($dirName, '/') || str_contains($dirName, '..')) {
                continue;
            }
            foreach (glob(self::PLUGINS_DIR . '/' . $dirName . '/lang/*.php') ?: [] as $file) {
                if (!preg_match('/([a-z]{2,5})\.php$/', basename($file), $m)) {
                    continue;
                }
                $locale = $m[1];
                $data   = require $file;
                if (!is_array($data)) {
                    continue;
                }
                foreach ($data as $key => $value) {
                    if (!is_string($key) || !is_string($value)) {
                        continue;
                    }
                    if (!str_starts_with($key, $dirName . '.')) {
                        self::warn($dirName, 'pw_lang_prefix', ['key' => $key], "plugin lang key '{$key}' is not prefixed with '{$dirName}.' -- skipped.");
                        continue;
                    }
                    if (isset($owner[$key]) && $owner[$key] !== $dirName) {
                        self::warn($dirName, 'pw_lang_taken', ['key' => $key, 'owner' => $owner[$key]], "plugin lang key '{$key}' is already defined by {$owner[$key]} -- skipped.");
                        continue;
                    }
                    $owner[$key]            = $dirName;
                    $byLocale[$locale][$key] = $value;
                }
            }
        }

        $written = [];
        foreach ($byLocale as $locale => $dict) {
            ksort($dict);
            $path = sprintf(self::LANG_CACHE_FMT, $locale);
            self::writeCache($path, "HBP Plugin Language Pack [{$locale}]", var_export($dict, true));
            $written[$path] = true;
        }
        // Remove the catalogs of locales no active plugin provides any more, so a disabled or
        // deleted plugin stops contributing strings (only those: the others were just replaced).
        foreach (glob(sprintf(self::LANG_CACHE_FMT, '*')) ?: [] as $old) {
            if (!isset($written[$old])) {
                @unlink($old);
            }
        }

        // {@ key @} is resolved at view-compile time, so a view compiled before this catalog
        // existed would keep rendering '[plugin-id.key]' forever. Drop the compiled views and
        // let Auto-Healing rebuild them against the catalog we just wrote.
        $viewCompiler = CORE_PATH . '/ViewCompiler.php';
        if (is_file($viewCompiler)) {
            require_once $viewCompiler;
            ViewCompiler::clearAll();
        }
    }

    /**
     * Get the plugin static route map (for RouterCompiler).
     * Auto-Healing if plugin_routes.cache.php is missing.
     */
    public static function getPluginRoutes(): array
    {
        if (!file_exists(self::ROUTES_CACHE)) {
            self::rebuildCache();
        }
        return require self::ROUTES_CACHE;
    }

    /**
     * O(1) retrieval of the sorted hook list for the given event.
     * Auto-rebuild via Auto-Healing if hooks.cache.php is missing.
     */
    public static function getHooks(string $eventName): array
    {
        if (!file_exists(self::HOOKS_CACHE)) {
            self::rebuildCache();
        }
        $hooks = require self::HOOKS_CACHE;
        return $hooks[$eventName] ?? [];
    }

    /**
     * Get the plugin master list (for the admin UI).
     * Auto-Healing if plugins.cache.php is missing.
     */
    public static function getList(): array
    {
        if (!file_exists(self::PLUGINS_CACHE)) {
            self::rebuildCache();
        }
        return require self::PLUGINS_CACHE;
    }

    /** Alias of getList() (backward compatibility) */
    public static function scan(): array
    {
        return self::getList();
    }

    /**
     * Whether a plugin is currently activated.
     *
     * Reads storage/plugins/active.php, which is the single truth for activation
     * (manifest.json's "status" is only an initial value). Use this before showing
     * UI or serving routes that depend on something a plugin installs, such as a
     * table created by its database/install.{driver}.sql.
     */
    /**
     * Whether a plugin declares a content_render filter. Turning such a plugin on or off, or
     * changing its version, changes nothing in stored posts until they are re-rendered.
     */
    public static function declaresContentRender(string $dirName): bool
    {
        $m = json_decode((string)@file_get_contents(self::PLUGINS_DIR . '/' . basename($dirName) . '/manifest.json'), true);
        return is_array($m) && isset($m['hooks']['content_render']);
    }

    /** @return string[] the plugins activated in active.php (whether or not a check stopped them) */
    public static function activeIds(): array
    {
        return self::loadActive();
    }

    public static function isActive(string $dirName): bool
    {
        return in_array($dirName, self::loadActive(), true);
    }

    /** Alias of compile() (backward compatibility) */
    public static function compile(): void
    {
        self::rebuildCache();
    }

    // ----------------------------------------------------------------
    // Enable / disable
    // ----------------------------------------------------------------

    /**
     * @throws RuntimeException when the plugin's install SQL fails; the plugin is then not activated
     */
    public static function activate(string $dirName): void
    {
        // A plugin that needs a newer HayabusaPress or PHP is refused before its install SQL runs
        $meta = json_decode((string)@file_get_contents(self::PLUGINS_DIR . '/' . basename($dirName) . '/manifest.json'), true);
        if (is_array($meta) && ($problems = self::requirementProblems($meta)) !== []) {
            throw new RuntimeException(self::requirementMessage((string)($meta['name'] ?? $dirName), $problems));
        }
        self::runLifecycleSql($dirName, 'install');
        // Activating is approving the files as they are now
        require_once CORE_PATH . '/Integrity.php';
        Integrity::recordPlugin($dirName);
        $active = self::loadActive();
        if (!in_array($dirName, $active, true)) {
            $active[] = $dirName;
            self::saveActive($active);
        }
        self::rebuildCache();
    }

    /**
     * Run the plugin's install SQL again (PluginInstaller, after putting a new version of an
     * active plugin in place). Install SQL is required to be idempotent.
     *
     * @throws RuntimeException as activate()
     */
    public static function installSql(string $dirName): void
    {
        self::runLifecycleSql($dirName, 'install');
    }

    /**
     * Run the install SQL of every active plugin again (system:init, Maintenance -> plugins / all).
     *
     * Install SQL is required to be idempotent, so this only adds what a newer version of a plugin
     * declares (a bundled plugin replaced by an upgrade of HayabusaPress, whose install SQL would
     * otherwise run only when it is activated again). Plugins a file check stopped are skipped.
     * A failure does not stop the others: it is recorded for the plugins screen and returned.
     *
     * @return array<string,string> plugin => error message, for the plugins that failed
     */
    public static function reinstallActiveSchemas(): array
    {
        require_once CORE_PATH . '/Integrity.php';
        require_once CORE_PATH . '/PluginErrors.php';
        $stopped = Integrity::disabledPlugins();
        $failed  = [];
        foreach (self::loadActive() as $id) {
            if (in_array($id, $stopped, true) || !is_dir(self::PLUGINS_DIR . '/' . $id)) {
                continue;
            }
            try {
                self::runLifecycleSql($id, 'install');
            } catch (Throwable $e) {
                $failed[$id] = $e->getMessage();
                PluginErrors::record($id, 'install_sql', $e->getMessage());
            }
        }
        return $failed;
    }

    public static function deactivate(string $dirName): void
    {
        $active = array_values(array_filter(self::loadActive(), fn($n) => $n !== $dirName));
        self::saveActive($active);
        self::rebuildCache();
    }

    /**
     * Deactivate, run the uninstall SQL and remove the files. A failing uninstall SQL does not stop
     * the deletion (the files are going anyway); its message is returned so the screen can say
     * that tables the plugin created may remain.
     *
     * @return string|null the uninstall SQL's error, or null
     */
    public static function delete(string $dirName): ?string
    {
        if ($dirName === '' || str_contains($dirName, '..') || str_contains($dirName, '/')) {
            return null;
        }
        self::deactivate($dirName);
        $sqlError = null;
        try {
            self::runLifecycleSql($dirName, 'uninstall');
        } catch (RuntimeException $e) {
            $sqlError = $e->getMessage();
        }
        $pluginDir = ROOT_PATH . '/plugins/' . $dirName;
        if (is_link($pluginDir)) {
            unlink($pluginDir);
        } elseif (is_dir($pluginDir)) {
            self::removeDir($pluginDir);
        }
        // The kept previous version and the install record go too: nothing of the plugin stays
        if (class_exists('PluginInstaller') || is_file(CORE_PATH . '/PluginInstaller.php')) {
            require_once CORE_PATH . '/PluginInstaller.php';
            PluginInstaller::forget($dirName);
        }
        require_once CORE_PATH . '/Integrity.php';
        Integrity::forgetPlugin($dirName);
        self::rebuildCache();
        return $sqlError;
    }

    /**
     * Run plugins/{id}/database/{install|uninstall}.{driver}.sql, if the plugin has one.
     * The same runner as migrations: on PostgreSQL a failure rolls the whole file back; on MySQL
     * the statements before the failing one stay applied. "Already exists" errors are skipped, so
     * re-activating a plugin works even where MySQL has no IF NOT EXISTS.
     *
     * @throws RuntimeException naming the file, the statement and whether the database was left unchanged
     */
    private static function runLifecycleSql(string $dirName, string $type): void
    {
        $driver  = class_exists('Env') ? Env::get('DB_DRIVER', 'mysql') : ($_ENV['DB_DRIVER'] ?? 'mysql');
        $file    = "{$type}.{$driver}.sql";
        $sqlFile = ROOT_PATH . '/plugins/' . $dirName . '/database/' . $file;
        if (!file_exists($sqlFile)) {
            return;
        }
        require_once CORE_PATH . '/Migrator.php';
        try {
            Migrator::runScript((string)file_get_contents($sqlFile), "plugin {$dirName} {$file}");
        } catch (MigrationFailed $e) {
            if (class_exists('Audit')) {
                Audit::log('plugin', 'sql_failed', ['plugin' => $dirName, 'file' => $file, 'statement' => $e->statementNo]);
            }
            $detail = $e->getPrevious() !== null ? $e->getPrevious()->getMessage() : $e->getMessage();
            throw new RuntimeException(HbpLocale::t('err_plugin_sql_failed', ':file failed at statement :no of :count: :message',
                    ['file' => $file, 'no' => $e->statementNo, 'count' => $e->statementCount,
                     'message' => class_exists('PluginErrors') ? PluginErrors::clean($detail) : $detail])
                . ' ' . ($e->rolledBack
                    ? HbpLocale::t('err_plugin_sql_rolled_back', 'Nothing was changed in the database.')
                    : HbpLocale::t('err_plugin_sql_partial', 'The statements before it stay applied (MySQL commits each one).')),
                0, $e);
        }
    }

    /** Remove a directory tree. A symbolic link inside is removed as a link, never followed. */
    private static function removeDir(string $dir): void
    {
        foreach (array_diff((array) scandir($dir), ['.', '..']) as $entry) {
            $path = $dir . '/' . $entry;
            is_dir($path) && !is_link($path) ? self::removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }

    // ----------------------------------------------------------------
    // Internal helpers
    // ----------------------------------------------------------------

    /**
     * Write a cache file that is read back with require.
     *
     * Written to a temporary file and renamed into place, so a request that requires it at the
     * same moment sees the old file or the new one, never a half-written one (which would be a
     * parse error, and a 500 on every page that loads it). If the write fails (disk full,
     * permissions) the old file is left as it was and the error is raised: a registry where some
     * caches are new and some are old must not pass for a successful rebuild.
     */
    private static function writeCache(string $path, string $label, string $export): void
    {
        $tmp = $path . '.' . getmypid() . '.tmp';
        $php = "<?php\n// {$label} - " . date('Y-m-d H:i:s') . "\nreturn {$export};\n";
        if (file_put_contents($tmp, $php, LOCK_EX) === false || !rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException("Could not write {$path}");
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);   // see SidebarCompiler::forgetCompiled()
        }
    }

    private static function loadActive(): array
    {
        if (!file_exists(self::ACTIVE_FILE)) return [];
        return require self::ACTIVE_FILE;
    }

    private static function saveActive(array $active): void
    {
        // rebuildCache() requires this file right after; writeCache() invalidates it in opcache,
        // without which it may get the cached old list
        self::writeCache(self::ACTIVE_FILE, 'HBP Active Plugins', var_export($active, true));
    }
}
