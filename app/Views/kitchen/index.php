<?php
declare(strict_types=1);

$station = $board['station'];
$payload = [
    'station' => $station,
    'version' => $board['version'],
    'thresholds' => $board['thresholds'],
    'tickets' => $board['tickets'],
    'pollUrl' => app_url('/api/kitchen/' . $station['station_key']),
    'apiBase' => app_url('/api/kitchen'),
    'canCancel' => auth()->can('kitchen.cancel'),
    'canReopen' => auth()->can('kitchen.reopen'),
    'i18n' => [
        'noTickets' => __('kitchen.no_tickets'),
        'waitingTime' => __('kitchen.waiting_time'),
        'table' => __('kitchen.table'),
        'takeaway' => __('kitchen.takeaway'),
        'delivery' => __('kitchen.delivery'),
        'start' => __('kitchen.start'),
        'ready' => __('kitchen.ready'),
        'served' => __('kitchen.served'),
        'cancelItem' => __('kitchen.cancel_item'),
        'reopenItem' => __('kitchen.reopen_item'),
        'cancelReason' => __('kitchen.cancel_reason'),
        'updated' => __('kitchen.updated'),
        'statusPending' => __('kitchen.status_pending'),
        'statusPreparing' => __('kitchen.status_preparing'),
        'statusReady' => __('kitchen.status_ready'),
        'statusServed' => __('kitchen.status_served'),
        'statusCancelled' => __('kitchen.status_cancelled'),
        'ticketPending' => __('kitchen.ticket_status_pending'),
        'ticketPreparing' => __('kitchen.ticket_status_preparing'),
        'ticketReady' => __('kitchen.ticket_status_ready'),
        'ticketServed' => __('kitchen.ticket_status_served'),
        'ticketCancelled' => __('kitchen.ticket_status_cancelled'),
        'minutes' => current_locale() === 'ar' ? 'د' : 'min',
    ],
];
$kitchenJson = json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<section id="kitchen-screen" class="space-y-4" data-kitchen>
    <div class="card p-4 sm:p-5 no-print">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-sm font-bold text-ink-primary"><?= e(__('kitchen.screen_title')) ?></p>
                <h2 class="mt-1 text-xl font-bold text-brand-primary"><?= e(current_locale() === 'fr' ? $station['name_fr'] : $station['name_ar']) ?></h2>
            </div>
            <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="<?= e(__('nav.kitchen')) ?>">
                <?php foreach ($stations as $item): ?>
                    <a href="<?= e(app_url('/kitchen/' . $item['station_key'])) ?>"
                       class="<?= $item['station_key'] === $station['station_key'] ? 'btn-primary' : 'btn-secondary' ?> shrink-0 min-h-[42px] px-3 py-2 text-xs">
                        <?= e(current_locale() === 'fr' ? $item['name_fr'] : $item['name_ar']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>

    <div id="kitchen-tickets" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-live="polite"></div>
    <p id="kitchen-empty" class="card hidden p-10 text-center text-sm text-ink-muted"><?= e(__('kitchen.no_tickets')) ?></p>
</section>

<div id="kitchen-cancel-modal" class="fixed inset-0 z-50 hidden items-end bg-ink-primary/40 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="kitchen-cancel-title">
    <div class="w-full rounded-t-xl bg-surface-card p-5 sm:max-w-md sm:rounded-xl">
        <div class="flex items-center justify-between border-b border-line-border pb-3"><h2 id="kitchen-cancel-title" class="text-base font-bold text-ink-primary"><?= e(__('kitchen.cancel_item')) ?></h2><button id="kitchen-cancel-close" type="button" class="btn-secondary min-h-[38px] px-3 py-1.5 text-xs" aria-label="<?= e(__('common.close')) ?>">&times;</button></div>
        <label class="mt-4 block"><span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('kitchen.cancel_reason')) ?></span><input id="kitchen-cancel-reason" type="text" class="input-field" maxlength="500"></label>
        <div class="mt-5 flex gap-3"><button id="kitchen-cancel-submit" type="button" class="btn-danger flex-1"><?= e(__('kitchen.cancel_item')) ?></button><button id="kitchen-cancel-dismiss" type="button" class="btn-secondary"><?= e(__('common.cancel')) ?></button></div>
    </div>
</div>

<script id="kitchen-data" type="application/json"><?= $kitchenJson ?></script>
