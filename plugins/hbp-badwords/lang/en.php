<?php
/**
 * HayabusaPress - hbp-badwords language pack (English).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

return [
    'hbp-badwords.title' => 'Your submission could not be sent',
    'hbp-badwords.text'  => 'It contains words this site does not accept. Change the text and send it again.',
    'hbp-badwords.back'  => 'Go back to the form',
    // Admin page (/{ADMIN_PATH}/ext/hbp-badwords)
    'hbp-badwords.menu'                  => 'Badword Filter',
    'hbp-badwords.admin_add'             => 'Add Keyword',
    'hbp-badwords.admin_placeholder'     => 'Enter keyword (e.g. spam)',
    'hbp-badwords.admin_hint'            => 'Any comment or contact message containing a registered word will be automatically blocked.',
    'hbp-badwords.admin_none'            => 'No keywords registered yet.',
    'hbp-badwords.admin_added_ok'        => 'Keyword added successfully.',
    'hbp-badwords.admin_deleted_ok'      => 'Keyword deleted successfully.',
    'hbp-badwords.admin_duplicate'       => 'That keyword is already registered.',
    'hbp-badwords.admin_cache_info'      => 'Cache Info',
    'hbp-badwords.admin_cache_desc'      => 'The cache is rebuilt automatically on every add/delete. Use manual rebuild only if needed.',
    'hbp-badwords.admin_rebuild_cache'   => 'Manually Rebuild Cache',
];
