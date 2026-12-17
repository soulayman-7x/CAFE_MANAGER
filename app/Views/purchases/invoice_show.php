<?php
declare(strict_types=1);
$remaining = \App\Helpers\Money::sub(\App\Helpers\Money::sub((string) $invoice['total'], (string) $invoice['paid_amount'], 2), (string) $invoice['credited_amount'], 2);
$canPay = \App\Helpers\Money::isPositive($remaining, 2) && $invoice['status'] !== 'voided' && auth()->can('purchasing.pay');
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('purchases/_tabs', ['activeTab' => 'invoices']) ?>
        <a href="<?= e(app_url('/purchases/invoices')) ?>" class="btn-secondary"><?= e(__('purchasing.back')) ?></a>
    </div>

    <div class="card p-5 grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
        <div>
            <div class="text-xs text-ink-muted"><?= e(__('purchasing.invoice_number')) ?></div>
            <div class="font-mono font-bold"><?= e($invoice['invoice_number']) ?></div>
            <div class="text-xs text-ink-muted"><?= e($invoice['supplier_name']) ?></div>
        </div>
        <div>
            <div class="text-xs text-ink-muted"><?= e(__('purchasing.total')) ?></div>
            <div class="font-bold"><?= e(money((string) $invoice['total'])) ?></div>
        </div>
        <div>
            <div class="text-xs text-ink-muted"><?= e(__('purchasing.paid_amount')) ?> / <?= e(__('purchasing.credited_amount')) ?></div>
            <div class="font-semibold"><?= e(money((string) $invoice['paid_amount'])) ?> / <?= e(money((string) $invoice['credited_amount'])) ?></div>
        </div>
        <div>
            <div class="text-xs text-ink-muted"><?= e(__('purchasing.remaining_amount')) ?></div>
            <div class="font-bold text-status-danger"><?= e(money($remaining)) ?></div>
        </div>
    </div>

    <?php if ($canPay): ?>
        <form method="POST" action="<?= e(app_url('/purchases/invoices/' . (int) $invoice['id'] . '/pay')) ?>" class="card p-5 space-y-4">
            <?= csrf_field() ?>
            <h2 class="text-sm font-bold text-ink-primary"><?= e(__('purchasing.record_payment')) ?></h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.amount')) ?></label>
                    <input type="text" name="amount" required class="input-field" value="<?= e($remaining) ?>">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.payment_method')) ?></label>
                    <select name="payment_method" required class="input-field">
                        <?php foreach (['cash', 'bank_transfer', 'check', 'card', 'other'] as $pm): ?>
                            <option value="<?= e($pm) ?>"><?= e(__('purchasing.method_' . $pm)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.reference')) ?></label>
                    <input type="text" name="reference" class="input-field">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.notes')) ?></label>
                    <input type="text" name="notes" class="input-field">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary"><?= e(__('purchasing.record_payment')) ?></button>
            </div>
        </form>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <div class="px-4 py-3 border-b border-line-border font-bold text-sm"><?= e(__('purchasing.payments_history')) ?></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-2 text-start"><?= e(__('purchasing.payment_number')) ?></th>
                        <th class="px-4 py-2 text-start"><?= e(__('purchasing.payment_method')) ?></th>
                        <th class="px-4 py-2 text-start"><?= e(__('purchasing.amount')) ?></th>
                        <th class="px-4 py-2 text-start"><?= e(__('purchasing.reference')) ?></th>
                        <th class="px-4 py-2 text-start"><?= e(__('purchasing.paid_at')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td class="px-4 py-2 font-mono text-xs font-semibold"><?= e($p['payment_number']) ?></td>
                                <td class="px-4 py-2"><?= e(__('purchasing.method_' . $p['payment_method'])) ?></td>
                                <td class="px-4 py-2 font-semibold"><?= e(money((string) $p['amount'])) ?></td>
                                <td class="px-4 py-2 text-xs text-ink-muted"><?= e((string) ($p['reference'] ?? '-')) ?></td>
                                <td class="px-4 py-2 text-xs text-ink-muted"><?= e(format_datetime((string) $p['paid_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
