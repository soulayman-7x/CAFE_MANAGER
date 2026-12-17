<?php
declare(strict_types=1);
$locale = current_locale();
$st = (string) $po['status'];
$canReceive = in_array($st, ['sent', 'partially_received'], true) && auth()->can('purchasing.receive');
$canReturn = in_array($st, ['partially_received', 'received', 'closed'], true) && auth()->can('purchasing.receive');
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
        <a href="<?= e(app_url('/purchases')) ?>" class="btn-secondary"><?= e(__('purchasing.back')) ?></a>
    </div>

    <div class="card p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="text-base font-bold font-mono text-ink-primary"><?= e($po['order_number']) ?></div>
            <div class="text-sm text-ink-muted"><?= e($po['supplier_name']) ?> (<?= e($po['supplier_code']) ?>) — <?= e((string) $po['order_date']) ?></div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?= \Core\Response::partial('components/badge', [
                'tone' => $st === 'received' || $st === 'closed' ? 'success' : ($st === 'cancelled' ? 'danger' : 'warning'),
                'label' => __('purchasing.status_' . $st),
            ]) ?>
            <span class="font-bold text-ink-primary"><?= e(money((string) $po['total'])) ?></span>

            <?php if ($st === 'draft' && auth()->can('purchasing.create')): ?>
                <form method="POST" action="<?= e(app_url('/purchases/' . (int) $po['id'] . '/send')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-primary text-xs"><?= e(__('purchasing.send_po')) ?></button>
                </form>
            <?php endif; ?>
            <?php if (in_array($st, ['received', 'partially_received'], true) && auth()->can('purchasing.create')): ?>
                <form method="POST" action="<?= e(app_url('/purchases/' . (int) $po['id'] . '/close')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-secondary text-xs"><?= e(__('purchasing.close_po')) ?></button>
                </form>
            <?php endif; ?>
            <?php if (in_array($st, ['draft', 'sent'], true) && auth()->can('purchasing.create')): ?>
                <form method="POST" action="<?= e(app_url('/purchases/' . (int) $po['id'] . '/cancel')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-secondary text-xs text-status-danger"><?= e(__('purchasing.cancel_po')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.item')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.qty_ordered')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.qty_received')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.qty_remaining')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.unit_cost')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.total')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php foreach ($items as $line): ?>
                        <?php $rem = \App\Helpers\Money::sub((string) $line['quantity_ordered'], (string) $line['quantity_received'], 3); ?>
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold"><?= e($locale === 'ar' ? $line['item_name_ar'] : $line['item_name_fr']) ?></div>
                                <div class="text-xs font-mono text-ink-muted"><?= e($line['sku']) ?></div>
                            </td>
                            <td class="px-4 py-3"><?= e((string) $line['quantity_ordered']) ?> <?= e($line['unit_symbol']) ?></td>
                            <td class="px-4 py-3 font-medium"><?= e((string) $line['quantity_received']) ?> <?= e($line['unit_symbol']) ?></td>
                            <td class="px-4 py-3 font-semibold"><?= e($rem) ?> <?= e($line['unit_symbol']) ?></td>
                            <td class="px-4 py-3"><?= e((string) $line['unit_cost']) ?> DH</td>
                            <td class="px-4 py-3 font-semibold"><?= e(money((string) $line['line_total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($canReceive): ?>
        <form method="POST" action="<?= e(app_url('/purchases/' . (int) $po['id'] . '/receive')) ?>" class="card p-5 space-y-4">
            <?= csrf_field() ?>
            <h2 class="text-sm font-bold text-ink-primary"><?= e(__('purchasing.receive_goods')) ?></h2>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.location')) ?></label>
                    <select name="location_id" class="input-field">
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= e((string) $loc['id']) ?>"><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.supplier_reference')) ?></label>
                    <input type="text" name="supplier_reference" class="input-field">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.due_date')) ?></label>
                    <input type="date" name="due_date" class="input-field">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-ink-primary pt-5">
                    <input type="checkbox" name="create_invoice" value="1" checked>
                    <span><?= e(__('purchasing.create_invoice_auto')) ?></span>
                </label>
            </div>

            <div class="overflow-x-auto border border-line-border rounded-lg">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.item')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.qty_received')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.unit_cost')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.batch_code')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.expiry_date')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-border">
                        <?php foreach ($items as $line): ?>
                            <?php $rem = \App\Helpers\Money::sub((string) $line['quantity_ordered'], (string) $line['quantity_received'], 3); ?>
                            <?php if (!\App\Helpers\Money::isPositive($rem, 3)) {
                                continue;
                            } ?>
                            <tr>
                                <td class="px-3 py-2 font-medium"><?= e($line['sku']) ?> (<?= e($rem) ?> <?= e($line['unit_symbol']) ?>)</td>
                                <td class="px-3 py-2"><input type="text" name="receive_qty[<?= e((string) $line['id']) ?>]" class="input-field" value="<?= e($rem) ?>"></td>
                                <td class="px-3 py-2"><input type="text" name="receive_cost[<?= e((string) $line['id']) ?>]" class="input-field" value="<?= e((string) $line['unit_cost']) ?>"></td>
                                <td class="px-3 py-2"><input type="text" name="receive_batch[<?= e((string) $line['id']) ?>]" class="input-field"></td>
                                <td class="px-3 py-2"><input type="date" name="receive_expiry[<?= e((string) $line['id']) ?>]" class="input-field"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary"><?= e(__('purchasing.receive_goods')) ?></button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($canReturn): ?>
        <form method="POST" action="<?= e(app_url('/purchases/' . (int) $po['id'] . '/return')) ?>" class="card p-5 space-y-4">
            <?= csrf_field() ?>
            <h2 class="text-sm font-bold text-status-danger"><?= e(__('purchasing.return_goods')) ?></h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.item')) ?></label>
                    <select name="inventory_item_id" required class="input-field">
                        <?php foreach ($items as $line): ?>
                            <option value="<?= e((string) $line['inventory_item_id']) ?>"><?= e($line['sku']) ?> — <?= e($locale === 'ar' ? $line['item_name_ar'] : $line['item_name_fr']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.unit')) ?></label>
                    <select name="unit_id" required class="input-field">
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e((string) $u['id']) ?>"><?= e($u['symbol']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.location')) ?></label>
                    <select name="location_id" class="input-field">
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= e((string) $loc['id']) ?>"><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_fr']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.qty_ordered')) ?></label>
                    <input type="text" name="quantity" required class="input-field" value="1.000">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.unit_cost')) ?></label>
                    <input type="text" name="unit_cost" required class="input-field" value="<?= e((string) ($items[0]['unit_cost'] ?? '0.0000')) ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.invoice_number')) ?></label>
                    <select name="supplier_invoice_id" class="input-field">
                        <option value="">--</option>
                        <?php foreach ($invoices as $inv): ?>
                            <option value="<?= e((string) $inv['id']) ?>"><?= e($inv['invoice_number']) ?> (<?= e(money((string) $inv['total'])) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.return_reason')) ?></label>
                    <input type="text" name="reason" required class="input-field">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-secondary text-xs text-status-danger"><?= e(__('purchasing.return_goods')) ?></button>
            </div>
        </form>
    <?php endif; ?>

    <?php if (!empty($receipts) || !empty($returns)): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="card p-4 space-y-2">
                <h3 class="text-sm font-bold text-ink-primary"><?= e(__('purchasing.receipts_history')) ?></h3>
                <?php if (empty($receipts)): ?>
                    <p class="text-xs text-ink-muted"><?= e(__('common.no_data')) ?></p>
                <?php else: ?>
                    <ul class="space-y-1 text-xs">
                        <?php foreach ($receipts as $gr): ?>
                            <li class="flex justify-between">
                                <span class="font-mono font-semibold"><?= e($gr['receipt_number']) ?></span>
                                <span class="text-ink-muted"><?= e(format_datetime((string) $gr['received_at'])) ?> — <?= e($gr['received_by_name']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="card p-4 space-y-2">
                <h3 class="text-sm font-bold text-ink-primary"><?= e(__('purchasing.returns_history')) ?></h3>
                <?php if (empty($returns)): ?>
                    <p class="text-xs text-ink-muted"><?= e(__('common.no_data')) ?></p>
                <?php else: ?>
                    <ul class="space-y-1 text-xs">
                        <?php foreach ($returns as $ret): ?>
                            <li class="flex justify-between">
                                <span class="font-mono font-semibold"><?= e($ret['return_number']) ?> (<?= e(money((string) $ret['total_amount'])) ?>)</span>
                                <span class="text-ink-muted"><?= e($ret['reason']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
