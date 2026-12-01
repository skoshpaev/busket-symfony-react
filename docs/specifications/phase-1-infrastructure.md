# Phase 1: infrastructure specification

## Goal

Create an independent local-development foundation for a basket workshop storefront.

## Decisions

- Symfony/PHP-FPM and React/Vite are separate runtimes behind one Nginx origin. In local development, Nginx sends `/`, `/baskets/{slug}`, `/api/v1`, `/admin`, and `/health` to Symfony, serves `/media/` and `/bundles/easyadmin/` from their volumes, and proxies remaining storefront requests to Vite. This avoids CORS configuration.
- The Dockerfile includes a production Nginx target that serves the built storefront and routes API and admin requests to PHP-FPM. The local Compose setup mounts the development configuration; a hosted production deployment has not been configured or verified.
- MySQL is available only on the Compose network. Its data directory uses a named volume.
- Uploaded photos are reserved for a separate named volume and never stored in MySQL. User uploads are excluded from version control and the Docker build context.
- Vite dependencies and Composer's `vendor` directory use separate named volumes so host dependencies are unnecessary.
- No company name, address, product, price, photo, stock level, delivery promise, or customer information is seeded.
- No migrations, catalogue endpoints, customer-facing order flow, authentication, or admin panel are part of this phase.

## Pinned versions

| Component | Version |
| --- | --- |
| PHP-FPM | 8.5.13 |
| Symfony | FrameworkBundle 7.4.24 (7.4 LTS line; resolved components are recorded in `backend/composer.lock`) |
| Composer | 2.11.3 |
| MySQL Server | 8.4.13 LTS (`mysql:8.4.13.1` container image) |
| Node.js | 26.13.0 LTS |
| React / React DOM | 19.3.1 |
| Vite | 8.4.0 |
| `@vitejs/plugin-react` | 6.3.0 |
| TypeScript | 7.0.2 |
| Nginx | 1.30.8 |

Versions were checked against the [Symfony release list](https://symfony.com/releases), [PHP supported versions](https://www.php.net/supported-versions.php), [Composer downloads](https://getcomposer.org/download/), [Node.js release schedule](https://nodejs.org/en/about/previous-releases), [React 19.3 release notes](https://react.dev/blog/2026/09/09/react-19-3), [Vite release information](https://vite.dev/releases), [MySQL 8.4 release notes](https://dev.mysql.com/doc/relnotes/mysql/8.4/en/), and [NGINX stable downloads](https://nginx.org/en/download.html) on 2026-11-30.

## Acceptance checks

- `docker compose config` parses the Compose file.
- Docker images build, including the React production bundle.
- MySQL, PHP-FPM, Vite, and Nginx report healthy.
- The storefront placeholder and Symfony `/health` endpoint respond through the same local origin.
- MySQL and photo storage are separate persistent volumes; stopping the stack does not remove them.

## Verification results (2026-11-30)

- `docker compose config --quiet`: passed.
- `docker compose build --pull`: passed. The Docker build ran `npm ci`, `npm run build`, and Composer dependency installation in build stages. Host-generated dependency/build contents were removed; Compose uses Docker volumes for dependencies and leaves only empty mount-point directories in the source tree.
- `docker compose up -d`: passed. `windows-mysql-1`, `windows-php-1`, `windows-vite-1`, and `windows-nginx-1` are running and healthy.
- The published local port returned HTTP 200 for `/`; `/health` returned `{"status":"ok"}`.
- Restarted all services. They returned to healthy state, and a temporary marker survived a PHP container restart in the separate photo volume; the marker was removed afterward.
- The stack remains running at `http://localhost:8080`.

## Still needed before publication

- Provide the workshop name, confirmed contact and WhatsApp details, approved photographs, product facts, pricing policy, order/delivery terms, and privacy details.
