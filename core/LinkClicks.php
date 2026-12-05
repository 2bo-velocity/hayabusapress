<?php
/**
 * HayabusaPress - Click counts of managed links (/go/{alias}), one file per link and day.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

/**
 * Opt-in (.env LINK_CLICK_COUNT=true). A click appends one byte to
 * storage/clicks/{link id}/{YYYY-MM}/{DD} (the day in APP_TIMEZONE), so the count of a day is the
 * size of its file: no read, no lock wait beyond the append itself, no database on the public side.
 *
 * Keyed by the link's id, not its alias: renaming an alias keeps its counts, and deleting a link
 * deletes them. Nothing about the visitor is stored (no IP, no user agent, no referrer), so the
 * numbers are approximate: repeated clicks by one person count each time, and only obvious bots,
 * HEAD requests and prefetches are left out.
 */
class LinkClicks
{
    public const DIR = STORAGE_PATH . '/clicks';

    private const BOT_RE = '/bot|crawl|spider|slurp|externalhit|preview|fetch|scan|monitor|curl|wget|python|httpclient|headless/i';

    public static function enabled(): bool
    {
        return Env::bool('LINK_CLICK_COUNT', false);
    }

    /** Count one click on link $id, unless the request does not look like a person clicking. */
    public static function record(int $id): void
    {
        if ($id <= 0 || !self::enabled() || !self::looksHuman()) {
            return;
        }
        $dir = self::DIR . '/' . $id . '/' . date('Y-m');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;   // never stand between the visitor and the redirect
        }
        @file_put_contents($dir . '/' . date('d'), '.', FILE_APPEND | LOCK_EX);
    }

    private static function looksHuman(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return false;   // HEAD from link checkers and the like
        }
        $purpose = strtolower(($_SERVER['HTTP_SEC_PURPOSE'] ?? '') . ' ' . ($_SERVER['HTTP_PURPOSE'] ?? '') . ' ' . ($_SERVER['HTTP_X_MOZ'] ?? ''));
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')) {
            return false;   // the browser fetched it ahead of a click that may never come
        }
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        return $ua !== '' && preg_match(self::BOT_RE, $ua) !== 1;
    }

    /**
     * Clicks per day of one month.
     *
     * @return array<int,int> day of month (1..last day) => clicks
     */
    public static function month(int $id, string $ym): array
    {
        $days = (int)date('t', (int)strtotime($ym . '-01'));
        $out  = [];
        for ($d = 1; $d <= $days; $d++) {
            $file    = self::DIR . '/' . $id . '/' . $ym . '/' . sprintf('%02d', $d);
            $out[$d] = is_file($file) ? (int)filesize($file) : 0;
        }
        return $out;
    }

    /** Total of one month. */
    public static function monthTotal(int $id, string $ym): int
    {
        $total = 0;
        foreach (glob(self::DIR . '/' . $id . '/' . $ym . '/[0-3][0-9]') ?: [] as $file) {
            $total += (int)filesize($file);
        }
        return $total;
    }

    /**
     * Months that have counts for link $id, newest first.
     *
     * @return string[] "YYYY-MM"
     */
    public static function months(int $id): array
    {
        $out = [];
        foreach (glob(self::DIR . '/' . $id . '/[0-9][0-9][0-9][0-9]-[0-9][0-9]', GLOB_ONLYDIR) ?: [] as $dir) {
            $out[] = basename($dir);
        }
        rsort($out);
        return $out;
    }

    /** Whether $ym is a "YYYY-MM" month. */
    public static function isMonth(string $ym): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym) === 1;
    }

    /** Delete the counts of a deleted link (does not follow symbolic links). */
    public static function forget(int $id): void
    {
        if ($id <= 0) {
            return;
        }
        self::removeTree(self::DIR . '/' . $id);
    }

    private static function removeTree(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);
            return;
        }
        if (!is_dir($path)) {
            return;
        }
        foreach (scandir($path) ?: [] as $name) {
            if ($name !== '.' && $name !== '..') {
                self::removeTree($path . '/' . $name);
            }
        }
        @rmdir($path);
    }
}
