import { mkdir, readFile, writeFile } from 'node:fs/promises';

const source = await readFile('includes/global-header.php', 'utf8');
const style = source.match(/<style>\\s*([\\s\\S]*?)\\s*<\\/style>/i);
const script = source.match(/<script>\\s*([\\s\\S]*?)\\s*<\\/script>/i);

if (!style || !script) {
  throw new Error('Could not locate the global header inline CSS and JavaScript.');
}

const javascript = script[1].replace(
  /const catalogue=<\\?php echo wp_json_encode\\(\\s*\\$catalogue\\s*\\); \\?>;/,
  'const catalogue = window.__VE_TEST_CATALOGUE__ || [];'
);

if (javascript.includes('<?php')) {
  throw new Error('Unresolved PHP template syntax remains in extracted JavaScript.');
}

await mkdir('.validation', { recursive: true });
await writeFile('.validation/global-header.css', style[1].trim() + '\\n');
await writeFile('.validation/global-header.js', javascript.trim() + '\\n');
console.log('Extracted global header CSS and JavaScript for independent validation.');
