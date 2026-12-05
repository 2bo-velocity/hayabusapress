<?php
/**
 * HayabusaPress - hbp-contact language pack (Japanese).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

return [
    'hbp-contact.title'         => 'お問い合わせ',
    'hbp-contact.name'          => 'お名前 *',
    'hbp-contact.email'         => 'メールアドレス *',
    'hbp-contact.message'       => 'メッセージ *',
    'hbp-contact.send'          => '送信する',
    'hbp-contact.sent'          => '送信しました。ありがとうございます。',
    'hbp-contact.required'      => 'すべての項目を入力してください。',
    'hbp-contact.invalid_email' => 'メールアドレスの形式が正しくありません。',
    'hbp-contact.too_long'      => 'メッセージが長すぎます（10,000 文字まで）。',
    'hbp-contact.failed'        => '送信に失敗しました。しばらくしてからお試しください。',
    'hbp-contact.csrf'          => '有効期限が切れました。もう一度送信してください。',
    // Inbox (admin page /{ADMIN_PATH}/ext/hbp-contact)
    'hbp-contact.menu'                   => 'お問い合わせ',
    'hbp-contact.inbox'                  => 'お問い合わせ',
    'hbp-contact.filter_open'            => '要対応',
    'hbp-contact.filter_new'             => '未対応',
    'hbp-contact.filter_in_progress'     => '対応中',
    'hbp-contact.filter_done'            => '完了',
    'hbp-contact.filter_spam'            => 'スパム',
    'hbp-contact.filter_all'             => 'スパム以外すべて',
    'hbp-contact.status'                 => '状態',
    'hbp-contact.status_new'             => '未対応',
    'hbp-contact.status_in_progress'     => '対応中',
    'hbp-contact.status_done'            => '完了',
    'hbp-contact.status_spam'            => 'スパム',
    'hbp-contact.status_changed'         => '状態: :from → :to',
    'hbp-contact.mail'                   => 'メール',
    'hbp-contact.mail_pending'           => '未送信',
    'hbp-contact.mail_sent'              => '送信済み',
    'hbp-contact.mail_failed'            => '送信失敗',
    'hbp-contact.mail_skipped'           => '送らない設定（保存のみ）',
    'hbp-contact.received'               => '受付日時',
    'hbp-contact.from'                   => '差出人',
    'hbp-contact.message_col'            => '本文',
    'hbp-contact.language'               => '言語',
    'hbp-contact.ip'                     => 'IP アドレス',
    'hbp-contact.empty'                  => 'お問い合わせはありません。',
    'hbp-contact.select_all'             => 'すべて選択',
    'hbp-contact.bulk_spam'              => 'スパムにする',
    'hbp-contact.bulk_delete'            => '削除する',
    'hbp-contact.done_deleted'           => '削除しました。',
    'hbp-contact.done_spam'              => 'スパムにしました。',
    'hbp-contact.newer'                  => '新しい方へ',
    'hbp-contact.older'                  => '古い方へ',
    'hbp-contact.back_to_list'           => '一覧へ戻る',
    'hbp-contact.reply_by_mail'          => 'メールで返信する',
    'hbp-contact.delete_inquiry'         => 'このお問い合わせとメモを削除する',
    'hbp-contact.confirm_delete'         => 'このお問い合わせと、すべてのメモを削除します。元に戻せません。よろしいですか？',
    'hbp-contact.notes'                  => '対応メモ',
    'hbp-contact.no_notes'               => 'メモはまだありません。',
    'hbp-contact.add_note'               => 'メモを追加（後から編集はできません）',
    'hbp-contact.save_note'              => '保存する',
    'hbp-contact.done_note'              => '保存しました。',
    'hbp-contact.not_ready'              => 'お問い合わせを保存するテーブルがまだ無いため、メールでの送信だけが行われています。',
    'hbp-contact.not_ready_fix'          => 'プラグイン画面で hbp-contact を一度「無効化 → 有効化」するか、「php core/cli.php system:init」を実行してください（SSH が無ければ メンテナンス → すべて再構築）。無効化してもデータは消えません。',
];
