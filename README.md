# Woven basket workshop site

An independent React storefront and Symfony API for a Johannesburg basket-weaving workshop. The catalogue and business settings start without workshop-specific content; add only details confirmed by the workshop. No company name, address, product facts, photographs, prices, availability, delivery promises, or customer data are invented.

## Stack pinned for the initial setup

- PHP 8.5.13 with PHP-FPM
- Symfony 7.4.24 (7.4 LTS line), including FrameworkBundle, SecurityBundle, Validator, RateLimiter, and Twig
- EasyAdmin 5.10.4 for the protected Russian- and English-language administration panel
- Doctrine ORM 3.8.0, DoctrineBundle 3.4.2, Doctrine Migrations 3.10.0, MigrationsBundle 4.0.1
- Symfony Validator, RateLimiter, and Security Core 7.4 components
- PHPUnit 12.5.45 and Symfony BrowserKit 7.4 for containerized API tests
- MySQL Server 8.4.13 LTS (`mysql:8.4.13.1` container image)
- React and React DOM 19.3.1
- Vite 8.4.0, `@vitejs/plugin-react` 6.3.0, TypeScript 7.0.2
- Vitest 5.1.2, jsdom 31.0.1, and Testing Library for frontend flow tests
- Node.js 26.13.0 (LTS)
- Nginx 1.30.8
- Composer 2.11.3

Exact JavaScript versions are recorded in `frontend/package.json` and `frontend/package-lock.json`. Symfony 7.4 packages are resolved and pinned in `backend/composer.lock`. Container image tags are pinned in `Dockerfile` and `compose.yaml`; update those pins deliberately and rebuild.

## Requirements

- Docker Desktop with Docker Compose v2
- A free local TCP port (default `8080`)

No host PHP, Composer, Node.js, or MySQL installation is needed to run the project.

## First launch

1. Copy `.env.example` to `.env`.
2. Set `APP_SECRET`, `MYSQL_PASSWORD`, and `MYSQL_ROOT_PASSWORD` to local-only random hexadecimal values. Keep `.env` private; it is excluded from this repository.
3. Start the services:

   ```sh
   docker compose up --build -d
   ```

4. Wait for readiness and open [http://localhost:8080](http://localhost:8080):

   ```sh
   docker compose ps
   docker compose exec php php bin/console about
   ```

5. Apply the current database schema:

   ```sh
   docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
   ```

In the local Compose setup, Nginx routes `/`, `/baskets/{slug}`, `/api/v1`, `/admin`, and `/health` to Symfony. It serves uploaded photos and EasyAdmin assets directly, and proxies other storefront requests to Vite. All routes use the same local origin, so CORS is not enabled. MySQL is reachable only from the Compose network. The Dockerfile also has a production Nginx target, but this repository does not configure or verify a hosted production deployment.

The storefront has home, catalogue, basket detail, ordering steps, contact, and draft privacy pages. It starts without catalogue or business content: until these are configured, the catalogue shows its empty state, WhatsApp links stay hidden, and temporary woven illustrations stand in for photographs. The local preview stores enquiries in MySQL but does not send email or WhatsApp notifications.

## Public API

- `GET /api/v1/settings` returns only whitelisted public settings; business-specific values remain `null` until confirmed and entered.
- `GET /api/v1/categories` and `GET /api/v1/products` expose published categories and products only. Product listing supports `category`, `q`, `featured`, `sort`, `page`, and `perPage` filters; page size is capped at 50.
- `GET /api/v1/products/{slug}` returns a published product and its public photo metadata.
- `POST /api/v1/enquiries` validates the contact channel, message, product and option fields. A honeypot, a five-per-minute Symfony limiter, an Nginx edge limiter, and a 64 KB body limit protect submissions. There is no public read route for enquiries.

Run the isolated API suite in the PHP container with `docker compose exec php php vendor/bin/phpunit`. It uses in-memory SQLite and does not modify the MySQL database.

Run the public React flow suite in the Vite container with `docker compose exec vite npm test`. Run a frontend type-check and production bundle inside the Vite container without leaving build output in the project with `docker compose exec vite npm run build -- --outDir /tmp/frontend-check`.

## Common commands

```sh
# View service state and health
docker compose ps

# Follow logs
docker compose logs -f nginx php mysql vite

# Stop the containers while keeping the database, uploaded-photo, and dependency volumes
docker compose down

# Start again
docker compose up -d

# Rebuild after changing a base image or dependency lockfile
docker compose build --pull
docker compose up -d

# Run the public page and enquiry flow tests in the Vite container
docker compose exec vite npm test

# Run the isolated API tests in the PHP container
docker compose exec php php vendor/bin/phpunit
```

Do not use `docker compose down --volumes` for routine stopping or updating; it deletes persistent local data. The named `mysql_data` volume holds MySQL data, and `basket_photos` is separate persistent storage reserved for uploaded photographs. Vite dependencies, Composer's vendor directory, and Symfony's cache use separate local volumes.

## Database and photo backups

Create a local backup directory before the first backup. This command writes a SQL dump to the host without displaying the root password:

```sh
mkdir -p backups
docker compose exec -T mysql sh -c 'exec mysqldump --single-transaction -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > backups/database.sql
```

Back up the `basket_photos` volume separately before storing real photographs there. With containers running:

```sh
docker compose exec -T php tar -czf - -C /var/www/uploads . > backups/basket-photos.tar.gz
```

Keep backups outside the application directory or ensure they remain excluded from the repository.

## Administration

The administration panel is available in Russian and English at [http://localhost:8080/admin](http://localhost:8080/admin). Choose a language on the login page and change it in the settings screen after signing in. The selection is saved in a browser cookie and Symfony session, and the React interface reads the same cookie. There is no public registration page or preset administrator account. Create the first administrator interactively in the PHP container:

```sh
docker compose exec php php bin/console app:admin:create
```

The command first asks for a language, then requests an email address and a password of at least 12 characters with confirmation. Its prompts and messages use the selected language; only a password hash is stored. Sign in at `/admin/login`. Access is restricted to administrators, login attempts are limited, forms use CSRF protection, and logout invalidates the session.

Administrators can manage categories, baskets, photos, public site settings, customers, and enquiries. A category with baskets cannot be deleted. Enquiries can be filtered by status and date, updated, assigned to a customer manually, and annotated internally; they cannot be created or deleted in the panel. Photo uploads accept JPEG, PNG, or WebP up to 8 MB. Uploaded files and the MySQL data use separate persistent Compose volumes.

Add only confirmed business details and product information before publishing. The privacy page remains a clearly marked local draft until the workshop supplies and reviews its legal name, address, privacy contact, purposes, retention period, recipients, hosting location, and data-rights process. The POPIA notes in [Phase 4 specification](docs/specifications/phase-4-admin.md) are an implementation checklist, not legal advice.

## Specifications

- [Infrastructure (Phase 1)](docs/specifications/phase-1-infrastructure.md)
- [Backend (Phase 2)](docs/specifications/phase-2-backend.md)
- [Public storefront (Phase 3)](docs/specifications/phase-3-frontend.md)
- [Administration (Phase 4)](docs/specifications/phase-4-admin.md)
