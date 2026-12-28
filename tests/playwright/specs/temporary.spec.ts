import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';

// Temporary, never for main: stands in for a minor update that breaks the site.
test('the minor update of guzzle is not there', () => {
  const lock = JSON.parse(readFileSync('../../composer.lock', 'utf8'));
  expect(lock.packages.find((p: { name: string }) => p.name === 'guzzlehttp/guzzle').version).toBe('8.8.1');
});
