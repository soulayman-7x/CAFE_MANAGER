# 7X Café Manager

Web ERP & POS system for cafés and restaurants in Morocco, built to run on a local Apache / PHP / MySQL server over LAN.

## Stack

- **Backend:** PHP 8.2+ (`declare(strict_types=1)`), Custom MVC (`Controllers → Services → Repositories → PDO`)
- **Database:** MySQL / MariaDB (InnoDB, `utf8mb4_unicode_ci`, UTC timestamps converted to `Africa/Casablanca`)
- **Frontend:** HTML, Tailwind CSS (self-hosted build), Vanilla JavaScript (`fetch` + AJAX polling)
- **Languages:** Arabic (RTL) and French (LTR)
- **Currency:** MAD (DH)

## Setup

1. Ensure PHP 8.2+, Composer, MySQL/MariaDB, Git, and Node.js (for Tailwind build) are available.
2. Install git hooks once after cloning:
   ```bash
   bash scripts/git/install-hooks.sh
   ```
3. Copy `.env.example` to `.env` and fill in your local database and application configuration (never commit `.env`).
4. Install dependencies (once configured in Phase 0):
   ```bash
   composer install
   ```

## Documentation

- [Project Specification](docs/PROJECT_SPECIFICATION.md)
- [Progress Tracker](docs/PROGRESS.md)
- [Architecture & Spec Decisions](docs/DECISIONS.md)
- [Documentation Index](docs/README.md)
