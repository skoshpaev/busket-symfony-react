import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  build: {
    manifest: true,
  },
  test: {
    environment: 'jsdom',
  },
  server: {
    host: '0.0.0.0',
    strictPort: true,
  },
});
