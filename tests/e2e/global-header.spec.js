import { test, expect } from '@playwright/test';
import { readFile } from 'node:fs/promises';

const css = await readFile('.validation/global-header.css', 'utf8');
const js = await readFile('.validation/global-header.js', 'utf8');

const fixture = `\n<base href="https://vestiselites.test/">
<div id="masthead">
  <header class="ve-global-header" data-ve-global-header>
    <div class="ve-global-header__inner">
      <div class="ve-global-header__search-wrap">
        <form class="ve-global-header__search" role="search" method="get" action="/search/">
          <label class="screen-reader-text" for="ve-global-search-input">Search the website</label>
          <span class="ve-global-header__search-icon" aria-hidden="true">⌕</span>
          <input id="ve-global-search-input" type="search" name="ve_search_query" placeholder="Search the website" autocomplete="off" maxlength="80">
          <button type="submit" aria-label="Submit search">⌕</button>
        </form>
        <div class="ve-global-header__suggestions" role="group" aria-label="Search suggestions" hidden></div>
      </div>
      <a class="ve-global-header__brand" href="/" aria-label="Vestis Elites home">VE</a>
      <div class="ve-global-header__navigation">
        <button class="ve-global-header__toggle" type="button" aria-expanded="false" aria-controls="ve-global-header-menu" aria-label="Open navigation menu">
          <span class="screen-reader-text">Open navigation menu</span><span></span><span></span><span></span>
        </button>
        <nav class="ve-global-header__nav" id="ve-global-header-menu" aria-label="Main navigation">
          <ul class="ve-global-header__menu">
            <li class="menu-item-has-children"><a href="#">Services</a><ul class="sub-menu">
              <li><a href="/alterations-refinement/">Alterations &amp; Refinement</a></li>
              <li class="menu-item-has-children"><a href="#">The Grooming Suite</a><ul class="sub-menu">
                <li><a href="/manicure-pedicure/">Manicure &amp; Pedicure</a></li>
                <li><a href="/hair-service/">Hair service</a></li>
              </ul></li>
            </ul></li>
            <li class="menu-item-has-children"><a href="#">Partners</a><ul class="sub-menu">
              <li><a href="/become-a-vestis-elites-brand-partner/">Brand Partners</a></li>
            </ul></li>
            <li><a href="/journal/">Journal</a></li>
          </ul>
        </nav>
      </div>
    </div>
  </header>
</div>`;

async function loadHeader(page, width) {
  await page.route('https://vestiselites.test/**', route => route.fulfill({ status: 200, contentType: 'text/html', body: fixture }));\n  await page.setViewportSize({ width, height: 900 });
  await page.setContent(fixture);
  await page.addStyleTag({ content: css });
  await page.evaluate(() => {
    window.__VE_TEST_CATALOGUE__ = [
      { title: 'Private Consultation', keywords: 'bespoke fitting', sku: 'PC01', url: '/private-bespoke-fitting/' },
      { title: 'The Vestis Journal', keywords: 'journal articles', sku: 'J01', url: '/journal/' },
    ];
  });
  await page.addScriptTag({ content: js });
}

test('desktop header renders without horizontal overflow and exposes desktop navigation', async ({ page }) => {
  await loadHeader(page, 1365);
  await expect(page.locator('.ve-global-header__brand')).toBeVisible();
  await expect(page.locator('.ve-global-header__search')).toBeVisible();
  const dimensions = await page.evaluate(() => ({
    viewport: document.documentElement.clientWidth,
    content: document.documentElement.scrollWidth,
  }));
  expect(dimensions.content).toBeLessThanOrEqual(dimensions.viewport);
  await expect(page.locator('.ve-global-header__menu')).toBeVisible();
});

test('tablet header fits the viewport and exposes the compact navigation control', async ({ page }) => {
  await loadHeader(page, 900);
  await expect(page.locator('.ve-global-header__toggle')).toBeVisible();
  const dimensions = await page.evaluate(() => ({
    viewport: document.documentElement.clientWidth,
    content: document.documentElement.scrollWidth,
  }));
  expect(dimensions.content).toBeLessThanOrEqual(dimensions.viewport);
});

test('mobile navigation supports independent nested disclosures and resets descendants', async ({ page }) => {
  await loadHeader(page, 390);
  const toggle = page.locator('.ve-global-header__toggle');
  await toggle.click();
  await expect(toggle).toHaveAttribute('aria-expanded', 'true');

  const services = page.locator('.ve-global-header__menu > li').filter({ has: page.getByRole('link', { name: 'Services' }) });
  const servicesChevron = services.locator(':scope > .ve-submenu-toggle');
  await servicesChevron.click();
  await expect(services.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'false');

  const grooming = services.locator('.sub-menu > li').filter({ has: page.getByRole('link', { name: 'The Grooming Suite' }) });
  const groomingChevron = grooming.locator(':scope > .ve-submenu-toggle');
  await groomingChevron.click();
  await expect(grooming.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'false');
  await groomingChevron.click();
  await expect(grooming.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'true');
  await expect(services.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'false');

  await groomingChevron.click();
  const partners = page.locator('.ve-global-header__menu > li').filter({ has: page.getByRole('link', { name: 'Partners' }) });
  await partners.locator(':scope > .ve-submenu-toggle').click();
  await expect(services.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'false');
  await expect(partners.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'false');

  await servicesChevron.click();
  await expect(services.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'true');
  await expect(grooming.locator(':scope > .sub-menu')).toHaveAttribute('aria-hidden', 'true');

  await page.keyboard.press('Escape');
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
});

test('search suggestions support keyboard selection and no-match feedback', async ({ page }) => {
  await loadHeader(page, 390);
  const input = page.locator('#ve-global-search-input');
  await input.fill('private');
  const suggestions = page.locator('.ve-global-header__suggestions');
  await expect(suggestions).toBeVisible();
  await page.keyboard.press('ArrowDown');
  await page.keyboard.press('Enter');
  await expect(page).toHaveURL(/private-bespoke-fitting/);

  await loadHeader(page, 390);
  await page.locator('#ve-global-search-input').fill('zz-no-match');
  await expect(page.locator('.ve-global-header__suggestion-status')).toContainText('No direct matches');
  await expect(page.locator('.ve-global-header__suggestions a').last()).toContainText('See all results');
});

test('mobile header remains within viewport at narrow phone width', async ({ page }) => {
  await loadHeader(page, 320);
  const dimensions = await page.evaluate(() => ({
    viewport: document.documentElement.clientWidth,
    content: document.documentElement.scrollWidth,
  }));
  expect(dimensions.content).toBeLessThanOrEqual(dimensions.viewport);
  await expect(page.locator('.ve-global-header__brand')).toBeVisible();
});
