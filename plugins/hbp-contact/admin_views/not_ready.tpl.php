<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// AGPLv3 with the HayabusaPress Plugin & Theme Exception; see LICENSE
$pageTitle = '{@ hbp-contact.inbox @}';
?>
{% include 'admin/_layout_head' %}

<h2 class="text-xl font-bold mb-6">{@ hbp-contact.inbox @}</h2>

<div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400 text-sm space-y-2">
    <p>{@ hbp-contact.not_ready @}</p>
    <p>{@ hbp-contact.not_ready_fix @}</p>
</div>

{% include 'admin/_layout_foot' %}
