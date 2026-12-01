export interface Category {
  name: string;
  slug: string;
  description: string | null;
}

export interface ProductPhoto {
  url: string | null;
  alt: string;
  position: number;
  primary: boolean;
  width?: number | null;
  height?: number | null;
}

export interface Product {
  name: string;
  slug: string;
  shortDescription: string | null;
  description?: string | null;
  category: Pick<Category, 'name' | 'slug'>;
  configurationOptions: unknown;
  featured: boolean;
  priceFrom: string | null;
  currency: string | null;
  availabilityStatus: string | null;
  seoTitle?: string | null;
  seoDescription?: string | null;
  photos: ProductPhoto[];
}

export interface PublicSettings {
  workshop_name: unknown;
  tagline: unknown;
  intro: unknown;
  contact_email: unknown;
  contact_phone: unknown;
  whatsapp_number: unknown;
  workshop_area: unknown;
  business_hours: unknown;
  delivery_areas: unknown;
  delivery_cost: unknown;
  currency: unknown;
  order_process: unknown;
  privacy_policy: unknown;
}

export interface PageMeta {
  page: number;
  perPage: number;
  total: number;
  pages: number;
}

export interface ApiEnvelope<T> {
  data: T;
  meta?: PageMeta;
}

export class ApiError extends Error {
  readonly status: number;
  readonly fields: Record<string, string[]>;

  constructor(message: string, status: number, fields: Record<string, string[]> = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

export async function getData<T>(path: string, signal?: AbortSignal): Promise<ApiEnvelope<T>> {
  const response = await fetch(path, {
    headers: { Accept: 'application/json' },
    signal,
  });

  return readResponse<T>(response);
}

export async function postEnquiry(payload: Record<string, unknown>): Promise<void> {
  const response = await fetch('/api/v1/enquiries', {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(payload),
  });

  await readResponse<unknown>(response);
}

async function readResponse<T>(response: Response): Promise<ApiEnvelope<T>> {
  let payload: {
    data?: T;
    meta?: PageMeta;
    error?: { message?: string; fields?: Record<string, string[]> };
  };

  try {
    payload = (await response.json()) as typeof payload;
  } catch {
    throw new ApiError('The server returned an unreadable response.', response.status);
  }

  if (!response.ok) {
    throw new ApiError(
      payload.error?.message ?? 'The request could not be completed.',
      response.status,
      payload.error?.fields ?? {},
    );
  }

  return { data: payload.data as T, meta: payload.meta };
}

export function settingText(value: unknown): string | null {
  if (typeof value === 'string') {
    const clean = value.trim();
    return clean.length > 0 ? clean : null;
  }

  if (typeof value === 'number' || typeof value === 'boolean') {
    return String(value);
  }

  if (Array.isArray(value)) {
    const items = value.filter((item): item is string => typeof item === 'string').map((item) => item.trim()).filter(Boolean);
    return items.length > 0 ? items.join(', ') : null;
  }

  return null;
}

export function formatPrice(price: string | null, currency: string | null): string | null {
  if (price === null || currency === null || !/^\d+(?:\.\d{1,2})?$/.test(price)) {
    return null;
  }

  try {
    return new Intl.NumberFormat('en-ZA', {
      style: 'currency',
      currency,
      maximumFractionDigits: 2,
    }).format(Number(price));
  } catch {
    return `${currency} ${price}`;
  }
}

export function whatsappHref(value: unknown, message: string): string | null {
  const raw = settingText(value);
  if (!raw) {
    return null;
  }

  let digits = raw.replace(/\D/g, '');
  if (raw.trim().startsWith('+')) {
    digits = raw.replace(/\D/g, '');
  } else if (/^0\d{9}$/.test(digits)) {
    digits = `27${digits.slice(1)}`;
  }

  if (!/^\d{8,15}$/.test(digits) || digits.startsWith('0')) {
    return null;
  }

  return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}
