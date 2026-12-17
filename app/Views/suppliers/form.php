<?php
declare(strict_types=1);
$isEdit = !empty($supplier);
$actionUrl = $isEdit ? app_url('/suppliers/' . (int) $supplier['id'] . '/update') : app_url('/suppliers/store');
?>
<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('purchases/_tabs', ['activeTab' => 'suppliers']) ?>
        <a href="<?= e(app_url('/suppliers')) ?>" class="btn-secondary"><?= e(__('purchasing.back')) ?></a>
    </div>

    <form method="POST" action="<?= e($actionUrl) ?>" class="card p-6 space-y-5">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.code')) ?></label>
                <input type="text" name="code" required class="input-field" value="<?= e((string) ($supplier['code'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.name')) ?></label>
                <input type="text" name="name" required class="input-field" value="<?= e((string) ($supplier['name'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.contact_person')) ?></label>
                <input type="text" name="contact_person" class="input-field" value="<?= e((string) ($supplier['contact_person'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.phone')) ?></label>
                <input type="text" name="phone" class="input-field" value="<?= e((string) ($supplier['phone'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.email')) ?></label>
                <input type="email" name="email" class="input-field" value="<?= e((string) ($supplier['email'] ?? '')) ?>">
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.tax_id')) ?></label>
                <input type="text" name="tax_id" class="input-field" value="<?= e((string) ($supplier['tax_id'] ?? '')) ?>">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.address')) ?></label>
                <input type="text" name="address" class="input-field" value="<?= e((string) ($supplier['address'] ?? '')) ?>">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-ink-muted mb-1"><?= e(__('purchasing.notes')) ?></label>
                <textarea name="notes" rows="2" class="input-field"><?= e((string) ($supplier['notes'] ?? '')) ?></textarea>
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-ink-primary">
            <input type="checkbox" name="is_active" value="1" <?= !$isEdit || !empty($supplier['is_active']) ? 'checked' : '' ?>>
            <span><?= e(__('common.active')) ?></span>
        </label>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary"><?= e(__('common.save')) ?></button>
        </div>
    </form>
</section>
