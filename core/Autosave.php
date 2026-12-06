<?php
/**
 * HayabusaPress - Editor autosave: the form as it was being written, kept apart from the post
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
 *
 * One row per post and person in post_autosaves (Super User = 0). An autosave never touches the
 * post: nothing is rendered, purged, published or announced to plugins (post_saved / content_render
 * are not run), so a published post does not show half-written text. The row goes when that person
 * saves the post, discards the autosave, or the post is deleted (CASCADE).
 *
 * The same row also keeps the form of a save that was refused because the post had changed since
 * the editor was opened (AdminPostController::save(), posts.edit_revision): what was typed is never
 * thrown away. That part does not depend on AUTOSAVE_ENABLED.
 *
 * Admin only. Never read on the public side.
 */
declare(strict_types=1);

class Autosave
{
    /** Text fields of the editor form that an autosave keeps (the form's own names). */
    public const TEXT_FIELDS = [
        'title', 'content_markdown', 'slug', 'type', 'lang', 'category_id', 'series_id', 'series_part',
        'meta_description', 'meta_keywords', 'share_text', 'featured_image', 'featured_image_alt',
        'page_template', 'layout', 'trans_group', 'status', 'scheduled_at',
    ];

    /** Checkboxes: kept as 1 / 0, because an unticked box is simply missing from the form. */
    public const CHECKBOX_FIELDS = [
        'allow_comment', 'show_related_posts', 'show_share', 'show_author', 'show_toc', 'is_sponsored',
    ];

    /** Fields a restore does not put back: whether and when to publish is decided by the save button. */
    public const NOT_RESTORED = ['status', 'scheduled_at'];

    /** The body of one autosave may be this large at most (bytes of content_markdown). */
    public const MAX_BODY = 4 * 1024 * 1024;

    /** AUTOSAVE_ENABLED (default true): false stops autosaving for the whole site. */
    public static function enabled(): bool
    {
        return Env::bool('AUTOSAVE_ENABLED', true);
    }

    /** AUTOSAVE_INTERVAL in seconds (default 30, at least 10). */
    public static function interval(): int
    {
        return max(10, Env::int('AUTOSAVE_INTERVAL', 30));
    }

    /** The row key of the logged-in person (Super User = 0). */
    public static function userKey(): int
    {
        return max(0, (int)Auth::id());
    }

    /**
     * The editor fields of a posted form, reduced to what an autosave keeps.
     * @return array<string, string|int|list<int>>
     */
    public static function collect(array $input): array
    {
        $form = [];
        foreach (self::TEXT_FIELDS as $k) {
            $v = $input[$k] ?? '';
            $form[$k] = is_string($v) ? $v : '';
        }
        foreach (self::CHECKBOX_FIELDS as $k) {
            $form[$k] = empty($input[$k]) ? 0 : 1;
        }
        $tags = $input['tags'] ?? [];
        $form['tags'] = is_array($tags) ? array_values(array_unique(array_map('intval', array_filter($tags, 'is_scalar')))) : [];
        return $form;
    }

    /** Whether a form holds anything worth keeping for a post that does not exist yet. */
    public static function hasContent(array $form): bool
    {
        return trim((string)($form['title'] ?? '')) !== '' || trim((string)($form['content_markdown'] ?? '')) !== '';
    }

    /** Keep $form as $userId's autosave of $postId (one row; the newer one wins). */
    public static function store(int $postId, int $userId, array $form, ?int $baseRevision): string
    {
        $json = json_encode($form, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            throw new RuntimeException(HbpLocale::t('err_autosave_failed', 'The autosave could not be stored.'));
        }
        $now = gmdate('Y-m-d H:i:s');
        $n = DB::execute(
            'UPDATE post_autosaves SET form = ?, base_revision = ?, saved_at = ? WHERE post_id = ? AND user_id = ?',
            [$json, $baseRevision, $now, $postId, $userId]
        );
        if ($n === 0) {
            try {
                DB::execute(
                    'INSERT INTO post_autosaves (post_id, user_id, form, base_revision, saved_at) VALUES (?,?,?,?,?)',
                    [$postId, $userId, $json, $baseRevision, $now]
                );
            } catch (PDOException) {
                // Another tab inserted it a moment ago (or the same values made UPDATE report 0 rows)
                DB::execute(
                    'UPDATE post_autosaves SET form = ?, base_revision = ?, saved_at = ? WHERE post_id = ? AND user_id = ?',
                    [$json, $baseRevision, $now, $postId, $userId]
                );
            }
        }
        return $now;
    }

    /**
     * $userId's autosave of $postId, or null.
     * @return array{form: array, base_revision: ?int, saved_at: string}|null
     */
    public static function get(int $postId, int $userId): ?array
    {
        $row = DB::fetchOne(
            'SELECT form, base_revision, saved_at FROM post_autosaves WHERE post_id = ? AND user_id = ? LIMIT 1',
            [$postId, $userId]
        );
        if (!$row) {
            return null;
        }
        $form = json_decode((string)$row['form'], true);
        return [
            'form'          => is_array($form) ? $form : [],
            'base_revision' => $row['base_revision'] !== null ? (int)$row['base_revision'] : null,
            'saved_at'      => (string)$row['saved_at'],
        ];
    }

    public static function delete(int $postId, int $userId): void
    {
        DB::execute('DELETE FROM post_autosaves WHERE post_id = ? AND user_id = ?', [$postId, $userId]);
    }

    /** Remove everything a person autosaved (when the account is deleted). */
    public static function deleteUser(int $userId): void
    {
        DB::execute('DELETE FROM post_autosaves WHERE user_id = ?', [$userId]);
    }

    /**
     * Put an autosaved form over the post the editor shows. Status and the scheduled time stay as
     * the post has them (NOT_RESTORED).
     *
     * @return array{0: array, 1: list<int>} the post for the template and its selected tag ids
     */
    public static function apply(array $post, array $form): array
    {
        foreach (self::TEXT_FIELDS as $k) {
            if (in_array($k, self::NOT_RESTORED, true) || !array_key_exists($k, $form)) {
                continue;
            }
            $post[$k] = is_string($form[$k]) ? $form[$k] : '';
        }
        foreach (self::CHECKBOX_FIELDS as $k) {
            if (array_key_exists($k, $form)) {
                $post[$k] = empty($form[$k]) ? 0 : 1;
            }
        }
        $tags = is_array($form['tags'] ?? null) ? array_map('intval', $form['tags']) : [];
        return [$post, $tags];
    }

    /**
     * New posts $userId wrote that exist only as an autosave (the post row is still the empty draft
     * that was created to hold it), newest first.
     * @return list<array{id:int, title:string, saved_at:string}>
     */
    public static function unsavedNew(int $userId, int $limit = 5): array
    {
        $rows = DB::fetchAll(
            "SELECT a.post_id, a.form, a.saved_at
               FROM post_autosaves a JOIN posts p ON p.id = a.post_id
              WHERE a.user_id = ? AND p.deleted_at IS NULL AND p.title = '' AND p.content_markdown = ''
              ORDER BY a.saved_at DESC LIMIT " . max(1, $limit),
            [$userId]
        );
        $out = [];
        foreach ($rows as $r) {
            $form  = json_decode((string)$r['form'], true);
            $out[] = [
                'id'       => (int)$r['post_id'],
                'title'    => is_array($form) ? trim((string)($form['title'] ?? '')) : '',
                'saved_at' => (string)$r['saved_at'],
            ];
        }
        return $out;
    }

    /**
     * Which of $postIds have an autosave by $userId (for the content list).
     * @param list<int> $postIds
     * @return array<int, true>
     */
    public static function flagged(int $userId, array $postIds): array
    {
        $postIds = array_values(array_unique(array_map('intval', $postIds)));
        if ($postIds === []) {
            return [];
        }
        $in   = implode(',', array_fill(0, count($postIds), '?'));
        $rows = DB::fetchAll("SELECT post_id FROM post_autosaves WHERE user_id = ? AND post_id IN ({$in})", array_merge([$userId], $postIds));
        $out  = [];
        foreach ($rows as $r) {
            $out[(int)$r['post_id']] = true;
        }
        return $out;
    }
}
