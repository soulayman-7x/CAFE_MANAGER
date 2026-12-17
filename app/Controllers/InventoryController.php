<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CostingService;
use App\Services\InventoryService;
use App\Services\MenuService;
use App\Services\RecipeService;
use App\Services\StocktakeService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class InventoryController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly InventoryService $inventory,
        private readonly RecipeService $recipes,
        private readonly CostingService $costing,
        private readonly StocktakeService $stocktakes,
        private readonly MenuService $menu,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $search = is_string($request->query('q')) ? $request->query('q') : null;
        $type = is_string($request->query('item_type')) ? $request->query('item_type') : null;
        $lowOnly = $request->query('low_only') === '1';

        return $this->view('inventory/index', [
            'title' => __('inventory.title'),
            'items' => $this->inventory->listItems(null, $search, $type, $lowOnly),
            'lowAlerts' => $this->inventory->lowStockAlerts(),
            'expiryAlerts' => $this->inventory->nearExpiryAlerts(),
            'filters' => [
                'q' => $search ?? '',
                'item_type' => $type ?? '',
                'low_only' => $lowOnly,
            ],
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function createItem(Request $request): Response
    {
        $this->authorize('inventory.adjust');

        return $this->view('inventory/item_form', [
            'title' => __('inventory.add_item'),
            'item' => null,
            'units' => $this->inventory->listUnits(),
            'locations' => $this->inventory->listLocations(),
            'batches' => [],
        ]);
    }

    public function storeItem(Request $request): Response
    {
        $data = $this->validate($request, [
            'sku' => ['required', 'string', 'max:80'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_fr' => ['required', 'string', 'max:150'],
            'item_type' => ['required', 'string', 'in:raw,finished,direct,packaging,supplies'],
            'base_unit_id' => ['required', 'integer'],
            'minimum_stock' => ['nullable', 'string', 'max:20'],
            'weighted_cost' => ['nullable', 'string', 'max:20'],
            'opening_quantity' => ['nullable', 'string', 'max:20'],
            'location_id' => ['nullable', 'integer'],
            'batch_code' => ['nullable', 'string', 'max:80'],
            'expiry_date' => ['nullable', 'string', 'max:20'],
        ]);

        $data['track_batches'] = $request->input('track_batches') ? 1 : 0;
        $data['is_active'] = $request->input('is_active') !== null ? 1 : 0;

        $this->inventory->createItem($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.item_created'));

        return $this->redirect(app_url('/inventory'));
    }

    public function editItem(Request $request): Response
    {
        $this->authorize('inventory.adjust');
        $id = (int) $request->routeParam('id', 0);
        $item = $this->inventory->findItem($id);
        if ($item === null) {
            return $this->redirect(app_url('/inventory'));
        }

        return $this->view('inventory/item_form', [
            'title' => __('inventory.edit_item'),
            'item' => $item,
            'units' => $this->inventory->listUnits(),
            'locations' => $this->inventory->listLocations(),
            'batches' => $this->inventory->listBatches($id),
        ]);
    }

    public function updateItem(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'sku' => ['required', 'string', 'max:80'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_fr' => ['required', 'string', 'max:150'],
            'item_type' => ['required', 'string', 'in:raw,finished,direct,packaging,supplies'],
            'base_unit_id' => ['required', 'integer'],
            'minimum_stock' => ['nullable', 'string', 'max:20'],
        ]);
        $data['track_batches'] = $request->input('track_batches') ? 1 : 0;
        $data['is_active'] = $request->input('is_active') !== null ? 1 : 0;

        $this->inventory->updateItem($id, $data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.item_updated'));

        return $this->redirect(app_url('/inventory'));
    }

    public function movements(Request $request): Response
    {
        $filters = [
            'item_id' => $request->query('item_id') ? (int) $request->query('item_id') : null,
            'location_id' => $request->query('location_id') ? (int) $request->query('location_id') : null,
            'movement_type' => is_string($request->query('movement_type')) && $request->query('movement_type') !== ''
                ? $request->query('movement_type')
                : null,
        ];

        return $this->view('inventory/movements', [
            'title' => __('inventory.movements_title'),
            'movements' => $this->inventory->listMovements(null, $filters, 150, 0),
            'items' => $this->inventory->listItems(),
            'units' => $this->inventory->listUnits(),
            'locations' => $this->inventory->listLocations(),
            'filters' => $filters,
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function receive(Request $request): Response
    {
        $data = $this->validate($request, [
            'item_id' => ['required', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'string', 'max:20'],
            'unit_cost' => ['nullable', 'string', 'max:20'],
            'batch_code' => ['nullable', 'string', 'max:80'],
            'expiry_date' => ['nullable', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->inventory->receive(
            (int) $data['item_id'],
            !empty($data['location_id']) ? (int) $data['location_id'] : null,
            (string) $data['quantity'],
            !empty($data['unit_id']) ? (int) $data['unit_id'] : null,
            isset($data['unit_cost']) && $data['unit_cost'] !== '' ? (string) $data['unit_cost'] : null,
            [
                'batch_code' => $data['batch_code'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'reason' => $data['reason'] ?? 'Manual receipt',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]
        );

        $this->session->flash('success', __('inventory.movement_recorded'));
        return $this->redirect(app_url('/inventory/movements'));
    }

    public function adjust(Request $request): Response
    {
        $data = $this->validate($request, [
            'item_id' => ['required', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->inventory->adjust(
            (int) $data['item_id'],
            !empty($data['location_id']) ? (int) $data['location_id'] : null,
            (string) $data['quantity'],
            (string) $data['reason'],
            !empty($data['unit_id']) ? (int) $data['unit_id'] : null,
            [
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]
        );

        $this->session->flash('success', __('inventory.movement_recorded'));
        return $this->redirect(app_url('/inventory/movements'));
    }

    public function waste(Request $request): Response
    {
        $data = $this->validate($request, [
            'item_id' => ['required', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->inventory->waste(
            (int) $data['item_id'],
            !empty($data['location_id']) ? (int) $data['location_id'] : null,
            (string) $data['quantity'],
            (string) $data['reason'],
            !empty($data['unit_id']) ? (int) $data['unit_id'] : null,
            [
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]
        );

        $this->session->flash('success', __('inventory.movement_recorded'));
        return $this->redirect(app_url('/inventory/movements'));
    }

    public function transfer(Request $request): Response
    {
        $data = $this->validate($request, [
            'item_id' => ['required', 'integer'],
            'from_location_id' => ['required', 'integer'],
            'to_location_id' => ['required', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->inventory->transfer(
            (int) $data['item_id'],
            (int) $data['from_location_id'],
            (int) $data['to_location_id'],
            (string) $data['quantity'],
            (string) ($data['reason'] ?? ''),
            !empty($data['unit_id']) ? (int) $data['unit_id'] : null,
            [
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]
        );

        $this->session->flash('success', __('inventory.movement_recorded'));
        return $this->redirect(app_url('/inventory/movements'));
    }

    public function reverseMovement(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $reason = trim((string) $request->input('reason', 'Manual reversal'));
        $this->inventory->reverse($id, $reason !== '' ? $reason : 'Manual reversal', $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.movement_reversed'));

        return $this->redirect(app_url('/inventory/movements'));
    }

    public function recipes(Request $request): Response
    {
        $this->authorize('recipes.manage');

        $recipes = $this->recipes->listRecipes();
        $enriched = [];
        foreach ($recipes as $r) {
            $costInfo = $this->costing->calculateRecipeCost((int) $r['id']);
            $r['calculated_cost'] = $costInfo['total_cost'];
            $r['margin'] = $r['variant_id'] !== null
                ? $this->costing->calculateVariantMargin((int) $r['variant_id'])
                : null;
            $enriched[] = $r;
        }

        $catalogData = $this->menu->catalogIndex([]);

        return $this->view('inventory/recipes', [
            'title' => __('inventory.recipes_title'),
            'recipes' => $enriched,
            'missingVariants' => $this->recipes->variantsMissingRecipe(),
            'products' => $catalogData['products'],
            'inventoryItems' => $this->inventory->listItems(),
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function createRecipe(Request $request): Response
    {
        $this->authorize('recipes.manage');

        return $this->view('inventory/recipe_form', [
            'title' => __('inventory.add_recipe'),
            'recipe' => null,
            'recipeItems' => [],
            'units' => $this->inventory->listUnits(),
            'inventoryItems' => $this->inventory->listItems(),
            'variants' => $this->recipes->activeVariantsForSelect(),
            'addons' => $this->recipes->activeAddonsForSelect(),
            'subRecipes' => $this->recipes->listSubRecipes(),
            'scripts' => ['js/recipes.js'],
        ]);
    }

    public function editRecipe(Request $request): Response
    {
        $this->authorize('recipes.manage');
        $id = (int) $request->routeParam('id', 0);
        $detail = $this->recipes->findWithItems($id);
        if ($detail === null) {
            return $this->redirect(app_url('/recipes'));
        }

        return $this->view('inventory/recipe_form', [
            'title' => __('inventory.edit_recipe'),
            'recipe' => $detail['recipe'],
            'recipeItems' => $detail['items'],
            'units' => $this->inventory->listUnits(),
            'inventoryItems' => $this->inventory->listItems(),
            'variants' => $this->recipes->activeVariantsForSelect(),
            'addons' => $this->recipes->activeAddonsForSelect(),
            'subRecipes' => $this->recipes->listSubRecipes($id),
            'scripts' => ['js/recipes.js'],
        ]);
    }

    public function storeRecipe(Request $request): Response
    {
        $items = $this->parseRecipeItemsFromRequest($request);
        $this->recipes->saveRecipe(null, $request->input(), $items, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.recipe_saved'));

        return $this->redirect(app_url('/recipes'));
    }

    public function updateRecipe(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $items = $this->parseRecipeItemsFromRequest($request);
        $this->recipes->saveRecipe($id, $request->input(), $items, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.recipe_saved'));

        return $this->redirect(app_url('/recipes'));
    }

    public function linkDirectProduct(Request $request): Response
    {
        $data = $this->validate($request, [
            'product_id' => ['required', 'integer'],
            'inventory_item_id' => ['nullable', 'integer'],
        ]);

        $invId = !empty($data['inventory_item_id']) ? (int) $data['inventory_item_id'] : null;
        $this->recipes->linkDirectInventoryItem((int) $data['product_id'], $invId, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.direct_linked'));

        return $this->redirect(app_url('/recipes'));
    }

    public function stocktakes(Request $request): Response
    {
        return $this->view('inventory/stocktakes', [
            'title' => __('inventory.stocktakes_title'),
            'stocktakes' => $this->stocktakes->listByBranch(),
            'locations' => $this->inventory->listLocations(),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function startStocktake(Request $request): Response
    {
        $locationId = $request->input('location_id') ? (int) $request->input('location_id') : null;
        $notes = (string) $request->input('notes', '');
        $id = $this->stocktakes->start($locationId, $notes, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.stocktake_started'));

        return $this->redirect(app_url('/stocktakes/' . $id));
    }

    public function showStocktake(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $detail = $this->stocktakes->findWithItems($id);
        if ($detail === null) {
            return $this->redirect(app_url('/stocktakes'));
        }

        return $this->view('inventory/stocktake_show', [
            'title' => (string) $detail['stocktake']['stocktake_number'],
            'stocktake' => $detail['stocktake'],
            'items' => $detail['items'],
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function saveStocktakeCounts(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $rawCounts = $request->input('counts', []);
        $rawNotes = $request->input('item_notes', []);
        $counts = is_array($rawCounts) ? $rawCounts : [];
        $notes = is_array($rawNotes) ? $rawNotes : [];

        $this->stocktakes->recordCounts($id, $counts, $notes, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.stocktake_counts_saved'));

        return $this->redirect(app_url('/stocktakes/' . $id));
    }

    public function approveStocktake(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->stocktakes->approve($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('inventory.stocktake_approved'));

        return $this->redirect(app_url('/stocktakes/' . $id));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseRecipeItemsFromRequest(Request $request): array
    {
        $types = $request->input('line_kind', []);
        $targets = $request->input('line_target_id', []);
        $qtys = $request->input('line_quantity', []);
        $units = $request->input('line_unit_id', []);

        if (!is_array($types) || !is_array($targets) || !is_array($qtys) || !is_array($units)) {
            return [];
        }

        $parsed = [];
        foreach ($types as $idx => $kind) {
            $targetId = (int) ($targets[$idx] ?? 0);
            $qty = trim((string) ($qtys[$idx] ?? ''));
            $unitId = (int) ($units[$idx] ?? 0);
            if ($targetId <= 0 || $qty === '' || $unitId <= 0) {
                continue;
            }

            $parsed[] = [
                'inventory_item_id' => $kind === 'item' ? $targetId : null,
                'sub_recipe_id' => $kind === 'sub' ? $targetId : null,
                'quantity' => $qty,
                'unit_id' => $unitId,
            ];
        }

        return $parsed;
    }
}
