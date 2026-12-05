<?php
/**
 * HayabusaPress - hbp-badwords language pack (Japanese).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 * Licensed under the GNU AGPL v3 or later, with the HayabusaPress Plugin & Theme Exception
 * for third-party plugins and themes. See LICENSE for the full text.
 */
declare(strict_types=1);

return [
    'hbp-badwords.title' => '送信できませんでした',
    'hbp-badwords.text'  => 'このサイトで受け付けていない言葉が含まれています。文章を直して、もう一度送信してください。',
    'hbp-badwords.back'  => 'フォームに戻る',
    // Admin page (/{ADMIN_PATH}/ext/hbp-badwords)
    'hbp-badwords.menu'                  => 'NGキーワード管理',
    'hbp-badwords.admin_add'             => 'NGキーワードを追加',
    'hbp-badwords.admin_placeholder'     => 'キーワードを入力（例: スパム）',
    'hbp-badwords.admin_hint'            => '登録した単語がコメント・お問い合わせ本文に含まれると自動ブロックします。',
    'hbp-badwords.admin_none'            => 'NGキーワードはまだ登録されていません。',
    'hbp-badwords.admin_added_ok'        => 'NGキーワードを追加しました。',
    'hbp-badwords.admin_deleted_ok'      => 'NGキーワードを削除しました。',
    'hbp-badwords.admin_duplicate'       => '同じキーワードがすでに登録されています。',
    'hbp-badwords.admin_cache_info'      => 'キャッシュについて',
    'hbp-badwords.admin_cache_desc'      => 'キーワードの追加・削除のたびに自動でキャッシュが再ビルドされます。手動更新が必要な場合のみ使用してください。',
    'hbp-badwords.admin_rebuild_cache'   => 'キャッシュを手動再ビルド',
];
