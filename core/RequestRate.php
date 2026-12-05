<?php
/**
 * HayabusaPress - Per-IP request rate limit kept in files, for public GET routes that reach the database.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

/**
 * A fixed-window counter per client IP: a request appends one byte to
 * storage/rate/{scope}/{window}/{ab}/{key}, and the count is the size of that file.
 *
 * Why files and not auth_throttle: the limit exists to keep a flood of requests away from the
 * database, so counting them must not cost database writes (IpBlocklist::rateLimited() makes
 * three per call, which is fine for comments and far too much for every search).
 *
 * The key is an HMAC of the IP with APP_KEY, so no address is written to disk. The first request
 * of a window creates its directory and removes the windows before the previous one, so the
 * directory never holds more than two windows.
 *
 * Fails open: when the directory cannot be written, nothing is limited.
 */
class RequestRate
{
    public const DIR = STORAGE_PATH . '/rate';

    /**
     * Count this request and return true when it goes over the limit in $envKey
     * ("count/seconds", e.g. "30/60"; "0" or an invalid value = no limit).
     *
     * @param string $scope [a-z]+, one directory per kind of request (e.g. 'search')
     * @return int|null seconds until the window ends when limited, null when allowed
     */
    public static function limited(string $scope, string $ip, string $envKey, string $default): ?int
    {
        $spec = trim((string)Env::get($envKey, $default));
        if (!preg_match('#^(\d+)\s*/\s*(\d+)$#', $spec, $m) || (int)$m[1] === 0 || (int)$m[2] === 0
            || !preg_match('/^[a-z]+$/', $scope)) {
            return null;
        }
        $max    = (int)$m[1];
        $window = (int)$m[2];
        $now    = time();
        $index  = intdiv($now, $window);

        $key  = substr(hash_hmac('sha256', $ip, (string)Env::get('APP_KEY', 'hbp')), 0, 32);
        $base = self::DIR . '/' . $scope;
        $win  = $base . '/' . $window . '-' . $index;
        $dir  = $win . '/' . substr($key, 0, 2);

        if (!is_dir($win)) {
            if (!@mkdir($win, 0775, true) && !is_dir($win)) {
                return null;
            }
            self::dropOldWindows($base, $window, $index);
        }
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $file = $dir . '/' . $key;
        if (@file_put_contents($file, '.', FILE_APPEND | LOCK_EX) === false) {
            return null;
        }
        clearstatcache(true, $file);
        $count = (int)@filesize($file);

        return $count > $max ? max(1, ($index + 1) * $window - $now) : null;
    }

    /** Remove every window of $base older than the previous one (and those of another window size). */
    private static function dropOldWindows(string $base, int $window, int $index): void
    {
        $keep = [$window . '-' . $index, $window . '-' . ($index - 1)];
        foreach (@scandir($base) ?: [] as $name) {
            if ($name === '.' || $name === '..' || in_array($name, $keep, true)) {
                continue;
            }
            self::removeTree($base . '/' . $name);
        }
    }

    /** Delete a directory tree without following symbolic links. */
    private static function removeTree(string $path): void
    {
        if (is_link($path) || !is_dir($path)) {
            @unlink($path);
            return;
        }
        foreach (@scandir($path) ?: [] as $name) {
            if ($name !== '.' && $name !== '..') {
                self::removeTree($path . '/' . $name);
            }
        }
        @rmdir($path);
    }
}
