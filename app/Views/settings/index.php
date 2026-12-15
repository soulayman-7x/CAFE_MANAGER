<?php
declare(strict_types=1);
$errors = validation_errors();
$s = $settings ?? [];
?>
<section class="space-y-6 max-w-4xl">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="space-y-2">
            <?php foreach ($errors as $fieldErrors): ?>
                <?php foreach ($fieldErrors as $msg): ?>
                    <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $msg]) ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('/settings')) ?>" class="card p-6 space-y-5" data-submit-once="1">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="cafe_name" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.cafe_name')) ?></label>
                <input id="cafe_name" name="cafe_name" type="text" class="input-field" value="<?= e($s['cafe_name'] ?? '') ?>" required>
            </div>

            <div>
                <label for="default_locale" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.default_locale')) ?></label>
                <select id="default_locale" name="default_locale" class="input-field">
                    <option value="ar" <?= ($s['default_locale'] ?? 'ar') === 'ar' ? 'selected' : '' ?>><?= e(__('common.language_ar')) ?></option>
                    <option value="fr" <?= ($s['default_locale'] ?? 'ar') === 'fr' ? 'selected' : '' ?>><?= e(__('common.language_fr')) ?></option>
                </select>
            </div>

            <div>
                <label for="currency" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.currency')) ?></label>
                <input id="currency" name="currency" type="text" class="input-field" value="<?= e($s['currency'] ?? 'MAD') ?>" readonly>
            </div>

            <div>
                <label for="currency_symbol" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.currency_symbol')) ?></label>
                <input id="currency_symbol" name="currency_symbol" type="text" class="input-field" value="<?= e($s['currency_symbol'] ?? 'DH') ?>" required maxlength="10">
            </div>

            <div>
                <label for="tax_rate" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.tax_rate')) ?></label>
                <input id="tax_rate" name="tax_rate" type="text" class="input-field" value="<?= e($s['tax_rate'] ?? '0.00') ?>" required>
            </div>

            <div>
                <label for="tax_mode" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.tax_mode')) ?></label>
                <select id="tax_mode" name="tax_mode" class="input-field">
                    <option value="inclusive" <?= ($s['tax_mode'] ?? 'inclusive') === 'inclusive' ? 'selected' : '' ?>><?= e(__('admin.tax_mode_inclusive')) ?></option>
                    <option value="exclusive" <?= ($s['tax_mode'] ?? 'inclusive') === 'exclusive' ? 'selected' : '' ?>><?= e(__('admin.tax_mode_exclusive')) ?></option>
                </select>
            </div>

            <div>
                <label for="shift_mode" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.shift_mode')) ?></label>
                <select id="shift_mode" name="shift_mode" class="input-field">
                    <option value="per_cashier" <?= ($s['shift_mode'] ?? 'per_cashier') === 'per_cashier' ? 'selected' : '' ?>><?= e(__('admin.shift_mode_per_cashier')) ?></option>
                    <option value="shared_register" <?= ($s['shift_mode'] ?? 'per_cashier') === 'shared_register' ? 'selected' : '' ?>><?= e(__('admin.shift_mode_shared_register')) ?></option>
                </select>
            </div>

            <div>
                <label for="negative_stock_policy" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.negative_stock_policy')) ?></label>
                <select id="negative_stock_policy" name="negative_stock_policy" class="input-field">
                    <option value="block" <?= ($s['negative_stock_policy'] ?? 'block') === 'block' ? 'selected' : '' ?>><?= e(__('admin.policy_block')) ?></option>
                    <option value="warn" <?= ($s['negative_stock_policy'] ?? 'block') === 'warn' ? 'selected' : '' ?>><?= e(__('admin.policy_warn')) ?></option>
                    <option value="allow" <?= ($s['negative_stock_policy'] ?? 'block') === 'allow' ? 'selected' : '' ?>><?= e(__('admin.policy_allow')) ?></option>
                </select>
            </div>

            <div>
                <label for="stock_deduction_timing" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.stock_deduction_timing')) ?></label>
                <select id="stock_deduction_timing" name="stock_deduction_timing" class="input-field">
                    <option value="on_confirm" <?= ($s['stock_deduction_timing'] ?? 'on_confirm') === 'on_confirm' ? 'selected' : '' ?>><?= e(__('admin.deduct_on_confirm')) ?></option>
                    <option value="on_payment" <?= ($s['stock_deduction_timing'] ?? 'on_confirm') === 'on_payment' ? 'selected' : '' ?>><?= e(__('admin.deduct_on_payment')) ?></option>
                </select>
            </div>

            <div class="flex items-center gap-2 pt-5">
                <input id="tax_enabled" name="tax_enabled" type="checkbox" value="1" class="w-5 h-5" <?= ($s['tax_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <label for="tax_enabled" class="text-sm font-semibold text-ink-primary"><?= e(__('admin.tax_enabled')) ?></label>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="receipt_header" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.receipt_header')) ?></label>
                <textarea id="receipt_header" name="receipt_header" rows="2" class="input-field"><?= e($s['receipt_header'] ?? '') ?></textarea>
            </div>
            <div>
                <label for="receipt_footer" class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('admin.receipt_footer')) ?></label>
                <textarea id="receipt_footer" name="receipt_footer" rows="2" class="input-field"><?= e($s['receipt_footer'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>
</section>
