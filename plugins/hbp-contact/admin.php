<?php
/**
 * HayabusaPress - Contact inbox admin page of hbp-contact (list, detail, handling notes).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

require_once __DIR__ . '/inbox.php';

/**
 * Admin page declared in manifest.json "admin_pages" (/{ADMIN_PATH}/ext/hbp-contact).
 *
 * The core has already checked the permission (comment:moderate: administrators and editors,
 * who handle what readers send) and the CSRF token of a POST. Everything shown here was typed
 * by a visitor: it is printed with {{ }} only.
 */
class HbpContactAdmin
{
    private const PAGE_SIZE = 50;
    /** List filters: the default shows what still needs handling. Spam is shown only on its own. */
    private const FILTERS = [
        'open'        => ['new', 'in_progress'],
        'new'         => ['new'],
        'in_progress' => ['in_progress'],
        'done'        => ['done'],
        'spam'        => ['spam'],
        'all'         => ['new', 'in_progress', 'done'],
    ];

    public static function handle(array &$context): void
    {
        $sub  = $context['sub'];
        $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

        if (!HbpContactInbox::ready()) {
            View::render('admin_plugin/hbp-contact/not_ready', $context['common']);
            return;
        }

        if ($sub === '/') {
            self::index($context);
        } elseif ($post && $sub === '/bulk') {
            self::bulk($context['base']);
        } elseif (preg_match('#^/(\d+)$#', $sub, $m)) {
            self::show($context, (int)$m[1]);
        } elseif ($post && preg_match('#^/(\d+)/note$#', $sub, $m)) {
            self::addNote($context['base'], (int)$m[1]);
        } elseif ($post && preg_match('#^/(\d+)/delete$#', $sub, $m)) {
            self::delete($context['base'], (int)$m[1]);
        } else {
            self::notFound($context);
        }
    }

    private static function index(array $context): void
    {
        HbpContactInbox::purgeExpired();

        $filter = is_string($_GET['status'] ?? null) && isset(self::FILTERS[$_GET['status']]) ? $_GET['status'] : 'open';
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $states = self::FILTERS[$filter];
        $marks  = implode(', ', array_fill(0, count($states), '?'));

        // One page and one row more, to know whether there is a next page without counting them all
        $rows = DB::fetchAll(
            "SELECT id, lang, name, email, message, status, mail_status, created_at
               FROM contact_inquiries
              WHERE status IN ({$marks})
              ORDER BY id DESC
              LIMIT " . (self::PAGE_SIZE + 1) . ' OFFSET ' . (($page - 1) * self::PAGE_SIZE),
            $states
        );
        $hasNext = count($rows) > self::PAGE_SIZE;
        $rows    = array_slice($rows, 0, self::PAGE_SIZE);
        foreach ($rows as &$row) {
            $row['excerpt'] = mb_strimwidth(preg_replace('/\s+/u', ' ', (string)$row['message']) ?? '', 0, 90, '…', 'UTF-8');
        }
        unset($row);

        $counts = array_fill_keys(HbpContactInbox::STATUSES, 0);
        foreach (DB::fetchAll('SELECT status, COUNT(*) AS n FROM contact_inquiries GROUP BY status') as $c) {
            if (isset($counts[$c['status']])) {
                $counts[$c['status']] = (int)$c['n'];
            }
        }
        $tabs = [];
        foreach (self::FILTERS as $key => $members) {
            $tabs[$key] = array_sum(array_map(static fn(string $s): int => $counts[$s], $members));
        }

        View::render('admin_plugin/hbp-contact/list', $context['common'] + [
            'base'    => $context['base'],
            'rows'    => $rows,
            'filter'  => $filter,
            'tabs'    => $tabs,
            'page'    => $page,
            'hasNext' => $hasNext,
            'flash'   => is_string($_GET['done'] ?? null) ? $_GET['done'] : '',
        ]);
    }

    private static function show(array $context, int $id): void
    {
        $inquiry = DB::fetchOne('SELECT * FROM contact_inquiries WHERE id = ?', [$id]);
        if ($inquiry === false) {
            self::notFound($context);
            return;
        }
        $notes = DB::fetchAll(
            'SELECT id, user_id, author_name, body, status_from, status_to, created_at
               FROM contact_notes WHERE inquiry_id = ? ORDER BY id',
            [$id]
        );
        View::render('admin_plugin/hbp-contact/show', $context['common'] + [
            'base'     => $context['base'],
            'inquiry'  => $inquiry,
            'notes'    => $notes,
            'statuses' => HbpContactInbox::STATUSES,
            'flash'    => is_string($_GET['done'] ?? null) ? $_GET['done'] : '',
            'noteMax'  => HbpContactInbox::NOTE_MAX,
        ]);
    }

    /** A note, a status change, or both (a status change is recorded as a note of its own). */
    private static function addNote(string $base, int $id): void
    {
        $inquiry = DB::fetchOne('SELECT id, status FROM contact_inquiries WHERE id = ?', [$id]);
        if ($inquiry === false) {
            self::redirect($base);
        }
        $body   = trim(is_string($_POST['body'] ?? null) ? str_replace(["\r\n", "\r"], "\n", $_POST['body']) : '');
        $body   = mb_substr($body, 0, HbpContactInbox::NOTE_MAX);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        $change = in_array($status, HbpContactInbox::STATUSES, true) && $status !== $inquiry['status'];
        if ($body === '' && !$change) {
            self::redirect($base . '/' . $id);
        }

        $pdo = DB::getInstance();
        $pdo->beginTransaction();
        try {
            self::insertNote($id, $body, $change ? (string)$inquiry['status'] : null, $change ? $status : null);
            if ($change) {
                DB::execute('UPDATE contact_inquiries SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $id]);
            } else {
                DB::execute('UPDATE contact_inquiries SET updated_at = NOW() WHERE id = ?', [$id]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::redirect($base . '/' . $id . '?done=note');
    }

    private static function delete(string $base, int $id): void
    {
        DB::execute('DELETE FROM contact_inquiries WHERE id = ?', [$id]);   // notes go with it (CASCADE)
        self::redirect($base . '?done=deleted');
    }

    /** Checked rows of the list: mark as spam, or delete. */
    private static function bulk(string $base): void
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', is_array($_POST['ids'] ?? null) ? $_POST['ids'] : []),
            static fn(int $id): bool => $id > 0
        )));
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $back   = is_string($_POST['back'] ?? null) && isset(self::FILTERS[$_POST['back']]) ? $_POST['back'] : 'open';
        if ($ids === [] || !in_array($action, ['spam', 'delete'], true)) {
            self::redirect($base . '?status=' . $back);
        }
        $marks = implode(', ', array_fill(0, count($ids), '?'));
        if ($action === 'delete') {
            DB::execute("DELETE FROM contact_inquiries WHERE id IN ({$marks})", $ids);
            self::redirect($base . '?status=' . $back . '&done=deleted');
        }
        // A status change is history like any other: one note per message that changes
        $rows = DB::fetchAll("SELECT id, status FROM contact_inquiries WHERE id IN ({$marks}) AND status <> 'spam'", $ids);
        $pdo  = DB::getInstance();
        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                self::insertNote((int)$row['id'], '', (string)$row['status'], 'spam');
                DB::execute("UPDATE contact_inquiries SET status = 'spam', updated_at = NOW() WHERE id = ?", [(int)$row['id']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::redirect($base . '?status=' . $back . '&done=spam');
    }

    private static function insertNote(int $inquiryId, string $body, ?string $from, ?string $to): void
    {
        $user = Auth::user();
        $name = (string)($user['name'] ?? '');
        if ($name === '') {
            $name = Auth::isSuperUser() ? Env::get('SUPER_USER_NAME', 'Super User') : (string)($user['email'] ?? '');
        }
        DB::execute(
            'INSERT INTO contact_notes (inquiry_id, user_id, author_name, body, status_from, status_to, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$inquiryId, Auth::id(), mb_substr($name, 0, 255), $body, $from, $to]
        );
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
