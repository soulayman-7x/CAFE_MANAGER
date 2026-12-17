<?php
declare(strict_types=1);
$activeTab = $activeTab ?? 'items';
?>
<div class="flex flex-wrap items-center gap-2">
    <?php if (auth()->can('inventory.view')): ?>
        <a href="<?= e(app_url('/inventory')) ?>"
           class="<?= $activeTab === 'items' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('inventory.items_title')) ?>
        </a>
        <a href="<?= e(app_url('/inventory/movements')) ?>"
           class="<?= $activeTab === 'movements' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('inventory.movements_title')) ?>
        </a>
    <?php endif; ?>
    <?php if (auth()->can('recipes.manage')): ?>
        <a href="<?= e(app_url('/recipes')) ?>"
           class="<?= $activeTab === 'recipes' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('inventory.recipes_title')) ?>
        </a>
    <?php endif; ?>
    <?php if (auth()->can('inventory.stocktake')): ?>
        <a href="<?= e(app_url('/stocktakes')) ?>"
           class="<?= $activeTab === 'stocktakes' ? 'btn-primary' : 'btn-secondary' ?> text-xs min-h-[38px]">
            <?= e(__('inventory.stocktakes_title')) ?>
        </a>
    <?php endif; ?>
</div>
