"""Launch the approved managed Chromium and verify its reported command line."""
from contextlib import contextmanager
from importlib import metadata
import os
import sys

PLAYWRIGHT = "1.66.0"
CHROMIUM = "160.0.8195.19"
RESOLVER = "--host-resolver-rules=MAP * ~NOTFOUND"
BLOCKED = {
    "no-sandbox", "disable-sandbox", "disable-gpu-sandbox",
    "disable-seccomp-filter-sandbox", "disable-setuid-sandbox",
    "disable-namespace-sandbox", "disable-landlock-sandbox",
    "no-zygote-sandbox", "allow-no-sandbox-job", "single-process",
}


class UnsafeLaunch(RuntimeError):
    """The browser or requested configuration violates the launch policy."""


def verify_arguments(browser):
    session = browser.new_browser_cdp_session()
    try:
        args = session.send("Browser.getBrowserCommandLine").get("arguments")
    finally:
        session.detach()
    if not isinstance(args, list) or not args or not all(isinstance(a, str) for a in args):
        raise RuntimeError("Chromium command line unavailable")
    switches = {a.split("=", 1)[0].lstrip("-/").lower()
                for a in args if a.startswith(("-", "/"))}
    if BLOCKED & switches:
        raise UnsafeLaunch("Disallowed Chromium process or sandbox switch")
    if "headless" not in switches or "--enable-automation" not in args or RESOLVER not in args:
        raise UnsafeLaunch("Required Chromium launch switches missing")


@contextmanager
def managed_browser(pw):
    if os.environ.get("CHROMIUM_PATH"):
        raise UnsafeLaunch("Unset CHROMIUM_PATH to use managed Chromium")
    if metadata.version("playwright") != PLAYWRIGHT:
        raise UnsafeLaunch("Use the approved Playwright version from requirements-dev.txt")
    browser = pw.chromium.launch(headless=True, chromium_sandbox=True,
                                 args=["--enable-automation", RESOLVER])
    try:
        if browser.version != CHROMIUM:
            raise UnsafeLaunch("Unexpected Chromium version")
        verify_arguments(browser)
        print(f"Chromium {browser.version}: sandbox requested, CDP launch arguments verified. "
              "OS isolation not independently tested.", flush=True)
        yield browser
    finally:
        browser.close()


@contextmanager
def launch_chromium():
    from playwright.sync_api import sync_playwright

    with sync_playwright() as pw, managed_browser(pw) as browser:
        yield browser


def probe_launch():
    try:
        with launch_chromium():
            pass
    except UnsafeLaunch as exc:
        print(str(exc))
        return 6
    except Exception:
        # Avoid exposing local paths, command lines or driver logs in diagnostics.
        print("Launch, CDP inspection or cleanup failed. Check cache and process permissions.")
        return 4
    return 0


if __name__ == "__main__":
    # This short-lived process receives the cache selected by the diagnostic.
    if len(sys.argv) == 2:
        os.environ["PLAYWRIGHT_BROWSERS_PATH"] = sys.argv[1]
    sys.exit(probe_launch())
