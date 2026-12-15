<?php

declare(strict_types=1);

use Core\MigrationInterface;

return new class implements MigrationInterface {
    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS employees (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id BIGINT UNSIGNED NOT NULL,
                employee_code VARCHAR(30) NULL UNIQUE,
                full_name VARCHAR(150) NOT NULL,
                phone VARCHAR(30) NULL,
                email VARCHAR(150) NULL,
                job_title VARCHAR(100) NOT NULL,
                hire_date DATE NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'active',
                base_salary DECIMAL(12,2) NULL,
                notes TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                INDEX idx_employees_branch (branch_id),
                INDEX idx_employees_status (status),
                CONSTRAINT fk_employees_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            'ALTER TABLE users
                ADD COLUMN permissions_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER must_change_password,
                ADD CONSTRAINT fk_users_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT'
        );
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('ALTER TABLE users DROP FOREIGN KEY fk_users_employee, DROP COLUMN permissions_version');
        $pdo->exec('DROP TABLE IF EXISTS employees');
    }
};
