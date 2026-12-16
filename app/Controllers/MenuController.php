<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\MenuService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class MenuController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly MenuService $menu,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q' => is_string($request->query('q')) ? $request->query('q') : null,
            'category_id' => $request->query('category_id') ? (int) $request->query('category_id') : null,
            'product_type' => is_string($request->query('product_type')) ? $request->query('product_type') : null,
        ];

        $data = $this->menu->catalogIndex($filters);

        return $this->view('menu/index', [
            'title' => __('nav.menu'),
            'products' => $data['products'],
            'categories' => $data['categories'],
            'filters' => $filters,
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function categories(Request $request): Response
    {
        return $this->view('menu/categories', [
            'title' => __('menu.categories_title'),
            'categories' => $this->menu->listCategories(),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function storeCategory(Request $request): Response
    {
        $data = $this->validate($request, [
            'parent_id' => ['nullable', 'integer'],
            'name_ar' => ['required', 'string', 'min:2', 'max:120'],
            'name_fr' => ['required', 'string', 'min:2', 'max:120'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $this->menu->createCategory($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('menu.category_created'));

        return $this->redirect(app_url('/menu/categories'));
    }

    public function updateCategory(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'parent_id' => ['nullable', 'integer'],
            'name_ar' => ['required', 'string', 'min:2', 'max:120'],
            'name_fr' => ['required', 'string', 'min:2', 'max:120'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $this->menu->updateCategory($id, $data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('menu.category_updated'));

        return $this->redirect(app_url('/menu/categories'));
    }

    public function toggleCategory(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->menu->toggleCategory($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('menu.category_updated'));

        return $this->redirect(app_url('/menu/categories'));
    }

    public function createProduct(Request $request): Response
    {
        $ctx = $this->menu->productFormContext(null);
        return $this->view('menu/product_form', [
            'title' => __('menu.product_add'),
            'product' => null,
            'variants' => [],
            'categories' => $ctx['categories'],
            'taxRates' => $ctx['taxRates'],
            'addonGroups' => $ctx['addonGroups'],
            'attachedGroupIds' => [],
            'scripts' => ['js/menu.js'],
        ]);
    }

    public function storeProduct(Request $request): Response
    {
        $data = $this->validate($request, [
            'category_id' => ['required', 'integer'],
            'tax_rate_id' => ['nullable', 'integer'],
            'name_ar' => ['required', 'string', 'min:2', 'max:150'],
            'name_fr' => ['required', 'string', 'min:2', 'max:150'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'description_fr' => ['nullable', 'string', 'max:1000'],
            'product_type' => ['required', 'string', 'in:drink,food,direct_sale,packaged'],
            'station_type' => ['required', 'string', 'in:bar,cold_drinks,kitchen,desserts,direct'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (!array_key_exists('is_active', $request->post())) {
            $data['is_active'] = '0';
        }

        $variants = $this->extractVariantsFromPost($request);
        $groupIds = array_map('intval', is_array($request->post('addon_groups')) ? $request->post('addon_groups') : []);

        $this->menu->createProduct(
            $data,
            $variants,
            $groupIds,
            $request->file('image'),
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('menu.product_created'));

        return $this->redirect(app_url('/menu'));
    }

    public function editProduct(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $ctx = $this->menu->productFormContext($id);

        return $this->view('menu/product_form', [
            'title' => __('menu.product_edit') . ' — ' . ($ctx['product']['name_fr'] ?? ''),
            'product' => $ctx['product'],
            'variants' => $ctx['variants'],
            'categories' => $ctx['categories'],
            'taxRates' => $ctx['taxRates'],
            'addonGroups' => $ctx['addonGroups'],
            'attachedGroupIds' => $ctx['attachedGroupIds'],
            'scripts' => ['js/menu.js'],
        ]);
    }

    public function updateProduct(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'category_id' => ['required', 'integer'],
            'tax_rate_id' => ['nullable', 'integer'],
            'name_ar' => ['required', 'string', 'min:2', 'max:150'],
            'name_fr' => ['required', 'string', 'min:2', 'max:150'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'description_fr' => ['nullable', 'string', 'max:1000'],
            'product_type' => ['required', 'string', 'in:drink,food,direct_sale,packaged'],
            'station_type' => ['required', 'string', 'in:bar,cold_drinks,kitchen,desserts,direct'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (!array_key_exists('is_active', $request->post())) {
            $data['is_active'] = '0';
        }

        $variants = $this->extractVariantsFromPost($request);
        $groupIds = array_map('intval', is_array($request->post('addon_groups')) ? $request->post('addon_groups') : []);

        $this->menu->updateProduct(
            $id,
            $data,
            $variants,
            $groupIds,
            $request->file('image'),
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('menu.product_updated'));

        return $this->redirect(app_url('/menu'));
    }

    public function toggleProduct(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->menu->toggleProduct($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('menu.product_updated'));

        return $this->redirect(app_url('/menu'));
    }

    public function addons(Request $request): Response
    {
        $data = $this->menu->addonsDashboard();
        return $this->view('menu/addons', [
            'title' => __('menu.addons_title'),
            'groups' => $data['groups'],
            'addons' => $data['addons'],
            'groupItems' => $data['groupItems'],
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function storeAddonGroup(Request $request): Response
    {
        $data = $this->validate($request, [
            'name_ar' => ['required', 'string', 'min:2', 'max:120'],
            'name_fr' => ['required', 'string', 'min:2', 'max:120'],
            'min_select' => ['required', 'integer', 'min:0'],
            'max_select' => ['required', 'integer', 'min:1'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $isRequired = in_array($request->post('is_required'), ['1', 'true', 'on', true, 1], true);

        $this->menu->createAddonGroup(
            (string) $data['name_ar'],
            (string) $data['name_fr'],
            (int) $data['min_select'],
            (int) $data['max_select'],
            $isRequired,
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('menu.addon_group_created'));

        return $this->redirect(app_url('/menu/addons'));
    }

    public function storeAddon(Request $request): Response
    {
        $data = $this->validate($request, [
            'name_ar' => ['required', 'string', 'min:2', 'max:120'],
            'name_fr' => ['required', 'string', 'min:2', 'max:120'],
            'price' => ['required', 'decimal:2', 'min:0'],
        ]);

        $this->menu->createAddon(
            (string) $data['name_ar'],
            (string) $data['name_fr'],
            (string) $data['price'],
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('menu.addon_created'));

        return $this->redirect(app_url('/menu/addons'));
    }

    public function assignAddonGroupItems(Request $request): Response
    {
        $groupId = (int) $request->routeParam('id', 0);
        $rawIds = $request->post('addon_ids', []);
        $addonIds = is_array($rawIds) ? array_map('intval', $rawIds) : [];

        $this->menu->assignAddonsToGroup($groupId, $addonIds, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('menu.addon_group_updated'));

        return $this->redirect(app_url('/menu/addons'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractVariantsFromPost(Request $request): array
    {
        $raw = $request->post('variants', []);
        if (!is_array($raw)) {
            return [];
        }

        $variants = [];
        foreach ($raw as $item) {
            if (is_array($item)) {
                $variants[] = $item;
            }
        }
        return $variants;
    }
}
