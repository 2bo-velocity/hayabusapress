<?php
/**
 * HayabusaPress - NG-keyword admin page of hbp-badwords.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

require_once __DIR__ . '/plugin.php';

/**
 * Admin page declared in manifest.json "admin_pages" (/{ADMIN_PATH}/ext/hbp-badwords).
 * The core has already checked the permission (plugin:manage) and the CSRF token of a POST.
 */
class HbpBadwordsAdmin
{
    public static function handle(array &$context): void
    {
        $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        match (true) {
            $post && $context['sub'] === '/store'   => self::store($context['base']),
            $post && $context['sub'] === '/delete'  => self::delete($context['base']),
            $post && $context['sub'] === '/rebuild' => self::rebuild($context['base']),
            $context['sub'] === '/'                 => self::index($context),
            default                                 => self::notFound($context),
        };
    }

    private static function index(array $context): void
    {
        $words = DB::fetchAll('SELECT id, word, created_at FROM badwords ORDER BY id DESC');
        View::render('admin_plugin/hbp-badwords/index', $context['common'] + [
            'words' => $words,
            'base'  => $context['base'],
        ]);
    }

    private static function store(string $base): void
    {
        $word = mb_strtolower(trim(is_string($_POST['word'] ?? null) ? $_POST['word'] : ''));
        if ($word === '') {
            self::redirect($base);
        }
        try {
            DB::execute('INSERT INTO badwords (word, created_at) VALUES (?, NOW())', [mb_substr($word, 0, 255)]);
            HbpBadwordsPlugin::rebuildCache();
            self::redirect($base . '?success=created');
        } catch (PDOException) {
            self::redirect($base . '?error=duplicate');
        }
    }

    private static function delete(string $base): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            DB::execute('DELETE FROM badwords WHERE id = ?', [$id]);
            HbpBadwordsPlugin::rebuildCache();
        }
        self::redirect($base . '?success=deleted');
    }

    private static function rebuild(string $base): void
    {
        HbpBadwordsPlugin::rebuildCache();
        self::redirect($base . '?success=rebuilt');
    }

    private static function notFound(array $context): void
    {
        http_response_code(404);
        View::render('admin/404', $context['common']);
    }

    private static function redirect(string $to): void   // ends with exit (no "never": PHP 8.0)
    {
        header('Location: ' . $to);
        exit;
    }
}
