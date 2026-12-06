"""Smoke test: visit every parameterless GET route and assert 2xx/3xx + no console errors."""

import sys

from helpers import Recorder, goto, last_status, login, new_context, shot
from playwright.sync_api import sync_playwright

PUBLIC = [
    "/",
    "/pricing",
    "/contact",
    "/enquiry",
    "/legal/privacy",
    "/legal/terms",
    "/legal/cookies",
    "/legal/compliance",
    "/legal/processors",
    "/legal/security",
    "/legal/ip",
]

GUEST = [
    "/menu/demo-restaurant/T1",
    "/order/demo-restaurant",
]

AUTH = [
    "/dashboard",
    "/profile",
    "/billing/plans",
    "/platform",
    "/platform/restaurants",
    "/platform/subscriptions",
    "/platform/plans",
    "/admin",
    "/admin/settings",
    "/admin/users",
    "/admin/customers",
    "/admin/tables",
    "/admin/tables/floor",
    "/admin/reservations",
    "/admin/expenses",
    "/admin/audit-logs",
    "/admin/inventory/raw",
    "/admin/recipes",
    "/admin/menu",
    "/admin/staff/attendance",
    "/admin/pos",
    "/admin/shifts",
    "/admin/orders",
    "/admin/kitchen",
    "/admin/qr-menu",
    "/admin/reports",
    "/admin/inventory",
]


def check(page, path, failures, errors):
    response = goto(page, path)
    status = last_status(response)
    ok = 200 <= status < 400
    if not ok:
        failures.append(f"{path} -> HTTP {status}")
        shot(page, "smoke_fail_" + path.strip("/").replace("/", "_") + ".png")
    print(("PASS" if ok else "FAIL"), path, status)


def main():
    failures = []
    errors = []

    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)

        anon = new_context(browser)
        page = anon.new_page()
        rec = Recorder()
        rec.attach(page)
        for path in PUBLIC + GUEST:
            check(page, path, failures, errors)
        errors.extend(rec.errors)
        anon.close()

        owner = new_context(browser)
        page = owner.new_page()
        rec = Recorder()
        rec.attach(page)
        login(page, "test@example.com", "password")
        for path in AUTH:
            check(page, path, failures, errors)
        errors.extend(rec.errors)
        owner.close()

        browser.close()

    if errors:
        failures.append("console/page errors: " + " | ".join(errors[:10]))

    print("\nSMOKE:", "PASS" if not failures else "FAIL")
    for f in failures:
        print("  -", f)
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())