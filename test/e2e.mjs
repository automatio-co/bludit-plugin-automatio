// Works the plugin in a real Bludit with a real browser. See .github/workflows/tests.yml.
import assert from "node:assert/strict";
import { chromium } from "playwright";
import { checkDesk } from "../automatio-php/testing/desk-check.mjs";

const base = "http://127.0.0.1:8080";
const browser = await chromium.launch();
const page = await (await browser.newContext({ viewport: { width: 1300, height: 900 } })).newPage();

async function signIn(target, name, password) {
  await target.goto(`${base}/admin/`);
  await target.fill('[name="username"]', name);
  await target.fill('[name="password"]', password);
  await target.click('button[type="submit"]');
  await target.waitForURL((url) => !url.pathname.includes("login"));
}

try {
  await page.goto(`${base}/install.php?language=en`);
  await page.fill('[name="password"]', "admin-password-1");
  await page.click('button[type="submit"]');
  await page.waitForTimeout(1500);
  await signIn(page, "admin", "admin-password-1");

  await page.goto(`${base}/admin/install-plugin/pluginAutomatio`);
  await page.fill("#automatioKey", "wrong-key");
  await page.click('button[type="submit"]');
  await page.getByText("This API key is not valid").first().waitFor({ state: "attached" });
  await page.goto(`${base}/admin/configure-plugin/pluginAutomatio`);
  await page.fill("#automatioKey", "test-key");
  await page.click('button[type="submit"]');
  await page.waitForLoadState();
  await page.goto(`${base}/admin/configure-plugin/pluginAutomatio`);
  assert.ok(!(await page.content()).includes("test-key"), "The key is sent back to the browser");
  await page.screenshot({ path: "shots/settings.png" });

  await page.locator("a", { hasText: "Research" }).locator("visible=true").first().click();
  const saved = await checkDesk(page, { shot: "shots/panel.png" });
  assert.match(saved.message, /Saved as a draft/);
  await page.goto(saved.url);
  assert.equal(await page.locator("#jstitle").inputValue(), "Heat pumps in short");
  assert.match(await page.locator("#jseditor").inputValue(), /<p>A heat pump moves heat/);
  await page.screenshot({ path: "shots/draft.png" });

  const visitor = await (await browser.newContext()).newPage();
  await visitor.goto(base);
  assert.ok(!(await visitor.content()).includes("Heat pumps in short"), "The draft is public");
  const answer = await visitor.request.post(`${base}/admin/plugin/pluginAutomatio`, { form: { do: "read", text: "https://example.com" } });
  assert.ok(!(await answer.text()).includes("This page is for examples"), "A visitor can use the panel");

  // An author is not an editor: no menu entry, no page.
  await page.goto(`${base}/admin/new-user`);
  await page.fill('[name="new_username"]', "writer");
  await page.fill('[name="new_password"]', "writer-password-1");
  await page.fill('[name="confirm_password"]', "writer-password-1");
  await page.selectOption('[name="role"]', "author");
  await page.click('button[type="submit"]');
  await page.waitForLoadState();
  const writer = await (await browser.newContext()).newPage();
  await signIn(writer, "writer", "writer-password-1");
  await writer.goto(`${base}/admin/plugin/pluginAutomatio`);
  assert.equal(await writer.locator("[data-automatio-desk]").count(), 0);
  console.log("The plugin works in Bludit.");
} catch (error) {
  await page.screenshot({ path: "shots/error.png" });
  throw error;
} finally {
  await browser.close();
}
