import { getViteConfig } from 'astro/config';

// Astro's Vite setup, so a test can render a component with the container API (walkthrough-build.test.mjs).
export default getViteConfig({ test: { include: ['tests/unit/**/*.test.mjs'] } });
