<?php
declare(strict_types=1);
$f = $filters ?? [];
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $error]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('purchases/_tabs', ['activeTab' => 'orders']) ?>
        <?php if (auth()->can('purchasing.create')): ?>
            <a href="<?= e(app_url('/purchases/create')) ?>" class="btn-primary"><?= e(__('purchasing.new_po')) ?></a>
        <?php endif; ?>
    </div>

    <?php if (!empty($dueAlerts)): ?>
        <div class="card p-4 border-status-warning/40 bg-status-warning/5 space-y-2">
            <h2 class="text-sm font-bold text-status-warning">
                <?= e(__('purchasing.due_alerts_title')) ?> (<?= e((string) count($dueAlerts)) ?>)
            </h2>
            <ul class="space-y-1 text-xs text-ink-primary">
                <?php foreach (array_slice($dueAlerts, 0, 5) as $al): ?>
                    <li class="flex items-center justify-between gap-2">
                        <a href="<?= e(app_url('/purchases/invoices/' . (int) $al['id'])) ?>" class="font-semibold underline">
                            <?= e($al['invoice_number']) ?> — <?= e($al['supplier_name']) ?>
                        </a>
                        <span class="text-status-danger font-semibold">
                            <?= e((string) $al['due_date']) ?> (<?= e(money((string) $al['remaining_amount'])) ?>)
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="GET" action="<?= e(app_url('/purchases')) ?>" class="card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <select name="status" class="input-field">
            <option value=""><?= e(__('purchasing.all_statuses')) ?></option>
            <?php foreach (['draft', 'sent', 'partially_received', 'received', 'closed', 'cancelled'] as $st): ?>
                <option value="<?= e($st) ?>" <?= ($f['status'] ?? '') === $st ? 'selected' : '' ?>>
                    <?= e(__('purchasing.status_' . $st)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="supplier_id" class="input-field">
            <option value="">-- <?= e(__('purchasing.supplier')) ?> --</option>
            <?php foreach ($suppliers as $sup): ?>
                <option value="<?= e((string) $sup['id']) ?>" <?= ((int) ($f['supplier_id'] ?? 0)) === (int) $sup['id'] ? 'selected' : '' ?>>
                    <?= e($sup['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-secondary"><?= e(__('admin.filter')) ?></button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.po_number')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.supplier')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.order_date')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.total')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $po): ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold"><?= e($po['order_number']) ?></td>
                                <td class="px-4 py-3 font-medium"><?= e($po['supplier_name']) ?></td>
                                <td class="px-4 py-3 text-xs text-ink-muted"><?= e((string) $po['order_date']) ?></td>
                                <td class="px-4 py-3 text-xs font-semibold"><?= e(__('purchasing.status_' . $po['status'])) ?></td>
                                <td class="px-4 py-3 font-semibold"><?= e(money((string) $po['total'])) ?></td>
                                <td class="px-4 py-3 text-end">
                                    <a href="<?= e(app_url('/purchases/' . (int) $po['id'])) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                        <?= e(__('purchasing.open')) ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
