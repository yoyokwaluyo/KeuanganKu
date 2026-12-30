
# MyCashflow

**MyCashflow** is a household financial management application built with Laravel and Filament. It helps households manage income, expenses, accounts, monthly budgets, savings goals, and financial reporting in one centralized application.

## Features

### 1. Household Management
- Manage household information.
- Multiple household members.
- Role-based access: Owner, Admin, and Member.
- Household-based data isolation.

### 2. Account Management
- Manage multiple financial accounts.
- Support bank accounts, cash, e-wallets, and savings.
- Record initial balances.
- Automatically calculate current balances based on posted transactions.

### 3. Category Management
- Separate income and expense categories.
- Parent and child categories.
- Custom icons and colors.
- Activate or deactivate categories.

### 4. Transaction Management
- Record income and expenses.
- Transfer between accounts.
- Record transaction date and time.
- Edit and cancel transactions.
- Transaction history and status tracking.

### 5. Budget Management
- Set monthly budgets by expense category.
- Monitor budget realization.
- Track remaining budgets.
- View budget usage percentages.

### 6. Savings Goals
- Create savings targets.
- Record contributions and withdrawals.
- Monitor collected funds and progress.
- Track target dates.

### 7. Monthly Closing
- Close completed financial periods.
- Lock transactions in closed periods.
- Reopen periods with a reason.
- Store monthly financial snapshots.

### 8. Dashboard
- Financial overview.
- Income and expense summaries.
- Total account balances.
- Budget overview.
- Cashflow chart.
- Savings goal progress.
- Recent transactions.
- Configurable cashflow chart periods.

### 9. Authentication
- Secure login using Filament authentication.
- Household-based access.
- Role-based authorization.

## Technology Stack

| Component | Technology |
|---|---|
| Backend | Laravel 13 |
| Admin Panel | Filament 5 |
| Language | PHP 8.3+ |
| Database | MySQL |
| Frontend | Filament UI, Livewire, Tailwind CSS |
| Authentication | Filament Authentication |
| Currency | Indonesian Rupiah (IDR) |
| Timezone | Asia/Jakarta |

## Requirements

- PHP 8.3 or newer
- Composer 2.x
- MySQL 8.x or compatible version
- Node.js and npm (for frontend asset compilation)
- PHP extensions required by Laravel and Filament

## Installation

### 1. Clone repository

```bash
git clone https://github.com/YOUR_USERNAME/mycashflow.git
cd mycashflow
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Configure environment

```bash
cp .env.example .env
```

Update `.env` with your local database configuration:

```env
APP_NAME=MyCashflow
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=keuangan_ku
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate application key

```bash
php artisan key:generate
```

### 5. Run database migrations

```bash
php artisan migrate
```

### 6. Build frontend assets

```bash
npm run build
```

### 7. Start development server

```bash
composer run dev
```

Open:

```text
http://127.0.0.1:8000
```

The application redirects the root URL to the login page.

## Useful Commands

Clear application caches:

```bash
php artisan optimize:clear
```

Run migrations:

```bash
php artisan migrate
```

Build production assets:

```bash
npm run build
```

Check routes:

```bash
php artisan route:list
```

Check application environment:

```bash
php artisan about
```

## Security

- Never commit `.env` files.
- Never expose database credentials or application keys.
- Use HTTPS in production.
- Set `APP_DEBUG=false` in production.
- Configure appropriate household and role permissions.
- Back up the production database regularly.

## Deployment

Production deployment instructions will be documented according to the selected hosting environment and server configuration.

## Project Status

MyCashflow is under active development. Core household finance modules and dashboard functionality have been implemented.

## License

Private project. All rights reserved.