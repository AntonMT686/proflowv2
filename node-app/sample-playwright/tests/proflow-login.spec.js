// Sample Playwright tests for the Proflow application.
// Map these in Proflow: Testing → Automation → Map Test Case
//   test_file: tests/proflow-login.spec.js
//   test_identifier: "login page loads" (or any test title / grep pattern)
const { test, expect } = require('playwright/test');

test('login page loads', async ({ page }) => {
  await page.goto('/');
  // Guests are redirected to the login page
  await expect(page.locator('input[type="password"]')).toBeVisible();
});

test('login page has username field', async ({ page }) => {
  await page.goto('/');
  await expect(page.locator('input[name*="username"], input[name*="Username"]').first()).toBeVisible();
});
