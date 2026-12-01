# Phase 2: backend specification

## Scope

Implement the basket workshop data model, MySQL migration, public JSON API, server-side enquiry validation, and abuse controls. Do not add public business data, user uploads, customer records, a public enquiry reader, frontend experience, or administration in this phase.

## Data model

- `AdminUser`: email, password hash, roles, and creation time; public account creation is not exposed.
- `Category`: unique slug, description, publication state, and catalogue order.
- `Product`: category, unique slug, descriptions, JSON configuration options, publication and featured flags, ordering, optional starting price/currency and availability, and SEO metadata.
- `ProductPhoto`: persistent-storage path and image metadata (alt text, MIME type, size, dimensions, primary flag and order). Binary files are not stored in MySQL.
- `Enquiry`: contact details, preferred response method, message, optional product, product-name/slug snapshots, requested option object, processing state, internal notes, and timestamps.
- `Customer`: optional manual relationship to enquiries. Public submissions never create or match customers automatically.
- `SiteSetting`: JSON setting value and explicit `is_public` flag.

The initial migration preserves products if a category is deleted (`RESTRICT`), deletes photo metadata with its product (`CASCADE`), and keeps an enquiry's product snapshot if its product is deleted (`SET NULL`). No real business content or customer data is seeded.

## Public API

| Method and path | Behavior |
| --- | --- |
| `GET /api/v1/settings` | Return whitelisted settings where `is_public` is true; return `null` placeholders for missing workshop details. |
| `GET /api/v1/categories` | Return published categories only. |
| `GET /api/v1/products` | Return products whose product and category are published. Supports category, text, featured, sort, and pagination filters; page size is at most 50. |
| `GET /api/v1/products/{slug}` | Return a published product and photo URLs, or JSON 404. |
| `POST /api/v1/enquiries` | Validate and store a request, then return 202. Invalid data returns 422; malformed JSON returns 400. |

Responses expose public catalogue fields only. There is no GET endpoint for enquiries, customers, users, or private settings. Product photos are served from the separate read-only `/media/` mount; invalid stored paths do not create URLs.

## Enquiry protection

- Require JSON and validate fields on the server. Name is limited to 120 characters, message to 4,000, and contact values have format and size checks. The selected contact method must have its corresponding contact value.
- Accept requested options as an object with no more than 20 string values, bounded key/value lengths, and a 5 KB encoded limit.
- Allow only a currently published product to be attached to a public enquiry.
- Return the same accepted response for a correctly filled honeypot without saving a record.
- Apply a Symfony sliding-window limit of five submissions per minute per client IP. Nginx also limits the endpoint to 10 requests per minute with a burst of two, caps the body at 64 KB, and supplies `Retry-After` on edge-limit responses.
- Nginx forwards its observed peer address to Symfony; Symfony trusts only the immediate proxy address so client-supplied forwarding headers cannot select an arbitrary limiter key.
- No CAPTCHA is enabled. No CORS policy is needed because the public client and API use the same origin.

## Dependency decisions

Composer locks Doctrine ORM 3.8.0, DoctrineBundle 3.4.2, Doctrine Migrations 3.10.0, MigrationsBundle 4.0.1, and Symfony Validator, RateLimiter, and Security Core 7.4 components. PHPUnit 12.5.45 and Symfony BrowserKit 7.4 are development dependencies. SQLite's PDO extension exists in the PHP development image so functional tests use an isolated in-memory database instead of altering MySQL.

## Verification results (2026-11-30)

- PHP syntax check for source and tests in the PHP container: passed.
- `doctrine:mapping:info`: all seven entities are mapped.
- `doctrine:migrations:diff`: generated the initial schema migration.
- `doctrine:migrations:migrate --no-interaction`: applied the migration to the local MySQL volume.
- `doctrine:schema:validate`: mapping and MySQL schema are in sync.
- `doctrine:migrations:status`: one migration executed, no pending migrations.
- `php vendor/bin/phpunit`: 10 tests and 35 assertions passed using in-memory SQLite. Coverage includes published data, product details, filters and price sorting, public settings, valid and invalid submissions, honeypot handling, unpublished products, no public enquiry read, and rate-limit response headers.
- `nginx -t`: passed. `GET /api/v1/products` through `http://localhost:8080` returned HTTP 200 with an empty catalogue, as expected before Phase 3 content or confirmed business data is added.
- MySQL, PHP-FPM, Vite, and Nginx containers are running and healthy.
