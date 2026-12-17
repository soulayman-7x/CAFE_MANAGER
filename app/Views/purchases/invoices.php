<?php
declare(strict_types=1);
$f = $filters ?? [];
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('purchases/_tabs', ['activeTab' => 'invoices']) ?>
    </div>

    <?php if (auth()->can('purchasing.create')): ?>
        <form method="POST" action="<?= e(app_url('/purchases/invoices/store')) ?>" class="card p-4 grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.supplier')) ?></label>
                <select name="supplier_id" required class="input-field">
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?= e((string) $sup['id']) ?>"><?= e($sup['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.subtotal')) ?></label>
                <input type="text" name="subtotal" required class="input-field" placeholder="0.00">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.tax_amount')) ?></label>
                <input type="text" name="tax_amount" class="input-field" value="0.00">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.due_date')) ?></label>
                <input type="date" name="due_date" class="input-field">
            </div>
            <button type="submit" class="btn-secondary text-xs"><?= e(__('purchasing.create_manual_invoice')) ?></button>
        </form>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.invoice_number')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.supplier')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.due_date')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.total')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.paid_amount')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.remaining_amount')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <?php $rem = \App\Helpers\Money::sub(\App\Helpers\Money::sub((string) $inv['total'], (string) $inv['paid_amount'], 2), (string) $inv['credited_amount'], 2); ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold"><?= e($inv['invoice_number']) ?></td>
                                <td class="px-4 py-3"><?= e($inv['supplier_name']) ?></td>
                                <td class="px-4 py-3 text-xs text-ink-muted"><?= e((string) ($inv['due_date'] ?? '-')) ?></td>
                                <td class="px-4 py-3 font-semibold"><?= e(money((string) $inv['total'])) ?></td>
                                <td class="px-4 py-3"><?= e(money((string) $inv['paid_amount'])) ?></td>
                                <td class="px-4 py-3 font-semibold"><?= e(money($rem)) ?></td>
                                <td class="px-4 py-3 text-xs font-semibold"><?= e(__('purchasing.inv_' . $inv['status'])) ?></td>
                                <td class="px-4 py-3 text-end">
                                    <a href="<?= e(app_url('/purchases/invoices/' . (int) $inv['id'])) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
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
