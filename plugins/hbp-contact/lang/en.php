<?php
/**
 * HayabusaPress - hbp-contact language pack (English).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 *
 * Every key MUST be prefixed with the plugin id ('hbp-contact.'). Keys without the prefix
 * are dropped by PluginManager::rebuildCache() so a plugin can never shadow a core message.
 * The compiled result lands in storage/cache/plugin_lang_{code}.cache.php.
 */
declare(strict_types=1);

return [
    'hbp-contact.title'         => 'Contact',
    'hbp-contact.name'          => 'Name *',
    'hbp-contact.email'         => 'Email *',
    'hbp-contact.message'       => 'Message *',
    'hbp-contact.send'          => 'Send',
    'hbp-contact.sent'          => 'Your message has been sent. Thank you!',
    'hbp-contact.required'      => 'Please fill in all required fields.',
    'hbp-contact.invalid_email' => 'Please enter a valid email address.',
    'hbp-contact.too_long'      => 'The message is too long (10,000 characters at most).',
    'hbp-contact.failed'        => 'Failed to send message. Please try again later.',
    'hbp-contact.csrf'          => 'Your session expired. Please send the form again.',
    // Inbox (admin page /{ADMIN_PATH}/ext/hbp-contact)
    'hbp-contact.menu'                   => 'Contact inbox',
    'hbp-contact.inbox'                  => 'Contact inbox',
    'hbp-contact.filter_open'            => 'To handle',
    'hbp-contact.filter_new'             => 'New',
    'hbp-contact.filter_in_progress'     => 'In progress',
    'hbp-contact.filter_done'            => 'Done',
    'hbp-contact.filter_spam'            => 'Spam',
    'hbp-contact.filter_all'             => 'All but spam',
    'hbp-contact.status'                 => 'Status',
    'hbp-contact.status_new'             => 'New',
    'hbp-contact.status_in_progress'     => 'In progress',
    'hbp-contact.status_done'            => 'Done',
    'hbp-contact.status_spam'            => 'Spam',
    'hbp-contact.status_changed'         => 'Status: :from → :to',
    'hbp-contact.mail'                   => 'Mail',
    'hbp-contact.mail_pending'           => 'Not sent',
    'hbp-contact.mail_sent'              => 'Sent',
    'hbp-contact.mail_failed'            => 'Failed',
    'hbp-contact.mail_skipped'           => 'Not sent (inbox only)',
    'hbp-contact.received'               => 'Received',
    'hbp-contact.from'                   => 'From',
    'hbp-contact.message_col'            => 'Message',
    'hbp-contact.language'               => 'Language',
    'hbp-contact.ip'                     => 'IP address',
    'hbp-contact.empty'                  => 'No messages here.',
    'hbp-contact.select_all'             => 'Select all',
    'hbp-contact.bulk_spam'              => 'Mark as spam',
    'hbp-contact.bulk_delete'            => 'Delete',
    'hbp-contact.done_deleted'           => 'Deleted.',
    'hbp-contact.done_spam'              => 'Marked as spam.',
    'hbp-contact.newer'                  => 'Newer',
    'hbp-contact.older'                  => 'Older',
    'hbp-contact.back_to_list'           => 'Back to the inbox',
    'hbp-contact.reply_by_mail'          => 'Reply by mail',
    'hbp-contact.delete_inquiry'         => 'Delete this message and its notes',
    'hbp-contact.confirm_delete'         => 'Delete this message and all its notes? This cannot be undone.',
    'hbp-contact.notes'                  => 'Handling notes',
    'hbp-contact.no_notes'               => 'No notes yet.',
    'hbp-contact.add_note'               => 'Add a note (it cannot be edited later)',
    'hbp-contact.save_note'              => 'Save',
    'hbp-contact.done_note'              => 'Saved.',
    'hbp-contact.not_ready'              => 'The inbox tables do not exist yet, so messages are only sent by mail.',
    'hbp-contact.not_ready_fix'          => 'Deactivate and activate hbp-contact once on the Plugins screen, or run "php core/cli.php system:init" (Maintenance → Rebuild everything without SSH). Nothing is lost: deactivating keeps all data.',
];
