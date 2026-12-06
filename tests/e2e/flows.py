"""Critical end-to-end flows against the seeded E2E database."""

import os
import subprocess
import sys
import time

from helpers import ROOT, goto, last_status, login, new_context, shot
from playwright.sync_api import sync_playwright

RESULTS = []


def record(name, ok, detail=""):
    RESULTS.append((name, ok, detail))
    print(("PASS" if ok else "FAIL"), name, detail)


def set_trial(days):
    env = dict(os.environ, APP_ENV="e2e")
    subprocess.run(
        ["php", os.path.join(ROOT, "tests", "e2e", "set_trial.php"), str(days)],
        cwd=ROOT,
        env=env,
        check=True,
        capture_output=True,
        text=True,
    )


def flow_register(page):
    goto(page, "/register")
    page.fill("input[name=restaurant_name]", "E2E Testaurant")
    page.fill("input[name=name]", "E2E Owner")
    email = "e2e{}@example.com".format(int(time.time()))
    page.fill("input[name=email]", email)
    page.fill("input[name=password]", "password")
    page.fill("input[name=password_confirmation]", "password")
    page.check("input[name=accept_terms]")
    page.click("button[type=submit]")
    page.wait_for_load_state("networkidle")
    ok = "/billing/plans" in page.url and page.get_by_text("Trial").count() > 0
    record("register -> trial badge", ok, page.url)


def flow_trial_banner(page):
    set_trial(3)
    goto(page, "/admin")
    soon = page.get_by_text("ends soon").count() > 0
    record("trial banner (3 days left)", soon)

    set_trial(-1)
    goto(page, "/admin")
    expired = page.get_by_text("trial has expired").count() > 0
    record("trial banner (expired)", expired)


def flow_pos_order(page):
    goto(page, "/admin/pos")
    page.locator("button[data-pos-item]").first.click()
    page.locator("button[data-pos-item]").nth(1).click()
    page.select_option("#dining_table_id", index=1)
    page.click("button[type=submit]:has-text('Create order')")
    try:
        page.wait_for_url("**/admin/orders/*", timeout=15000)
    except Exception:
        pass
    ok = "/admin/orders/" in page.url
    if not ok:
        shot(page, "flow_pos_fail.png")
    record("POS create order", ok, page.url)


def flow_guest_order(page):
    goto(page, "/menu/demo-restaurant/T1")
    page.fill("input#customer_name", "E2E Guest")
    page.locator("button:has-text('Add')").first.click()
    page.click("button:has-text('Place order')")
    try:
        page.wait_for_url("**/confirmed/**", timeout=15000)
    except Exception:
        pass
    ok = "/confirmed/" in page.url
    if not ok:
        shot(page, "flow_guest_fail.png")
    record("guest QR order", ok, page.url)


def flow_fake_checkout(page):
    goto(page, "/billing/plans")
    page.click("button:has-text('Activate / Pay now'), button:has-text('Choose plan')")
    try:
        page.wait_for_url("**/billing/checkout/fake/**", timeout=15000)
    except Exception:
        pass
    reached = "/billing/checkout/fake/" in page.url
    page.click("button:has-text('Simulate successful payment')")
    try:
        page.wait_for_url("**/billing/result/**", timeout=15000)
    except Exception:
        pass
    result_ok = "/billing/result/" in page.url
    goto(page, "/billing/plans")
    active = page.get_by_text("Current plan").count() > 0
    ok = reached and result_ok and active
    if not ok:
        shot(page, "flow_checkout_fail.png")
    record("fake checkout -> active", ok, page.url)


def flow_impersonate(page):
    goto(page, "/platform/restaurants")
    row = page.locator("tr", has_text="demo-restaurant")
    row.locator("button:has-text('Impersonate')").click()
    try:
        page.wait_for_url("**/admin**", timeout=15000)
    except Exception:
        pass
    ok = "/admin" in page.url
    if not ok:
        shot(page, "flow_impersonate_fail.png")
    record("platform impersonate", ok, page.url)


def main():
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)

        ctx = new_context(browser)
        page = ctx.new_page()
        flow_register(page)
        ctx.close()

        ctx = new_context(browser)
        page = ctx.new_page()
        login(page, "test@example.com", "password")
        flow_trial_banner(page)
        flow_fake_checkout(page)
        flow_impersonate(page)
        ctx.close()

        ctx = new_context(browser)
        page = ctx.new_page()
        login(page, "cashier@example.com", "password")
        flow_pos_order(page)
        ctx.close()

        ctx = new_context(browser)
        page = ctx.new_page()
        flow_guest_order(page)
        ctx.close()

        browser.close()

    failed = [r for r in RESULTS if not r[1]]
    print("\nFLOWS:", "PASS" if not failed else "FAIL")
    for name, ok, detail in RESULTS:
        print(("  PASS " if ok else "  FAIL ") + name + (" :: " + detail if detail else ""))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())