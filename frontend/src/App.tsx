import { cloneElement, useEffect, useRef, useState } from 'react';
import type { FormEvent, ReactElement, ReactNode } from 'react';
import { ApiError, getData, formatPrice, postEnquiry, settingText, whatsappHref } from './api';
import type { ApiEnvelope, Category, PageMeta, Product, ProductPhoto, PublicSettings } from './api';
import { usePageSeo } from './seo';

interface Resource<T> {
  data: ApiEnvelope<T> | null;
  error: Error | null;
  loading: boolean;
}

const emptySettings: PublicSettings = {
  workshop_name: null,
  tagline: null,
  intro: null,
  contact_email: null,
  contact_phone: null,
  whatsapp_number: null,
  workshop_area: null,
  business_hours: null,
  delivery_areas: null,
  delivery_cost: null,
  currency: null,
  order_process: null,
  privacy_policy: null,
};

function useResource<T>(path: string | null): Resource<T> {
  const [data, setData] = useState<ApiEnvelope<T> | null>(null);
  const [error, setError] = useState<Error | null>(null);
  const [loading, setLoading] = useState(path !== null);

  useEffect(() => {
    if (!path) {
      setData(null);
      setError(null);
      setLoading(false);
      return;
    }

    const controller = new AbortController();
    setData(null);
    setLoading(true);
    setError(null);

    getData<T>(path, controller.signal)
      .then(setData)
      .catch((caught: unknown) => {
        if (caught instanceof Error && caught.name === 'AbortError') return;
        setError(caught instanceof Error ? caught : new Error('The request could not be completed.'));
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false);
      });

    return () => controller.abort();
  }, [path]);

  return { data, error, loading };
}

export function App() {
  const settingsResource = useResource<PublicSettings>('/api/v1/settings');
  const settings = settingsResource.data?.data ?? emptySettings;
  const path = window.location.pathname.replace(/\/+$/, '') || '/';
  const basketMatch = path.match(/^\/baskets\/([^/]+)$/);

  let page: ReactNode;
  if (path === '/') page = <HomePage settings={settings} />;
  else if (path === '/catalog') page = <CatalogPage settings={settings} />;
  else if (basketMatch) page = <ProductPage slug={decodePathPart(basketMatch[1])} settings={settings} />;
  else if (path === '/how-it-works') page = <HowItWorksPage />;
  else if (path === '/contact') page = <ContactPage settings={settings} />;
  else if (path === '/privacy') page = <PrivacyPage settings={settings} />;
  else page = <NotFoundPage />;

  return <SiteLayout settings={settings}>{page}</SiteLayout>;
}

function SiteLayout({ settings, children }: { settings: PublicSettings; children: ReactNode }) {
  const workshopName = settingText(settings.workshop_name) ?? 'Basket workshop';
  const email = settingText(settings.contact_email);
  const phone = settingText(settings.contact_phone);
  const whatsapp = whatsappHref(settings.whatsapp_number, 'Hello, I would like to ask about the basket workshop.');

  return (
    <>
      <a className="skip-link" href="#main-content">Skip to content</a>
      <aside className="preview-notice" aria-label="Local preview notice">
        <span className="preview-notice__dot" aria-hidden="true" />
        <p><strong>Local preview.</strong> Enquiries are saved in the development database; email and WhatsApp notifications are not connected yet.</p>
      </aside>
      <header className="site-header">
        <div className="site-header__inner">
          <a className="brand" href="/" aria-label={workshopName + ', home'}>
            <span className="brand__mark" aria-hidden="true">
              <svg viewBox="0 0 44 44" focusable="false">
                <path d="M7 13.5 22 7l15 6.5-15 6.7L7 13.5Z" />
                <path d="m7 22 15 6.7L37 22M7 30.5 22 37l15-6.5M15 10.5v17M22 7v23M29 10.5v19M7 22l30-8.5M7 30.5 37 22" />
              </svg>
            </span>
            <span className="brand__words">
              <strong>{workshopName}</strong>
              <small>Johannesburg, South Africa</small>
            </span>
          </a>

          <nav className="desktop-nav" aria-label="Main navigation">
            <a href="/catalog">The collection</a>
            <a href="/how-it-works">How it works</a>
            <a href="/contact">Contact</a>
          </nav>

          <a className="button button--small header-cta" href="/contact">Make an enquiry</a>

          <details className="mobile-menu">
            <summary aria-label="Open navigation menu">Menu</summary>
            <nav aria-label="Mobile navigation">
              <a href="/catalog">The collection</a>
              <a href="/how-it-works">How it works</a>
              <a href="/contact">Contact</a>
              <a href="/privacy">Privacy notice</a>
            </nav>
          </details>
        </div>
      </header>

      <main id="main-content">{children}</main>

      <footer className="site-footer">
        <div className="site-footer__main page-width">
          <div className="footer-intro">
            <p className="eyebrow eyebrow--light">Woven in Johannesburg</p>
            <p className="footer-statement">Good things have room to take shape.</p>
          </div>
          <div className="footer-links">
            <div>
              <p className="footer-heading">Explore</p>
              <a href="/catalog">The collection</a>
              <a href="/how-it-works">How it works</a>
              <a href="/contact">Make an enquiry</a>
            </div>
            <div>
              <p className="footer-heading">Contact</p>
              {email && <a href={'mailto:' + email}>{email}</a>}
              {phone && <a href={'tel:' + phone.replace(/[^+\d]/g, '')}>{phone}</a>}
              {whatsapp && <a href={whatsapp} target="_blank" rel="noreferrer">WhatsApp</a>}
              {!email && !phone && !whatsapp && <a href="/contact">Use the enquiry form</a>}
              <a href="/privacy">Privacy notice</a>
            </div>
          </div>
        </div>
        <div className="site-footer__bottom page-width">
          <span>Johannesburg, South Africa</span>
          <span>Workshop details will be added when confirmed.</span>
        </div>
      </footer>
    </>
  );
}

function HomePage({ settings }: { settings: PublicSettings }) {
  const featured = useResource<Product[]>('/api/v1/products?featured=true&perPage=3');
  const categories = useResource<Category[]>('/api/v1/categories');
  const name = settingText(settings.workshop_name) ?? 'Basket Workshop';
  const tagline = settingText(settings.tagline);
  const introduction = settingText(settings.intro);
  usePageSeo({
    title: 'Handwoven Baskets in Johannesburg | ' + name,
    description: 'Explore handwoven baskets from a Johannesburg workshop, or send an enquiry about a piece and the details you have in mind.',
    path: '/',
  });

  const featuredProducts = featured.data?.data ?? [];
  const publishedCategories = categories.data?.data ?? [];

  return (
    <>
      <section className="hero page-width">
        <div className="hero__copy">
          <p className="eyebrow"><span className="eyebrow__mark" /> JOHANNESBURG · WOVEN BY HAND</p>
          <h2>{tagline ?? 'Space for the things you carry.'}</h2>
          <p className="hero__lead">{introduction ?? 'Handwoven baskets from Johannesburg, shaped around your home, your routines and the ideas you bring to the workshop.'}</p>
          <p className="hero__support">Browse the current collection or start with a question. Size, colour, use and price can be discussed before you decide.</p>
          <div className="hero__actions">
            <a className="button" href="/catalog">Explore the collection</a>
            <a className="text-link" href="/contact">Talk about an idea</a>
          </div>
          <div className="hero__location">
            <span className="location-dot" aria-hidden="true" />
            <span>Made in Johannesburg, South Africa</span>
          </div>
        </div>
        <div className="hero__visual" role="img" aria-label="Temporary woven illustration. Workshop photographs have not been supplied yet.">
          <div className="hero-art" aria-hidden="true">
            <span className="hero-art__sun" />
            <span className="hero-art__handle" />
            <span className="hero-art__basket" />
            <span className="hero-art__shadow" />
            <span className="hero-art__stitch hero-art__stitch--one" />
            <span className="hero-art__stitch hero-art__stitch--two" />
          </div>
          <div className="visual-caption">
            <span className="visual-caption__line" />
            <span>Temporary illustration · replace with an approved workshop photograph</span>
          </div>
          <span className="visual-index" aria-hidden="true">A PLACE FOR YOUR THINGS</span>
        </div>
      </section>

      <section className="intro-band">
        <div className="page-width intro-band__inner">
          <p className="eyebrow">A good place to begin</p>
          <p className="intro-band__statement">A basket can start with a room, a routine, or a small detail you would like to get right.</p>
          <a className="text-link" href="/how-it-works">See how an enquiry becomes an order</a>
        </div>
      </section>

      <section className="section page-width" aria-labelledby="category-heading">
        <div className="section-heading section-heading--split">
          <div>
            <p className="eyebrow">Find your starting point</p>
            <h2 id="category-heading">Browse by what you need.</h2>
          </div>
          <a className="text-link" href="/catalog">View the collection</a>
        </div>
        {categories.loading ? (
          <LoadingMessage label="Loading categories" />
        ) : categories.error ? (
          <InlineNotice>Categories could not be loaded. Please refresh the page and try again.</InlineNotice>
        ) : publishedCategories.length > 0 ? (
          <div className="category-grid">
            {publishedCategories.slice(0, 4).map((category, index) => (
              <a className={'category-card category-card--' + (index + 1)} href={'/catalog?category=' + encodeURIComponent(category.slug)} key={category.slug}>
                <span className="category-card__texture" aria-hidden="true" />
                <span className="category-card__name">{category.name}</span>
                <span className="category-card__description">{category.description || 'Explore pieces in this collection.'}</span>
                <span className="category-card__action">Explore category</span>
              </a>
            ))}
          </div>
        ) : (
          <div className="empty-collection empty-collection--wide">
            <div className="empty-collection__symbol" aria-hidden="true"><WeaveGlyph /></div>
            <div>
              <p className="empty-collection__title">The collection is taking shape.</p>
              <p>Published categories and basket details will appear here as the workshop confirms them.</p>
            </div>
            <a className="text-link" href="/contact">Ask the workshop a question</a>
          </div>
        )}
      </section>

      <section className="featured-section" aria-labelledby="featured-heading">
        <div className="page-width section">
          <div className="section-heading section-heading--split">
            <div>
              <p className="eyebrow">A few pieces to meet</p>
              <h2 id="featured-heading">Made to find a place.</h2>
            </div>
            <a className="text-link" href="/catalog">Browse all baskets</a>
          </div>
          {featured.loading ? (
            <LoadingMessage label="Loading featured baskets" />
          ) : featured.error ? (
            <InlineNotice>Featured pieces could not be loaded. Please refresh the page and try again.</InlineNotice>
          ) : featuredProducts.length > 0 ? (
            <ProductGrid products={featuredProducts} currency={settingText(settings.currency)} />
          ) : (
            <div className="featured-empty">
              <div className="featured-empty__panel" role="img" aria-label="Temporary woven illustration. No product photographs have been provided yet.">
                <WeaveGlyph />
                <span>Temporary illustration</span>
              </div>
              <div className="featured-empty__copy">
                <p className="eyebrow">Catalogue in progress</p>
                <h3>Real baskets will go here.</h3>
                <p>There are no confirmed pieces to show yet. Until the workshop adds its catalogue, you can still ask about the kind of basket you have in mind.</p>
                <a className="button button--outline" href="/contact">Start an enquiry</a>
              </div>
            </div>
          )}
        </div>
      </section>

      <section className="section page-width" aria-labelledby="process-heading">
        <div className="section-heading section-heading--narrow">
          <p className="eyebrow">From first note to finished basket</p>
          <h2 id="process-heading">A conversation, then a plan.</h2>
          <p>Make the details clear together before anything is agreed or made.</p>
        </div>
        <div className="process-grid">
          <ProcessCard title="Share what you need" text="Choose a basket from the collection or describe an idea, its intended use and any details that matter to you." />
          <ProcessCard title="Agree the details" text="Discuss the basket, available options and price with the workshop before confirming an order." />
          <ProcessCard title="Confirm collection or delivery" text="The workshop will confirm the available collection or delivery arrangement and any cost with you." />
        </div>
        <div className="process-note"><span aria-hidden="true">✳</span><p>Current prices, making times and delivery arrangements are shared only after the workshop confirms them.</p></div>
      </section>

      <section className="home-cta page-width">
        <div className="home-cta__pattern" aria-hidden="true"><WeaveGlyph /></div>
        <div>
          <p className="eyebrow eyebrow--light">The next step is yours</p>
          <h2>What would your basket need to do?</h2>
          <p>Tell us about the space, size, colour or use you have in mind. The workshop can discuss what is possible with you.</p>
        </div>
        <a className="button button--light" href="/contact">Make an enquiry</a>
      </section>
    </>
  );
}

function CatalogPage({ settings }: { settings: PublicSettings }) {
  const params = new URLSearchParams(window.location.search);
  const category = params.get('category') ?? '';
  const query = params.get('q') ?? '';
  const featured = params.get('featured') ?? '';
  const sort = params.get('sort') ?? 'position';
  const page = Math.max(1, Number.parseInt(params.get('page') ?? '1', 10) || 1);
  const [queryDraft, setQueryDraft] = useState(query);
  const searchParams = new URLSearchParams();
  if (category) searchParams.set('category', category);
  if (query) searchParams.set('q', query);
  if (featured === 'true') searchParams.set('featured', 'true');
  if (sort !== 'position') searchParams.set('sort', sort);
  searchParams.set('page', String(page));
  searchParams.set('perPage', '12');
  const apiUrl = '/api/v1/products?' + searchParams.toString();
  const categories = useResource<Category[]>('/api/v1/categories');
  const products = useResource<Product[]>(apiUrl);
  const items = products.data?.data ?? [];
  const meta: PageMeta = products.data?.meta ?? { page, perPage: 12, total: 0, pages: 0 };

  usePageSeo({
    title: 'The Basket Collection | Johannesburg Workshop',
    description: 'Browse confirmed basket designs from a Johannesburg weaving workshop. Enquire about a piece or describe what you are looking for.',
    path: '/catalog',
  });

  return (
    <>
      <PageIntro eyebrow="The collection" title="Baskets with a purpose." description="Explore the published collection. If you have a particular size, colour or use in mind, you can include it in an enquiry." />
      <section className="page-width catalog-section" aria-labelledby="catalog-results-heading">
        <form className="catalog-filters" action="/catalog" method="get">
          <div className="field catalog-filters__search">
            <label htmlFor="catalog-search">Search baskets</label>
            <input id="catalog-search" type="search" name="q" value={queryDraft} onChange={(event) => setQueryDraft(event.target.value)} placeholder="Try a name or detail" />
          </div>
          <div className="field">
            <label htmlFor="catalog-category">Category</label>
            <select id="catalog-category" name="category" defaultValue={category}>
              <option value="">All categories</option>
              {(categories.data?.data ?? []).map((item) => <option value={item.slug} key={item.slug}>{item.name}</option>)}
            </select>
          </div>
          <div className="field">
            <label htmlFor="catalog-featured">Selection</label>
            <select id="catalog-featured" name="featured" defaultValue={featured}>
              <option value="">All baskets</option>
              <option value="true">Featured</option>
            </select>
          </div>
          <div className="field">
            <label htmlFor="catalog-sort">Sort by</label>
            <select id="catalog-sort" name="sort" defaultValue={sort}>
              <option value="position">Workshop order</option>
              <option value="name_asc">Name, A to Z</option>
              <option value="name_desc">Name, Z to A</option>
              <option value="price_asc">Price, low to high</option>
              <option value="price_desc">Price, high to low</option>
            </select>
          </div>
          <button className="button catalog-filters__submit" type="submit">Apply filters</button>
        </form>

        <div className="catalog-results-heading">
          <h2 id="catalog-results-heading">{meta.total === 1 ? '1 basket' : String(meta.total) + ' baskets'}</h2>
          {query && <p>Search results for “{query}”</p>}
        </div>

        {products.loading ? (
          <LoadingMessage label="Loading the collection" />
        ) : products.error ? (
          <InlineNotice>The collection could not be loaded. Please refresh the page and try again.</InlineNotice>
        ) : items.length > 0 ? (
          <>
            <ProductGrid products={items} currency={settingText(settings.currency)} />
            {meta.pages > 1 && <Pagination meta={meta} params={params} />}
          </>
        ) : (
          <div className="empty-collection empty-collection--catalog">
            <div className="empty-collection__symbol" aria-hidden="true"><WeaveGlyph /></div>
            <div>
              <p className="eyebrow">No published baskets yet</p>
              <h2>The collection is being prepared.</h2>
              <p>When the workshop confirms its basket details, the collection will appear here. You can still ask about an idea or a particular use.</p>
              <a className="button" href="/contact">Ask the workshop</a>
            </div>
          </div>
        )}
      </section>
    </>
  );
}

function Pagination({ meta, params }: { meta: PageMeta; params: URLSearchParams }) {
  const pageHref = (target: number) => {
    const next = new URLSearchParams(params);
    next.set('page', String(target));
    return '/catalog?' + next.toString();
  };

  return (
    <nav className="pagination" aria-label="Catalogue pages">
      {meta.page > 1 ? <a className="pagination__link" href={pageHref(meta.page - 1)}>Previous page</a> : <span />}
      <span aria-current="page">Page {meta.page} of {meta.pages}</span>
      {meta.page < meta.pages ? <a className="pagination__link" href={pageHref(meta.page + 1)}>Next page</a> : <span />}
    </nav>
  );
}

function ProductPage({ slug, settings }: { slug: string; settings: PublicSettings }) {
  const resource = useResource<Product>('/api/v1/products/' + encodeURIComponent(slug));
  const product = resource.data?.data ?? null;
  const photos = product?.photos?.filter((photo) => photo.url) ?? [];
  const primaryPhoto = photos.find((photo) => photo.primary) ?? photos[0] ?? null;
  const workshopName = settingText(settings.workshop_name) ?? 'Basket Workshop';
  const title = product?.seoTitle || (product ? product.name + ' | ' + workshopName : 'Basket details | Johannesburg Workshop');
  const description = product?.seoDescription || product?.shortDescription || product?.description || (product ? 'View details for ' + product.name + ' and send an enquiry to the Johannesburg basket workshop.' : 'Learn about a basket and send the workshop an enquiry.');
  const structuredData = product ? {
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: product.name,
    ...(product.description || product.shortDescription ? { description: product.description || product.shortDescription } : {}),
    ...(photos.length > 0 ? { image: photos.map((photo) => new URL(photo.url!, window.location.origin).toString()) } : {}),
  } : null;

  usePageSeo({
    title,
    description,
    path: '/baskets/' + encodeURIComponent(slug),
    type: 'product',
    image: primaryPhoto?.url ?? null,
    structuredData,
  });

  if (resource.loading) return <div className="page-width state-page"><LoadingMessage label="Loading basket details" /></div>;

  if (resource.error || !product) {
    const notFound = resource.error instanceof ApiError && resource.error.status === 404;
    return (
      <section className="page-width state-page">
        <p className="eyebrow">{notFound ? 'Basket not found' : 'Details unavailable'}</p>
        <h1>{notFound ? 'This basket is not available.' : 'We could not load this basket.'}</h1>
        <p>{notFound ? 'It may no longer be part of the published collection.' : 'Please refresh the page or return to the collection.'}</p>
        <a className="button" href="/catalog">Back to the collection</a>
      </section>
    );
  }

  const availableOptions = optionLines(product.configurationOptions);
  const price = formatPrice(product.priceFrom, settingText(settings.currency) ?? product.currency);
  const whatsapp = whatsappHref(settings.whatsapp_number, 'Hello, I would like to ask about ' + product.name + '.');

  return (
    <>
      <div className="page-width product-breadcrumb"><a className="text-link" href="/catalog">The collection</a><span aria-hidden="true">/</span><span>{product.category.name}</span></div>
      <section className="page-width product-detail">
        <div className="product-gallery">
          <div className="product-gallery__main">
            {primaryPhoto ? <ProductImage photo={primaryPhoto} name={product.name} loading="eager" /> : <ImagePlaceholder label={product.name} detail="Workshop photograph pending" />}
          </div>
          {photos.length > 1 && (
            <div className="product-gallery__thumbs" aria-label={String(photos.length) + ' photographs of ' + product.name}>
              {photos.map((photo) => <ProductImage photo={photo} name={product.name} key={photo.url} />)}
            </div>
          )}
        </div>
        <div className="product-copy">
          <p className="eyebrow">{product.category.name}</p>
          <h1>{product.name}</h1>
          {product.shortDescription && <p className="product-copy__lead">{product.shortDescription}</p>}
          {product.description && <p className="product-copy__description">{product.description}</p>}
          {price && <p className="product-price">From <strong>{price}</strong></p>}
          {product.availabilityStatus && <p className="availability-note">{product.availabilityStatus}</p>}
          {availableOptions.length > 0 && (
            <div className="product-options">
              <h2>Options listed for this basket</h2>
              <ul>{availableOptions.map((option) => <li key={option}>{option}</li>)}</ul>
            </div>
          )}
          <p className="product-copy__note">Price and any changes are confirmed with the workshop before an order is agreed.</p>
          <div className="product-copy__actions">
            <a className="button" href="#basket-enquiry">Ask about this basket</a>
            {whatsapp && <a className="text-link" href={whatsapp} target="_blank" rel="noreferrer">Continue on WhatsApp</a>}
          </div>
        </div>
      </section>
      <section className="page-width product-enquiry" id="basket-enquiry" aria-labelledby="product-enquiry-heading">
        <div className="product-enquiry__intro">
          <p className="eyebrow">A question about this piece</p>
          <h2 id="product-enquiry-heading">Tell us what you have in mind.</h2>
          <p>The basket is attached to your message. Add a preferred size, colour, use or any changes you would like to discuss.</p>
        </div>
        <EnquiryForm product={product} />
      </section>
    </>
  );
}

function HowItWorksPage() {
  usePageSeo({
    title: 'How to Order a Basket | Johannesburg Workshop',
    description: 'See the enquiry, design, price and collection steps for ordering a basket from the Johannesburg workshop.',
    path: '/how-it-works',
  });

  return (
    <>
      <PageIntro eyebrow="How it works" title="First a conversation. Then a basket." description="Take the time to agree on the shape, details and price before an order is confirmed." />
      <section className="page-width order-flow" aria-label="Order process">
        <ProcessCard title="Send an enquiry" text="Choose a published basket or share an idea. Include the size, colour, intended use or other details you would like to discuss." />
        <ProcessCard title="Agree the design and price" text="The workshop confirms the available options and price with you before the order is accepted." />
        <ProcessCard title="Making begins" text="Once the details are agreed, the workshop makes the basket to the confirmed plan." />
        <ProcessCard title="Confirm collection or delivery" text="The workshop confirms the available arrangement, area and any delivery cost with you before you decide." />
      </section>
      <section className="page-width order-note">
        <div className="order-note__mark" aria-hidden="true"><WeaveGlyph /></div>
        <div>
          <p className="eyebrow">Details to confirm</p>
          <h2>Nothing is assumed.</h2>
          <p>Prices, making times, stock and delivery arrangements are not published until the workshop confirms them for a specific order.</p>
          <a className="text-link" href="/contact">Ask a question about your order</a>
        </div>
      </section>
    </>
  );
}

function ContactPage({ settings }: { settings: PublicSettings }) {
  const selectedSlug = new URLSearchParams(window.location.search).get('product');
  const selected = useResource<Product>(selectedSlug ? '/api/v1/products/' + encodeURIComponent(selectedSlug) : null);
  const product = selected.data?.data ?? null;
  const email = settingText(settings.contact_email);
  const phone = settingText(settings.contact_phone);
  const area = settingText(settings.workshop_area);
  const hours = settingText(settings.business_hours);
  const deliveryAreas = settingText(settings.delivery_areas);
  const deliveryCost = settingText(settings.delivery_cost);
  const whatsapp = whatsappHref(settings.whatsapp_number, 'Hello, I would like to ask the basket workshop a question.');

  usePageSeo({
    title: 'Contact the Basket Workshop | Johannesburg',
    description: 'Send an enquiry to a Johannesburg basket weaving workshop. Ask about a basket, a size, a colour or a custom idea.',
    path: '/contact',
  });

  return (
    <>
      <PageIntro eyebrow="Contact" title="Start with a question." description="Share the basket, details or idea you would like to discuss. The workshop can confirm options and price before you decide." />
      <section className="page-width contact-layout">
        <div className="contact-details">
          <p className="eyebrow">The workshop</p>
          <h2>Johannesburg, South Africa</h2>
          <p>Ask about a basket, a detail or the next step in placing an order.</p>
          <dl>
            {area && <div><dt>Area</dt><dd>{area}</dd></div>}
            {deliveryAreas && <div><dt>Delivery area</dt><dd>{deliveryAreas}</dd></div>}
            {deliveryCost && <div><dt>Delivery cost</dt><dd>{deliveryCost}</dd></div>}
            {email && <div><dt>Email</dt><dd><a href={'mailto:' + email}>{email}</a></dd></div>}
            {phone && <div><dt>Phone</dt><dd><a href={'tel:' + phone.replace(/[^+\d]/g, '')}>{phone}</a></dd></div>}
            {hours && <div><dt>Hours</dt><dd>{hours}</dd></div>}
            {whatsapp && <div><dt>WhatsApp</dt><dd><a href={whatsapp} target="_blank" rel="noreferrer">Chat with the workshop</a></dd></div>}
          </dl>
          {!email && !phone && !whatsapp && <p className="contact-details__pending">Email, phone and WhatsApp are hidden until the workshop confirms its details.</p>}
          <div className="contact-rule"><span aria-hidden="true" /><p>No street address is shown until it is confirmed.</p></div>
        </div>
        <div className="contact-form-panel">
          {selectedSlug && selected.loading && <LoadingMessage label="Loading the selected basket" />}
          {selectedSlug && selected.error && <InlineNotice>The selected basket is no longer available. You can still send a general enquiry.</InlineNotice>}
          {product && <p className="selected-product">Your enquiry is about <strong>{product.name}</strong>.</p>}
          {!(selectedSlug && selected.loading) && <EnquiryForm product={product} />}
        </div>
      </section>
    </>
  );
}

function PrivacyPage({ settings }: { settings: PublicSettings }) {
  const customPolicy = settingText(settings.privacy_policy);
  usePageSeo({
    title: 'Privacy Notice | Basket Workshop',
    description: customPolicy
      ? 'Privacy information supplied by the Johannesburg basket workshop.'
      : 'A draft privacy notice for the local basket workshop preview, describing enquiry data and the details that need confirmation before launch.',
    path: '/privacy',
  });

  return (
    <>
      <PageIntro
        eyebrow="Privacy"
        title="Your details deserve care."
        description={customPolicy
          ? 'Read the workshop’s privacy information below.'
          : 'This is a draft notice for the local development preview. The workshop must confirm the missing business and data-handling details before the site is used with real customers.'}
      />
      <article className="page-width privacy-document">
        {customPolicy ? (
          <section>
            <h2>Workshop privacy notice</h2>
            <p className="privacy-custom">{customPolicy}</p>
          </section>
        ) : (
          <>
        <div className="privacy-draft"><strong>Draft for local review.</strong> Please do not submit real personal information in this preview.</div>
        <p className="privacy-updated">Last reviewed: 30 November 2026</p>

        <section>
          <h2>Who is responsible for your information?</h2>
          <p>The workshop’s legal or trading name, physical or registered address and privacy contact have not yet been provided. These details must be added before launch. For this local preview, submissions are stored in the project’s development database and are not sent to an email inbox or WhatsApp account.</p>
        </section>
        <section>
          <h2>What does the enquiry form collect?</h2>
          <p>If you submit the form, it sends your name, preferred reply method, the phone number or email address you provide, your message, the selected basket when applicable, and any requested size, colour, use or changes. The form uses these details only to record the enquiry in this preview. No marketing list or analytics service is connected.</p>
          <p>The form has a short-window abuse control that uses the request IP address. Server access and error logs may also include an IP address and request metadata. Log storage and retention for the eventual hosting service have not been confirmed.</p>
        </section>
        <section>
          <h2>Why is information collected?</h2>
          <p>The intended purpose is to receive a basket enquiry and keep the details needed to discuss the requested product or idea. The workshop still needs to confirm the lawful basis for its actual processing, which information is optional, the effect of leaving fields blank, the retention period and who can access the records.</p>
        </section>
        <section>
          <h2>Where is it stored and who receives it?</h2>
          <p>In this local development build, enquiry records are stored in the project’s MySQL database. The production hosting location, service providers, any other recipients and any transfer of information outside South Africa have not yet been selected or confirmed. This notice must be updated to describe the real deployment before launch.</p>
        </section>
        <section>
          <h2>Your requests and questions</h2>
          <p>Before launch, the workshop must publish a working privacy contact and a process for people to ask whether their information is held, request access or correction, or raise an objection. The South African Information Regulator accepts POPIA complaints; current contact information and the complaint process are on its <a href="https://inforegulator.org.za/contact-us/" target="_blank" rel="noreferrer">official contact page</a>.</p>
        </section>
        <section>
          <h2>What must be completed before launch?</h2>
          <ul>
            <li>Workshop name, responsible-party address and privacy contact.</li>
            <li>Confirmed purpose, lawful basis, required and optional fields, and the consequence of not providing them.</li>
            <li>Recipients and service providers, hosting location, any cross-border transfer, and the applicable safeguards.</li>
            <li>Record retention and deletion periods, access controls and a process for rights requests and security incidents.</li>
          </ul>
          <p>This draft is an implementation aid, not a legal assessment or a finding that the business complies with POPIA. Its outline follows the Act’s notification requirements for information collected directly from a person. The responsible party should review the actual data flow and complete the notice before collecting real customer information.</p>
        </section>
        <p className="privacy-source">Source: <a href="https://www.gov.za/documents/protection-personal-information-act" target="_blank" rel="noreferrer">Protection of Personal Information Act 4 of 2013, South African Government</a>.</p>
          </>
        )}
      </article>
    </>
  );
}

function EnquiryForm({ product }: { product: Product | null }) {
  const [preferredContactMethod, setPreferredContactMethod] = useState('phone');
  const [formError, setFormError] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});
  const [submitting, setSubmitting] = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const dialogClose = useRef<HTMLButtonElement>(null);
  const [formValues, setFormValues] = useState({ name: '', phone: '', email: '', message: '', website: '' });
  const [requestedOptions, setRequestedOptions] = useState({ size: '', colour: '', intendedUse: '', changes: '' });

  useEffect(() => {
    if (!submitted) return;
    dialogClose.current?.focus();
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setSubmitted(false);
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [submitted]);

  const updateValue = (key: keyof typeof formValues, value: string) => {
    setFormValues((current) => ({ ...current, [key]: value }));
    setFieldErrors((current) => ({ ...current, [key]: [] }));
  };

  const updateOption = (key: keyof typeof requestedOptions, value: string) => {
    setRequestedOptions((current) => ({ ...current, [key]: value }));
  };

  const onSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setSubmitting(true);
    setFormError(null);
    setFieldErrors({});

    const options = Object.fromEntries(
      Object.entries(requestedOptions).map(([key, value]) => [key, value.trim()]).filter(([, value]) => value !== ''),
    );

    try {
      await postEnquiry({
        name: formValues.name.trim(),
        preferredContactMethod,
        phone: formValues.phone.trim() || null,
        email: formValues.email.trim() || null,
        message: formValues.message.trim(),
        productSlug: product?.slug ?? null,
        requestedOptions: options,
        website: formValues.website,
      });
      setSubmitted(true);
      setFormValues({ name: '', phone: '', email: '', message: '', website: '' });
      setRequestedOptions({ size: '', colour: '', intendedUse: '', changes: '' });
    } catch (caught) {
      if (caught instanceof ApiError) {
        setFormError(caught.message);
        setFieldErrors(caught.fields);
      } else {
        setFormError('The enquiry could not be sent. Check your connection and try again.');
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <>
      <form className="enquiry-form" onSubmit={onSubmit}>
        {formError && <div className="form-alert" role="alert">{formError}</div>}
        {fieldErrors.requestedOptions?.[0] && <div className="form-alert" role="alert">{fieldErrors.requestedOptions[0]}</div>}
        {product && <div className="form-product"><span>Basket selected</span><strong>{product.name}</strong></div>}
        <div className="form-grid">
          <FormField id="enquiry-name" label="Your name" error={fieldErrors.name?.[0]}>
            <input id="enquiry-name" name="name" autoComplete="name" maxLength={120} required value={formValues.name} onChange={(event) => updateValue('name', event.target.value)} aria-invalid={Boolean(fieldErrors.name?.length)} />
          </FormField>
          <FormField id="enquiry-method" label="How should the workshop reply?" error={fieldErrors.preferredContactMethod?.[0]}>
            <select id="enquiry-method" name="preferredContactMethod" value={preferredContactMethod} onChange={(event) => setPreferredContactMethod(event.target.value)} aria-invalid={Boolean(fieldErrors.preferredContactMethod?.length)}>
              <option value="phone">Phone</option>
              <option value="whatsapp">WhatsApp</option>
              <option value="email">Email</option>
            </select>
          </FormField>
          {(preferredContactMethod === 'phone' || preferredContactMethod === 'whatsapp') && (
            <FormField id="enquiry-phone" label={preferredContactMethod === 'whatsapp' ? 'WhatsApp number' : 'Phone number'} error={fieldErrors.phone?.[0]}>
              <input id="enquiry-phone" name="phone" type="tel" autoComplete="tel" maxLength={40} required value={formValues.phone} onChange={(event) => updateValue('phone', event.target.value)} aria-invalid={Boolean(fieldErrors.phone?.length)} />
            </FormField>
          )}
          {(preferredContactMethod === 'email' || formValues.email !== '') && (
            <FormField id="enquiry-email" label="Email address" error={fieldErrors.email?.[0]}>
              <input id="enquiry-email" name="email" type="email" autoComplete="email" maxLength={254} required={preferredContactMethod === 'email'} value={formValues.email} onChange={(event) => updateValue('email', event.target.value)} aria-invalid={Boolean(fieldErrors.email?.length)} />
            </FormField>
          )}
        </div>
        <fieldset className="request-options">
          <legend>What would you like to discuss? <span>Optional</span></legend>
          <div className="form-grid form-grid--options">
            <FormField id="enquiry-size" label="Preferred size" hint="If you know it">
              <input id="enquiry-size" name="requestedOptions.size" maxLength={200} value={requestedOptions.size} onChange={(event) => updateOption('size', event.target.value)} />
            </FormField>
            <FormField id="enquiry-colour" label="Colour" hint="A colour or reference">
              <input id="enquiry-colour" name="requestedOptions.colour" maxLength={200} value={requestedOptions.colour} onChange={(event) => updateOption('colour', event.target.value)} />
            </FormField>
            <FormField id="enquiry-use" label="Intended use" hint="What will it hold or do?">
              <input id="enquiry-use" name="requestedOptions.intendedUse" maxLength={200} value={requestedOptions.intendedUse} onChange={(event) => updateOption('intendedUse', event.target.value)} />
            </FormField>
            <FormField id="enquiry-changes" label="Other changes" hint="Handles, lining or another idea">
              <input id="enquiry-changes" name="requestedOptions.changes" maxLength={200} value={requestedOptions.changes} onChange={(event) => updateOption('changes', event.target.value)} />
            </FormField>
          </div>
        </fieldset>
        <FormField id="enquiry-message" label="Your message" hint="Please do not include sensitive personal information." error={fieldErrors.message?.[0]}>
          <textarea id="enquiry-message" name="message" rows={5} maxLength={4000} required value={formValues.message} onChange={(event) => updateValue('message', event.target.value)} aria-invalid={Boolean(fieldErrors.message?.length)} />
        </FormField>
        <div className="honeypot" aria-hidden="true">
          <label htmlFor="enquiry-website">Leave this field empty</label>
          <input id="enquiry-website" name="website" tabIndex={-1} autoComplete="off" value={formValues.website} onChange={(event) => updateValue('website', event.target.value)} />
        </div>
        <div className="form-submit-row">
          <button className="button" type="submit" disabled={submitting}>{submitting ? 'Sending enquiry…' : 'Send enquiry'}</button>
          <p>By sending this form you ask the workshop to respond to your enquiry. Read the <a href="/privacy">draft privacy notice</a>.</p>
        </div>
      </form>

      {submitted && (
        <div className="modal-backdrop" role="presentation">
          <section className="success-dialog" role="dialog" aria-modal="true" aria-labelledby="success-heading" aria-describedby="success-description">
            <div className="success-dialog__mark" aria-hidden="true"><WeaveGlyph /></div>
            <p className="eyebrow">Enquiry submitted</p>
            <h2 id="success-heading">Thank you for getting in touch.</h2>
            <p id="success-description">Your enquiry is saved in this local preview. The workshop’s email and WhatsApp notifications will be connected before launch.</p>
            <button className="button" ref={dialogClose} type="button" onClick={() => setSubmitted(false)}>Close</button>
          </section>
        </div>
      )}
    </>
  );
}

function FormField({ id, label, hint, error, children }: { id: string; label: string; hint?: string; error?: string; children: ReactNode }) {
  const hintId = hint ? id + '-hint' : undefined;
  const errorId = error ? id + '-error' : undefined;
  const child = children as ReactElement<{ 'aria-describedby'?: string; 'aria-invalid'?: boolean }>;
  const describedBy = [child.props['aria-describedby'], hintId, errorId].filter(Boolean).join(' ') || undefined;

  return (
    <div className={'field' + (error ? ' field--error' : '')}>
      <label htmlFor={id}>{label}</label>
      {cloneElement(child, { 'aria-describedby': describedBy, 'aria-invalid': Boolean(error) || child.props['aria-invalid'] })}
      {hint && <span className="field-hint" id={hintId}>{hint}</span>}
      {error && <span className="field-error" id={errorId}>{error}</span>}
    </div>
  );
}

function ProductGrid({ products, currency }: { products: Product[]; currency: string | null }) {
  return <div className="product-grid">{products.map((product) => <ProductCard product={product} currency={currency} key={product.slug} />)}</div>;
}

function ProductCard({ product, currency }: { product: Product; currency: string | null }) {
  const photo = product.photos?.find((item) => item.primary && item.url) ?? product.photos?.find((item) => item.url) ?? null;
  const price = formatPrice(product.priceFrom, currency ?? product.currency);

  return (
    <article className="product-card">
      <a className="product-card__image" href={'/baskets/' + encodeURIComponent(product.slug)} aria-label={'View ' + product.name}>
        {photo ? <ProductImage photo={photo} name={product.name} /> : <ImagePlaceholder label={product.name} detail="Workshop photograph pending" />}
        {product.featured && <span className="product-card__badge">Featured</span>}
      </a>
      <div className="product-card__details">
        <p className="product-card__category">{product.category.name}</p>
        <div className="product-card__title-row">
          <h3><a href={'/baskets/' + encodeURIComponent(product.slug)}>{product.name}</a></h3>
          {price && <span className="product-card__price">{price}</span>}
        </div>
        {product.shortDescription && <p>{product.shortDescription}</p>}
        <a className="text-link text-link--small" href={'/baskets/' + encodeURIComponent(product.slug)}>View basket</a>
      </div>
    </article>
  );
}

function ProductImage({ photo, name, loading = 'lazy' }: { photo: ProductPhoto; name: string; loading?: 'eager' | 'lazy' }) {
  if (!photo.url) return <ImagePlaceholder label={name} detail="Workshop photograph pending" />;

  return <img className="basket-photo" src={photo.url} alt={photo.alt || name} width={photo.width ?? undefined} height={photo.height ?? undefined} loading={loading} decoding="async" />;
}

function ImagePlaceholder({ label, detail }: { label: string; detail: string }) {
  return (
    <div className="image-placeholder" role="img" aria-label={'Temporary illustration for ' + label + '. ' + detail + '.'}>
      <div className="image-placeholder__weave" aria-hidden="true"><WeaveGlyph /></div>
      <span className="image-placeholder__note">Temporary illustration</span>
      <span className="image-placeholder__detail">{detail}</span>
    </div>
  );
}

function ProcessCard({ title, text }: { title: string; text: string }) {
  return (
    <article className="process-card">
      <span className="process-card__mark" aria-hidden="true"><WeaveGlyph /></span>
      <h3>{title}</h3>
      <p>{text}</p>
    </article>
  );
}

function PageIntro({ eyebrow, title, description }: { eyebrow: string; title: string; description: string }) {
  return (
    <section className="page-intro">
      <div className="page-width page-intro__inner">
        <p className="eyebrow">{eyebrow}</p>
        <h1>{title}</h1>
        <p>{description}</p>
      </div>
    </section>
  );
}

function LoadingMessage({ label }: { label: string }) {
  return <p className="loading-message" role="status"><span className="loading-pulse" aria-hidden="true" />{label}</p>;
}

function InlineNotice({ children }: { children: ReactNode }) {
  return <p className="inline-notice" role="status">{children}</p>;
}

function NotFoundPage() {
  usePageSeo({ title: 'Page not found | Basket Workshop', description: 'The page you requested could not be found.', path: window.location.pathname });

  return (
    <section className="page-width state-page">
      <p className="eyebrow">Page not found</p>
      <h1>We could not find that page.</h1>
      <p>Try the collection or return to the workshop home page.</p>
      <div className="state-page__actions"><a className="button" href="/catalog">Browse the collection</a><a className="text-link" href="/">Home</a></div>
    </section>
  );
}

function WeaveGlyph() {
  return (
    <svg viewBox="0 0 52 52" aria-hidden="true" focusable="false">
      <path d="M6 16 26 7l20 9-20 9L6 16Z" />
      <path d="m6 26 20 9 20-9M6 36l20 9 20-9M14 12.4v20M22 8.8v29M30 8.8v29M38 12.4v20M6 26l40-10M6 36l40-10" />
    </svg>
  );
}

function optionLines(options: unknown): string[] {
  if (Array.isArray(options)) {
    return options.flatMap((item) => {
      if (typeof item === 'string') return [item];
      if (item && typeof item === 'object') {
        const record = item as Record<string, unknown>;
        const label = typeof record.label === 'string' ? record.label : null;
        const values = Array.isArray(record.values) ? record.values.filter((value): value is string => typeof value === 'string').join(', ') : null;
        return label ? [values ? label + ': ' + values : label] : [];
      }
      return [];
    });
  }

  if (options && typeof options === 'object') {
    return Object.entries(options).flatMap(([key, value]) => {
      if (typeof value === 'string') return [key + ': ' + value];
      if (Array.isArray(value)) return [key + ': ' + value.filter((item): item is string => typeof item === 'string').join(', ')];
      return [];
    });
  }

  return [];
}

function decodePathPart(value: string): string {
  try {
    return decodeURIComponent(value);
  } catch {
    return '';
  }
}

