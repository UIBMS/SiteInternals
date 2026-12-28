"""Focused local browser proof for the actual header and About AJAX route.

Run with optional SITE_INTERNALS_TEST_PHP and SITE_INTERNALS_TEST_BROWSER
absolute paths. No WordPress installation, network access or live data.
"""
import json
import os
import subprocess
from pathlib import Path
from urllib.parse import parse_qs, urlparse

from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
php = os.environ.get("SITE_INTERNALS_TEST_PHP", "php")
browser_path = os.environ.get("SITE_INTERNALS_TEST_BROWSER")
styles = ["quality-grade.css", "plugins-redesign.css", "security-redesign.css",
          "optimization-redesign.css", "core-redesign.css", "frontend-redesign.css"]
extra = "".join(f'<link rel="stylesheet" href="/site-internals/assets/css/{name}">' for name in styles)
fixtures = {}
for view in ("about", "overview"):
    html = subprocess.check_output([php, str(root / "tests/render-dashboard.php"), view, "empty"], text=True)
    fixtures[view] = html.replace("http://example.invalid", "https://example.invalid").replace(
        'href="site-internals/', 'href="/site-internals/').replace("</head>", extra + "</head>").replace(
        "</body>", '<script src="/site-internals/assets/js/navigation.js"></script></body>')
documents = ["LICENSE.txt", "inspector-engine/THIRD-PARTY-NOTICES.txt",
             "assets/css/UIBMS-LICENSE.txt", "inspector-engine/licenses/LICENSE.txt",
             "inspector-engine/licenses/vendor-squizlabs-php_codesniffer-licence.txt",
             "inspector-engine/licenses/vendor-wp-coding-standards-wpcs-LICENSE.txt",
             "inspector-engine/licenses/vendor-phpcsstandards-phpcsutils-LICENSE.txt",
             "inspector-engine/licenses/vendor-phpcsstandards-phpcsextra-LICENSE.txt",
             "inspector-engine/licenses/vendor-automattic-vipwpcs-LICENSE.md.txt",
             "inspector-engine/licenses/vendor-sirbrillig-phpcs-variable-analysis-LICENSE.txt",
             "inspector-engine/licenses/LICENSE.txt", "inspector-engine/licenses/GPL-3.0.txt",
             "inspector-engine/README.txt", "assets/css/uibms-source.json", "readme.txt"]
# All literal text must match original files, including Markdown/entities.
expected_documents = [(root / "site-internals" / file).read_text() for file in documents]
assert "About diagnostic data" not in fixtures["about"]
assert "About diagnostic data" not in fixtures["overview"]
version = fixtures["about"].split('data-wpi-version="', 1)[1].split('"', 1)[0]
origin = "https://example.invalid/wp-admin/admin.php?page=wp-internals&wpi_view="
names = ["Overview", "WordPress", "Infrastructure", "Site Health", "Settings"]

with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=browser_path, args=["--no-sandbox"])
    for width in (1467, 1200, 1082, 1024, 768, 390, 320):
        page = browser.new_page(viewport={"width": width, "height": 844})
        requests = []

        def serve(route):
            req = route.request
            url = urlparse(req.url)
            if url.path.startswith("/site-internals/assets/"):
                asset = root / url.path.lstrip("/")
                route.fulfill(status=200, content_type="text/css" if asset.suffix == ".css" else "application/javascript",
                              body=asset.read_bytes())
                return
            view = parse_qs(url.query).get("wpi_view", ["overview"])[0]
            if url.path.endswith("/admin.php") and view in fixtures:
                if req.headers.get("x-wpi-navigation") == "1":
                    assert req.headers.get("x-wpi-nav-nonce") == "fixture"
                    requests.append(view)
                    route.fulfill(status=200, content_type="application/json", body=json.dumps(
                        {"success": True, "data": {"version": version, "html": fixtures[view].split('<script src=', 1)[0]}}))
                else:
                    route.fulfill(status=200, content_type="text/html", body=fixtures[view])
                return
            route.abort()

        page.route("https://example.invalid/**", serve)
        page.goto(origin + "about")
        page.wait_for_function("document.querySelector('.wpi-header').hasAttribute('data-wpi-wide')")
        wide = page.locator(".wpi-header").get_attribute("data-wpi-wide") == "1"

        def open_menu():
            if not wide and page.locator(".wpi-header-menu").get_attribute("open") is None:
                page.locator(".wpi-header-menu-summary").click()

        open_menu()
        assert page.locator(".wpi-footer details").count() == 0
        assert page.locator(".wpi-footer").get_attribute("data-wpi-success-notice-seconds") is not None
        assert page.locator(".wpi-about-document-text code").all_text_contents() == expected_documents
        if width in (1467, 390):
            docs = page.locator(".wpi-about-document")
            before = len(requests)
            for i, doc in enumerate(docs.all()):
                doc.locator("summary").click()
                assert doc.get_attribute("open") is not None
                doc.locator("pre").wait_for(state="visible")
                assert doc.locator("code").text_content() == expected_documents[i]
                assert doc.locator("pre").evaluate("(el) => el.scrollWidth <= el.clientWidth + 1")
                doc.locator("summary").click()
            assert len(requests) == before
            print(f"PASS: {width}px clicked and read all 15 original document disclosures without file URL requests.")
        assert page.locator(".wpi-nav-parent > span").all_text_contents() == names
        for direction in ("ltr", "rtl"):
            page.evaluate("(direction) => document.documentElement.dir = direction", direction)
            geometry = page.evaluate("""() => [...document.querySelectorAll('.wpi-nav-group')].map(g => {
                const a=g.querySelector('.wpi-nav-parent'), d=g.querySelector('.wpi-nav-dropdown > summary');
                const t=a.querySelector('span'), r=t.getBoundingClientRect(), s=d.getBoundingClientRect();
                return {name:t.textContent, separation:document.dir==='rtl'?r.left-s.right:s.left-r.right,
                    width:s.width, textOverflow:t.scrollWidth-t.clientWidth,
                    navOverflow:g.parentElement.scrollWidth-g.parentElement.clientWidth};
            })""")
            for g in geometry:
                assert g["separation"] >= -0.5 and g["width"] >= 40 and g["textOverflow"] <= 1 and g["navOverflow"] <= 1, (width, direction, g)
        page.evaluate("document.documentElement.dir = 'ltr'")
        for group in page.locator(".wpi-nav-group").all():
            summary = group.locator(".wpi-nav-dropdown > summary")
            summary.click()
            assert group.locator(".wpi-nav-group-links").is_visible()
            assert page.locator(".wpi-nav-dropdown[open]").count() == 1
            summary.press("Escape")
            assert group.locator(".wpi-nav-dropdown").get_attribute("open") is None
            assert summary.evaluate("(el) => document.activeElement===el")
        # Real PHP-rendered About and Overview fragments, preserved document and history.
        page.evaluate("window.navMarker=42; window.originalHeader=document.querySelector('.wpi-header')")
        page.locator('.wpi-nav-parent[data-wpi-nav-key="overview"]').click()
        page.wait_for_function("document.querySelector('#wpi-dashboard').dataset.wpiView==='overview'")
        assert page.evaluate("navMarker===42 && originalHeader===document.querySelector('.wpi-header')")
        open_menu()
        page.locator('[data-wpi-nav-group="settings"] .wpi-nav-dropdown > summary').click()
        page.locator('[data-wpi-nav-key="about"]').click()
        page.wait_for_function("document.querySelector('#wpi-dashboard').dataset.wpiView==='about'")
        assert requests == ["overview", "about"] and page.evaluate("navMarker===42")
        assert page.locator(".wpi-footer details").count() == 0
        assert page.locator(".wpi-about-document-text code").all_text_contents() == expected_documents
        assert page.locator('[data-wpi-nav-group="settings"]').get_attribute("data-wpi-group-active") is not None
        print(f"PASS: {width}px, {'desktop' if wide else 'collapsed'}, LTR/RTL geometry, five disclosures, Escape, About AJAX round trip.")
        if width == 1467 and os.environ.get("SITE_INTERNALS_TEST_SCREENSHOT"):
            page.locator(".wpi-header").screenshot(path=os.environ["SITE_INTERNALS_TEST_SCREENSHOT"])
        page.close()
    browser.close()
