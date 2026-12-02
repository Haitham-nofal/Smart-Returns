# Smart Returns

Seller-side returns dashboard API built with Laravel. Sellers see analytics about product returns and can manage return policies.
Built in a backend team coordinating with a frontend team through feature branches and reviewed pull requests.

## Features I built

- Overview analytics API (date range filter): approved, rejected and pending returns, return rate, return reasons breakdown with percentages, top returned products, daily returns trend, and change compared with the previous period
- Service layer (OverviewService) and Form Request validation
- Return policy settings: generates six policy PDFs per seller (return policy, return period, conditions, refund, exchange, shipping) with Dompdf, stores them on the public disk with versioned file names, and uses a cache lock to avoid generating them twice at the same time
- JSON responses through API Resources

## Tech stack

PHP 8.2, Laravel 12, MySQL, Laravel Sanctum, JWT auth, barryvdh/laravel-dompdf, Laravel Reverb

## Setup

```bash
git clone <repo-url> smart-returns
cd smart-returns
composer install
cp .env.example .env
php artisan key:generate
# set DB_* in .env, then:
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

## Notes

- The PDF templates in `resources/views/pdf` are simple policy documents and were generated with AI assistance. The generation, storage and locking logic is in `SettingsController`.
- Routes are in `routes/api.php`.
