<?php
declare(strict_types=1);

$locale = current_locale();
$posPayload = [
    'products' => $catalogProducts,
    'tables' => $tables,
    'openOrders' => $openOrders,
    'initialOrderId' => $initialOrderId,
    'apiBase' => app_url('/api/pos'),
    'ordersUrl' => app_url('/orders'),
    'receiptUrl' => app_url('/orders'),
    'permissions' => [
        'discount' => auth()->can('discounts.apply'),
        'pay' => auth()->can('payments.create'),
        'split' => auth()->can('orders.split'),
        'move' => auth()->can('orders.move_table'),
        'merge' => auth()->can('orders.merge'),
        'cancel' => auth()->can('orders.cancel'),
    ],
    'i18n' => [
        'tableRequired' => __('pos.table_required_dine_in'),
        'selectOrderFirst' => __('pos.select_order_first'),
        'orderCreated' => __('pos.order_created'),
        'orderSaved' => __('pos.order_saved'),
        'orderConfirmed' => __('pos.order_confirmed'),
        'newSale' => __('pos.new_sale'),
        'selectVariantAddons' => __('pos.select_variant_addons'),
        'itemNote' => __('pos.item_note'),
        'hold' => __('pos.hold_order'),
        'resume' => __('pos.resume_order'),
        'cartEmpty' => __('pos.cart_empty'),
        'noProducts' => __('pos.no_products_found'),
        'addonRequired' => __('pos.addon_required'),
        'addonMaximum' => __('pos.addon_maximum'),
        'networkError' => __('common.error_generic'),
        'currency' => __('common.currency_dh'),
        'typeDineIn' => __('pos.type_dine_in'),
        'typeTakeaway' => __('pos.type_takeaway'),
        'typeDelivery' => __('pos.type_delivery'),
        'statusOpen' => __('pos.status_open'),
        'statusHeld' => __('pos.status_held'),
        'statusConfirmed' => __('pos.status_confirmed'),
        'statusCompleted' => __('pos.status_completed'),
        'statusCancelled' => __('pos.status_cancelled'),
        'paymentUnpaid' => __('pos.pay_status_unpaid'),
        'paymentPartial' => __('pos.pay_status_partial'),
        'paymentPaid' => __('pos.pay_status_paid'),
        'paymentRefunded' => __('pos.pay_status_refunded'),
        'addPaymentLine' => __('pos.add_payment_line'),
        'removePaymentLine' => __('pos.remove_payment_line'),
        'methodCash' => __('pos.method_cash'),
        'methodCard' => __('pos.method_card'),
        'methodOther' => __('pos.method_other'),
        'amount' => __('pos.amount'),
        'tendered' => __('pos.tendered_amount'),
        'reference' => __('pos.reference'),
        'qtyDecrease' => __('pos.quantity_decrease'),
        'qtyIncrease' => __('pos.quantity_increase'),
        'removeItem' => __('pos.remove_item'),
        'noItems' => __('pos.no_items_yet'),
    ],
];
$posJson = json_encode($posPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<section id="pos-screen" class="space-y-4" data-pos>
    <div class="card p-4 sm:p-5">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="text-sm font-bold text-ink-primary"><?= e(__('pos.pos_title')) ?></p>
                <p id="pos-order-heading" class="mt-1 text-xs text-ink-muted"><?= e(__('pos.new_sale')) ?></p>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 xl:w-[46rem]">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.order_type')) ?></span>
                    <select id="pos-order-type" class="input-field">
                        <option value="dine_in"><?= e(__('pos.type_dine_in')) ?></option>
                        <option value="takeaway"><?= e(__('pos.type_takeaway')) ?></option>
                        <option value="delivery"><?= e(__('pos.type_delivery')) ?></option>
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.select_table')) ?></span>
                    <select id="pos-table" class="input-field">
                        <option value=""><?= e(__('pos.no_table')) ?></option>
                        <?php foreach ($tables as $table): ?>
                            <option value="<?= e((string) $table['id']) ?>" <?= ($table['status'] !== 'available' && $table['status'] !== 'reserved') ? 'disabled' : '' ?>>
                                <?= e(($locale === 'ar' ? $table['area_name_ar'] : $table['area_name_fr']) . ' — ' . $table['table_number']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.select_order')) ?></span>
                    <select id="pos-open-orders" class="input-field">
                        <option value=""><?= e(__('pos.new_order')) ?></option>
                        <?php foreach ($openOrders as $openOrder): ?>
                            <option value="<?= e((string) $openOrder['id']) ?>">
                                <?= e($openOrder['order_number'] . ($openOrder['table_number'] ? ' — ' . $openOrder['table_number'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="min-w-0 xl:col-span-7">
            <div class="card p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div id="pos-categories" class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="<?= e(__('menu.categories_title')) ?>">
                        <button type="button" class="btn-primary shrink-0 px-3 py-2 text-xs min-h-[40px]" data-category="all" aria-selected="true"><?= e(__('pos.all_categories')) ?></button>
                        <?php foreach ($categories as $category): ?>
                            <button type="button" class="btn-secondary shrink-0 px-3 py-2 text-xs min-h-[40px]" data-category="<?= e((string) $category['id']) ?>" aria-selected="false">
                                <?= e($locale === 'ar' ? $category['name_ar'] : $category['name_fr']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <label class="relative block sm:w-64">
                        <span class="sr-only"><?= e(__('pos.search_products')) ?></span>
                        <input id="pos-search" type="search" class="input-field" placeholder="<?= e(__('pos.search_products')) ?>" autocomplete="off">
                    </label>
                </div>

                <div id="pos-product-grid" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <?php foreach ($catalogProducts as $product): ?>
                        <button type="button"
                                class="pos-product-card group min-h-32 rounded-xl border border-line-border bg-surface-card p-3 text-start shadow-sm transition hover:border-brand-primary hover:bg-brand-primary/[0.03] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                                data-product-id="<?= e((string) $product['id']) ?>"
                                data-category-id="<?= e((string) $product['category_id']) ?>">
                            <span class="flex h-full flex-col justify-between gap-3">
                                <span class="line-clamp-2 text-sm font-bold text-ink-primary"><?= e($locale === 'ar' ? $product['name_ar'] : $product['name_fr']) ?></span>
                                <span class="text-xs font-semibold text-brand-primary">
                                    <?= e(money((string) $product['variants'][0]['price'])) ?>
                                </span>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <p id="pos-no-products" class="hidden py-10 text-center text-sm text-ink-muted"><?= e(__('pos.no_products_found')) ?></p>
            </div>
        </div>

        <aside class="xl:col-span-5 xl:sticky xl:top-20 xl:self-start">
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-line-border px-4 py-3 sm:px-5">
                    <div>
                        <h2 class="text-sm font-bold text-ink-primary"><?= e(__('pos.current_order')) ?></h2>
                        <p id="pos-order-meta" class="mt-0.5 text-xs text-ink-muted">—</p>
                    </div>
                    <a id="pos-detail-link" href="<?= e(app_url('/orders')) ?>" class="hidden btn-secondary min-h-[38px] px-3 py-1.5 text-xs"><?= e(__('pos.view_order')) ?></a>
                </div>
                <div id="pos-cart" class="max-h-[46vh] min-h-44 overflow-y-auto divide-y divide-line-border px-4 sm:px-5"></div>
                <div class="border-t border-line-border bg-surface-bg px-4 py-4 sm:px-5">
                    <dl class="space-y-2 text-sm">
                        <div class="flex items-center justify-between"><dt class="text-ink-muted"><?= e(__('pos.subtotal')) ?></dt><dd id="pos-subtotal" class="font-semibold">0.00 DH</dd></div>
                        <div class="flex items-center justify-between"><dt class="text-ink-muted"><?= e(__('pos.discount')) ?></dt><dd id="pos-discount" class="font-semibold">0.00 DH</dd></div>
                        <div class="flex items-center justify-between"><dt class="text-ink-muted"><?= e(__('pos.tax')) ?></dt><dd id="pos-tax" class="font-semibold">0.00 DH</dd></div>
                        <div class="flex items-center justify-between border-t border-line-border pt-3 text-base"><dt class="font-bold text-ink-primary"><?= e(__('pos.total')) ?></dt><dd id="pos-total" class="font-bold text-brand-primary">0.00 DH</dd></div>
                        <div class="flex items-center justify-between"><dt class="text-ink-muted"><?= e(__('pos.remaining')) ?></dt><dd id="pos-remaining" class="font-bold text-status-warning">0.00 DH</dd></div>
                    </dl>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button id="pos-hold" type="button" class="btn-secondary text-xs"><?= e(__('pos.hold_order')) ?></button>
                        <button id="pos-confirm" type="button" class="btn-primary text-xs"><?= e(__('pos.confirm_order')) ?></button>
                        <button id="pos-pay" type="button" class="btn-primary col-span-2" <?= auth()->can('payments.create') ? '' : 'disabled' ?>><?= e(__('pos.pay_now')) ?></button>
                    </div>
                </div>
            </div>

            <div class="card mt-4 p-4 sm:p-5">
                <h2 class="text-sm font-bold text-ink-primary"><?= e(__('pos.order_actions')) ?></h2>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <?php if (auth()->can('discounts.apply')): ?>
                        <label class="block"><span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.discount_percent')) ?></span><input id="pos-discount-percent" type="number" min="0" max="100" step="0.01" class="input-field" value="0"></label>
                        <button id="pos-apply-discount" type="button" class="btn-secondary self-end"><?= e(__('pos.apply_discount')) ?></button>
                    <?php endif; ?>
                    <?php if (auth()->can('orders.split')): ?>
                        <label class="block"><span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.split_parts')) ?></span><input id="pos-split-parts" type="number" min="2" max="10" step="1" class="input-field" value="2"></label>
                        <button id="pos-split" type="button" class="btn-secondary self-end"><?= e(__('pos.split_bill')) ?></button>
                    <?php endif; ?>
                    <?php if (auth()->can('orders.move_table')): ?>
                        <label class="block"><span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.move_table')) ?></span><select id="pos-move-table" class="input-field"><option value=""><?= e(__('pos.select_table')) ?></option><?php foreach ($tables as $table): ?><option value="<?= e((string) $table['id']) ?>" <?= ($table['status'] !== 'available' && $table['status'] !== 'reserved') ? 'disabled' : '' ?>><?= e(($locale === 'ar' ? $table['area_name_ar'] : $table['area_name_fr']) . ' — ' . $table['table_number']) ?></option><?php endforeach; ?></select></label>
                        <button id="pos-move" type="button" class="btn-secondary self-end"><?= e(__('pos.move_table')) ?></button>
                    <?php endif; ?>
                    <?php if (auth()->can('orders.merge')): ?>
                        <label class="block"><span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.merge_order')) ?></span><select id="pos-merge-source" class="input-field"><option value=""><?= e(__('pos.select_order')) ?></option><?php foreach ($openOrders as $openOrder): ?><option value="<?= e((string) $openOrder['id']) ?>"><?= e($openOrder['order_number']) ?></option><?php endforeach; ?></select></label>
                        <button id="pos-merge" type="button" class="btn-secondary self-end"><?= e(__('pos.merge_order')) ?></button>
                    <?php endif; ?>
                    <label class="block sm:col-span-2"><span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.order_notes')) ?></span><textarea id="pos-notes" rows="2" class="input-field resize-y" maxlength="500"></textarea></label>
                    <button id="pos-save-notes" type="button" class="btn-secondary sm:col-span-2"><?= e(__('pos.save_notes')) ?></button>
                    <?php if (auth()->can('orders.cancel')): ?>
                        <label class="block sm:col-span-2"><span class="mb-1 block text-xs font-semibold text-ink-muted"><?= e(__('pos.cancel_reason')) ?></span><input id="pos-cancel-reason" type="text" class="input-field" maxlength="500"></label>
                        <button id="pos-cancel" type="button" class="btn-danger sm:col-span-2"><?= e(__('pos.cancel_order')) ?></button>
                    <?php endif; ?>
                    <button id="pos-receipt" type="button" class="btn-secondary sm:col-span-2"><?= e(__('pos.print_receipt')) ?></button>
                </div>
            </div>
        </aside>
    </div>
</section>

<div id="pos-product-modal" class="fixed inset-0 z-50 hidden items-end bg-ink-primary/40 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="pos-product-modal-title">
    <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-xl bg-surface-card p-5 sm:max-w-xl sm:rounded-xl">
        <div class="flex items-center justify-between border-b border-line-border pb-3">
            <h2 id="pos-product-modal-title" class="text-base font-bold text-ink-primary"></h2>
            <button id="pos-product-modal-close" type="button" class="btn-secondary min-h-[38px] px-3 py-1.5 text-xs" aria-label="<?= e(__('common.close')) ?>">&times;</button>
        </div>
        <div id="pos-product-options" class="mt-4 space-y-4"></div>
        <div class="mt-5 flex gap-3">
            <button id="pos-add-item" type="button" class="btn-primary flex-1"><?= e(__('pos.add_to_order')) ?></button>
            <button id="pos-product-modal-cancel" type="button" class="btn-secondary"><?= e(__('common.cancel')) ?></button>
        </div>
    </div>
</div>

<div id="pos-payment-modal" class="fixed inset-0 z-50 hidden items-end bg-ink-primary/40 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="pos-payment-modal-title">
    <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-xl bg-surface-card p-5 sm:max-w-xl sm:rounded-xl">
        <div class="flex items-center justify-between border-b border-line-border pb-3">
            <h2 id="pos-payment-modal-title" class="text-base font-bold text-ink-primary"><?= e(__('pos.payment_modal_title')) ?></h2>
            <button id="pos-payment-modal-close" type="button" class="btn-secondary min-h-[38px] px-3 py-1.5 text-xs" aria-label="<?= e(__('common.close')) ?>">&times;</button>
        </div>
        <div id="pos-payment-lines" class="mt-4 space-y-3"></div>
        <button id="pos-add-payment-line" type="button" class="btn-secondary mt-3 w-full"><?= e(__('pos.add_payment_line')) ?></button>
        <div class="mt-5 flex gap-3">
            <button id="pos-submit-payment" type="button" class="btn-primary flex-1"><?= e(__('pos.submit_payment')) ?></button>
            <button id="pos-payment-modal-cancel" type="button" class="btn-secondary"><?= e(__('common.cancel')) ?></button>
        </div>
    </div>
</div>

<script id="pos-data" type="application/json"><?= $posJson ?></script>
