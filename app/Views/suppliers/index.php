<?php
declare(strict_types=1);
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'error', 'message' => $error]) ?>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <?= \Core\Response::partial('purchases/_tabs', ['activeTab' => 'suppliers']) ?>
        <?php if (auth()->can('suppliers.manage')): ?>
            <a href="<?= e(app_url('/suppliers/create')) ?>" class="btn-primary"><?= e(__('purchasing.add_supplier')) ?></a>
        <?php endif; ?>
    </div>

    <form method="GET" action="<?= e(app_url('/suppliers')) ?>" class="card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <input name="q" type="text" class="input-field sm:col-span-2" value="<?= e($search ?? '') ?>" placeholder="<?= e(__('common.search')) ?>">
        <button type="submit" class="btn-secondary"><?= e(__('admin.filter')) ?></button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.code')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.name')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.contact_person')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.phone')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('purchasing.outstanding_balance')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($suppliers)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ink-muted"><?= e(__('common.no_data')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $sup): ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs"><?= e($sup['code']) ?></td>
                                <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($sup['name']) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e((string) ($sup['contact_person'] ?? '-')) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e((string) ($sup['phone'] ?? '-')) ?></td>
                                <td class="px-4 py-3 font-semibold"><?= e(money((string) $sup['outstanding_balance'])) ?></td>
                                <td class="px-4 py-3">
                                    <?= \Core\Response::partial('components/badge', [
                                        'tone' => !empty($sup['is_active']) ? 'success' : 'neutral',
                                        'label' => !empty($sup['is_active']) ? __('common.active') : __('common.inactive'),
                                    ]) ?>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <?php if (auth()->can('suppliers.manage')): ?>
                                        <a href="<?= e(app_url('/suppliers/' . (int) $sup['id'] . '/edit')) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
                                            <?= e(__('common.edit')) ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($aging)): ?>
        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-line-border font-bold text-sm text-ink-primary">
                <?= e(__('purchasing.aging_title')) ?>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-2 text-start"><?= e(__('purchasing.supplier')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('purchasing.current_bucket')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('purchasing.bucket_1_30')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('purchasing.bucket_31_60')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('purchasing.bucket_61_plus')) ?></th>
                            <th class="px-4 py-2 text-start"><?= e(__('purchasing.outstanding_balance')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-border">
                        <?php foreach ($aging as $ag): ?>
                            <tr>
                                <td class="px-4 py-2 font-semibold"><?= e($ag['supplier_name']) ?></td>
                                <td class="px-4 py-2"><?= e(money((string) $ag['current_amount'])) ?></td>
                                <td class="px-4 py-2"><?= e(money((string) $ag['bucket_1_30'])) ?></td>
                                <td class="px-4 py-2"><?= e(money((string) $ag['bucket_31_60'])) ?></td>
                                <td class="px-4 py-2 text-status-danger"><?= e(money((string) $ag['bucket_61_plus'])) ?></td>
                                <td class="px-4 py-2 font-bold"><?= e(money((string) $ag['total_outstanding'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
