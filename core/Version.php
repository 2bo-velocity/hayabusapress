<?php
/**
 * HayabusaPress - The version of HayabusaPress itself.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

/**
 * The release this code is (MAJOR.MINOR.PATCH).
 *
 * Plugins compare against it when their manifest.json declares "requires": {"hbp": "x.y.z"}, and
 * the admin panel and db:status show it. scripts/publish.sh refuses to tag a release whose tag
 * differs from this value, so it is the one place the version is written.
 *
 * Not to be confused with Schema::SCHEMA_VERSION (the database layout, which moves only when the
 * schema does) or the "version" of core/release.files.php (the tag and commit the file list was
 * made from, for the change detection).
 */
class HbpVersion
{
    public const VERSION = '1.11.0';
}
