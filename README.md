# MicroJob Task Management

Laravel 12 backend, Admin Panel and Customer Website for the MicroJob Task Management platform (Flutter mobile app uses the same REST API).

## Features
- Subscription packages (multiple active packages, profit %, per-task reward, 12h task cooldown)
- Micro-job tasks with screenshot evidence, timer/ad-click detection and Admin review
- Wallet: deposits, withdrawals, admin-managed payment methods & withdrawal commission
- Multi-level referral & commission system with referral tree
- Client mode: post jobs (4-step wizard, 196 countries, categories & subcategories)
- Leaderboard, notifications, branding settings

## Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
# configure DB_* in .env (MySQL)
php artisan migrate --seed
php artisan serve
```
