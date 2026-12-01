# Phase 4 — Administration and privacy readiness

## Scope

Implement the protected Russian- and English-language `/admin` panel, administrator provisioning, catalogue and photograph management, public settings, enquiry workflow, and the privacy readiness work requested in the project brief. Do not create a default administrator, invent business details, seed customer data, or add sample product photographs.

## Delivered

- EasyAdmin dashboard and CRUD screens for categories, baskets, photographs, customers, site settings, and enquiries.
- Administrator sign-in at `/admin/login`; there is no public registration route. The first account is created interactively with `app:admin:create` inside the PHP container. The command asks for a language first and uses it for the remaining prompts and messages. Passwords are hashed by Symfony; the command requires a 12-character minimum and confirmation.
- Administrators can switch between Russian and English on the login page and in settings. The selected language is saved in a one-year browser cookie and the Symfony session; the React interface reads the cookie. Russian is the default.
- `/admin` is role-protected. Login forms use CSRF, Symfony login throttling allows five attempts per 15 minutes, logout requires a CSRF token and invalidates the session, and session cookies use `HttpOnly`, `SameSite=Lax`, and automatic `Secure` when served over HTTPS.
- Category, basket, customer, and setting fields have server-side validation. A category with baskets cannot be deleted, and the database relationship uses `RESTRICT`.
- Photograph uploads accept JPEG, PNG, or WebP up to 8 MB. The server checks the actual file type and image metadata, records dimensions and size, keeps files in the persistent `basket_photos` volume, and removes replaced or deleted files after successful database changes. Each basket can have one primary photograph.
- Enquiries are read-only for contact details and the originally selected basket. Administrators can change status, add internal notes, filter by status/date, and manually link an existing customer. The panel cannot create or delete enquiries and does not auto-match customers.
- The dashboard shows counts of new enquiries, published baskets, and published categories. It does not report page views because the project has no page-view collection.
- Site-setting keys are restricted to the public allowlist and cover the home-page text, contacts, WhatsApp, order process, delivery information, currency, and privacy notice. The public privacy page renders configured notice text as escaped plain text; without it, the page displays the local-review draft.
- The public API still returns only whitelisted public settings and published catalogue data. No separate public administration API was added.

## POPIA review for the implemented data flow

This is an implementation review, not a legal opinion or a certification of compliance. The enquiry form records a person's name, chosen contact method, phone number or email address, message, selected basket, and requested options. The admin panel can also store customer names, contact details, and internal enquiry notes. These records can identify people, so the implementation treats them as personal information; this is an inference from the data fields and the Act's definitions.

The form's rate limiter is keyed by the request IP address for a short window. Web-server access/error logs and the host environment may also retain IP addresses and request metadata. The site has no analytics service or marketing list. Enquiries are stored in the local MySQL database; the preview does not send them to email or WhatsApp. Production hosting, retention, and service providers remain unknown.

The South African Act requires a responsible party to make reasonable efforts to inform people about matters such as the information collected, responsible party name/address, purpose, whether supply is voluntary or mandatory, consequences of not supplying it, recipients, rights, and the Regulator's contact details. It also addresses specific purposes, retention, reasonable security safeguards, access/correction, and security-compromise notifications. See the [official Act](https://www.justice.gov.za/legislation/acts/2013-004.pdf), particularly sections 13–14, 18–24, and 19–22, and the Information Regulator's [security-compromise fact sheet](https://inforegulator.org.za/2025/08/19/fact-sheet-handling-of-security-compromises/).

Before collecting real customer information, the workshop must confirm and publish:

1. Its legal/trading name, address, privacy contact, and applicable Information Officer details.
2. The purpose and lawful basis for each field; which fields are required or optional and what happens if they are omitted.
3. The recipients and service providers, hosting country, any cross-border transfers, and safeguards/agreements with operators.
4. Retention and deletion periods for enquiries, customer records, database backups, rate-limit state, and server logs.
5. A working process and contact for access, correction, objection, deletion, and complaints, plus a security-incident response process.
6. Whether the business will use direct marketing. The current site has no marketing consent or marketing feature; do not repurpose enquiry details for unsolicited marketing without separately checking the Act and current Regulator guidance.

The public `/privacy` page deliberately remains labelled as a draft until these facts are confirmed. The owner can enter the finished notice under the privacy-policy setting; the displayed text is plain text, not executable HTML. The workshop should review that notice and the actual hosting/data flow before launch.

## Operations

Start the panel with the existing Compose services and open `http://localhost:8080/admin`. Create an account with:

```sh
docker compose exec php php bin/console app:admin:create
```

There is no seeded administrator; create one with the command above before signing in.

Photographs and customer/enquiry records are persisted in separate storage. Routine shutdown must use `docker compose down` without `--volumes`. Back up the MySQL volume and `basket_photos` separately before storing real information.

## Acceptance checks

Run project commands from the project directory, inside their service containers:

```sh
docker compose exec php php vendor/bin/phpunit
docker compose exec php php bin/console doctrine:schema:validate
docker compose exec vite npm test
docker compose exec vite npm run build -- --outDir /tmp/frontend-check
docker compose ps
```

The results below document the local Phase 4 handoff. Repeat the relevant checks after later changes. They do not constitute a legal review, production security assessment, or test of external hosting and notification providers.

### Recorded local results

They predate the later changes to admin language selection, administrator provisioning messages, and EasyAdmin asset routing, and do not verify those changes.

- PHP suite: 18 tests, 95 assertions passed in the PHP container.
- Frontend suite: 5 tests passed in the Vite container.
- Frontend TypeScript check and production bundle: passed in the Vite container; output was written to `/tmp/frontend-check` inside that container.
- Doctrine mapping and live MySQL schema: in sync.
- Local runtime: homepage and `/health` returned HTTP 200 through Nginx; homepage settings, categories, and featured-product API requests returned HTTP 200 in the browser. All four Compose services reported healthy after PHP-FPM's Symfony cache was cleared and the PHP container was restarted.
- Composer manifest validation passed with one intentional warning: EasyAdmin is pinned to an exact version to keep the newly added admin dependency reproducible.
- Composer audit: no security vulnerability advisories found for locked PHP dependencies.
