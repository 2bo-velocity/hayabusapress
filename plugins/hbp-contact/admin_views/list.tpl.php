<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
$pageTitle = '{@ hbp-contact.inbox @}';
$badge = [
    'new'         => 'bg-amber-50 dark:bg-amber-900/20 text-amber-600',
    'in_progress' => 'bg-sky-50 dark:bg-sky-900/20 text-sky-600',
    'done'        => 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600',
    'spam'        => 'bg-slate-100 dark:bg-slate-800 text-slate-500',
];
?>
{% include 'admin/_layout_head' %}

<h2 class="text-xl font-bold mb-6">{@ hbp-contact.inbox @}</h2>

{% if $flash === 'deleted' %}<div class="mb-4 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 text-sm">{@ hbp-contact.done_deleted @}</div>{% endif %}
{% if $flash === 'spam' %}<div class="mb-4 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 text-sm">{@ hbp-contact.done_spam @}</div>{% endif %}

<!-- Status tabs -->
<div class="flex gap-2 mb-4 overflow-x-auto">
    {% foreach $tabs as $key => $n %}
    <a href="{{ $base }}?status={{ $key }}"
       class="px-3 py-1.5 rounded-lg text-sm whitespace-nowrap transition-colors {{ $filter === $key ? 'bg-emerald-500 text-white' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200' }}">
        {{ HbpLocale::t('hbp-contact.filter_' . $key) }} ({{ $n }})
    </a>
    {% endforeach %}
</div>

<form method="post" action="{{ $base }}/bulk" id="hbp-contact-bulk">
    {{{ Security::csrfField() }}}
    <input type="hidden" name="back" value="{{ $filter }}">

    <div class="bg-white dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-2xl overflow-hidden">
        {% if count($rows) === 0 %}
        <p class="text-center text-slate-400 py-10 text-sm">{@ hbp-contact.empty @}</p>
        {% else %}
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-slate-100 dark:border-slate-800 text-xs text-slate-400 uppercase tracking-wider">
                    <th class="px-4 py-3 w-8"><input type="checkbox" aria-label="{@ hbp-contact.select_all @}" onclick="document.querySelectorAll('#hbp-contact-bulk input[name=&quot;ids[]&quot;]').forEach(function (c) { c.checked = this.checked; }, this)"></th>
                    <th class="text-left px-4 py-3 font-medium">{@ hbp-contact.received @}</th>
                    <th class="text-left px-4 py-3 font-medium">{@ hbp-contact.from @}</th>
                    <th class="text-left px-4 py-3 font-medium">{@ hbp-contact.message_col @}</th>
                    <th class="text-left px-4 py-3 font-medium">{@ hbp-contact.status @}</th>
                    <th class="text-left px-4 py-3 font-medium">{@ hbp-contact.mail @}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 dark:divide-slate-900">
                {% foreach $rows as $r %}
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-900/50 transition-colors align-top">
                    <td class="px-4 py-3"><input type="checkbox" name="ids[]" value="{{ $r['id'] }}" aria-label="#{{ $r['id'] }}"></td>
                    <td class="px-4 py-3 text-slate-400 text-xs whitespace-nowrap">
                        <a href="{{ $base }}/{{ $r['id'] }}" class="text-emerald-500 hover:underline font-mono">#{{ $r['id'] }}</a><br>
                        {{ Format::datetime($r['created_at']) }}
                    </td>
                    <td class="px-4 py-3">
                        <span class="font-medium">{{ $r['name'] }}</span><br>
                        <span class="text-xs text-slate-400 whitespace-nowrap">{{ $r['email'] }}</span>
                    </td>
                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                        <a href="{{ $base }}/{{ $r['id'] }}" class="hover:underline">{{ $r['excerpt'] }}</a>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded-lg text-xs {{ $badge[$r['status']] ?? $badge['spam'] }}">{{ HbpLocale::t('hbp-contact.status_' . $r['status']) }}</span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-xs {{ $r['mail_status'] === 'failed' ? 'text-rose-500 font-medium' : 'text-slate-400' }}">
                        {{ HbpLocale::t('hbp-contact.mail_' . $r['mail_status']) }}
                    </td>
                </tr>
                {% endforeach %}
            </tbody>
        </table>
        </div>
        {% endif %}
    </div>

    {% if count($rows) > 0 %}
    <div class="mt-4 flex flex-wrap items-center gap-2">
        {% if $filter !== 'spam' %}
        <button type="submit" name="action" value="spam"
                class="text-sm px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-900 transition-colors">
            {@ hbp-contact.bulk_spam @}
        </button>
        {% endif %}
        <button type="submit" name="action" value="delete" onclick="return confirm('{@ confirm_delete @}')"
                class="text-sm px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-600 text-white transition-colors">
            {@ hbp-contact.bulk_delete @}
        </button>
    </div>
    {% endif %}
</form>

<!-- Previous / next only: no total count -->
<div class="mt-6 flex items-center justify-between text-sm">
    <div>
        {% if $page > 1 %}<a href="{{ $base }}?status={{ $filter }}&page={{ $page - 1 }}" class="text-emerald-500 hover:underline">← {@ hbp-contact.newer @}</a>{% endif %}
    </div>
    <div>
        {% if $hasNext %}<a href="{{ $base }}?status={{ $filter }}&page={{ $page + 1 }}" class="text-emerald-500 hover:underline">{@ hbp-contact.older @} →</a>{% endif %}
    </div>
</div>

{% include 'admin/_layout_foot' %}
