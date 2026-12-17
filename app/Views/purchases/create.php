<?php
declare(strict_types=1);
$locale = current_locale();
?>
<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('purchases/_tabs', ['activeTab' => 'orders']) ?>
        <a href="<?= e(app_url('/purchases')) ?>" class="btn-secondary"><?= e(__('purchasing.back')) ?></a>
    </div>

    <form method="POST" action="<?= e(app_url('/purchases/store')) ?>" class="card p-6 space-y-6">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.supplier')) ?></label>
                <select name="supplier_id" required class="input-field">
                    <option value="">--</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?= e((string) $sup['id']) ?>"><?= e($sup['code']) ?> — <?= e($sup['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.order_date')) ?></label>
                <input type="date" name="order_date" class="input-field" value="<?= e(gmdate('Y-m-d')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.expected_date')) ?></label>
                <input type="date" name="expected_date" class="input-field">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.notes')) ?></label>
                <input type="text" name="notes" class="input-field">
            </div>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-ink-primary"><?= e(__('purchasing.item')) ?></h2>
                <button type="button" id="add-po-line-btn" class="btn-secondary text-xs"><?= e(__('purchasing.add_line')) ?></button>
            </div>

            <div class="overflow-x-auto border border-line-border rounded-lg">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.item')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.unit')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.qty_ordered')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.unit_cost')) ?></th>
                            <th class="px-3 py-2 text-start"><?= e(__('purchasing.tax_rate')) ?></th>
                            <th class="px-3 py-2 text-end"><?= e(__('common.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody id="po-lines-body" class="divide-y divide-line-border">
                        <tr>
                            <td class="px-3 py-2">
                                <select name="line_item_id[]" required class="input-field">
                                    <option value="">--</option>
                                    <?php foreach ($items as $it): ?>
                                        <option value="<?= e((string) $it['id']) ?>"><?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="px-3 py-2">
                                <select name="line_unit_id[]" required class="input-field">
                                    <?php foreach ($units as $u): ?>
                                        <option value="<?= e((string) $u['id']) ?>"><?= e($u['symbol']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="px-3 py-2"><input type="text" name="line_quantity[]" required class="input-field" value="1.000"></td>
                            <td class="px-3 py-2"><input type="text" name="line_unit_cost[]" required class="input-field" value="0.0000"></td>
                            <td class="px-3 py-2"><input type="text" name="line_tax_rate[]" class="input-field" value="0.00"></td>
                            <td class="px-3 py-2 text-end">
                                <button type="button" class="btn-secondary px-2.5 py-1 text-xs remove-po-line-btn"><?= e(__('purchasing.remove_line')) ?></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <template id="po-line-template">
            <tr>
                <td class="px-3 py-2">
                    <select name="line_item_id[]" required class="input-field">
                        <option value="">--</option>
                        <?php foreach ($items as $it): ?>
                            <option value="<?= e((string) $it['id']) ?>"><?= e($it['sku']) ?> — <?= e($locale === 'ar' ? $it['name_ar'] : $it['name_fr']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td class="px-3 py-2">
                    <select name="line_unit_id[]" required class="input-field">
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e((string) $u['id']) ?>"><?= e($u['symbol']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td class="px-3 py-2"><input type="text" name="line_quantity[]" required class="input-field" value="1.000"></td>
                <td class="px-3 py-2"><input type="text" name="line_unit_cost[]" required class="input-field" value="0.0000"></td>
                <td class="px-3 py-2"><input type="text" name="line_tax_rate[]" class="input-field" value="0.00"></td>
                <td class="px-3 py-2 text-end">
                    <button type="button" class="btn-secondary px-2.5 py-1 text-xs remove-po-line-btn"><?= e(__('purchasing.remove_line')) ?></button>
                </td>
            </tr>
        </template>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>
</section>
