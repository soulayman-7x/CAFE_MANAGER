<?php
declare(strict_types=1);
$f = $filters ?? [];
$pages = max(1, (int) ceil(($total ?? 0) / max(1, $perPage ?? 25)));
$statusTone = static fn (string $status): string => match ($status) { 'completed', 'paid' => 'success', 'held', 'partial' => 'warning', 'cancelled', 'refunded' => 'danger', default => 'primary' };
?>
<section class="space-y-5">
    <?php if (!empty($success)): ?><?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?><?php endif; ?>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-muted"><?= e(__('pos.order_history')) ?></p>
        <?php if (auth()->can('pos.access')): ?><a href="<?= e(app_url('/pos')) ?>" class="btn-primary"><?= e(__('pos.new_order')) ?></a><?php endif; ?>
    </div>
    <form method="GET" action="<?= e(app_url('/orders')) ?>" class="card grid grid-cols-1 gap-3 p-4 sm:grid-cols-4">
        <input name="q" type="search" value="<?= e($f['q'] ?? '') ?>" class="input-field" placeholder="<?= e(__('common.search')) ?>">
        <select name="status" class="input-field"><option value=""><?= e(__('pos.status')) ?></option><?php foreach (['open','held','confirmed','completed','cancelled'] as $status): ?><option value="<?= e($status) ?>" <?= ($f['status'] ?? '') === $status ? 'selected' : '' ?>><?= e(__('pos.status_' . $status)) ?></option><?php endforeach; ?></select>
        <select name="payment_status" class="input-field"><option value=""><?= e(__('pos.payment_status')) ?></option><?php foreach (['unpaid','partial','paid','refunded'] as $status): ?><option value="<?= e($status) ?>" <?= ($f['payment_status'] ?? '') === $status ? 'selected' : '' ?>><?= e(__('pos.pay_status_' . $status)) ?></option><?php endforeach; ?></select>
        <button type="submit" class="btn-secondary"><?= e(__('admin.filter')) ?></button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full text-sm text-start"><thead class="border-b border-line-border bg-surface-bg text-xs font-semibold text-ink-muted"><tr><th class="px-4 py-3 text-start"><?= e(__('pos.order_number')) ?></th><th class="px-4 py-3 text-start"><?= e(__('pos.table')) ?></th><th class="px-4 py-3 text-start"><?= e(__('pos.cashier')) ?></th><th class="px-4 py-3 text-start"><?= e(__('pos.status')) ?></th><th class="px-4 py-3 text-start"><?= e(__('pos.payment_status')) ?></th><th class="px-4 py-3 text-end"><?= e(__('pos.total')) ?></th><th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th></tr></thead>
        <tbody class="divide-y divide-line-border">
        <?php if (empty($items)): ?><tr><td colspan="7" class="px-4 py-10 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td></tr><?php endif; ?>
        <?php foreach ($items as $item): ?><tr><td class="px-4 py-3"><p class="font-bold text-ink-primary"><?= e($item['order_number']) ?></p><p class="text-xs text-ink-muted"><?= e(format_datetime((string) $item['created_at'])) ?></p></td><td class="px-4 py-3 text-ink-muted"><?= e($item['table_number'] ?? __('pos.no_table')) ?></td><td class="px-4 py-3 text-ink-muted"><?= e($item['cashier_name']) ?></td><td class="px-4 py-3"><?= \Core\Response::partial('components/badge', ['tone' => $statusTone((string) $item['status']), 'label' => __('pos.status_' . $item['status'])]) ?></td><td class="px-4 py-3"><?= \Core\Response::partial('components/badge', ['tone' => $statusTone((string) $item['payment_status']), 'label' => __('pos.pay_status_' . $item['payment_status'])]) ?></td><td class="px-4 py-3 text-end font-bold"><?= e(money((string) $item['total'])) ?></td><td class="px-4 py-3 text-end"><a class="btn-secondary min-h-[36px] px-3 py-1.5 text-xs" href="<?= e(app_url('/orders/' . (int) $item['id'])) ?>"><?= e(__('pos.view_order')) ?></a></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <?php if ($pages > 1): ?><nav class="flex items-center justify-between gap-3" aria-label="<?= e(__('pos.order_history')) ?>"><?php $previous = max(1, $page - 1); $next = min($pages, $page + 1); $query = static function (int $target) use ($f): string { return http_build_query(array_filter(['page' => $target, 'q' => $f['q'] ?? null, 'status' => $f['status'] ?? null, 'payment_status' => $f['payment_status'] ?? null], static fn ($v): bool => $v !== null && $v !== '')); }; ?><a class="btn-secondary <?= $page <= 1 ? 'pointer-events-none opacity-50' : '' ?>" href="<?= e(app_url('/orders?' . $query($previous))) ?>"><?= e(__('pos.pagination_previous')) ?></a><span class="text-sm text-ink-muted"><?= e(__('pos.page_of', ['page' => $page, 'pages' => $pages])) ?></span><a class="btn-secondary <?= $page >= $pages ? 'pointer-events-none opacity-50' : '' ?>" href="<?= e(app_url('/orders?' . $query($next))) ?>"><?= e(__('pos.pagination_next')) ?></a></nav><?php endif; ?>
</section>
