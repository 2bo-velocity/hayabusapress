<?php
/**
 * HayabusaPress - Contact inbox storage of hbp-contact (messages, notes, retention).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

/**
 * The tables are created by database/install.{driver}.sql (on activation, and again by
 * system:init). Shared by the form (plugin.php) and the admin page (admin.php).
 */
class HbpContactInbox
{
    public const STATUSES      = ['new', 'in_progress', 'done', 'spam'];
    public const MAIL_STATUSES = ['pending', 'sent', 'failed', 'skipped'];
    public const NOTE_MAX      = 10000;

    /** Store an accepted message. Returns its id. Throws PDOException (e.g. the table is missing). */
    public static function store(string $lang, string $name, string $email, string $message, string $ip): int
    {
        DB::execute(
            "INSERT INTO contact_inquiries (lang, name, email, message, status, mail_status, ip_address, created_at, updated_at)
             VALUES (?, ?, ?, ?, 'new', 'pending', ?, NOW(), NOW())",
            [mb_substr($lang, 0, 5), $name, $email, $message, $ip !== '' ? mb_substr($ip, 0, 45) : null]
        );
        return (int)DB::lastInsertId();
    }

    public static function setMailStatus(int $id, string $mailStatus): void
    {
        DB::execute('UPDATE contact_inquiries SET mail_status = ? WHERE id = ?', [$mailStatus, $id]);
    }

    /** Whether mail is turned off on purpose (CONTACT_MAIL_TO=none): the inbox only. */
    public static function mailDisabled(): bool
    {
        return strtolower(trim((string)Env::get('CONTACT_MAIL_TO', ''))) === 'none';
    }

    /**
     * Where to send a copy by mail (.env CONTACT_MAIL_TO).
     *
     * Not set: SUPER_USER_EMAIL, as before the inbox existed. "none": no mail, the inbox only.
     * Several addresses may be separated by commas; an address that is not valid is left out.
     *
     * @return string[] empty when mail is off, or when no address is valid (a misconfiguration)
     */
    public static function recipients(): array
    {
        if (self::mailDisabled()) {
            return [];
        }
        $raw = trim((string)Env::get('CONTACT_MAIL_TO', ''));
        if ($raw === '') {
            $raw = (string)Env::get('SUPER_USER_EMAIL', '');
        }
        $list = [];
        foreach (explode(',', $raw) as $addr) {
            $addr = trim(str_replace(["\r", "\n"], '', $addr));
            if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $list[] = $addr;
            }
        }
        return array_values(array_unique($list));
    }

    /** Whether the inbox tables exist (they do not until the install SQL has run). */
    public static function ready(): bool
    {
        try {
            DB::query('SELECT 1 FROM contact_inquiries WHERE 1 = 0');
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    /**
     * Delete messages older than CONTACT_RETENTION_DAYS (0 or unset: keep them). Their notes go
     * with them (ON DELETE CASCADE). Run when the inbox is opened, never on the public side.
     */
    public static function purgeExpired(): int
    {
        $days = (int)Env::get('CONTACT_RETENTION_DAYS', '0');
        if ($days <= 0) {
            return 0;
        }
        $sql = DB::driver() === 'pgsql'
            ? "DELETE FROM contact_inquiries WHERE created_at < NOW() - (? * INTERVAL '1 day')"
            : 'DELETE FROM contact_inquiries WHERE created_at < NOW() - INTERVAL ? DAY';
        return DB::execute($sql, [$days]);
    }
}
