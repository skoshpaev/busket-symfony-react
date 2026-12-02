import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { AdminLocaleProvider, readAdminLocaleCookie } from './adminLocale';
import { App } from './App';
import './styles.css';

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <AdminLocaleProvider locale={readAdminLocaleCookie()}>
      <App />
    </AdminLocaleProvider>
  </StrictMode>,
);
