<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS kitchen_stations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                station_key VARCHAR(30) NOT NULL,
                name_ar VARCHAR(100) NOT NULL,
                name_fr VARCHAR(100) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_kitchen_station_branch_key (branch_id, station_key),
                INDEX idx_kitchen_stations_branch_active (branch_id, is_active, sort_order),
                CONSTRAINT fk_kitchen_stations_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS kitchen_versions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                current_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_kitchen_versions_branch (branch_id),
                CONSTRAINT fk_kitchen_versions_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS kitchen_tickets (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                branch_id BIGINT UNSIGNED NOT NULL,
                station_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT \'pending\',
                version BIGINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_kitchen_tickets_station_status_created (station_id, status, created_at),
                INDEX idx_kitchen_tickets_branch_version (branch_id, version),
                INDEX idx_kitchen_tickets_order (order_id),
                CONSTRAINT fk_kitchen_tickets_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_kitchen_tickets_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
                CONSTRAINT fk_kitchen_tickets_station FOREIGN KEY (station_id) REFERENCES kitchen_stations(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS kitchen_ticket_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ticket_id BIGINT UNSIGNED NOT NULL,
                order_item_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT \'pending\',
                version BIGINT UNSIGNED NOT NULL DEFAULT 0,
                started_at DATETIME NULL,
                ready_at DATETIME NULL,
                served_at DATETIME NULL,
                cancelled_at DATETIME NULL,
                cancelled_by BIGINT UNSIGNED NULL,
                cancellation_reason VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_kitchen_ticket_item_order_item (order_item_id),
                INDEX idx_kitchen_ticket_items_ticket_status (ticket_id, status),
                INDEX idx_kitchen_ticket_items_version (version),
                INDEX idx_kitchen_ticket_items_cancelled_by (cancelled_by),
                CONSTRAINT fk_kitchen_ticket_items_ticket FOREIGN KEY (ticket_id) REFERENCES kitchen_tickets(id) ON DELETE RESTRICT,
                CONSTRAINT fk_kitchen_ticket_items_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_kitchen_ticket_items_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS kitchen_ticket_items');
        $pdo->exec('DROP TABLE IF EXISTS kitchen_tickets');
        $pdo->exec('DROP TABLE IF EXISTS kitchen_versions');
        $pdo->exec('DROP TABLE IF EXISTS kitchen_stations');
    }
};
