import { createContext, useContext, type ReactNode } from 'react';

export type AdminLocale = 'ru' | 'en';

const AdminLocaleContext = createContext<AdminLocale>('ru');

export function readAdminLocaleCookie(cookie?: string): AdminLocale {
  const source = cookie ?? (typeof document === 'undefined' ? '' : document.cookie);
  const localeCookie = source.split(';').map((part) => part.trim()).find((part) => part.startsWith('admin_locale='));
  return localeCookie?.slice('admin_locale='.length) === 'en' ? 'en' : 'ru';
}

export function AdminLocaleProvider({ locale, children }: { locale: AdminLocale; children: ReactNode }) {
  return <AdminLocaleContext.Provider value={locale}>{children}</AdminLocaleContext.Provider>;
}

export function useAdminLocale(): AdminLocale {
  return useContext(AdminLocaleContext);
}
