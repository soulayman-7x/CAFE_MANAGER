<?php
declare(strict_types=1);
$activeTab = $activeTab ?? 'orders';
$canViewPurchasing = auth()->can('purchasing.view');
$canManageSuppliers = auth()->can('suppliers.manage');
?>
<div class="flex flex-wrap items-center gap-2">
    <?php if ($canViewPurchasing): ?>
        <a href="<?= e(app_url('/purchases')) ?>"
           class="<?= $activeTab === 'orders' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('purchasing.purchase_orders_title')) ?>
        </a>
        <a href="<?= e(app_url('/purchases/invoices')) ?>"
           class="<?= $activeTab === 'invoices' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('purchasing.invoices_title')) ?>
        </a>
    <?php endif; ?>
    <?php if ($canViewPurchasing || $canManageSuppliers): ?>
        <a href="<?= e(app_url('/suppliers')) ?>"
           class="<?= $activeTab === 'suppliers' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('purchasing.suppliers_title')) ?>
        </a>
        <a href="<?= e(app_url('/suppliers/prices')) ?>"
           class="<?= $activeTab === 'prices' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('purchasing.price_comparison_title')) ?>
        </a>
    <?php endif; ?>
</div>
