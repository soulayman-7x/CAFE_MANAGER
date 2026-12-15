<?php
declare(strict_types=1);
$totalPages = max(1, (int) ceil(($total ?? 0) / max(1, ($perPage ?? 20))));
?>
<section class="space-y-6">
    <?php if (!empty($success)): ?>
        <?= \Core\Response::partial('components/alert', ['type' => 'success', 'message' => $success]) ?>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="GET" action="<?= e(app_url('/employees')) ?>" class="flex flex-wrap items-center gap-2">
            <input name="q" type="text" class="input-field max-w-[240px]" value="<?= e($search ?? '') ?>" placeholder="<?= e(__('common.search')) ?>">
            <select name="status" class="input-field max-w-[160px]">
                <option value=""><?= e(__('common.status')) ?></option>
                <option value="active" <?= ($status ?? '') === 'active' ? 'selected' : '' ?>><?= e(__('admin.emp_status_active')) ?></option>
                <option value="on_leave" <?= ($status ?? '') === 'on_leave' ? 'selected' : '' ?>><?= e(__('admin.emp_status_on_leave')) ?></option>
                <option value="terminated" <?= ($status ?? '') === 'terminated' ? 'selected' : '' ?>><?= e(__('admin.emp_status_terminated')) ?></option>
            </select>
            <button type="submit" class="btn-secondary"><?= e(__('admin.filter')) ?></button>
        </form>

        <?php if (auth()->can('employees.manage')): ?>
            <a href="<?= e(app_url('/employees/create')) ?>" class="btn-primary"><?= e(__('admin.employee_add')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-surface-bg border-b border-line-border text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.employee_code')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.full_name')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.job_title')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('common.branch_label')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.hire_date')) ?></th>
                        <th class="px-4 py-3 text-start"><?= e(__('admin.linked_user')) ?></th>
                        <?php if (!empty($canViewSensitive)): ?>
                            <th class="px-4 py-3 text-start"><?= e(__('admin.base_salary')) ?></th>
                        <?php endif; ?>
                        <th class="px-4 py-3 text-start"><?= e(__('common.status')) ?></th>
                        <th class="px-4 py-3 text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-border">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="<?= !empty($canViewSensitive) ? '9' : '8' ?>" class="px-4 py-8 text-center text-ink-muted">
                                <?= e(__('common.no_data')) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $emp): ?>
                            <?php
                            $tone = match ($emp['status']) {
                                'active' => 'success',
                                'on_leave' => 'warning',
                                default => 'danger',
                            };
                            ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink-primary"><?= e($emp['employee_code'] ?? '-') ?></td>
                                <td class="px-4 py-3 font-semibold"><?= e($emp['full_name']) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e($emp['job_title']) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e($emp['branch_name']) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e($emp['hire_date']) ?></td>
                                <td class="px-4 py-3 text-ink-muted"><?= e($emp['linked_username'] ?? '-') ?></td>
                                <?php if (!empty($canViewSensitive)): ?>
                                    <td class="px-4 py-3 font-semibold">
                                        <?= $emp['base_salary'] !== null ? e(money((string) $emp['base_salary'])) : '-' ?>
                                    </td>
                                <?php endif; ?>
                                <td class="px-4 py-3">
                                    <?= \Core\Response::partial('components/badge', [
                                        'tone' => $tone,
                                        'label' => __('admin.emp_status_' . $emp['status']),
                                    ]) ?>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <?php if (auth()->can('employees.manage')): ?>
                                        <a href="<?= e(app_url('/employees/' . (int) $emp['id'] . '/edit')) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]">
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

    <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-between text-xs text-ink-muted">
            <span><?= e(__('admin.page_info', ['page' => $page, 'pages' => $totalPages, 'total' => $total])) ?></span>
            <div class="flex items-center gap-2">
                <?php if ($page > 1): ?>
                    <a href="<?= e(app_url('/employees?page=' . ($page - 1) . '&q=' . urlencode((string) ($search ?? '')) . '&status=' . urlencode((string) ($status ?? '')))) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]"><?= e(__('admin.prev_page')) ?></a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= e(app_url('/employees?page=' . ($page + 1) . '&q=' . urlencode((string) ($search ?? '')) . '&status=' . urlencode((string) ($status ?? '')))) ?>" class="btn-secondary px-3 py-1.5 text-xs min-h-[36px]"><?= e(__('admin.next_page')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
