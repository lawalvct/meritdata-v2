# Deployment

- This app deploys to **shared hosting (cPanel)**, not Laravel Cloud. See `docs/REBUILD_PLAN.md` §13.
- The server has no Node: run `npm run build` locally and deploy `public/build`.
- On the server: `composer install --no-dev -o`, `php artisan migrate --force`, `php artisan storage:link`, `php artisan optimize`.
- `QUEUE_CONNECTION=sync` (no queue worker in v1) and `APP_DEBUG=false` in production.
- `storage/app/private` (signatures, photos) must never be web-accessible and must be included in backups.
