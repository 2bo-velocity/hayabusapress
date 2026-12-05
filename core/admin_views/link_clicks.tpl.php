<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
$pageTitle = '{@ link_clicks @}';
$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$base = '/' . $adminPath . '/links/' . (int)$link['id'] . '/clicks';
?>
{% include 'admin/_layout_head' %}

<p class="text-sm mb-4"><a href="/{{ $adminPath }}/links" class="text-slate-500 hover:text-emerald-600">← {@ links @}</a></p>
<h2 class="text-xl font-bold mb-1">{@ link_clicks @} <span class="font-mono text-base">/go/<?= $e($link['alias']) ?></span></h2>
<p class="text-xs text-slate-500 mb-1 break-all"><?= $e($link['target_url']) ?></p>
<?php if (($link['note'] ?? '') !== ''): ?><p class="text-xs text-slate-500 mb-1"><?= $e($link['note']) ?></p><?php endif; ?>
<p class="text-xs text-slate-500 mb-6">{@ link_clicks_hint @}</p>
<?php if (!$clicksOn): ?>
<div class="mb-4 p-3 rounded-xl bg-slate-50 dark:bg-slate-900 text-slate-600 dark:text-slate-300 text-sm">{@ link_clicks_off @}</div>
<?php endif; ?>

<div class="flex flex-wrap items-center gap-3 mb-4">
    <a href="<?= $e($base . '?month=' . $prev) ?>" class="text-sm px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-900">← {@ link_clicks_prev @}</a>
    <form method="get" action="<?= $e($base) ?>">
        <select name="month" class="text-sm px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-xl dark:bg-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:border-emerald-500" onchange="this.form.submit()">
            <?php foreach ($months as $m): ?>
            <option value="<?= $e($m) ?>"<?= $m === $month ? ' selected' : '' ?>><?= $e($m) ?></option>
            <?php endforeach; ?>
            <?php if (!in_array($month, $months, true)): ?><option value="<?= $e($month) ?>" selected><?= $e($month) ?></option><?php endif; ?>
        </select>
        <noscript><button type="submit" class="text-sm px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-xl">{@ link_clicks_show @}</button></noscript>
    </form>
    <?php if ($next !== ''): ?>
    <a href="<?= $e($base . '?month=' . $next) ?>" class="text-sm px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-900">{@ link_clicks_next @} →</a>
    <?php endif; ?>
    <span class="flex-1"></span>
    <span class="text-sm">{@ link_clicks_total @} <span class="font-mono font-bold text-lg"><?= number_format($total) ?></span></span>
</div>

<div class="bg-white dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-2xl p-4">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-xs text-slate-500 text-left">
                <th class="py-1 pr-3 w-16 font-medium">{@ link_clicks_day @}</th>
                <th class="py-1 pr-3 w-20 text-right font-medium">{@ link_clicks_count @}</th>
                <th class="py-1"></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($days as $d => $n): $w = $n > 0 ? max(1, (int)round($n / $max * 100)) : 0; ?>
            <tr class="border-t border-slate-100 dark:border-slate-800<?= $d === $today ? ' font-medium' : '' ?>">
                <td class="py-1 pr-3 font-mono"><?= $e(substr($month, 5) . '/' . sprintf('%02d', $d)) ?></td>
                <td class="py-1 pr-3 text-right font-mono"><?= $n > 0 ? number_format($n) : '<span class="text-slate-300 dark:text-slate-700">0</span>' ?></td>
                <td class="py-1"><?php if ($w > 0): ?><div class="h-2 rounded bg-emerald-500" style="width: <?= $w ?>%"></div><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

{% include 'admin/_layout_foot' %}
