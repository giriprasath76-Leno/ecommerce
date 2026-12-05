# Local development

Open this folder in PowerShell 7 with Docker Desktop running in Linux-container mode. The Compose project is `jewellery-codex-local`. All runtimes and testing tools run in containers.

```powershell
./docker/init-local.ps1
docker compose config --quiet
docker compose build app
docker compose run --rm --no-deps app composer install --no-interaction --prefer-dist
docker compose --profile tools run --rm --no-deps assets npm ci
docker compose --profile tools run --rm --no-deps assets npm run build
# Generate the key only for a new local environment with an empty APP_KEY.
docker compose run --rm --no-deps app php artisan key:generate --force
docker compose up -d --wait db app
docker compose exec -T app php artisan migrate --seed --force
```

| Route | Local URL |
|---|---|
| Storefront | http://localhost:8088/ |
| Customer sign-in | http://localhost:8088/login |
| Customer registration | http://localhost:8088/register |
| Staff sign-in | http://localhost:8088/admin/login |
| Database health | http://localhost:8088/api/v1/health |
| Laravel liveness | http://localhost:8088/up |

Open the private `.env` file for the generated `DEV_CUSTOMER_EMAIL` and `DEV_CUSTOMER_PASSWORD`, or the matching `DEV_ADMIN_*` values. On the first staff sign-in, set up the authenticator with the key shown on screen and enter its six-digit code. Keep the local passwords and authenticator key private. The development seeder uses an existing user's password as-is on reruns.

```powershell
docker compose exec -T app php artisan test
docker compose --profile test run --rm browser-tests
docker compose exec -T app composer check-platform-reqs
docker compose --profile tools run --rm --no-deps assets npm run typecheck
```

PHPUnit uses the separate `jewellery_test` database and its scoped MySQL user. Playwright uses the running preview. Run browser tests against local synthetic data. Change ports in `.env` and keep `APP_URL` aligned if 8088 is occupied.

## Optional tools

- Hot reload uses `docker compose --profile tools up -d assets` after npm dependencies are installed. Vite listens at http://localhost:5178/. Stop it with `docker compose stop assets` before returning to compiled assets. If a forced stop leaves a stale hot marker, remove only `storage/framework/vite.hot` inside the app container after confirming Vite has stopped.
- Mailpit uses `docker compose --profile mail up -d mailpit` and opens at http://localhost:8028/. Set `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit` and `MAIL_PORT=1025` in local `.env`. After requesting a verification or reset message, run `docker compose exec -T app php artisan schedule:run` to process the queued mail.
- phpMyAdmin uses `docker compose --profile database-ui up -d phpmyadmin` and opens at http://localhost:8089/. Sign in with the local `DB_USERNAME` and `DB_PASSWORD`.
- `docker compose stop` stops the project while preserving its volumes. `docker compose up -d --wait db app` resumes the compiled preview.

Production configuration starts from `docker/production.env.example` and goes in the private application directory. GoDaddy verification, staging, and deployment have separate gates. Keep development credentials and Docker tool services out of the release.
