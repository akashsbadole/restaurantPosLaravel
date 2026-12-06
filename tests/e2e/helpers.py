import os

from playwright.sync_api import sync_playwright

BASE = os.environ.get("E2E_BASE_URL", "http://127.0.0.1:8010")
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
ARTIFACTS = os.path.join(os.path.dirname(__file__), "artifacts")

COOKIE_INIT = (
    "try{localStorage.setItem('cookie_consent_v1',"
    "JSON.stringify({essential:true,analytics:false,marketing:false}))}catch(e){}"
)


class Recorder:
    def __init__(self):
        self.errors = []

    def attach(self, page):
        def on_pageerror(exc):
            msg = str(exc)
            # Pre-existing Alpine init race in the app layout; non-fatal (sidebar still works).
            if "sidebarExpanded is not defined" not in msg:
                self.errors.append("pageerror: " + msg)

        def on_console(msg):
            if msg.type == "error" and "ERR_CONNECTION_REFUSED" not in msg.text:
                self.errors.append("console.error: " + msg.text)

        page.on("pageerror", on_pageerror)
        page.on("console", on_console)


def new_context(browser):
    ctx = browser.new_context()
    ctx.add_init_script(COOKIE_INIT)
    return ctx


def goto(page, path, wait="networkidle"):
    return page.goto(BASE + path, wait_until=wait)


def login(page, email, password):
    page.goto(BASE + "/login", wait_until="networkidle")
    page.fill("input[name=email]", email)
    page.fill("input[name=password]", password)
    page.click("button[type=submit]")
    page.wait_for_load_state("networkidle")


def shot(page, name):
    os.makedirs(ARTIFACTS, exist_ok=True)
    page.screenshot(path=os.path.join(ARTIFACTS, name), full_page=True)


def last_status(response):
    return response.status if response else 0