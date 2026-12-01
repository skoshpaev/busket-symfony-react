# Phase 3: public React storefront

## Scope

Build the English public website for a Johannesburg basket-weaving workshop. The administration panel and its management workflows were delivered separately in Phase 4. Do not publish invented business information, customer records, product facts, prices, photographs, availability, or delivery terms.

## Pages and behavior

- Home page with a workshop introduction, links to the collection and enquiry form, an order overview, featured products when configured, and a clearly labelled temporary woven illustration while approved photographs are unavailable.
- Catalogue with published categories, search, featured filter, sorting, and pagination. Empty, loading, and failed states are distinct.
- Directly addressable `/baskets/{slug}` product pages with a gallery or labelled placeholder, confirmed price only when present, configured options, and a product-linked enquiry form.
- Ordering, contact, and privacy pages. Contact details, WhatsApp, currency, hours, and delivery information are read from public settings; absent values stay hidden or explicitly pending.
- Enquiry fields include the preferred response method, contact details, message, optional basket, and optional size, colour, intended use, and requested changes. The form uses the versioned public API, shows server and network errors at the form, and displays a centered accessible success dialog on acceptance.
- The preview states that enquiries are stored in the development database and notifications are not connected. The privacy page is marked as a local draft and asks visitors not to submit real personal details.

## SEO and delivery

- Shared React metadata updates the title, description, canonical URL, Open Graph fields, and optional Product structured data as each page loads.
- Home and product routes return an HTML document from Symfony with title, description, canonical, Open Graph and structured metadata before React runs. Product pages include the confirmed name and description in the initial body. In development, the document loads the Vite entry; the production build reads the Vite manifest copied into the PHP image while Nginx serves the hashed frontend assets.
- The public product metadata uses only the published product's confirmed fields and safe public photo paths. It does not invent offers, availability, prices, or ratings.
- Layouts use responsive CSS, keyboard focus styles, a skip link, semantic labels and landmarks, and `prefers-reduced-motion` support.

## Data and legal notice

No business seed data or public sample photographs are included. The local MySQL database has no published catalogue records or confirmed settings, so WhatsApp links and contact values are absent in the preview.

The privacy page is an implementation draft, not legal advice or a compliance determination. Section 18 of POPIA describes information to provide when personal information is collected directly, including the responsible party and contact details, purpose, whether information is required and consequences of not providing it, recipients or categories of recipients, possible cross-border transfers, and applicable rights and complaint channels. The responsible party must confirm the real data flow, lawful basis, retention and access rules, and complete the notice before using the form with customers. Sources: [Protection of Personal Information Act 4 of 2013](https://www.gov.za/documents/protection-personal-information-act) and [Information Regulator contact page](https://inforegulator.org.za/contact-us/).

## Dependencies

- Vitest, jsdom, and Testing Library provide user-oriented React flow tests for the empty catalogue, configured WhatsApp link, product-linked enquiry and success dialog, and server validation messages. Exact versions are recorded in `frontend/package.json` and `frontend/package-lock.json`.
- No router or image-processing dependency was added. Direct product navigation is handled by the existing Nginx/Symfony route and React reads the browser path.

## Verification

- `docker compose exec vite npm test`: 4 React flow tests passed.
- `docker compose exec vite npm run build -- --outDir /tmp/basket-phase-3`: TypeScript check and production bundle passed; the output stayed inside the Vite container.
- `docker compose exec php php vendor/bin/phpunit`: 13 API and public-page tests passed, including initial HTML metadata and unpublished-product access (50 assertions).
- `docker compose exec php php bin/console doctrine:schema:validate`: Doctrine mapping and the MySQL schema are in sync.
- Local HTTP checks returned 200 for `/`, `/catalog`, `/health`, and the empty-filter API request. The unknown product route returned the expected 404; its direct HTML route loads Vite so React can display the unavailable-product page. All four containers are healthy at `http://localhost:8080`.

## Still needed before publication

- Provide the workshop's approved name, final copy, real product descriptions and options, approved photographs and alt text, confirmed prices and currency, availability, contact and WhatsApp details, operating hours, and collection or delivery terms.
- Confirm the responsible party, privacy contact, hosting region, service providers, access controls, retention periods, and rights-request process; revise the privacy draft to match the deployed system.
