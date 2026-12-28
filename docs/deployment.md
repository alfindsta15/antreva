# Deployment (ringkas)
1. PostgreSQL + Redis terkelola; set `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `DB_*`, `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`). Jangan commit `.env`.
2. `composer install --no-dev -o && php artisan migrate --force && php artisan config:cache route:cache`.
3. Jalankan `queue:work` (supervisor) dan `schedule:work`/cron `schedule:run` tiap menit.
4. Jangan jalankan `db:seed` di produksi (data demo).
5. Reverb/FCM: ditambahkan pada Phase 5 & 9.
