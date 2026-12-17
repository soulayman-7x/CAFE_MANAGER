<?php
declare(strict_types=1);
$locale = current_locale();
?>
<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('purchases/_tabs', ['activeTab' => 'prices']) ?>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.item')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.supplier')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.unit')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.min_price')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.last_price')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.max_price')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold"><?= e($locale === 'ar' ? $row['item_name_ar'] : $row['item_name_fr']) ?></div>
                                    <div class="text-xs text-ink-muted font-mono"><?= e($row['sku']) ?></div>
                                </td>
                                <td class="px-4 py-3 font-medium"><?= e($row['supplier_name']) ?> (<?= e($row['supplier_code']) ?>)</td>
                                <td class="px-4 py-3"><?= e($row['unit_symbol']) ?></td>
                                <td class="px-4 py-3 font-semibold text-status-success"><?= e((string) $row['min_unit_cost']) ?> DH</td>
                                <td class="px-4 py-3"><?= e((string) $row['last_unit_cost']) ?> DH</td>
                                <td class="px-4 py-3 text-ink-muted"><?= e((string) $row['max_unit_cost']) ?> DH</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
