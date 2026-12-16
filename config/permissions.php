<?php

declare(strict_types=1);

return [
    'permissions' => [
        // Dashboard
        'dashboard.view' => 'View dashboard overview and KPIs',

        // POS & Orders
        'pos.access' => 'Access Point of Sale screen',
        'orders.create' => 'Create orders',
        'orders.edit' => 'Modify open orders',
        'orders.cancel' => 'Cancel unpaid orders',
        'orders.cancel_paid' => 'Void/cancel paid orders (sensitive)',
        'orders.merge' => 'Merge open orders',
        'orders.move_table' => 'Move order between tables',
        'orders.split' => 'Split order bills',

        // Discounts & Prices
        'discounts.apply' => 'Apply discounts within limit',
        'discounts.over_limit' => 'Approve or apply discounts above standard limit',
        'prices.edit' => 'Override item prices at POS',

        // Payments & Invoices
        'payments.create' => 'Record order payments',
        'payments.refund' => 'Issue payment refunds',
        'invoices.reprint' => 'Reprint closed invoices',

        // Kitchen & Bar
        'kitchen.view' => 'View kitchen and bar preparation screens',
        'kitchen.update' => 'Update ticket preparation statuses',
        'kitchen.cancel' => 'Cancel a kitchen ticket item with a reason',
        'kitchen.reopen' => 'Reopen a cancelled kitchen ticket item',

        // Tables & Reservations
        'tables.view' => 'View dining areas and table statuses',
        'tables.manage' => 'Create and edit dining areas and tables',
        'reservations.view' => 'View table reservations',
        'reservations.manage' => 'Create, edit and cancel reservations',

        // Menu
        'menu.view' => 'View categories, products, variants and add-ons',
        'menu.manage' => 'Create and edit menu catalog',

        // Inventory & Recipes
        'inventory.view' => 'View stock items and balances',
        'inventory.adjust' => 'Record manual stock adjustments',
        'inventory.stocktake' => 'Perform and approve stocktakes',
        'inventory.waste' => 'Record stock waste',
        'recipes.manage' => 'Manage product recipes and costing',

        // Purchasing & Suppliers
        'purchasing.view' => 'View purchase orders and supplier invoices',
        'purchasing.create' => 'Create purchase orders',
        'purchasing.receive' => 'Receive purchased goods into stock',
        'purchasing.pay' => 'Record supplier payments',
        'suppliers.manage' => 'Manage suppliers',

        // Cash & Finance
        'cash.view' => 'View cash sessions and movements',
        'cash.open' => 'Open a cash register shift',
        'cash.close' => 'Close a cash register shift',
        'cash.movement' => 'Record cash deposits and withdrawals',
        'expenses.view' => 'View operating expenses',
        'expenses.manage' => 'Create and void operating expenses',

        // CRM & HR
        'customers.view' => 'View customers and loyalty points',
        'customers.manage' => 'Create and edit customers',
        'employees.view' => 'View employees, attendance and schedules',
        'employees.manage' => 'Manage employees, attendance and schedules',
        'employees.sensitive.view' => 'View sensitive employee wage and salary fields',

        // Reports
        'reports.sales.view' => 'View sales, product and staff reports',
        'reports.profit.view' => 'View cost, margin and profit reports',
        'reports.export' => 'Export reports to PDF and Excel',

        // Administration & System
        'users.manage' => 'Create, edit and deactivate user accounts',
        'roles.manage' => 'Manage roles',
        'permissions.manage' => 'Customize role and user permissions and limits',
        'settings.manage' => 'Edit application and tax settings',
        'branches.manage' => 'Manage café branches',
        'audit.view' => 'View append-only audit log',
        'backups.manage' => 'Create, verify and restore database backups',
    ],

    'roles' => [
        'owner' => [
            'description' => 'Full system access and configuration',
            'permissions' => '*',
        ],
        'manager' => [
            'description' => 'Operations, approvals, inventory, staff and reports',
            'permissions' => [
                'dashboard.view',
                'pos.access', 'orders.create', 'orders.edit', 'orders.cancel', 'orders.cancel_paid',
                'orders.merge', 'orders.move_table', 'orders.split',
                'discounts.apply', 'discounts.over_limit', 'prices.edit',
                'payments.create', 'payments.refund', 'invoices.reprint',
                'kitchen.view', 'kitchen.update', 'kitchen.cancel', 'kitchen.reopen',
                'tables.view', 'tables.manage', 'reservations.view', 'reservations.manage',
                'menu.view', 'menu.manage',
                'inventory.view', 'inventory.adjust', 'inventory.stocktake', 'inventory.waste', 'recipes.manage',
                'purchasing.view', 'purchasing.create', 'purchasing.receive', 'purchasing.pay', 'suppliers.manage',
                'cash.view', 'cash.open', 'cash.close', 'cash.movement',
                'expenses.view', 'expenses.manage',
                'customers.view', 'customers.manage', 'employees.view', 'employees.manage', 'employees.sensitive.view',
                'reports.sales.view', 'reports.profit.view', 'reports.export',
                'users.manage', 'audit.view',
            ],
        ],
        'cashier' => [
            'description' => 'POS sales, payments, cash shift and customer selection',
            'permissions' => [
                'dashboard.view',
                'pos.access', 'orders.create', 'orders.edit', 'orders.cancel',
                'orders.merge', 'orders.move_table', 'orders.split',
                'discounts.apply',
                'payments.create', 'invoices.reprint',
                'tables.view', 'reservations.view', 'reservations.manage',
                'menu.view',
                'cash.view', 'cash.open', 'cash.close', 'cash.movement',
                'customers.view', 'customers.manage',
                'reports.sales.view',
            ],
            'limits' => [
                'discounts.apply' => ['limit_type' => 'max_percent', 'limit_value' => '10.00'],
            ],
        ],
        'waiter' => [
            'description' => 'Table service, orders and reservations',
            'permissions' => [
                'pos.access', 'orders.create', 'orders.edit', 'orders.move_table',
                'tables.view', 'reservations.view', 'reservations.manage',
                'menu.view', 'kitchen.view', 'customers.view',
            ],
        ],
        'barista' => [
            'description' => 'Bar drink preparation screen',
            'permissions' => [
                'kitchen.view', 'kitchen.update',
            ],
        ],
        'chef' => [
            'description' => 'Kitchen food preparation screen',
            'permissions' => [
                'kitchen.view', 'kitchen.update',
            ],
        ],
        'stock_manager' => [
            'description' => 'Inventory, stocktakes, waste, suppliers and purchasing',
            'permissions' => [
                'dashboard.view',
                'menu.view',
                'inventory.view', 'inventory.adjust', 'inventory.stocktake', 'inventory.waste', 'recipes.manage',
                'purchasing.view', 'purchasing.create', 'purchasing.receive', 'suppliers.manage',
            ],
        ],
        'accountant' => [
            'description' => 'Expenses, supplier debts, cash reports and financial analytics',
            'permissions' => [
                'dashboard.view',
                'cash.view', 'expenses.view', 'expenses.manage',
                'purchasing.view', 'purchasing.pay',
                'employees.view', 'employees.sensitive.view',
                'reports.sales.view', 'reports.profit.view', 'reports.export',
                'audit.view',
            ],
        ],
    ],
];
