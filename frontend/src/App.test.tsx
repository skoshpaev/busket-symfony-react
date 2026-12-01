import { cleanup, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { App } from './App';

const settings = {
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

const marketBasket = {
  name: 'Market Basket',
  slug: 'market-basket',
  shortDescription: 'A handwoven basket.',
  description: 'A product description for the test.',
  category: { name: 'Storage baskets', slug: 'storage-baskets' },
  configurationOptions: { size: ['Small', 'Large'] },
  featured: true,
  priceFrom: null,
  currency: null,
  availabilityStatus: null,
  seoTitle: null,
  seoDescription: null,
  photos: [],
};

function response(payload: unknown, status = 200) {
  return Promise.resolve({
    ok: status >= 200 && status < 300,
    status,
    json: () => Promise.resolve(payload),
  } as Response);
}

function setPage(path: string) {
  window.history.replaceState({}, '', path);
}

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

beforeEach(() => {
  setPage('/');
});

describe('public storefront', () => {
  it('shows the empty catalogue state when no baskets have been published', async () => {
    setPage('/catalog');
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL) => {
      const path = String(input);
      if (path === '/api/v1/settings') return response({ data: settings });
      if (path === '/api/v1/categories') return response({ data: [] });
      if (path.startsWith('/api/v1/products?')) return response({ data: [], meta: { page: 1, perPage: 12, total: 0, pages: 0 } });
      throw new Error('Unexpected request: ' + path);
    }));

    render(<App />);

    expect(await screen.findByRole('heading', { name: 'The collection is being prepared.' })).toBeTruthy();
    expect(screen.getByRole('link', { name: 'Ask the workshop' }).getAttribute('href')).toBe('/contact');
    expect(screen.getByRole('combobox', { name: 'Category' })).toBeTruthy();
    expect(screen.getByRole('combobox', { name: 'Sort by' })).toBeTruthy();
  });

  it('creates a WhatsApp link only from a configured number', async () => {
    const configuredSettings = { ...settings, whatsapp_number: '0000000000' };
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL) => {
      const path = String(input);
      if (path === '/api/v1/settings') return response({ data: configuredSettings });
      if (path === '/api/v1/categories') return response({ data: [] });
      if (path.startsWith('/api/v1/products?')) return response({ data: [], meta: { page: 1, perPage: 3, total: 0, pages: 0 } });
      throw new Error('Unexpected request: ' + path);
    }));

    render(<App />);

    const link = await screen.findByRole('link', { name: 'WhatsApp' });
    expect(link.getAttribute('href')).toContain('https://wa.me/27000000000?text=');
    expect(link.getAttribute('target')).toBe('_blank');
    expect(link.getAttribute('rel')).toBe('noreferrer');
  });

  it('uses the configured privacy notice as plain text', async () => {
    setPage('/privacy');
    const configuredSettings = { ...settings, privacy_policy: 'Contact the workshop at privacy@example.test.\nRequests are used to respond to basket enquiries.' };
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL) => {
      if (String(input) === '/api/v1/settings') return response({ data: configuredSettings });
      throw new Error('Unexpected request: ' + input);
    }));

    render(<App />);

    expect(await screen.findByText(/Contact the workshop at privacy@example\.test/)).toBeTruthy();
    expect(screen.queryByText(/Draft for local review/)).toBeNull();
    expect(screen.getByRole('heading', { name: 'Workshop privacy notice' })).toBeTruthy();
  });

  it('attaches the current basket and requested options to an enquiry, then shows confirmation', async () => {
    setPage('/baskets/market-basket');
    const fetchMock = vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
      const path = String(input);
      if (path === '/api/v1/settings') return response({ data: settings });
      if (path === '/api/v1/products/market-basket') return response({ data: marketBasket });
      if (path === '/api/v1/enquiries' && init?.method === 'POST') return response({ data: { received: true } }, 202);
      throw new Error('Unexpected request: ' + path);
    });
    vi.stubGlobal('fetch', fetchMock);
    const user = userEvent.setup();

    render(<App />);

    expect(await screen.findByRole('heading', { name: 'Market Basket' })).toBeTruthy();
    await user.type(screen.getByLabelText('Your name'), 'Test visitor');
    await user.type(screen.getByLabelText('Phone number'), '+27123456789');
    await user.type(screen.getByLabelText('Preferred size'), 'Large');
    await user.type(screen.getByLabelText('Your message'), 'Please share more details.');
    await user.click(screen.getByRole('button', { name: 'Send enquiry' }));

    expect(await screen.findByRole('dialog')).toBeTruthy();
    const request = fetchMock.mock.calls.find(([path]) => String(path) === '/api/v1/enquiries');
    expect(request).toBeTruthy();
    const payload = JSON.parse(String(request?.[1]?.body));
    expect(payload.productSlug).toBe('market-basket');
    expect(payload.requestedOptions).toEqual({ size: 'Large' });
    expect(payload.name).toBe('Test visitor');
  });

  it('shows server validation errors next to the matching contact field', async () => {
    setPage('/contact');
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
      const path = String(input);
      if (path === '/api/v1/settings') return response({ data: settings });
      if (path === '/api/v1/enquiries' && init?.method === 'POST') {
        return response({ error: { message: 'Check the submitted fields.', fields: { email: ['Enter a valid email address.'] } } }, 422);
      }
      throw new Error('Unexpected request: ' + path);
    }));
    const user = userEvent.setup();

    render(<App />);

    await user.type(screen.getByLabelText('Your name'), 'Test visitor');
    await user.selectOptions(screen.getByLabelText('How should the workshop reply?'), 'email');
    await user.type(screen.getByLabelText('Email address'), 'visitor@example.invalid');
    await user.type(screen.getByLabelText('Your message'), 'Please contact me.');
    await user.click(screen.getByRole('button', { name: 'Send enquiry' }));

    expect((await screen.findByRole('alert')).textContent).toContain('Check the submitted fields.');
    expect(screen.getByLabelText('Email address').getAttribute('aria-invalid')).toBe('true');
    expect(screen.queryByRole('dialog')).toBeNull();
  });
});
