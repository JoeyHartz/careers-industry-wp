// Copies the theme's design tokens and fonts into the site at build time, so they are never duplicated by hand.
import { copyFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const site = join(dirname(fileURLToPath(import.meta.url)), '..');
const theme = join(site, '..', '..', 'careers-industry', 'assets');
const fonts = ['Fraunces-Variable', 'Fraunces-Italic-Variable', 'InterTight-Variable', 'InterTight-Italic-Variable'];

mkdirSync(join(site, 'src', 'styles'), { recursive: true });
mkdirSync(join(site, 'public', 'fonts'), { recursive: true });
copyFileSync(join(theme, 'css', 'tokens.css'), join(site, 'src', 'styles', 'tokens.generated.css'));
for (const f of fonts) copyFileSync(join(theme, 'fonts', `${f}.woff2`), join(site, 'public', 'fonts', `${f}.woff2`));
