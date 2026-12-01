export interface SeoDetails {
  title: string;
  description: string;
  path: string;
  type?: 'website' | 'product';
  image?: string | null;
  structuredData?: Record<string, unknown> | null;
}

import { useEffect } from 'react';

export function usePageSeo(details: SeoDetails): void {
  const key = JSON.stringify(details);

  useEffect(() => {
    const canonicalUrl = new URL(details.path, window.location.origin).toString();
    document.title = details.title;

    setMeta('name', 'description', details.description);
    setMeta('property', 'og:title', details.title);
    setMeta('property', 'og:description', details.description);
    setMeta('property', 'og:type', details.type ?? 'website');
    setMeta('property', 'og:url', canonicalUrl);
    setMeta('name', 'twitter:card', details.image ? 'summary_large_image' : 'summary');

    if (details.image) {
      setMeta('property', 'og:image', new URL(details.image, window.location.origin).toString());
    } else {
      document.querySelector('meta[property="og:image"]')?.remove();
    }

    let canonical = document.querySelector<HTMLLinkElement>('link[rel="canonical"]');
    if (!canonical) {
      canonical = document.createElement('link');
      canonical.rel = 'canonical';
      document.head.append(canonical);
    }
    canonical.href = canonicalUrl;

    document.getElementById('page-structured-data')?.remove();
    if (details.structuredData) {
      const script = document.createElement('script');
      script.id = 'page-structured-data';
      script.type = 'application/ld+json';
      script.textContent = JSON.stringify(details.structuredData);
      document.head.append(script);
    }
  }, [key]);
}

function setMeta(attribute: 'name' | 'property', key: string, content: string): void {
  let element = document.head.querySelector<HTMLMetaElement>(`meta[${attribute}="${key}"]`);
  if (!element) {
    element = document.createElement('meta');
    element.setAttribute(attribute, key);
    document.head.append(element);
  }
  element.content = content;
}
