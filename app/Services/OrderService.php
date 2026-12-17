<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Enums\TableStatus;
use App\Helpers\Money;
use App\Repositories\BranchRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MenuRepository;
use App\Repositories\OrderRepository;
use App\Repositories\SequenceRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TableRepository;
use App\Repositories\UserRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use PDOException;

final class OrderService
{
    public function __construct(
        private readonly Database $db,
        private readonly OrderRepository $orders,
        private readonly MenuRepository $menu,
        private readonly MenuService $menuService,
        private readonly TableRepository $tables,
        private readonly BranchRepository $branches,
        private readonly SettingRepository $settings,
        private readonly SequenceRepository $sequences,
        private readonly PricingService $pricing,
        private readonly KitchenService $kitchen,
        private readonly RecipeService $recipes,
        private readonly InventoryService $inventoryService,
        private readonly InventoryRepository $inventoryRepo,
        private readonly UserRepository $users,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array{order: array<string, mixed>, items: list<array<string, mixed>>, history: list<array<string, mixed>>}
     */
    public function getOrderDetail(int $orderId): array
    {
        $this->auth->authorize('pos.access');
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            throw new ValidationException(['order' => [__('common.not_found')]]);
        }

        return [
            'order' => $order,
            'items' => $this->orders->itemsWithAddons($orderId),
            'history' => $this->orders->statusHistory($orderId),
        ];
    }

    /**
     * Create a new order with idempotency protection and dine-in table locking.
     */
    public function create(
        string $orderTypeRaw,
        ?int $tableId,
        ?int $customerId = null,
        ?string $notes = null,
        ?string $clientRequestUuid = null,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): int {
        $this->auth->authorize('orders.create');
        $branchId = $this->auth->branchId() ?? 1;
        $userId = $this->auth->id() ?? 0;

        $orderType = OrderType::tryFrom($orderTypeRaw);
        if ($orderType === null) {
            throw new ValidationException(['order_type' => [__('common.validation_failed')]]);
        }

        if ($orderType === OrderType::DineIn && ($tableId === null || $tableId <= 0)) {
            throw new ValidationException(['table_id' => [__('pos.table_required_dine_in')]]);
        }
        if ($orderType !== OrderType::DineIn) {
            $tableId = null;
        }

        $uuid = ($clientRequestUuid !== null && trim($clientRequestUuid) !== '') ? trim($clientRequestUuid) : null;
        if ($uuid !== null) {
            $existing = $this->orders->findByUuid($uuid);
            if ($existing !== null) {
                return (int) $existing['id'];
            }
        }

        try {
            return $this->db->transaction(function () use (
                $branchId,
                $userId,
                $orderType,
                $tableId,
                $customerId,
                $notes,
                $uuid,
                $ipAddress,
                $userAgent
            ): int {
                if ($uuid !== null) {
                    $existing = $this->orders->findByUuid($uuid);
                    if ($existing !== null) {
                        return (int) $existing['id'];
                    }
                }

                if ($tableId !== null) {
                    $table = $this->tables->findTableById($tableId, true);
                    if ($table === null || (int) $table['branch_id'] !== $branchId || empty($table['is_active'])) {
                        throw new ValidationException(['table_id' => [__('common.not_found')]]);
                    }

                    $activeOnTable = $this->orders->findActiveTableOrder($tableId, true);
                    if ($activeOnTable !== null) {
                        throw new ValidationException(['table_id' => [__('pos.table_already_has_active_order')]]);
                    }

                    if (!in_array($table['status'], [TableStatus::Available->value, TableStatus::Reserved->value], true)) {
                        throw new ValidationException(['table_id' => [__('pos.table_not_available')]]);
                    }

                    $this->tables->updateStatus($tableId, TableStatus::Occupied->value, gmdate('Y-m-d H:i:s'));
                }

                $branch = $this->branches->findById($branchId);
                $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
                $orderNumber = $this->sequences->nextFormatted($branchId, $branchCode, 'order');
                $taxMode = $this->settings->getValue('tax_mode', 'inclusive');
                if (!in_array($taxMode, ['inclusive', 'exclusive'], true)) {
                    $taxMode = 'inclusive';
                }

                $orderId = $this->orders->createOrder([
                    'order_number' => $orderNumber,
                    'client_request_uuid' => $uuid,
                    'branch_id' => $branchId,
                    'customer_id' => $customerId,
                    'table_id' => $tableId,
                    'user_id' => $userId,
                    'order_type' => $orderType->value,
                    'status' => OrderStatus::Open->value,
                    'payment_status' => PaymentStatus::Unpaid->value,
                    'tax_mode_snapshot' => $taxMode,
                    'notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
                ]);

                $this->orders->recordStatusHistory($orderId, $userId, null, OrderStatus::Open->value, 'Order created');
                $this->audit->log(
                    'orders.created',
                    'order',
                    $orderId,
                    null,
                    ['order_number' => $orderNumber, 'order_type' => $orderType->value, 'table_id' => $tableId],
                    $userId,
                    $branchId,
                    $ipAddress,
                    $userAgent
                );

                return $orderId;
            });
        } catch (PDOException $e) {
            if ($uuid !== null && (string) $e->getCode() === '23000') {
                $existing = $this->orders->findByUuid($uuid);
                if ($existing !== null) {
                    return (int) $existing['id'];
                }
            }
            throw $e;
        }
    }

    /**
     * @param list<int> $addonIds
     */
    public function addItem(
        int $orderId,
        int $variantId,
        string $quantity = '1.000',
        array $addonIds = [],
        ?string $notes = null,
        string $lineDiscount = '0.00',
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): int {
        $this->auth->authorize('orders.create');

        $qty = Money::normalize($quantity, 3);
        if (Money::cmp($qty, '0.000', 3) <= 0) {
            throw new ValidationException(['quantity' => [__('common.validation_failed')]]);
        }

        $disc = Money::normalize($lineDiscount, 2);
        if (Money::cmp($disc, '0.00', 2) < 0) {
            throw new ValidationException(['discount' => [__('common.validation_failed')]]);
        }

        return $this->db->transaction(function () use ($orderId, $variantId, $qty, $addonIds, $notes, $disc, $ipAddress, $userAgent): int {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            $status = OrderStatus::tryFrom((string) $order['status']);
            if ($status === null || !$status->isMutableItems()) {
                throw new ValidationException(['order' => [__('pos.order_locked_after_confirm')]]);
            }

            $snap = $this->menu->findVariantSnapshot($variantId);
            if ($snap === null || empty($snap['product_active']) || empty($snap['variant_active'])) {
                throw new ValidationException(['variant_id' => [__('pos.product_unavailable')]]);
            }

            $validatedAddons = $this->menuService->validateSelectedAddons((int) $snap['product_id'], $addonIds);

            $locale = (string) ($this->settings->getValue('default_locale', 'ar'));
            $prodName = $locale === 'fr' ? (string) $snap['product_name_fr'] : (string) $snap['product_name_ar'];
            $varName = $locale === 'fr' ? (string) $snap['variant_name_fr'] : (string) $snap['variant_name_ar'];

            $itemId = $this->orders->createOrderItem([
                'order_id' => $orderId,
                'product_id' => (int) $snap['product_id'],
                'variant_id' => $variantId,
                'product_name_snapshot' => $prodName,
                'variant_name_snapshot' => $varName,
                'station_type_snapshot' => (string) $snap['station_type'],
                'quantity' => $qty,
                'unit_price' => Money::normalize((string) $snap['unit_price'], 2),
                'unit_cost' => Money::normalize((string) $snap['cost_price'], 4),
                'discount' => $disc,
                'tax_rate' => Money::normalize((string) $snap['effective_tax_rate'], 2),
                'tax_mode' => (string) $order['tax_mode_snapshot'],
                'tax_amount' => '0.00',
                'total' => '0.00',
                'notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
                'status' => 'pending',
            ]);

            foreach ($validatedAddons as $addon) {
                $addonName = $locale === 'fr' ? (string) $addon['name_fr'] : (string) $addon['name_ar'];
                $addonPrice = Money::normalize((string) $addon['price'], 2);
                $addonTotal = Money::mul($addonPrice, $qty, 2);
                $this->orders->createOrderItemAddon($itemId, (int) $addon['id'], $addonName, $addonPrice, $qty, $addonTotal);
            }

            $this->recalculateOrderLocked($order);
            $this->audit->log(
                'orders.item_added',
                'order',
                $orderId,
                null,
                ['item_id' => $itemId, 'variant_id' => $variantId, 'quantity' => $qty],
                null,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );

            return $itemId;
        });
    }

    public function updateItem(
        int $orderId,
        int $itemId,
        string $quantity,
        ?string $notes = null,
        string $lineDiscount = '0.00',
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): void {
        $this->auth->authorize('orders.edit');

        $qty = Money::normalize($quantity, 3);
        if (Money::cmp($qty, '0.000', 3) <= 0) {
            throw new ValidationException(['quantity' => [__('common.validation_failed')]]);
        }
        $disc = Money::normalize($lineDiscount, 2);
        if (Money::cmp($disc, '0.00', 2) < 0) {
            throw new ValidationException(['discount' => [__('common.validation_failed')]]);
        }

        $this->db->transaction(function () use ($orderId, $itemId, $qty, $notes, $disc, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            $status = OrderStatus::tryFrom((string) $order['status']);
            if ($status === null || !$status->isMutableItems()) {
                throw new ValidationException(['order' => [__('pos.order_locked_after_confirm')]]);
            }

            $item = $this->orders->findItemById($orderId, $itemId);
            if ($item === null) {
                throw new ValidationException(['item' => [__('common.not_found')]]);
            }

            $this->orders->updateOrderItemFields(
                $itemId,
                $qty,
                $disc,
                ($notes !== null && trim($notes) !== '') ? trim($notes) : null
            );

            $this->recalculateOrderLocked($order);
            $this->audit->log(
                'orders.item_updated',
                'order',
                $orderId,
                ['item_id' => $itemId, 'quantity' => $item['quantity']],
                ['item_id' => $itemId, 'quantity' => $qty],
                null,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function removeItem(int $orderId, int $itemId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.edit');

        $this->db->transaction(function () use ($orderId, $itemId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            $status = OrderStatus::tryFrom((string) $order['status']);
            if ($status === null || !$status->isMutableItems()) {
                throw new ValidationException(['order' => [__('pos.order_locked_after_confirm')]]);
            }

            $item = $this->orders->findItemById($orderId, $itemId);
            if ($item === null) {
                throw new ValidationException(['item' => [__('common.not_found')]]);
            }

            $this->orders->deleteOrderItem($itemId);
            $this->recalculateOrderLocked($order);
            $this->audit->log(
                'orders.item_removed',
                'order',
                $orderId,
                ['item_id' => $itemId, 'product' => $item['product_name_snapshot']],
                null,
                null,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function setNotes(int $orderId, ?string $notes, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.edit');

        $this->db->transaction(function () use ($orderId, $notes, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }
            if (in_array($order['status'], [OrderStatus::Cancelled->value, OrderStatus::Completed->value], true)) {
                throw new ValidationException(['order' => [__('pos.order_closed')]]);
            }

            $clean = ($notes !== null && trim($notes) !== '') ? trim($notes) : null;
            $this->orders->updateOrderNotes($orderId, $clean);
            $this->audit->log(
                'orders.notes_updated',
                'order',
                $orderId,
                ['notes' => $order['notes']],
                ['notes' => $clean],
                null,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function applyDiscount(
        int $orderId,
        string $discountPercent = '0.00',
        string $discountFixed = '0.00',
        ?int $approvedByUserId = null,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): void {
        $this->auth->authorize('discounts.apply');

        $pct = Money::normalize($discountPercent, 2);
        $fixed = Money::normalize($discountFixed, 2);
        if (Money::cmp($pct, '0.00', 2) < 0 || Money::cmp($pct, '100.00', 2) > 0 || Money::cmp($fixed, '0.00', 2) < 0) {
            throw new ValidationException(['discount' => [__('common.validation_failed')]]);
        }

        $this->db->transaction(function () use ($orderId, $pct, $fixed, $approvedByUserId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }
            if ((string) $order['payment_status'] !== PaymentStatus::Unpaid->value || $order['status'] === OrderStatus::Cancelled->value) {
                throw new ValidationException(['order' => [__('pos.cannot_discount_paid_order')]]);
            }

            $items = $this->orders->itemsWithAddons($orderId);
            if ($items === []) {
                throw new ValidationException(['order' => [__('pos.order_empty')]]);
            }

            $calc = $this->calculateOrderPricing($order, $items, $pct, $fixed);
            $afterLineSum = Money::sub($calc['subtotal'], $calc['line_discount_total'], 2);

            $effectivePct = '0.00';
            if (Money::isPositive($pct, 2)) {
                $effectivePct = $pct;
            } elseif (Money::isPositive($calc['order_discount_amount'], 2) && Money::isPositive($afterLineSum, 2)) {
                $effectivePct = Money::div(Money::mul($calc['order_discount_amount'], '100.00', 4), $afterLineSum, 2);
            }

            $maxLimit = $this->auth->limit('discounts.apply', 'max_percent');
            $approverId = null;

            if ($maxLimit !== null && Money::cmp($effectivePct, Money::normalize($maxLimit, 2), 2) > 0) {
                if ($this->auth->can('discounts.over_limit')) {
                    $approverId = $this->auth->id();
                } elseif ($approvedByUserId !== null && $this->userHasPermission($approvedByUserId, 'discounts.over_limit')) {
                    $approverId = $approvedByUserId;
                } else {
                    throw new AuthorizationException(__('pos.discount_exceeds_limit', ['limit' => $maxLimit]), 'discounts.over_limit');
                }
            }

            $this->persistPricingBreakdown($orderId, $items, $calc, $effectivePct, $approverId);
            $this->audit->log(
                'orders.discount_applied',
                'order',
                $orderId,
                ['discount' => $order['discount'], 'total' => $order['total']],
                ['discount' => $calc['discount_total'], 'discount_percent' => $effectivePct, 'total' => $calc['total'], 'approved_by' => $approverId],
                null,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function hold(int $orderId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.edit');

        $this->db->transaction(function () use ($orderId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }
            if ($order['status'] !== OrderStatus::Open->value) {
                throw new ValidationException(['order' => [__('pos.invalid_order_transition')]]);
            }

            $this->orders->updateOrderStatus($orderId, OrderStatus::Held->value);
            $this->orders->recordStatusHistory($orderId, $this->auth->id(), OrderStatus::Open->value, OrderStatus::Held->value, 'Order held');
            $this->audit->log('orders.held', 'order', $orderId, ['status' => 'open'], ['status' => 'held'], null, (int) $order['branch_id'], $ipAddress, $userAgent);
        });
    }

    public function resume(int $orderId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.edit');

        $this->db->transaction(function () use ($orderId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }
            if ($order['status'] !== OrderStatus::Held->value) {
                throw new ValidationException(['order' => [__('pos.invalid_order_transition')]]);
            }

            $this->orders->updateOrderStatus($orderId, OrderStatus::Open->value);
            $this->orders->recordStatusHistory($orderId, $this->auth->id(), OrderStatus::Held->value, OrderStatus::Open->value, 'Order resumed');
            $this->audit->log('orders.resumed', 'order', $orderId, ['status' => 'held'], ['status' => 'open'], null, (int) $order['branch_id'], $ipAddress, $userAgent);
        });
    }

    public function moveTable(int $orderId, int $targetTableId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.move_table');

        $this->db->transaction(function () use ($orderId, $targetTableId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            if (!OrderStatus::from((string) $order['status'])->isActiveTableOccupancy()) {
                throw new ValidationException(['order' => [__('pos.order_closed')]]);
            }
            if ($order['order_type'] !== OrderType::DineIn->value) {
                throw new ValidationException(['order' => [__('pos.only_dine_in_table_move')]]);
            }

            $sourceTableId = $order['table_id'] !== null ? (int) $order['table_id'] : null;
            if ($sourceTableId === $targetTableId) {
                return;
            }

            // Lock tables in ascending ID order to prevent deadlocks
            $tableIds = array_values(array_filter([$sourceTableId, $targetTableId], static fn (?int $id): bool => $id !== null));
            sort($tableIds);
            $lockedTables = [];
            foreach ($tableIds as $tid) {
                $lockedTables[$tid] = $this->tables->findTableById($tid, true);
            }

            $targetTable = $lockedTables[$targetTableId] ?? null;
            if ($targetTable === null || (int) $targetTable['branch_id'] !== (int) $order['branch_id'] || empty($targetTable['is_active'])) {
                throw new ValidationException(['table_id' => [__('common.not_found')]]);
            }
            if ($this->orders->findActiveTableOrder($targetTableId, true) !== null) {
                throw new ValidationException(['table_id' => [__('pos.table_already_has_active_order')]]);
            }
            if (!in_array($targetTable['status'], [TableStatus::Available->value, TableStatus::Reserved->value], true)) {
                throw new ValidationException(['table_id' => [__('pos.table_not_available')]]);
            }

            $this->orders->updateOrderTable($orderId, $targetTableId);
            $this->tables->updateStatus($targetTableId, TableStatus::Occupied->value, gmdate('Y-m-d H:i:s'));
            if ($sourceTableId !== null) {
                $this->tables->updateStatus($sourceTableId, TableStatus::Available->value, null);
            }

            $this->orders->recordStatusHistory($orderId, $this->auth->id(), (string) $order['status'], (string) $order['status'], "Moved table {$sourceTableId} -> {$targetTableId}");
            $this->audit->log(
                'orders.table_moved',
                'order',
                $orderId,
                ['table_id' => $sourceTableId],
                ['table_id' => $targetTableId],
                null,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function merge(int $sourceOrderId, int $targetOrderId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.merge');
        if ($sourceOrderId === $targetOrderId) {
            throw new ValidationException(['order' => [__('pos.cannot_merge_same_order')]]);
        }

        $this->db->transaction(function () use ($sourceOrderId, $targetOrderId, $ipAddress, $userAgent): void {
            $ids = [$sourceOrderId, $targetOrderId];
            sort($ids);
            $locked = [];
            foreach ($ids as $id) {
                $locked[$id] = $this->orders->findById($id, true);
            }

            $source = $locked[$sourceOrderId] ?? null;
            $target = $locked[$targetOrderId] ?? null;
            if ($source === null || $target === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }
            if ((int) $source['branch_id'] !== (int) $target['branch_id']) {
                throw new ValidationException(['order' => [__('common.validation_failed')]]);
            }

            $sourceStatus = OrderStatus::from((string) $source['status']);
            $targetStatus = OrderStatus::from((string) $target['status']);
            if (!$sourceStatus->isMutableItems() || !$targetStatus->isMutableItems()) {
                throw new ValidationException(['order' => [__('pos.order_locked_after_confirm')]]);
            }
            if ($source['payment_status'] !== PaymentStatus::Unpaid->value) {
                throw new ValidationException(['order' => [__('pos.cannot_merge_paid_order')]]);
            }

            $this->orders->reassignItems($sourceOrderId, $targetOrderId);
            $this->orders->updateOrderTotals($sourceOrderId, '0.00', '0.00', '0.00', '0.00', '0.00');
            $this->orders->updateOrderStatus($sourceOrderId, OrderStatus::Cancelled->value);
            $this->orders->recordStatusHistory($sourceOrderId, $this->auth->id(), (string) $source['status'], OrderStatus::Cancelled->value, "Merged into #{$target['order_number']}");

            if ($source['table_id'] !== null && (int) $source['table_id'] !== (int) ($target['table_id'] ?? 0)) {
                $this->tables->updateStatus((int) $source['table_id'], TableStatus::Available->value, null);
            }

            $this->recalculateOrderLocked($target);

            $this->audit->log(
                'orders.merged',
                'order',
                $targetOrderId,
                ['source_order_id' => $sourceOrderId],
                ['target_order_id' => $targetOrderId],
                null,
                (int) $target['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function confirm(int $orderId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.create');

        $this->db->transaction(function () use ($orderId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            $status = OrderStatus::tryFrom((string) $order['status']);
            if ($status === null || !$status->isMutableItems()) {
                throw new ValidationException(['order' => [__('pos.invalid_order_transition')]]);
            }

            $items = $this->orders->itemsWithAddons($orderId);
            if ($items === []) {
                throw new ValidationException(['order' => [__('pos.order_empty')]]);
            }

            $this->recalculateOrderLocked($order);
            if ($this->settings->getValue('stock_deduction_timing', 'on_confirm') === 'on_confirm') {
                $this->deductStockForOrderLocked($order, $items, $ipAddress, $userAgent);
            }
            $this->kitchen->createTicketsForConfirmedOrder($order, $items, $ipAddress, $userAgent);
            $now = gmdate('Y-m-d H:i:s');
            $this->orders->updateOrderStatus($orderId, OrderStatus::Confirmed->value, $now, null);
            $this->orders->recordStatusHistory($orderId, $this->auth->id(), (string) $order['status'], OrderStatus::Confirmed->value, 'Order confirmed');

            $this->audit->log(
                'orders.confirmed',
                'order',
                $orderId,
                ['status' => $order['status']],
                ['status' => OrderStatus::Confirmed->value, 'total' => $order['total']],
                null,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function cancel(
        int $orderId,
        string $reason,
        ?int $approvedByUserId = null,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): void {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new ValidationException(['reason' => [__('pos.cancel_reason_required')]]);
        }

        $this->db->transaction(function () use ($orderId, $cleanReason, $approvedByUserId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            if ($order['status'] === OrderStatus::Cancelled->value) {
                throw new ValidationException(['order' => [__('pos.order_already_cancelled')]]);
            }

            $wasPaid = $order['payment_status'] !== PaymentStatus::Unpaid->value;
            $approverId = null;

            if ($wasPaid) {
                if ($this->auth->can('orders.cancel_paid')) {
                    $approverId = $this->auth->id();
                } elseif ($approvedByUserId !== null && $this->userHasPermission($approvedByUserId, 'orders.cancel_paid')) {
                    $approverId = $approvedByUserId;
                } else {
                    throw new AuthorizationException(__('pos.cancel_paid_forbidden'), 'orders.cancel_paid');
                }
            } else {
                $this->auth->authorize('orders.cancel');
            }

            $userId = $this->auth->id() ?? 0;

            // Reverse any completed payments by inserting negative reversing rows
            if ($wasPaid) {
                $payments = $this->db->fetchAll(
                    "SELECT id, invoice_id, branch_id, payment_method, amount
                     FROM payments
                     WHERE order_id = :order_id AND status = 'completed' AND reverses_id IS NULL",
                    ['order_id' => $orderId]
                );
                $now = gmdate('Y-m-d H:i:s');
                foreach ($payments as $p) {
                    $negAmount = Money::mul((string) $p['amount'], '-1', 2);
                    $this->db->execute(
                        "INSERT INTO payments (order_id, invoice_id, reverses_id, client_request_uuid, branch_id, user_id, payment_method, amount, status, reference, paid_at, created_at, updated_at)
                         VALUES (:order_id, :invoice_id, :reverses_id, NULL, :branch_id, :user_id, :method, :amount, 'refunded', :ref, :paid_at, :created_at, :updated_at)",
                        [
                            'order_id' => $orderId,
                            'invoice_id' => $p['invoice_id'],
                            'reverses_id' => (int) $p['id'],
                            'branch_id' => (int) $p['branch_id'],
                            'user_id' => $userId,
                            'method' => $p['payment_method'],
                            'amount' => $negAmount,
                            'ref' => 'VOID: ' . $cleanReason,
                            'paid_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }

                $this->orders->updateOrderPaymentState($orderId, PaymentStatus::Refunded->value, '0.00');
                $this->db->execute(
                    "UPDATE invoices SET status = 'voided', updated_at = :now WHERE order_id = :order_id",
                    ['order_id' => $orderId, 'now' => $now]
                );
            }

            $this->orders->markPendingItemsCancelled($orderId);
            $cancelledItems = $this->orders->itemsWithAddons($orderId);
            foreach ($cancelledItems as $cancelledItem) {
                $this->inventoryService->reverseByReference(
                    'order_item',
                    (int) $cancelledItem['id'],
                    'Order ' . $order['order_number'] . ' cancelled: ' . $cleanReason,
                    $userId,
                    StockMovementType::SaleReversal->value,
                    $ipAddress,
                    $userAgent
                );
            }
            $this->orders->updateOrderStatus($orderId, OrderStatus::Cancelled->value);
            $this->orders->recordCancellation($orderId, $userId, $approverId, $wasPaid, $cleanReason);
            $this->orders->recordStatusHistory($orderId, $userId, (string) $order['status'], OrderStatus::Cancelled->value, $cleanReason);

            if ($order['table_id'] !== null) {
                $nextTableStatus = $order['status'] === OrderStatus::Confirmed->value || $order['status'] === OrderStatus::Completed->value
                    ? TableStatus::Cleaning->value
                    : TableStatus::Available->value;
                $this->tables->updateStatus((int) $order['table_id'], $nextTableStatus, null);
            }

            $this->audit->log(
                $wasPaid ? 'orders.void_paid' : 'orders.cancelled',
                'order',
                $orderId,
                ['status' => $order['status'], 'payment_status' => $order['payment_status']],
                ['status' => OrderStatus::Cancelled->value, 'reason' => $cleanReason, 'approved_by' => $approverId],
                $userId,
                (int) $order['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function complete(int $orderId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->auth->authorize('orders.edit');

        $this->db->transaction(function () use ($orderId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }
            if ($order['payment_status'] !== PaymentStatus::Paid->value) {
                throw new ValidationException(['order' => [__('pos.cannot_complete_unpaid')]]);
            }

            $this->orders->updateOrderStatus($orderId, OrderStatus::Completed->value, null, gmdate('Y-m-d H:i:s'));
            if ($order['table_id'] !== null) {
                $this->tables->updateStatus((int) $order['table_id'], TableStatus::Cleaning->value, null);
            }
            $this->orders->recordStatusHistory($orderId, $this->auth->id(), (string) $order['status'], OrderStatus::Completed->value, 'Order completed');
            $this->audit->log('orders.completed', 'order', $orderId, ['status' => $order['status']], ['status' => 'completed'], null, (int) $order['branch_id'], $ipAddress, $userAgent);
        });
    }

    /**
     * @param array<string, mixed> $order
     */
    private function recalculateOrderLocked(array $order): void
    {
        $orderId = (int) $order['id'];
        $items = $this->orders->itemsWithAddons($orderId);
        $pct = Money::normalize((string) ($order['discount_percent'] ?? '0.00'), 2);
        $calc = $this->calculateOrderPricing($order, $items, $pct, '0.00');
        $this->persistPricingBreakdown($orderId, $items, $calc, $pct, null);
    }

    /**
     * @param array<string, mixed> $order
     * @param list<array<string, mixed>> $items
     * @return array<string, mixed>
     */
    private function calculateOrderPricing(array $order, array $items, string $orderPct, string $orderFixed): array
    {
        $taxEnabled = $this->settings->getValue('tax_enabled', '0') === '1';
        $taxMode = (string) ($order['tax_mode_snapshot'] ?? 'inclusive');

        $lines = [];
        foreach ($items as $item) {
            $addonsUnit = '0.00';
            foreach ($item['addons'] ?? [] as $addon) {
                $addonsUnit = Money::add($addonsUnit, (string) $addon['price'], 2);
            }

            $lines[] = [
                'id' => (int) $item['id'],
                'unit_price' => (string) $item['unit_price'],
                'addons_unit_sum' => $addonsUnit,
                'quantity' => (string) $item['quantity'],
                'line_discount' => (string) $item['discount'],
                'tax_rate' => (string) $item['tax_rate'],
            ];
        }

        return $this->pricing->calculate($lines, $taxEnabled, $taxMode, $orderPct, $orderFixed);
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $calc
     */
    private function persistPricingBreakdown(int $orderId, array $items, array $calc, string $discountPercent, ?int $approvedBy): void
    {
        foreach ($items as $idx => $item) {
            $line = $calc['lines'][$idx] ?? null;
            if ($line !== null) {
                $this->orders->updateOrderItemTotals((int) $item['id'], $line['tax_amount'], $line['total']);
            }
        }

        $this->orders->updateOrderTotals(
            $orderId,
            $calc['subtotal'],
            $calc['discount_total'],
            $discountPercent,
            $calc['tax_amount'],
            $calc['total'],
            $approvedBy
        );
    }

    /**
     * Deduct inventory for an order if not already deducted (called when stock_deduction_timing = 'on_payment').
     */
    public function deductStockForOrderIfNotDeducted(int $orderId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->db->transaction(function () use ($orderId, $ipAddress, $userAgent): void {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                return;
            }
            $items = $this->orders->itemsWithAddons($orderId);
            if ($items === []) {
                return;
            }
            $this->deductStockForOrderLocked($order, $items, $ipAddress, $userAgent);
        });
    }

    /**
     * @param array<string, mixed> $order
     * @param list<array<string, mixed>> $items
     */
    private function deductStockForOrderLocked(array $order, array $items, string $ipAddress, string $userAgent): void
    {
        $userId = $this->auth->id() ?? (int) ($order['user_id'] ?? 1);
        $orderNumber = (string) ($order['order_number'] ?? $order['id']);

        foreach ($items as $item) {
            if (($item['status'] ?? '') === 'cancelled') {
                continue;
            }

            $itemId = (int) $item['id'];
            if ($this->inventoryRepo->movementsByReference('order_item', $itemId, StockMovementType::SaleDeduction->value) !== []) {
                continue;
            }

            $addonIds = array_map(
                static fn (array $a): int => (int) $a['addon_id'],
                $item['addons'] ?? []
            );

            $requirements = $this->recipes->explodeOrderItemRequirements(
                (int) $item['product_id'],
                (int) $item['variant_id'],
                $addonIds,
                (string) $item['quantity']
            );

            if ($requirements === []) {
                continue;
            }

            $lineCogs = '0.00';
            foreach ($requirements as $invItemId => $baseQty) {
                if (!Money::isPositive($baseQty, 3)) {
                    continue;
                }
                $deduction = $this->inventoryService->consumeForSale(
                    (int) $invItemId,
                    $baseQty,
                    $itemId,
                    $userId,
                    null,
                    'Order ' . $orderNumber,
                    $ipAddress,
                    $userAgent
                );
                $lineCogs = Money::add($lineCogs, $deduction['total_cost'], 2);
            }

            $unitCost = Money::isPositive((string) $item['quantity'], 3)
                ? Money::div($lineCogs, (string) $item['quantity'], 4)
                : '0.0000';
            $this->orders->updateOrderItemCogs($itemId, $lineCogs, $unitCost);
        }
    }

    private function userHasPermission(int $userId, string $permissionKey): bool
    {
        $profile = $this->users->findAuthProfileById($userId);
        if ($profile === null || empty($profile['is_active'])) {
            return false;
        }
        $overrides = $profile['permission_overrides'] ?? [];
        if (array_key_exists($permissionKey, $overrides)) {
            return $overrides[$permissionKey] === 'allow';
        }
        if (!empty($profile['is_owner'])) {
            return true;
        }
        return in_array($permissionKey, $profile['permissions'] ?? [], true);
    }
}
