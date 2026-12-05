<?php
/**
 * HayabusaPress - Contact form plugin (page template).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

require_once __DIR__ . '/inbox.php';

/**
 * HBP Contact Form Plugin
 *
 * A contact form that works as a static-page page template.
 * An accepted message is stored in the inbox (contact_inquiries, see inbox.php) and, when a
 * recipient is configured (CONTACT_MAIL_TO, by default SUPER_USER_EMAIL), sent by mb_send_mail() too.
 * Fires the before_contact_send event first, integrating automatically with hbp-antispam: a listener
 * that stops the request stops the storing as well.
 *
 * migrated to Env::get(), uses AccessControl::clientIp(), IpBlocklist integration
 */
class HbpContactPlugin
{
    /** Display and process the contact form */
    public static function renderForm(array &$context): void
    {
        $defaultLang = class_exists('Env') ? Env::get('SITE_DEFAULT_LANG', 'en') : ($_ENV['SITE_DEFAULT_LANG'] ?? 'en');
        $lang        = defined('CURRENT_LANG') ? CURRENT_LANG : $defaultLang;
        $dict        = HbpLocale::loadFrontendDictionary($lang);

        $sent         = false;
        $error        = '';
        $inputName    = '';
        $inputEmail   = '';
        $inputMessage = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once CORE_PATH . '/IpBlocklist.php';   // not loaded by the public front controller
            // B-series: IpBlocklist check at the front line of write POSTs
            $clientIp = class_exists('AccessControl') ? AccessControl::clientIp() : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
            if (class_exists('IpBlocklist') && IpBlocklist::isBlocked($clientIp)) {
                $onHit = class_exists('Env') ? Env::get('BLOCKLIST_ON_HIT', 'reject') : 'reject';
                if ($onHit === 'reject') {
                    http_response_code(403);
                    exit;
                }
            }

            // Per-IP sending rate (CONTACT_RATE_LIMIT, "count/seconds"): every accepted message is a mail
            // to the site owner, so a flood here is a flood of their inbox
            if (class_exists('IpBlocklist') && IpBlocklist::rateLimited('contact', $clientIp, 'CONTACT_RATE_LIMIT', '3/600')) {
                http_response_code(429);
                header('Retry-After: 600');
                exit;
            }

            // CSRF: the form carries the session's token (Security::csrfField()). Checked after the rate
            // limit, so a flood of forged posts still counts, and before anything else runs. A mismatch
            // shows the form again with what was typed, as the admin login does, rather than a bare 403:
            // the usual cause is a session that expired while the visitor was writing.
            if (!Security::checkCsrfToken(is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : '')) {
                $str          = static fn($v): string => is_string($v) ? $v : '';
                $inputName    = mb_substr(trim($str($_POST['contact_name']    ?? '')), 0, 100);
                $inputEmail   = mb_substr(trim($str($_POST['contact_email']   ?? '')), 0, 255);
                $inputMessage = mb_substr(trim($str($_POST['contact_message'] ?? '')), 0, 10000);
                $error        = $dict['hbp-contact.csrf'] ?? 'Your session expired. Please send the form again.';
                $_POST        = [];   // nothing below may act on this request
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
            $clientIp = class_exists('AccessControl') ? AccessControl::clientIp() : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

            // Fire the before_contact_send hook (automatic integration with anti-spam, etc.)
            $sendContext = [
                'post_data'  => &$_POST,
                'ip_address' => $clientIp,
            ];
            $hooks = PluginManager::getHooks('before_contact_send');
            foreach ($hooks as $hook) {
                // Even with a stale cache after a plugin is removed, do not let a fatal error take down
                // contact sending; verify the existence of the file, class, and method before executing.
                if (empty($hook['file']) || !is_file($hook['file'])) {
                    continue;
                }
                require_once $hook['file'];
                $class  = $hook['class'];
                $method = $hook['method'];
                if (!method_exists($class, $method)) {
                    continue;
                }
                // A listener that throws is skipped (logged); the honeypot and validation below still apply.
                try {
                    call_user_func_array([$class, $method], [&$sendContext]);
                } catch (Throwable $e) {
                    error_log(sprintf(
                        '[HBP WARNING] before_contact_send listener %s::%s failed: %s',
                        $class,
                        $method,
                        $e->getMessage()
                    ));
                    if (class_exists('PluginErrors')) {
                        PluginErrors::record(PluginErrors::pluginOfFile($hook['file']) ?? '?', 'before_contact_send', $e->getMessage());
                    }
                }
            }

            // Honeypot (spam-bot defense; last line of defense even when the plugin is disabled)
            if (!empty($_POST['hbp_hp_email_field'])) {
                if (class_exists('IpBlocklist')) {
                    IpBlocklist::autoBlock($clientIp, 'honeypot');
                }
                $sent = true; // Pretend a normal completion to the bot
            } else {
                // Arrays (field[]=...) are treated as empty rather than reaching trim() and a 500
                $str          = static fn($v): string => is_string($v) ? $v : '';
                $inputName    = mb_substr(trim($str($_POST['contact_name']    ?? '')), 0, 100);
                $inputEmail   = mb_substr(trim($str($_POST['contact_email']   ?? '')), 0, 255);
                $inputMessage = trim($str($_POST['contact_message'] ?? ''));

                if ($inputName === '' || $inputEmail === '' || $inputMessage === '') {
                    $error = $dict['hbp-contact.required'] ?? 'All fields are required.';
                } elseif (mb_strlen($inputMessage) > 10000) {
                    $error = $dict['hbp-contact.too_long'] ?? 'The message is too long (10,000 characters at most).';
                } elseif (!filter_var($inputEmail, FILTER_VALIDATE_EMAIL)) {
                    $error = $dict['hbp-contact.invalid_email'] ?? 'Invalid email address.';
                } else {
                    // Store first: once the message is in the inbox it has been received, whether
                    // or not the mail goes out (a failure is shown in the inbox, not to the visitor,
                    // who would only send it again).
                    $inquiryId = null;
                    try {
                        $inquiryId = HbpContactInbox::store($lang, $inputName, $inputEmail, $inputMessage, $clientIp);
                    } catch (Throwable $e) {
                        error_log('[HBP WARNING] hbp-contact: could not store the message: ' . $e->getMessage());
                        if (class_exists('PluginErrors')) {
                            PluginErrors::record('hbp-contact', 'inbox', $e->getMessage());
                        }
                    }

                    $mailed = self::sendMail($dict, $inquiryId, $inputName, $inputEmail, $inputMessage);
                    if ($inquiryId !== null) {
                        try {
                            HbpContactInbox::setMailStatus($inquiryId, $mailed);
                        } catch (Throwable) {
                            // the message is stored; only its mail status is unknown
                        }
                    }

                    if ($inquiryId !== null || $mailed === 'sent') {
                        $sent         = true;
                        $inputName    = '';
                        $inputEmail   = '';
                        $inputMessage = '';
                    } else {
                        $error = $dict['hbp-contact.failed'] ?? 'Failed to send message.';
                    }
                }
            }
        }

        $siteName     = class_exists('Env') ? Env::get('SITE_NAME', 'HayabusaPress') : ($_ENV['SITE_NAME'] ?? 'HayabusaPress');
        $siteUrl      = rtrim(class_exists('Env') ? Env::get('SITE_URL', '') : ($_ENV['SITE_URL'] ?? ''), '/');
        $menus        = MenuCompiler::load();
        $seoHead      = SeoCompiler::loadHead();
        $seoGlobal    = SeoCompiler::loadGlobal();
        $seoMeta      = '<title>' . htmlspecialchars(($dict['hbp-contact.title'] ?? 'Contact') . ' — ' . $siteName, ENT_QUOTES, 'UTF-8') . '</title>';
        $sidebarRight = SidebarCompiler::loadSidebar('sidebar_right', $lang);
        $sidebarLeft  = SidebarCompiler::loadSidebar('sidebar_left', $lang);

        // The form carries this visitor's CSRF token: no shared cache (CDN, proxy) may keep the page
        header('Cache-Control: private, no-store');
        View::render('plugin/hbp-contact/contact', compact(
            'lang', 'defaultLang', 'siteName', 'siteUrl',
            'menus', 'seoHead', 'seoGlobal', 'seoMeta',
            'sidebarRight', 'sidebarLeft',
            'sent', 'error', 'inputName', 'inputEmail', 'inputMessage'
        ));
        exit;
    }

    /**
     * Send the message to the configured recipients. Returns the inbox's mail status:
     * 'sent', 'failed' (also when no address is valid), or 'skipped' when mail is off (CONTACT_MAIL_TO=none).
     */
    private static function sendMail(array $dict, ?int $inquiryId, string $name, string $email, string $message): string
    {
        if (HbpContactInbox::mailDisabled()) {
            return 'skipped';
        }
        $to = HbpContactInbox::recipients();
        if ($to === []) {
            // Mail is wanted but there is nowhere valid to send it: show it, do not pass it off as "inbox only"
            if (class_exists('PluginErrors')) {
                PluginErrors::record('hbp-contact', 'mail', 'CONTACT_MAIL_TO (or SUPER_USER_EMAIL) has no valid address; the message was not mailed.');
            }
            return 'failed';
        }
        $siteName     = Env::get('SITE_NAME', 'HBP');
        $mailFrom     = Env::get('MAIL_FROM', 'noreply@example.com');
        $mailFromName = Env::get('MAIL_FROM_NAME', $siteName);

        // Mail header injection countermeasure: strip newlines
        $number       = $inquiryId !== null ? ' #' . $inquiryId : '';
        $safeSubject  = str_replace(["\r", "\n"], '', '[' . $siteName . '] ' . ($dict['hbp-contact.title'] ?? 'Contact') . $number . " from {$name}");
        $safeReplyTo  = str_replace(["\r", "\n"], '', $email);
        $safeFromName = str_replace(["\r", "\n", '"'], '', $mailFromName);
        // The inquiry number finds the message in the inbox. No admin URL: ADMIN_PATH stays out of mail.
        $body         = ($inquiryId !== null ? "#{$inquiryId}\n" : '') . "Name: {$name}\nEmail: {$email}\n\n{$message}";
        // From uses MAIL_FROM (the sender is the site); Reply-To sets the inquirer's address
        $headers      = "From: \"{$safeFromName}\" <{$mailFrom}>\r\nReply-To: {$safeReplyTo}";

        return mb_send_mail(implode(', ', $to), $safeSubject, $body, $headers) ? 'sent' : 'failed';
    }
}
