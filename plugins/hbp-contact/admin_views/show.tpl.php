<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
$pageTitle = '{@ hbp-contact.inbox @} #' . (int)$inquiry['id'];
$badge = [
    'new'         => 'bg-amber-50 dark:bg-amber-900/20 text-amber-600',
    'in_progress' => 'bg-sky-50 dark:bg-sky-900/20 text-sky-600',
    'done'        => 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600',
    'spam'        => 'bg-slate-100 dark:bg-slate-800 text-slate-500',
];
?>
{% include 'admin/_layout_head' %}

<div class="mb-6 flex items-center justify-between gap-4 flex-wrap">
    <h2 class="text-xl font-bold">{@ hbp-contact.inbox @} <span class="font-mono text-slate-400">#{{ $inquiry['id'] }}</span></h2>
    <a href="{{ $base }}" class="text-sm text-emerald-500 hover:underline">← {@ hbp-contact.back_to_list @}</a>
</div>

{% if $flash === 'note' %}<div class="mb-4 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 text-sm">{@ hbp-contact.done_note @}</div>{% endif %}

<div class="grid lg:grid-cols-3 gap-6">

    <!-- The message -->
    <div class="lg:col-span-2 bg-white dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-2xl p-5">
        <div class="flex items-start justify-between gap-4 flex-wrap mb-4">
            <div>
                <p class="font-medium">{{ $inquiry['name'] }}</p>
                <p class="text-sm text-slate-500 break-all">{{ $inquiry['email'] }}</p>
            </div>
            <span class="inline-block px-2 py-0.5 rounded-lg text-xs {{ $badge[$inquiry['status']] ?? $badge['spam'] }}">{{ HbpLocale::t('hbp-contact.status_' . $inquiry['status']) }}</span>
        </div>
        <div class="text-sm leading-relaxed whitespace-pre-wrap break-words border-t border-slate-100 dark:border-slate-800 pt-4">{{ $inquiry['message'] }}</div>
        <div class="mt-5">
            <a href="mailto:{{ $inquiry['email'] }}"
               class="inline-block bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-medium px-4 py-2 rounded-xl transition-colors">{@ hbp-contact.reply_by_mail @}</a>
        </div>
    </div>

    <!-- Details -->
    <div class="bg-white dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 text-sm">
        <dl class="space-y-3">
            <div><dt class="text-xs text-slate-400">{@ hbp-contact.received @}</dt><dd>{{ Format::datetime($inquiry['created_at']) }}</dd></div>
            <div><dt class="text-xs text-slate-400">{@ hbp-contact.language @}</dt><dd class="font-mono">{{ $inquiry['lang'] }}</dd></div>
            <div><dt class="text-xs text-slate-400">{@ hbp-contact.mail @}</dt><dd class="{{ $inquiry['mail_status'] === 'failed' ? 'text-rose-500 font-medium' : '' }}">{{ HbpLocale::t('hbp-contact.mail_' . $inquiry['mail_status']) }}</dd></div>
            <div><dt class="text-xs text-slate-400">{@ hbp-contact.ip @}</dt><dd class="font-mono break-all">{{ $inquiry['ip_address'] ?? '' }}</dd></div>
        </dl>
        <form method="post" action="{{ $base }}/{{ $inquiry['id'] }}/delete" class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800"
              onsubmit="return confirm('{@ hbp-contact.confirm_delete @}')">
            {{{ Security::csrfField() }}}
            <button type="submit" class="text-xs text-rose-500 hover:text-rose-700 font-medium transition-colors">{@ hbp-contact.delete_inquiry @}</button>
        </form>
    </div>
</div>

<!-- Handling notes (appended only) -->
<div class="mt-6 bg-white dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-2xl p-5">
    <h3 class="font-medium text-sm mb-4">{@ hbp-contact.notes @}</h3>

    {% if count($notes) === 0 %}
    <p class="text-sm text-slate-400 mb-4">{@ hbp-contact.no_notes @}</p>
    {% else %}
    <ol class="space-y-4 mb-6">
        {% foreach $notes as $n %}
        <li class="border-l-2 border-slate-200 dark:border-slate-700 pl-4">
            <p class="text-xs text-slate-400">
                <span class="font-medium text-slate-600 dark:text-slate-300">{{ $n['author_name'] }}</span>
                · {{ Format::datetime($n['created_at']) }}
            </p>
            {% if $n['status_to'] %}
            <p class="text-xs mt-1">{{ HbpLocale::t('hbp-contact.status_changed', '', ['from' => HbpLocale::t('hbp-contact.status_' . $n['status_from']), 'to' => HbpLocale::t('hbp-contact.status_' . $n['status_to'])]) }}</p>
            {% endif %}
            {% if $n['body'] !== '' %}
            <div class="text-sm mt-1 whitespace-pre-wrap break-words">{{ $n['body'] }}</div>
            {% endif %}
        </li>
        {% endforeach %}
    </ol>
    {% endif %}

    <form method="post" action="{{ $base }}/{{ $inquiry['id'] }}/note" class="space-y-3 border-t border-slate-100 dark:border-slate-800 pt-4">
        {{{ Security::csrfField() }}}
        <label class="block text-xs text-slate-500" for="hbp-contact-note">{@ hbp-contact.add_note @}</label>
        <textarea id="hbp-contact-note" name="body" rows="4" maxlength="{{ $noteMax }}"
                  class="w-full text-base px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:border-emerald-500"></textarea>
        <div class="flex flex-wrap items-center gap-3">
            <label class="text-xs text-slate-500" for="hbp-contact-status">{@ hbp-contact.status @}</label>
            <select id="hbp-contact-status" name="status"
                    class="text-sm px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:border-emerald-500">
                {% foreach $statuses as $st %}
                <option value="{{ $st }}" {{ $st === $inquiry['status'] ? 'selected' : '' }}>{{ HbpLocale::t('hbp-contact.status_' . $st) }}</option>
                {% endforeach %}
            </select>
            <button type="submit" class="bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-medium px-4 py-2 rounded-xl transition-colors">{@ hbp-contact.save_note @}</button>
        </div>
    </form>
</div>

{% include 'admin/_layout_foot' %}
