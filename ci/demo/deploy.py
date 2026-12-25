#!/usr/bin/env python3
"""Native WordPress ZIP deployment, restricted to the explicitly authorized demo."""
import argparse
import hashlib
import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from html.parser import HTMLParser
import zipfile

ORIGIN = "https://btcy.eu"
LEGACY_PLUGIN = "wp-internals/wp-internals.php"
NEW_PLUGIN = "site-internals/site-internals.php"
PLUGIN = NEW_PLUGIN
LIMIT = 8 * 1024 * 1024
RELEASE = json.loads((Path(__file__).parent / "preview-release.json").read_text())
TARGET = RELEASE["target"]["version"]
RECOVERY = RELEASE["recovery"]
class Stop(Exception):
    pass

class AutomationPreservationStop(Stop):
    """Observed state drift or activation loss: never repair by resaving grants."""
    pass

def require(condition, message):
    if not condition:
        raise Stop(message)

def url(value, base=ORIGIN + "/"):
    require(isinstance(value, str) and not re.search(r"[\x00-\x20\\]", value),
            "Unsafe URL refused.")
    u = urllib.parse.urljoin(base, value)
    p = urllib.parse.urlsplit(u)
    require(p.scheme == "https" and p.netloc == "btcy.eu" and not p.fragment,
            "Redirect or link outside the authorized HTTPS origin refused.")
    return u

def endpoint(value, path, required):
    u = url(value, ORIGIN + ("/wp-admin/" if path.startswith("/wp-admin/") else "/"))
    p = urllib.parse.urlsplit(u)
    q = urllib.parse.parse_qs(p.query, keep_blank_values=True)
    require(p.path == path and all(q.get(k) == [v] for k, v in required.items()),
            "Unexpected WordPress action URL refused.")
    return u, q

class Redirect(urllib.request.HTTPRedirectHandler):
    max_redirections = 5
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        dest = url(newurl, req.full_url)
        require(not (req.get_method() == "POST" and code in (307, 308)),
                "Credential or upload POST replay refused.")
        return super().redirect_request(req, fp, code, msg, headers, dest)

class Page(HTMLParser):
    def __init__(self, data):
        super().__init__(convert_charrefs=True)
        self.forms, self.links, self.rows, self.ids = [], [], [], {}
        self.inspections = []
        self.form = self.row = None
        self.selects, self.select = {}, None
        self.meta = False
        self.feed(data.decode("utf-8", errors="replace"))
    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if a.get("id"):
            self.ids[a["id"]] = a
        if tag == "section" and "data-wpi-inspection" in a:
            self.inspections.append(a)
        if tag == "form":
            self.form = {"attrs": a, "fields": {}, "inputs": []}
            self.forms.append(self.form)
        if tag == "input" and self.form is not None and a.get("name"):
            self.form["fields"][a["name"]] = a
            self.form["inputs"].append(a)
        if tag == "select":
            self.select = {"attrs": a, "options": []}
            if self.form is not None:
                self.form.setdefault("selects", []).append(self.select)
            if a.get("id"):
                self.selects[a["id"]] = self.select
        if tag == "option" and self.select is not None:
            self.select["options"].append(a)
        if tag == "tr":
            self.row = {"attrs": a, "links": [], "meta": [], "text": []}
            self.rows.append(self.row)
            self.meta = False
        if tag == "div" and self.row is not None and "plugin-version-author-uri" in a.get("class", "").split():
            self.meta = True
        if tag == "a" and a.get("href"):
            self.links.append(a)
            if self.row is not None:
                self.row["links"].append(a)
    def handle_endtag(self, tag):
        if tag == "form":
            self.form = None
        if tag == "select":
            self.select = None
        if tag == "div":
            self.meta = False
        if tag == "tr":
            self.row = None
            self.meta = False
    def handle_data(self, data):
        if self.row is not None:
            self.row["text"].append(data)
            if self.meta:
                self.row["meta"].append(data)

def upload_form(page):
    choices = [f for f in page.forms if f["fields"].get("pluginzip", {}).get("type") == "file"]
    require(len(choices) == 1, "Native plugin upload form unavailable.")
    f = choices[0]
    a = f["attrs"]
    require(a.get("method", "").lower() == "post" and a.get("enctype", "").lower() == "multipart/form-data",
            "Unexpected upload form.")
    action, q = endpoint(a.get("action", ""), "/wp-admin/update.php", {"action": "upload-plugin"})
    require(set(q) == {"action"}, "Unexpected upload action arguments.")
    fields = f["fields"]
    nonce = fields.get("_wpnonce", {}).get("value", "")
    require(re.fullmatch(r"[a-zA-Z0-9]{10}", nonce) is not None, "Plugin upload nonce unavailable.")
    result = {"_wpnonce": nonce, "install-plugin-submit": "Install Now"}
    ref = fields.get("_wp_http_referer", {}).get("value")
    if ref:
        result["_wp_http_referer"] = ref
    return action, result

def state(page):
    require("the-list" in page.ids, "Authenticated native plugin list unavailable.")
    rows = [r for r in page.rows if r["attrs"].get("data-plugin") == PLUGIN
            and "plugin-update-tr" not in r["attrs"].get("class", "").split()]
    require(len(rows) <= 1, "Ambiguous WP Internals plugin row.")
    if not rows:
        require(not any(r["attrs"].get("data-plugin", "").startswith(PLUGIN.split("/")[0]+"/") for r in page.rows),
                "Unexpected plugin file in target directory.")
        return None
    r = rows[0]
    classes = r["attrs"].get("class", "").split()
    require(("active" in classes) != ("inactive" in classes), "Unknown plugin activation state.")
    versions = re.findall(r"(?<![\d.])\d+\.\d+\.\d+(?![\d.])", "".join(r["meta"]).split("|")[0])
    require(len(versions) == 1, "Plugin version could not be verified.")
    return {"version": versions[0], "active": "active" in classes, "links": r["links"]}

def action_link(links, action):
    found = []
    for link in links:
        try:
            u, q = endpoint(link["href"], "/wp-admin/plugins.php", {"action": action, "plugin": PLUGIN})
        except Stop:
            continue
        if len(q.get("_wpnonce", [])) == 1 and re.fullmatch(r"[a-zA-Z0-9]{10}", q["_wpnonce"][0]):
            found.append(u)
    require(len(found) == 1, "Expected exact plugin action is unavailable.")
    return found[0]

def overwrite_link(page, direction):
    found = [a for a in page.links if "update-from-upload-overwrite" in a.get("class", "").split()]
    if not found:
        return None
    require(len(found) == 1, "Ambiguous replacement confirmation.")
    u, q = endpoint(found[0]["href"], "/wp-admin/update.php",
                    {"action": "upload-plugin", "overwrite": direction})
    require(set(q) == {"action", "overwrite", "package", "_wpnonce"}
            and len(q["package"]) == 1 and q["package"][0].isdigit()
            and int(q["package"][0]) > 0 and len(q["_wpnonce"]) == 1
            and re.fullmatch(r"[a-zA-Z0-9]{10}", q["_wpnonce"][0]),
            "Invalid replacement confirmation.")
    return u

def checked_zip(path, version, digest):
    plugin = NEW_PLUGIN if tuple(map(int,version.split("."))) >= (0,0,65) else LEGACY_PLUGIN
    root = plugin.split("/")[0] + "/"
    raw = path.read_bytes()
    require(hashlib.sha256(raw).hexdigest() == digest, "ZIP SHA-256 mismatch.")
    with zipfile.ZipFile(path) as z:
        names = [i.filename for i in z.infolist() if not i.is_dir()]
        require(len(names) == len(set(names)) and plugin in names
                and all(n.startswith(root+"") and not any(p in ("", ".", "..") for p in n.split("/")) and "\\" not in n for n in names),
                "Unexpected plugin archive contents.")
        require(re.search(rb"(?m)^\s*\*\s*Version:\s*" + re.escape(version.encode()) + rb"\s*$", z.read(plugin)),
                "Unexpected plugin version in ZIP.")
        require(z.testzip() is None, "ZIP integrity failed.")
        assets = {Path(n).name: hashlib.sha256(z.read(n)).hexdigest() for n in names if (n.startswith(root+"assets/css/") and n.endswith(".css")) or n in (root+"assets/js/infrastructure.js",root+"assets/js/core-scan.js",root+"assets/js/component-advisory.js",root+"assets/js/navigation.js",root+"assets/js/php-performance.js",root+"assets/js/database-performance.js",root+"assets/js/frontend-inventory.js",root+"assets/js/optimization-selectors.js",root+"assets/js/optimization-policies.js",root+"assets/js/plugin-inspector.js")}
    return raw, assets

def multipart(fields, filename, data):
    b = "wpi-" + secrets.token_hex(24)
    parts = []
    for name, value in fields.items():
        parts.append(("--" + b + '\r\nContent-Disposition: form-data; name="' + name + '"\r\n\r\n' + value + "\r\n").encode())
    parts.append(("--" + b + '\r\nContent-Disposition: form-data; name="pluginzip"; filename="' + filename + '"\r\nContent-Type: application/zip\r\n\r\n').encode() + data + b"\r\n")
    parts.append(("--" + b + "--\r\n").encode())
    return b"".join(parts), "multipart/form-data; boundary=" + b

class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.http = urllib.request.build_opener(urllib.request.ProxyHandler({}), Redirect(), urllib.request.HTTPCookieProcessor(self.jar))
    def request(self, target, data=None, kind=None, referer=None, stage='page request', nav_nonce=None):
        target = url(target)
        headers = {"User-Agent": "WPInternals-demo-deployer/1", "Cache-Control": "no-cache", "Accept-Encoding": "identity"}
        if nav_nonce is not None:
            dest = urllib.parse.urlsplit(target)
            q = urllib.parse.parse_qs(dest.query)
            # One owner-approved, explicit, non-persistent Site Information probe for the 0.0.64 SQL correction.
            site_info = False
            if TARGET == "0.0.64" and data is not None and kind == "application/x-www-form-urlencoded" and q == {"page":["wp-internals"],"wpi_view":["site_info"]}:
                fields = urllib.parse.parse_qs(data.decode("ascii"))
                site_info = set(fields) == {"wpi_info_action","wpi_info_nonce"} and fields["wpi_info_action"] == ["refresh"] and len(fields["wpi_info_nonce"]) == 1 and re.fullmatch(r"[a-zA-Z0-9]{10}",fields["wpi_info_nonce"][0]) is not None
            require(((data is None or site_info) and dest.path == "/wp-admin/admin.php" and q.get("page") == ["wp-internals"])
                    and re.fullmatch(r"[a-zA-Z0-9]{10}", nav_nonce) is not None,
                    "Invalid authorized navigation verification request.")
            headers["X-WPI-Navigation"] = "1"
            headers["X-WPI-Nav-Nonce"] = nav_nonce
            headers["Accept"] = "application/json"
        if kind:
            headers["Content-Type"] = kind
        if referer is not None:
            headers["Referer"] = url(referer)
        if data is not None:
            headers["Origin"] = ORIGIN
        req = urllib.request.Request(target, data=data, headers=headers)
        try:
            with self.http.open(req, timeout=60) as response:
                url(response.geturl())
                require(response.status == 200, "Unexpected HTTP response status.")
                body = response.read(LIMIT + 1)
                require(len(body) <= LIMIT, "Response exceeded safety limit.")
                if stage == "WordPress login page" and data is None:
                    # Only allowlisted response metadata; never log HTML, URLs,
                    # headers with arbitrary values, form values, cookies or credentials.
                    self.login_page_url = url(response.geturl())
                    final_path = urllib.parse.urlsplit(self.login_page_url).path
                    route = {"/": "root", "/wp-login.php": "login",
                             "/wp-admin/": "admin"}.get(final_path, "other")
                    mime = response.headers.get_content_type()
                    media = mime if mime in ("text/html", "application/xhtml+xml", "text/plain", "application/json") else "other"
                    encoding = response.headers.get("Content-Encoding", "").strip().lower()
                    encoding = encoding if encoding in ("", "identity", "gzip", "deflate", "br", "zstd") else "other"
                    cache = {}
                    for name in ("X-Cache", "CF-Cache-Status", "X-LiteSpeed-Cache"):
                        value = response.headers.get(name, "").strip().lower()
                        cache[name] = value if value in ("hit", "miss", "bypass", "dynamic", "expired", "revalidated", "stale") else ("other" if value else "absent")
                    print("Login GET metadata: " + json.dumps({"status": response.status,
                        "route": route, "media": media, "encoding": encoding or "absent",
                        "bytes": len(body), "gzip_signature": body.startswith(bytes((31, 139))),
                        "cache": cache}, sort_keys=True), flush=True)
                return body
        except urllib.error.HTTPError as error:
            detail = "request rejected"
            if stage in ("Inspector live start", "Inspector live advance"):
                try:
                    data=json.loads(error.read(65536)).get("data",{})
                    reason=data.get("reason",data.get("code"))
                    if reason in ("unavailable","limited","unsupported","stale","busy","expired","failed","restricted","nonce","invalid"):
                        detail="Inspector "+reason
                except (ValueError,TypeError,AttributeError):
                    pass
                raise Stop("%s: HTTP %d (%s)." % (stage,error.code,detail)) from None
            if error.code == 403:
                sample = error.read(131072).decode("utf-8", errors="replace").lower()
                if "the link you followed has expired" in sample or "are you sure you want to do this" in sample:
                    detail = "response indicates WordPress nonce/request validation"
                elif "not allowed to install plugins" in sample or "not allowed to upload plugins" in sample:
                    detail = "response indicates plugin installation permission restriction"
                elif "mod_security" in sample or "modsecurity" in sample:
                    detail = "response identifies ModSecurity"
                elif "wordfence" in sample and ("blocked" in sample or "forbidden" in sample):
                    detail = "response indicates Wordfence restriction"
                elif "cloudflare" in sample and ("access denied" in sample or "challenge" in sample):
                    detail = "response indicates Cloudflare restriction"
            raise Stop("%s: HTTP %d (%s)." % (stage, error.code, detail)) from None
        except (urllib.error.URLError, TimeoutError, OSError):
            raise Stop("WordPress TLS/network request failed or timed out.") from None
    @staticmethod
    def login_result(body):
        # Classify only; never output private HTML, entered account identifiers,
        # WordPress error messages, cookies, hidden fields or challenge values.
        raw = body.decode("utf-8", errors="replace").lower()
        page = Page(body)
        if re.search(r"two.factor|two.step|one.time.password|name=[\"'](?:otp|authcode|2fa|two-factor-code)[\"']", raw):
            return "additional authentication required"
        if re.search(r"captcha|turnstile|human verification|verify you are human", raw):
            return "interactive security challenge"
        if "cookies are blocked" in raw or "cookies are disabled" in raw or "test cookie" in raw and "login_error" in page.ids:
            return "WordPress login cookie check failed"
        if "too many login attempts" in raw or "locked out" in raw or "try again in" in raw:
            return "login rate limited"
        if "login_error" in page.ids:
            if "not registered on this site" in raw or "invalid username" in raw or "unknown username" in raw or "invalid email address" in raw:
                return "unknown account identifier"
            if "password you entered" in raw and "incorrect" in raw or "incorrect password" in raw or "invalid password" in raw:
                return "password rejected"
            return "WordPress returned a login error"
        if "loginform" in page.ids:
            return "login form returned without an authenticated session"
        return "unexpected post-login page without authenticated session"

    def login(self):
        username = os.environ.get("WP_LOGIN_USER", "")
        password = os.environ.get("WP_LOGIN_PASSWORD", "")
        email = os.environ.get("WP_LOGIN_EMAIL", "")
        require(username and password, "GitHub environment credentials are unavailable.")
        # Owner confirmed /wp-admin/ as the authorized login entry. An
        # explicitly configured secret may override that entry. Never log it.
        configured = os.environ.get("WP_LOGIN_ROUTE", "").strip() or "/wp-admin/"
        login_url = url(configured)
        login_parts = urllib.parse.urlsplit(login_url)
        def allowed_path(path):
            return (path == "/wp-login.php" or
                    re.fullmatch(r"/[A-Za-z0-9][A-Za-z0-9_-]{1,79}/?", path) is not None
                    and path.rstrip("/") not in ("/wp-content", "/wp-includes"))
        require(not login_parts.query and allowed_path(login_parts.path),
                "Configured login route is not a permitted same-origin login path.")
        login_path = login_parts.path.rstrip("/")

        def attempt(account):
            for attempt_index in range(3):
                self.login_page_url = None
                raw = self.request(login_url, stage="WordPress login page")
                require(self.login_page_url, "Login response URL not confirmed.")
                loaded = urllib.parse.urlsplit(self.login_page_url)
                # When the owner-authorized admin root redirects, accept the
                # server-provided native login endpoint or a single custom slug.
                # Do not discover or probe alternative routes.
                require(allowed_path(loaded.path) and
                        (login_path == "/wp-admin" or loaded.path.rstrip("/") == login_path),
                        "Unexpected login redirect; credentials not submitted.")
                query = urllib.parse.parse_qs(loaded.query, keep_blank_values=True)
                require(set(query) <= {"redirect_to", "reauth"} and
                        all(len(values) == 1 for values in query.values()) and
                        ("redirect_to" not in query or urllib.parse.urlsplit(url(query["redirect_to"][0])).path.rstrip("/") == "/wp-admin") and
                        ("reauth" not in query or query["reauth"] == ["1"]),
                        "Unexpected login redirect arguments; credentials not submitted.")
                page = Page(raw)
                forms = [f for f in page.forms if f["attrs"].get("id") == "loginform"]
                if not (len(forms) == 1 and {"log", "pwd"} <= set(forms[0]["fields"])):
                    source = raw.decode("utf-8", errors="replace").lower()
                    # Fixed-name presence indicators only, not response excerpts.
                    markers = {
                        "loginform_literal": "loginform" in source,
                        "wordpress_login": "wp-login.php" in source,
                        "wordpress_login_assets": "login.min.css" in source or "login.css" in source,
                        "wordpress_content": "wp-content" in source,
                        "cloudflare_challenge": "/cdn-cgi/challenge-platform/" in source or "cf-chl-" in source,
                        "captcha": "captcha" in source,
                        "wordfence_block": "wordfence" in source and ("blocked" in source or "forbidden" in source),
                        "maintenance": "maintenance" in source,
                        "javascript_required": "enable javascript" in source,
                        "html_document": "<html" in source,
                    }
                    print("Login form diagnostics: " + json.dumps({
                        "forms": len(page.forms), "loginform_count": len(forms),
                        "native_fields_in_any_form": sum({"log", "pwd"} <= set(f["fields"]) for f in page.forms),
                        "markers": markers}, sort_keys=True), flush=True)
                if len(forms) == 1 and {"log", "pwd"} <= set(forms[0]["fields"]):
                    break
                require(attempt_index<2 and not page.forms and markers["html_document"] and not any(markers[k] for k in ("loginform_literal","wordpress_login","wordpress_login_assets","wordpress_content","cloudflare_challenge","captcha","wordfence_block","maintenance","javascript_required")),
                        "Configured WordPress login unavailable or additional challenge required.")
                print("Native form absent on configured login route; retrying same GET only (no credential submission).",flush=True)
                time.sleep(2)
            form = forms[0]
            action = form["attrs"].get("action", "")
            require(action, "Login form action unavailable.")
            target = url(action, self.login_page_url)
            target_parts = urllib.parse.urlsplit(target)
            form_paths = {loaded.path.rstrip("/")}
            if login_path == "/wp-admin" and loaded.path.rstrip("/") == "/wp-admin":
                form_paths.add("/wp-login.php")
            require(target_parts.path.rstrip("/") in form_paths and not target_parts.query
                    and form["attrs"].get("method", "").lower() == "post", "Unexpected login form action; credentials not submitted.")
            if "testcookie" in form["fields"]:
                require(any(c.name == "wordpress_test_cookie" for c in self.jar), "WordPress did not provide its login test cookie; review caching and cookie configuration.")
            fields = {"log": account, "pwd": password, "wp-submit": "Log In",
                      "redirect_to": ORIGIN + "/wp-admin/", "testcookie": "1"}
            for name, field in form["fields"].items():
                if field.get("type") == "hidden" and re.fullmatch(r"[a-zA-Z0-9_-]{1,80}", name) and re.search(r"nonce|token", name, re.I):
                    value = field.get("value", "")
                    if isinstance(value, str) and len(value) <= 2048:
                        fields[name] = value
            data = urllib.parse.urlencode(fields).encode()
            body = self.request(target, data, "application/x-www-form-urlencoded", referer=self.login_page_url, stage="WordPress login")
            if any(c.name.startswith("wordpress_logged_in_") for c in self.jar):
                return None
            return self.login_result(body)

        outcome = attempt(username)
        # A single alternative identifier is appropriate only after an explicit
        # unknown-account response. Never retry a rejected password, rate limit,
        # CAPTCHA or additional-authentication challenge.
        if outcome == "unknown account identifier" and email and email != username:
            print("Username was not recognized; trying the configured account email once.", flush=True)
            outcome = attempt(email)
        require(outcome is None, "Authentication not confirmed: " + (outcome or "unknown") + ".")
        print("PASS: authenticated WordPress session.", flush=True)
    def plugin_state(self):
        return state(Page(self.request("/wp-admin/plugins.php?plugin_status=all&s=Internals")))
    def preflight(self):
        current = self.plugin_state()
        upload_form(Page(self.request("/wp-admin/plugin-install.php?tab=upload")))
        print("PASS: native plugin list and ZIP installer accessible.", flush=True)
        return current
    def install(self, version, raw, current):
        installer = "/wp-admin/plugin-install.php?tab=upload"
        form, fields = upload_form(Page(self.request(installer, stage="Load native upload form")))
        body, kind = multipart(fields, PLUGIN.split("/")[0] + "-" + version + ".zip", raw)
        print("Submitting authenticated native ZIP upload.", flush=True)
        page = Page(self.request(form, body, kind, referer=installer, stage="Native ZIP upload"))
        print("Native upload response received; checking replacement confirmation.", flush=True)
        direction = "update-plugin" if version == TARGET else "downgrade-plugin"
        link = overwrite_link(page, direction)
        if link:
            require(current is not None and current["version"] != version, "Unexpected existing directory; replacement refused.")
            again = self.plugin_state()
            require(again and again["version"] == current["version"] and again["active"] == current["active"],
                    "Plugin changed during deployment; replacement refused.")
            if current["active"] and getattr(self,"automation_baseline",None) is not None:
                self.verify_automation_defaults("0.0.65" if current["version"] in ("0.0.66","0.0.67","0.0.68","0.0.69","0.0.70","0.0.71") else current["version"])
            if current["active"] and getattr(self,"monitoring_baseline",None) is not None and current["version"] in ("0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65","0.0.66","0.0.67","0.0.68","0.0.69","0.0.70","0.0.71"):
                self.verify_monitoring_preferences("0.0.65" if current["version"] in ("0.0.66","0.0.67","0.0.68","0.0.69","0.0.70","0.0.71") else current["version"])
            print("Confirming replacement of exact plugin.", flush=True)
            self.request(link, referer=form, stage="Native replacement confirmation")
        after = self.plugin_state()
        require(after and after["version"] == version, "Plugin ZIP installation not confirmed.")
        print("PASS: installed plugin version " + version + ".", flush=True)
        return after
    def activate(self, current):
        if not current["active"]:
            if getattr(self,"automation_baseline",None) is not None:
                raise AutomationPreservationStop("Previously active plugin is now inactive; reactivation would revoke saved Automation grants. No activation attempted.")
            self.request(action_link(current["links"], "activate"))
        after = self.plugin_state()
        require(after and after["active"] and after["version"] == current["version"], "Plugin activation not confirmed.")
        print("PASS: plugin is active.", flush=True)
        return after
    def verify(self, assets, version, capture_existing=False):
        public = Client().request("/")
        require(not re.search(rb"<(?:link|script)\b[^>]+(?:(?:wp|site)-internals/|(?:wp|site)-internals[^>]*\.(?:css|js))", public, re.I),
                "Unexpected WP Internals frontend asset.")
        raw = self.request("/wp-admin/admin.php?page=wp-internals")
        page = Page(raw)
        dashboard = page.ids.get("wpi-dashboard", {})
        if version == "0.0.65":
            require(b"Site Internals" in raw,"New dashboard branding not confirmed.")
        require(dashboard.get("data-theme") == "light", "Plugin dashboard not confirmed.")
        names = {"uibms.scoped.min.css": "wp-internals-uibms-css", "admin.css": "wp-internals-admin-css"}
        if version != "0.0.6":
            require(all(dashboard.get(k) == v for k, v in {"data-palette": "custom", "data-shape": "sharp", "data-shadow": "default", "data-density": "compact"}.items()), "Custom appearance not confirmed.")
            names["uibms-custom.css"] = "wp-internals-custom-css"
        for filename, ident in names.items():
            href = page.ids.get(ident, {}).get("href", "")
            link = url(href)
            path = urllib.parse.urlsplit(link).path
            require(path == "/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/css/" + filename, "Unexpected deployed stylesheet URL.")
            require(hashlib.sha256(self.request(link)).hexdigest() == assets[filename], "Deployed stylesheet bytes do not match verified ZIP.")
        if version in ("0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49"):
            require(b'class="wpi-header-menu" data-wpi-header-menu' in raw and raw.count(b'class="wpi-nav-group"')==3
                    and b'class="wpi-nav-current"' in raw,"Grouped native header unavailable.")
            menu = re.search(rb'<nav class="wpi-nav"[^>]*>(.*?)</nav>', raw, re.S)
            require(menu is not None, "Primary menu unavailable.")
            links = Page(menu.group(1)).links
            order = [urllib.parse.parse_qs(urllib.parse.urlsplit(link["href"]).query).get("wpi_view",[""])[0] for link in links]
            require(order == ["overview","site_info","core","components","database","runtime","infrastructure","health","findings","settings"],"Primary menu order differs.")
            print("PASS: grouped primary navigation, exact route order and native disclosure.",flush=True)
        if version in ("0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            self.verify_compact_overview(raw,version)
        if version in ("0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            script = url(page.ids.get("wp-internals-navigation-js", {}).get("src", ""))
            require(urllib.parse.urlsplit(script).path == "/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/js/navigation.js"
                    and hashlib.sha256(self.request(script)).hexdigest() == assets["navigation.js"],
                    "Asynchronous navigation asset not verified.")
            nonce = dashboard.get("data-wpi-nav-nonce", "")
            require(re.fullmatch(r"[a-zA-Z0-9]{10}", nonce) is not None, "Navigation nonce unavailable.")
            for view in ("overview","core","database","runtime","components","health","site_info","infrastructure","findings","settings")+(("frontend",) if version in ("0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") else ()):
                packet = json.loads(self.request("/wp-admin/admin.php?page=wp-internals&wpi_view="+view, nav_nonce=nonce, stage="Read-only navigation fragment"))
                require(packet.get("success") is True and packet.get("data",{}).get("version")==version,
                        "Navigation response not confirmed.")
                html = packet["data"].get("html","").encode("utf-8")
                fragment = Page(html)
                require(fragment.ids.get("wpi-dashboard",{}).get("data-wpi-view")==view and "wpadminbar" not in fragment.ids
                        and "wp-internals-navigation-js" not in fragment.ids, "Navigation returned the wrong workspace or full admin chrome.")
                if view=="frontend":
                    require("wpi-frontend" in fragment.ids and "wpi-frontend-page" in fragment.ids and b'name="wpi_frontend_nonce"' in html and b"Document and assets" not in html,"Frontend Diagnostics inert GET not confirmed.")
                    print("PASS: Frontend Diagnostics and explicit inspection form; no live inspection requested.",flush=True)
            print("PASS: exact navigation asset and authenticated read-only screen fragments; no diagnostic or maintenance action.",flush=True)
        if version == TARGET:
            health = Page(self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=health"))
            info = Page(self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=site_info"))
            require("wpi-health-heading" in health.ids and "wpi-info-heading" in info.ids,
                    "New Site Health and Site Information screens not confirmed.")
        if version in ("0.0.23","0.0.24","0.0.25","0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            for view in ("core","database","runtime","health"):
                diagnostic_html = self.request("/wp-admin/admin.php?page=wp-internals&wpi_view="+view)
                diagnostics = Page(diagnostic_html)
                if version in ("0.0.25","0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                    require(b"Recorded evidence; see the finding explanation for context." not in diagnostic_html,
                            "Generic evidence filler is still present.")
                    require(b'class="wpi-diagnostic-table"' not in diagnostic_html,
                            "Obsolete diagnostic evidence table is still present.")
                    if view == "core":
                        require("wpi-diagnostic-filter" in diagnostics.ids and all("wpi-diagnostic-select-"+str(i) in diagnostics.ids for i in range(13)),
                                "Grouped WordPress category navigation unavailable.")
                        require(b'wpi-diagnostic-area' in diagnostic_html and (b'wpi-core-compact-tools' if version=='0.0.25' else b'wpi-core-split') in diagnostic_html,
                                "Compact grouped diagnostics layout unavailable.")
                        print("PASS: grouped thirteen-category navigation, search and compact scan controls.",flush=True)
                if version in ("0.0.46","0.0.47") and view == "runtime":
                    require(all(k in diagnostics.ids for k in ("wpi-php-performance","wpi-php-start","wpi-php-snapshot","wpi-php-runtime","wpi-php-memory","wpi-php-limits","wpi-php-extensions","wpi-php-wordpress","wpi-php-advisor")),
                            "Option A PHP workspace unavailable.")
                    require(diagnostic_html.count(b'data-meter="')==3 and diagnostic_html.count(b'data-fact="')==6
                            and diagnostic_html.count(b'data-chart="')==6 and diagnostic_html.count(b'data-php-check="')==7,
                            "PHP meters, facts, charts or retained diagnostic checks missing.")
                    require("disabled" in diagnostics.ids["wpi-php-start"] and diagnostics.ids["wpi-php-start"].get("aria-pressed")=="false",
                            "PHP sample controls must be inert on GET.")
                    require(re.fullmatch(r"[a-zA-Z0-9]{10}",diagnostics.ids["wpi-php-performance"].get("data-php-nonce","")) is not None
                            and b'id="wpi-php-snapshot">Not measured</' in diagnostic_html,
                            "Missing PHP nonce or unexpected sample on initial GET.")
                    php_script=url(diagnostics.ids.get("wp-internals-php-performance-js",{}).get("src",""))
                    require(urllib.parse.urlsplit(php_script).path=="/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/js/php-performance.js"
                            and hashlib.sha256(self.request(php_script)).hexdigest()==assets["php-performance.js"],
                            "PHP dashboard controller does not match verified package.")
                    print("PASS: Option A PHP workspace, exact asset, three meters, six charts, seven retained checks; inert GET; no live sample requested.",flush=True)
                elif version in ("0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") and view=="runtime":
                    self.verify_php_task_manager(diagnostic_html, diagnostics, assets)
                else:
                    require("wpi-diagnostic-summary" in diagnostics.ids and "wpi-results-heading" in diagnostics.ids,
                            "Diagnostic workspace summary/results unavailable.")
                    require("wp-internals-php-performance-js" not in diagnostics.ids,"PHP module leaked outside its workspace.")
                if version in ("0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") and view == "database":
                    self.verify_database_monitor(diagnostic_html, diagnostics, assets)
                    if version == "0.0.52":
                        self.verify_database_maintenance(diagnostic_html, diagnostics)
                    elif version in ("0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                        self.verify_cleanup_rows(diagnostic_html, diagnostics)
                    if version in ("0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                        self.verify_autoload(diagnostic_html, diagnostics)
                else:
                    require("wp-internals-database-performance-js" not in diagnostics.ids,"Database monitor leaked outside its workspace.")
                if view!="database":
                    require("wpi-db-maintenance" not in diagnostics.ids,"Database maintenance leaked outside its workspace.")
                    require("wpi-autoload" not in diagnostics.ids,"Autoload workspace leaked outside Database.")
                require("wp-internals-infrastructure-js" not in diagnostics.ids, "Infrastructure script unexpectedly loaded on diagnostic page.")
                if version in ("0.0.24","0.0.25","0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") and view == "core":
                    require(all(k in diagnostics.ids for k in ("wpi-core-controls-heading","wpi-diagnostic-workspace")), "Comprehensive WordPress scan workspace unavailable.")
                    if version in ("0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                        require("wpi-core-mode" in diagnostics.ids or diagnostics.ids.get("wpi-core-session",{}).get("data-active")=="1","Scan command or saved active session unavailable.")
                        require(all("wpi-provider-"+key in diagnostics.ids for key in ("wpvulnerability","nvd")),"Advisory verification controls unavailable.")
                        if version in ("0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                            require("wpi-advisory-reference-links" in diagnostics.ids and b"https://www.wordfence.com/threat-intel/vulnerabilities/wordpress-core" in diagnostic_html,"Manual core advisory references unavailable.")
                    else:
                        require("wpi-core-choice" in diagnostics.ids,"Custom scan choice unavailable.")
                    if version in ("0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                        require(b"File changes and recursive permissions" in diagnostic_html and b"wpi_detail=file_latest" in diagnostic_html,"Core filesystem survey links unavailable.")
                        saved=diagnostics.ids.get("wpi-core-session",{})
                        if version in ("0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                            fingerprint=tuple(saved.get(k) for k in ("data-scan-id","data-phase","data-saved","data-active"))
                            if capture_existing:
                                self.scanner_baseline=fingerprint
                            elif getattr(self,"scanner_baseline",fingerprint)!=fingerprint:
                                raise AutomationPreservationStop("Saved scan session changed during deployment; inspect concurrent activity; no reset attempted.")
                            else:
                                print("PASS: saved scanner session unchanged during deployment.",flush=True)
                        for slot in ("file_latest","file_usable"):
                            report=Page(self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_permissions&wpi_detail="+slot))
                            require("wpi-core-report" in report.ids,"Filesystem report route unavailable.")
                            after=report.ids.get("wpi-core-session",{})
                            if tuple(saved.get(k) for k in ("data-scan-id","data-phase","data-saved"))!=tuple(after.get(k) for k in ("data-scan-id","data-phase","data-saved")):
                                print("NOTE: concurrent scan session change; exact preservation not confirmed.",flush=True)
                        print("PASS: latest and last-complete filesystem report routes; no filesystem scan requested.",flush=True)
                    if version in ("0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                        session=diagnostics.ids.get("wpi-core-session",{})
                        if session.get("data-active")=="1":
                            require("wpi-core-quick-paused" in diagnostics.ids and b'value="core_audit_continue"' in diagnostic_html and b'data-core-field="saved_steps"' in diagnostic_html,"Manual or separate quick scan control unavailable.")
                            require(b'data-progress-phase="file"' in diagnostic_html and b'data-progress-phase="inventory"' in diagnostic_html,"Phase-specific progress unavailable.")
                        else:
                            require("wpi-core-autocontinue" in diagnostics.ids,"Explicit automatic continuation setting unavailable.")
                        print("PASS: corrected scan controls and progress; existing session not advanced during installation.",flush=True)
                    core_script=url(diagnostics.ids.get("wp-internals-core-scan-js",{}).get("src",""))
                    require(urllib.parse.urlsplit(core_script).path=="/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/js/core-scan.js","Unexpected core scan script URL.")
                    require(hashlib.sha256(self.request(core_script)).hexdigest()==assets["core-scan.js"],"Core scan script differs from reviewed ZIP.")
                    print("PASS: thirteen-category WordPress workspace and exact core scan script; no scan requested.",flush=True)
                else:
                    require("wp-internals-core-scan-js" not in diagnostics.ids,"Core scan script loaded outside its workspace.")
            if version in ("0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                self.verify_security_reports()
            if version in ("0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                self.verify_cron_report()
            if version in ("0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                self.verify_function_report()
            print("PASS: all four diagnostic pages and summary/results routes; no diagnostic run requested.",flush=True)
        if version in ("0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            self.verify_automation_defaults(version, capture_existing=capture_existing)
        if version in ("0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            self.verify_history_view()
        if version in ("0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            self.verify_components_view(version,assets)
        require("wp-internals-infrastructure-js" not in page.ids and "wp-internals-core-scan-js" not in page.ids and "wp-internals-php-performance-js" not in page.ids and "wp-internals-database-performance-js" not in page.ids, "Unexpected module script on Overview.")
        if "infrastructure.js" in assets:
            target = "/wp-admin/admin.php?page=wp-internals&wpi_view=infrastructure"
            infra = Page(self.request(target))
            require("wpi-infra-heading" in infra.ids and "wpi-infra-panes" in infra.ids, "Infrastructure screen not confirmed.")
            require(not infra.ids.get("wpi-infra-snapshot", {}).get("data-time"), "Infrastructure collected implicitly on GET.")
            for section in ("overview","system","storage","limits","cache","network","history"):
                require("wpi-infra-pane-"+section in infra.ids, "Infrastructure category not confirmed.")
            script = url(infra.ids.get("wp-internals-infrastructure-js", {}).get("src", ""))
            require(urllib.parse.urlsplit(script).path == "/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/js/infrastructure.js", "Unexpected infrastructure script URL.")
            require(hashlib.sha256(self.request(script)).hexdigest() == assets["infrastructure.js"], "Infrastructure script differs from reviewed ZIP.")
            # One explicit, authorized read-only snapshot on the demo. No storage survey, service probe, credentials or metric values logged.
            forms = [f for f in infra.forms if f["attrs"].get("id") == "wpi-infra-refresh"]
            require(len(forms) == 1 and forms[0]["attrs"].get("method","").lower()=="post", "Infrastructure snapshot form unavailable.")
            action, q = endpoint(forms[0]["attrs"].get("action",""), "/wp-admin/admin.php", {"page":"wp-internals","wpi_view":"infrastructure"})
            require(set(q)=={"page","wpi_view"}, "Unexpected Infrastructure action.")
            nonce=forms[0]["fields"].get("wpi_infra_nonce",{}).get("value","")
            require(re.fullmatch(r"[a-zA-Z0-9]{10}",nonce) is not None, "Infrastructure nonce unavailable.")
            fields={"wpi_infra_nonce":nonce,"wpi_infra_action":"refresh","wpi_infra_section":"overview"}
            snapshot=Page(self.request(action,urllib.parse.urlencode(fields).encode(),"application/x-www-form-urlencoded",referer=target,stage="Infrastructure read-only snapshot"))
            require(re.fullmatch(r"[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2} UTC",snapshot.ids.get("wpi-infra-snapshot",{}).get("data-time","")) is not None, "Authorized infrastructure snapshot not confirmed.")
            if version in ("0.0.18","0.0.19","0.0.20","0.0.21","0.0.22","0.0.23","0.0.24","0.0.25","0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                form = forms[0]["attrs"]
                require("wpi-infra-interval" in infra.ids and "wpi-infra-live" in infra.ids and "wpi-infra-apply" in infra.ids, "Compact interval control unavailable.")
                require(re.fullmatch(r"[0-9]{1,6}", form.get("data-interval","")) is not None, "Invalid saved refresh interval.")
                sample_url = url(form.get("data-sample-url",""))
                require(urllib.parse.urlsplit(sample_url).path == "/wp-admin/admin-post.php" and not urllib.parse.urlsplit(sample_url).query, "Unexpected sampling endpoint.")
                # Verify both dedicated read-only response modes, without storing or logging metrics.
                for mode in ("full","fast"):
                    data = urllib.parse.urlencode({"action":"wpi_infra_sample","wpi_infra_nonce":nonce,"wpi_infra_sample":mode}).encode()
                    try:
                        packet=json.loads(self.request(sample_url,data,"application/x-www-form-urlencoded",referer=target,stage="Infrastructure "+mode+" fragment"))
                    except (ValueError,TypeError):
                        raise Stop("Invalid infrastructure fragment response.")
                    require(packet.get("success") is True and packet.get("data",{}).get("mode")==mode,"Unexpected sample response.")
                    if mode=="fast":
                        require(set(packet["data"].get("gauges",{}))=={"cpu","memory","swap"} and "markup" not in packet["data"],"Compute-only fragment not confirmed.")
                    else:
                        require("wpi-infra-tech-table" in packet["data"].get("markup","") and "wpi-infra-missing" in packet["data"].get("markup",""),"Available-first table not confirmed.")
                settings=Page(self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=settings"))
                require("wpi-settings-heading" in settings.ids and "wpi-settings-duration-seconds" in settings.ids and "wpi-infra-settings" not in settings.ids and "wp-internals-infrastructure-js" not in settings.ids,"Settings workspace or isolation not confirmed.")
                if version in ("0.0.19","0.0.20","0.0.21","0.0.22","0.0.23","0.0.24","0.0.25","0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                    require(all(k in settings.ids for k in ("wpi-cache-redis","wpi-cache-memcached","wpi-cache-save")), "Cache integration settings unavailable.")
                    print("PASS: Redis/Valkey and Memcached integration controls; no live service configuration changed.",flush=True)
                if version in ("0.0.21","0.0.22","0.0.23","0.0.24","0.0.25","0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                    require(all("wpi-cache-pane-"+key in infra.ids for key in ("redis","memcached","opcache")), "Shared cache workspaces unavailable.")
                    print("PASS: shared Redis/Valkey, Memcached and OPcache workspaces.",flush=True)
                if version in ("0.0.22","0.0.23","0.0.24","0.0.25","0.0.26","0.0.27","0.0.28","0.0.29","0.0.30","0.0.31","0.0.32","0.0.33","0.0.34","0.0.35","0.0.36","0.0.37","0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                    require("wpi-infra-overview-context" in infra.ids and "wpi-infra-resource-scope" in infra.ids,"Scoped overview or context panels unavailable.")
                    print("PASS: scoped native overview and distinct account-quota placeholders.",flush=True)
                print("PASS: compact controls, personal Settings GET, available-first tables and authorized full/fast samples.",flush=True)
            print("PASS: seven Infrastructure sections, inert GET, exact local script and authorized live-site read-only snapshot.", flush=True)
        if version in ("0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            self.verify_monitoring_preferences(version, capture_existing=capture_existing)
        print("PASS: public homepage, active dashboard and exact deployed CSS.", flush=True)

    @staticmethod
    def verify_compact_overview(raw,version="0.0.55"):
        require(b'class="wpi-header-menu" data-wpi-header-menu' in raw and raw.count(b'class="wpi-nav-group"')==5
                and raw.count(b'class="wpi-nav-dropdown"')==4 and b'class="wpi-nav-current"' in raw,
                "Compact primary navigation unavailable.")
        menu = re.search(rb'<nav class="wpi-nav"[^>]*>(.*?)</nav>', raw, re.S)
        require(menu is not None, "Primary menu unavailable.")
        links = Page(menu.group(1)).links
        keys = ["overview","site_info","findings","core","components","infrastructure","runtime","database","health","health-findings","settings"]
        order = ["overview","site_info","findings","core","components","infrastructure","runtime","database","health","findings","settings"]
        if version in ("0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            keys.insert(5,"frontend"); order.insert(5,"frontend")
        require([link.get("data-wpi-nav-key") for link in links]==keys
                and all(link.get("tabindex")=="0" for link in links)
                and [link.get("data-wpi-nav-key") for link in links if link.get("aria-current")=="page"]==["overview"],
                "Primary menu identity, focus order or current section differs.")
        for link,view in zip(links,order):
            _,query=endpoint(link["href"],"/wp-admin/admin.php",{"page":"wp-internals","wpi_view":view})
            require(set(query)=={"page","wpi_view"},"Unexpected navigation action.")
        cards=[link for link in Page(raw).links if "data-overview-card" in link]
        require([link["data-overview-card"] for link in cards]==["core","components","database","runtime","infrastructure","health"]
                and b'class="panel wpi-overview-versions"' in raw
                and b'class="wpi-overview-ring"' in raw and b'class="wpi-overview-track"' in raw,
                "Overview metric cards or compact environment bar unavailable.")
        for card in cards:
            endpoint(card["href"],"/wp-admin/admin.php",{"page":"wp-internals","wpi_view":card["data-overview-card"]})
        require(b'data-overview-resource="cpu"' in raw and b'data-overview-opcache' in raw
                and b'data-overview-native="1"' in raw,"Scoped observation placeholders unavailable.")
        print("PASS: five clickable parents, four dropdowns, exact menu routes and six evidence-based Overview cards.",flush=True)

    def verify_database_monitor(self, raw, diagnostics, assets):
        root=diagnostics.ids.get("wpi-db-monitor",{})
        require(re.fullmatch(r"[a-zA-Z0-9]{10}",root.get("data-database-nonce","")) is not None,
                "Database monitor capability/nonce unavailable.")
        _,q=endpoint(root.get("data-endpoint",""),"/wp-admin/admin.php",{"page":"wp-internals","wpi_view":"database"})
        require(set(q)=={"page","wpi_view"},"Unexpected database observation route.")
        keys=re.findall(rb'data-db-metric="([a-z_]+)"',raw)
        require(keys==[b"latency",b"activity",b"connections",b"running",b"slow",b"buffer",b"hits",b"locks",b"lock_rate",b"temporary",b"disk_temp",b"errors",b"read",b"write"]
                and b'class="wpi-db-actions" hidden' in raw and b'data-db-start' in raw and b'data-db-stop disabled' in raw
                and b'Monitoring is off.' in raw and b'No observations yet' in raw,
                "Database observation workspace unavailable or not inert.")
        for check in (b"database.version",b"database.connection",b"database.tables",b"database.options",b"database.transients",b"database.revisions"):
            require(check in raw,"Previously recorded database diagnostic missing.")
        script=url(diagnostics.ids.get("wp-internals-database-performance-js",{}).get("src",""))
        require(urllib.parse.urlsplit(script).path=="/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/js/database-performance.js"
                and hashlib.sha256(self.request(script)).hexdigest()==assets["database-performance.js"],
                "Database observation controller differs from verified package.")
        print("PASS: fourteen database metric selectors, inert initial GET, retained diagnostics, exact controller asset; no live observation requested.",flush=True)

    @staticmethod
    def verify_database_maintenance(raw, diagnostics):
        require("wpi-db-maintenance" in diagnostics.ids and b"Database Maintenance &amp; Optimization" in raw
                and b"Nothing runs automatically." in raw and b"Recent maintenance operations" in raw,
                "Database maintenance workspace unavailable.")
        forms=[f for f in diagnostics.forms if f["fields"].get("action",{}).get("value")=="wpi_database_maintenance"]
        require(len(forms)==2,"Initial database maintenance GET must expose only two preview forms.")
        expected=[
            ["transients","spam","trash_comments","auto_drafts","trash_posts","revisions","autosaves","orphan_postmeta","orphan_commentmeta","orphan_termmeta","orphan_relationships"],
            ["check","analyze","optimize","repair"]]
        for form,keys in zip(forms,expected):
            fields=form["fields"]
            _,q=endpoint(form["attrs"].get("action",""),"/wp-admin/admin-post.php",{})
            require(not q and form["attrs"].get("method")=="post"
                    and fields.get("wpi_db_intent",{}).get("value")=="preview"
                    and re.fullmatch(r"[a-zA-Z0-9]{10}",fields.get("wpi_nonce",{}).get("value","")) is not None
                    and [i.get("value") for i in form["inputs"] if i.get("name")=="operation" and i.get("type")=="radio"]==keys
                    and not any(k in fields for k in ("wpi_db_confirm","wpi_db_backup","wpi_db_token")),
                    "Unexpected initial maintenance operation, authorization or route.")
        require(b'data-db-maint-execute' not in raw and b'data-db-maint-preview' not in raw
                and b'name="keep" type="number" min="1" max="50" value="5"' in raw,
                "Unexpected live preview/execution controls or revision retention default.")
        print("PASS: eleven cleanup choices and four native table actions, inert initial GET, exact nonce-protected preview forms; no maintenance or preview submitted.",flush=True)

    @staticmethod
    def verify_cleanup_rows(raw, diagnostics):
        require("wpi-db-maintenance" in diagnostics.ids and "wpi-db-cleanup-manager" in diagnostics.ids
                and b"Database Maintenance &amp; Optimization" in raw and b"Nothing runs automatically." in raw
                and b"Recent maintenance operations" in raw,
                "Cleanup action workspace unavailable.")
        keys=["transients","spam","trash_comments","auto_drafts","trash_posts","revisions","autosaves","orphan_postmeta","orphan_commentmeta","orphan_termmeta","orphan_relationships"]
        forms=[f for f in diagnostics.forms if f["fields"].get("action",{}).get("value")=="wpi_database_maintenance"]
        require(len(forms)==12,"Initial cleanup GET must have eleven independent previews and one table preview.")
        for i,form in enumerate(forms):
            fields=form["fields"]
            _,q=endpoint(form["attrs"].get("action",""),"/wp-admin/admin-post.php",{})
            require(not q and form["attrs"].get("method")=="post"
                    and fields.get("wpi_db_intent",{}).get("value")=="preview"
                    and re.fullmatch(r"[a-zA-Z0-9]{10}",fields.get("wpi_nonce",{}).get("value","")) is not None
                    and not any(k in fields for k in ("wpi_db_confirm","wpi_db_backup","wpi_db_token")),
                    "Unexpected initial cleanup authorization or route.")
            operations=[x for x in form["inputs"] if x.get("name")=="operation"]
            if i<len(keys):
                key=keys[i]
                row=diagnostics.ids.get("wpi-cleanup-"+key,{})
                button=diagnostics.ids.get("wpi-cleanup-"+key+"-button",{})
                require(len(operations)==1 and operations[0].get("type")=="hidden" and operations[0].get("value")==key
                        and row.get("data-db-cleanup")==key and button.get("data-db-cleanup-button")==key
                        and button.get("type")=="submit",
                        "Independent cleanup action missing or mismatched.")
                if key=="revisions":
                    keep=fields.get("keep",{})
                    require(keep.get("type")=="number" and keep.get("min")=="1" and keep.get("max")=="50"
                            and re.fullmatch(r"[1-9]|[1-4][0-9]|50",keep.get("value","")) is not None,
                            "Revision retention missing or invalid.")
                else:
                    require("keep" not in fields,"Unexpected retention field on unrelated cleanup.")
            else:
                require([x.get("value") for x in operations]==["check","analyze","optimize","repair"]
                        and all(x.get("type")=="radio" for x in operations),"Original table actions changed.")
        require(raw.count(b'data-db-cleanup-status="')==11 and raw.count(b'data-db-cleanup-button="')==11
                and b'data-db-maint-execute' not in raw and b'data-db-maint-preview' not in raw,
                "Unexpected live preview/execution controls or missing per-action result states.")
        print("PASS: eleven independent cleanup buttons and retained result states, revision retention only on its row, four original table actions; inert GET, no maintenance or preview submitted.",flush=True)

    @staticmethod
    def verify_autoload(raw, diagnostics):
        require("wpi-autoload" in diagnostics.ids and b"Autoload Manager &amp; Optimization Advisor" in raw,
                "Autoload manager unavailable.")
        links=[]
        for link in diagnostics.links:
            if "wpi_al_cursor" not in link.get("href",""):
                continue
            _, q=endpoint(link["href"],"/wp-admin/admin.php",{"page":"wp-internals","wpi_view":"database","wpi_al_cursor":"0"})
            require(set(q)=={"page","wpi_view","wpi_al_cursor","wpi_al_nonce"}
                    and len(q["wpi_al_nonce"])==1 and re.fullmatch(r"[a-zA-Z0-9]{10}",q["wpi_al_nonce"][0]),
                    "Unexpected autoload inspection route.")
            links.append(link)
        require(len(links)==1 and b'wpi-autoload-row' not in raw
                and not any(f["fields"].get("action",{}).get("value")=="wpi_autoload" for f in diagnostics.forms),
                "Initial autoload GET must have only an inert inspection link; no option action, inventory or preview.")
        print("PASS: autoload manager and native nonce-protected explicit inspection link; no live inspection or changes requested.",flush=True)

    def verify_php_task_manager(self, raw, diagnostics, assets):
        ids=("wpi-php-performance","wpi-php-state","wpi-php-workload","wpi-php-period","wpi-php-chart",
             "wpi-php-chart-value","wpi-php-selected","wpi-php-workloads","wpi-php-native-runtime","wpi-php-records",
             "wpi-php-runtime","wpi-php-memory","wpi-php-limits","wpi-php-extensions","wpi-php-wordpress","wpi-php-advisor")
        require(all(k in diagnostics.ids for k in ids), "Task Manager or retained PHP diagnostic controls unavailable.")
        require(b'design-c' in raw and raw.count(b'data-select-metric="')==7
                and raw.count(b'data-php-check="')==7 and raw.count(b'id="wpi-php-runtime"')==1
                and diagnostics.ids["wpi-php-chart"].get("viewbox")=="0 0 720 264"
                and "hidden" in diagnostics.ids["wpi-php-native-runtime"]
                and "wpi-php-start" not in diagnostics.ids and "wpi-php-stop" not in diagnostics.ids
                and "wpi-php-pause" not in diagnostics.ids,
                "Task Manager layout, adaptive metrics or inert initial state not confirmed.")
        root=diagnostics.ids["wpi-php-performance"]
        require(re.fullmatch(r"[a-zA-Z0-9]{10}",root.get("data-php-nonce","")) is not None,
                "Missing authenticated PHP report nonce.")
        endpoint(root.get("data-report-url",""),"/wp-admin/admin.php",{"page":"wp-internals","wpi_view":"runtime"})
        require(b"Awaiting observations" in raw and b"Awaiting measurements" in raw,
                "Initial PHP dashboard contains unexpected measured values.")
        php_script=url(diagnostics.ids.get("wp-internals-php-performance-js",{}).get("src",""))
        require(urllib.parse.urlsplit(php_script).path=="/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/js/php-performance.js"
                and hashlib.sha256(self.request(php_script)).hexdigest()==assets["php-performance.js"],
                "PHP Task Manager controller does not match verified package.")
        print("PASS: Option C PHP Task Manager, seven metric selectors and retained checks, exact controller, inert GET; no PHP report or sampling requested.",flush=True)

    def restore_migration_passive_rate(self, version):
        # Owner approved restoring only the exact, pre-switch PHP collection consent.
        # The independent native save action touches no personal or Automation setting.
        expected=self.monitoring_baseline[3]
        require(expected in ("0","1","5","10","100"),"Original PHP collection consent unavailable.")
        route="/wp-admin/admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=monitoring"
        raw=self.request(route)
        page=Page(raw)
        forms=[f for f in page.forms if "wpi_settings_nonce" in f["fields"]]
        require(len(forms)==1 and forms[0]["attrs"].get("method","").lower()=="post","PHP collection form unavailable.")
        action,q=endpoint(forms[0]["attrs"].get("action",""),"/wp-admin/admin.php",{"page":"wp-internals","wpi_view":"settings"})
        require(set(q)=={"page","wpi_view"},"Unexpected PHP collection action URL.")
        nonce=forms[0]["fields"]["wpi_settings_nonce"]
        require(nonce.get("type")=="hidden" and re.fullmatch(r"[a-zA-Z0-9]{10}",nonce.get("value","")) is not None,"PHP collection form nonce unavailable.")
        passive=page.selects.get("wpi-php-passive-rate",{})
        options=passive.get("options",[])
        require(passive.get("attrs",{}).get("name")=="wpi_php_passive_rate" and [o.get("value") for o in options]==["0","1","5","10","100"] and b'name="wpi_settings_action" value="save_php_passive"' in raw,"Native PHP collection control unavailable.")
        selected=[o.get("value") for o in options if "selected" in o]
        require(len(selected)==1 and selected[0] in ("0","1","5","10","100"),"Unexpected PHP collection preference shape.")
        if selected[0]==expected:
            print("PASS: prior PHP collection rate already matches; no preference submitted.",flush=True)
            return
        require(selected[0]=="0" and expected!="0","Unexpected concurrent sampling preference; no overwrite.")
        # One exact allowlisted POST; no automatic replay if response is uncertain.
        payload=urllib.parse.urlencode({"wpi_settings_nonce":nonce["value"],"wpi_settings_action":"save_php_passive","wpi_php_passive_rate":expected,"wpi_settings_category":"monitoring"}).encode("ascii")
        self.request(action,payload,"application/x-www-form-urlencoded",referer=route,stage="Restore prior owner-authorized PHP collection consent")
        self.verify_monitoring_preferences(version)
        print("PASS: restored and confirmed exact prior PHP collection rate via native settings action.",flush=True)

    def verify_monitoring_preferences(self, version, capture_existing=False):
        # GET-only verification of the administrator's personal defaults.
        route="/wp-admin/admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=monitoring"
        settings=Page(self.request(route))
        forms=[f for f in settings.forms if "wpi_settings_nonce" in f["fields"]]
        require(len(forms)==1,"Personal monitoring settings form unavailable.")
        fields=forms[0]["fields"]
        def profile(prefix,key,legacy_hidden=False):
            values=[]
            for unit,max_value in (("hours",99),("minutes",59),("seconds",59)):
                item=fields.get(prefix+unit,{})
                value=item.get("value","")
                require(item.get("type")=="number" and re.fullmatch(r"[0-9]{1,2}",value) is not None and int(value)<=max_value,"Invalid saved monitoring duration.")
                values.append(int(value))
            interval=values[0]*3600+values[1]*60+values[2]
            checkbox=fields.get(key,{})
            require(1<=interval<=359999,"Invalid saved monitoring interval.")
            if legacy_hidden:
                require(checkbox.get("type")=="hidden" and checkbox.get("value") in ("0","1"),"Invalid retained legacy PHP display preference.")
                return interval,checkbox["value"]=="1"
            require(checkbox.get("type")=="checkbox" and checkbox.get("value")=="1","Invalid saved monitoring profile.")
            return interval,"checked" in checkbox
        infrastructure=profile("wpi_duration_","wpi_default_live")
        display=[i.get("value") for i in forms[0]["inputs"] if i.get("name")=="wpi_missing_open" and "checked" in i]
        require(len(display)==1 and display[0] in ("0","1"),"Invalid saved information display preference.")
        php=None
        passive_rate=None
        if version in ("0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            require(all(k in settings.ids for k in ("wpi-monitoring-infrastructure","wpi-monitoring-php","wpi-settings-php-duration-hours","wpi-settings-php-duration-minutes","wpi-settings-php-duration-seconds")),"Unified monitoring controls unavailable.")
            php=profile("wpi_php_duration_","wpi_php_default_live",legacy_hidden=version in ("0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"))
            runtime=Page(self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=runtime"))
            root=runtime.ids.get("wpi-php-performance",{})
            require(root.get("data-interval")==str(php[0]) and root.get("data-live-default")==str(int(php[1])),"PHP dashboard does not use saved profile.")
            if version in ("0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                passive=settings.selects.get("wpi-php-passive-rate",{})
                options=passive.get("options",[])
                require(passive.get("attrs",{}).get("name")=="wpi_php_passive_rate"
                        and [o.get("value") for o in options]==["0","1","5","10","100"],
                        "PHP passive collection settings unavailable.")
                selected=[o.get("value") for o in options if "selected" in o]
                require(len(selected)==1 and selected[0] in ("0","1","5","10","100"),"Invalid saved passive PHP collection preference.")
                passive_rate=selected[0]
                baseline=getattr(self,"monitoring_baseline",None)
                # Existing native grants are preserved, not re-enabled or reset.
                if baseline is not None:
                    expected_rate=baseline[3] if len(baseline)>3 and baseline[3] is not None else "0"
                    if passive_rate!=expected_rate:
                        raise AutomationPreservationStop("Passive PHP collection preference changed; no settings will be overwritten.")
                elif not capture_existing and passive_rate!="0":
                    raise AutomationPreservationStop("Passive PHP collection is not disabled; no unapproved settings change or rollback attempted.")
                require("wpi-php-start" not in runtime.ids and "wpi-php-workload" in runtime.ids,
                        "Task Manager or preserved display settings unavailable.")
                print("PASS: saved PHP site collection preference, independent dashboard refresh interval and legacy preference verified; GET only.",flush=True)
            else:
                require(all(k in runtime.ids for k in ("wpi-php-interval","wpi-php-interval-label","wpi-php-duration-hours","wpi-php-duration-minutes","wpi-php-duration-seconds","wpi-php-apply","wpi-php-default")),"Shared PHP duration controls unavailable.")
            require(any("wpi_view=settings&wpi_settings_category=monitoring" in a.get("href","") for a in runtime.links),"PHP monitoring settings link unavailable.")
        infra=Page(self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=infrastructure"))
        refresh=infra.ids.get("wpi-infra-refresh",{})
        require(refresh.get("data-interval")==str(infrastructure[0]) and refresh.get("data-live-default")==str(int(infrastructure[1])),"Infrastructure dashboard does not use saved profile.")
        snapshot=(infrastructure,display[0],php,passive_rate)
        baseline=getattr(self,"monitoring_baseline",None)
        if baseline is None:
            self.monitoring_baseline=snapshot
        elif snapshot[:2]!=baseline[:2] or (baseline[2] is not None and php is not None and php!=baseline[2]):
            raise AutomationPreservationStop("Saved monitoring or display preferences changed; no settings will be overwritten.")
        # The previous release did not render PHP settings. Compare them only
        # when both builds expose the profile; never rewrite an unseen value.
        if php is not None:
            print("PASS: independent Infrastructure/PHP saved monitoring profiles, dashboard propagation, PHP duration and Settings link; GET only. Retained personal PHP live preference "+("enabled" if php[1] else "disabled")+".",flush=True)
        if baseline is not None:
            print("PASS: previously visible personal monitoring and display preferences match the captured baseline.",flush=True)

    def verify_history_view(self):
        # Read already recorded evidence only. No scan, save or native event action.
        route="/wp-admin/admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history"
        raw=self.request(route)
        page=Page(raw)
        require("wpi-history" in page.ids and "wpi-history-heading" in page.ids,
                "History workspace unavailable.")
        forms=[f for f in page.forms if f["fields"].get("wpi_tab",{}).get("value")=="history"]
        require(bool(forms) and all(f["attrs"].get("method","").lower()=="get"
                and f["fields"].get("wpi_view",{}).get("value")=="findings"
                and "wpi_nonce" not in f["fields"] and "action" not in f["fields"] for f in forms),
                "History route is not read-only.")
        require("wp-internals-core-scan-js" not in page.ids and "wp-internals-infrastructure-js" not in page.ids,
                "Unexpected diagnostic script on History.")
        scheduled=Page(self.request(route+"&wpi_area=core&wpi_check=core.audit_version&wpi_lane=scheduled_cli"))
        require("wpi-history" in scheduled.ids,"Scheduled history view unavailable.")
        print("PASS: recorded History workspace and scheduled history route are GET only; no new scan/event/notification requested.",flush=True)

    def verify_components_view(self,version,assets):
        # Recorded-only navigation, including already retained user reports.
        route="/wp-admin/admin.php?page=wp-internals&wpi_view=components"
        for key in ("plugins","themes","special","requirements","dependencies","updates","files","ownership"):
            raw=self.request(route+"&wpi_category=components."+key)
            page=Page(raw)
            require("wpi-components" in page.ids and "wpi-components-heading" in page.ids,
                    "Component diagnostic workspace unavailable.")
            require(not any(k in page.ids for k in ("wpi-internals-core-scan-js","wpi-internals-infrastructure-js","wp-internals-component-advisory-js")),
                    "Unexpected diagnostic script on component workspace.")
            require(b"No recorded component observation" in raw or b"Latest recorded summary" in raw,
                    "Recorded component report state not confirmed.")
            forms=[f for f in page.forms if f["fields"].get("action",{}).get("value")=="wpi_run_diagnostics"]
            if key in ("files","ownership") and not forms:
                require(b"Run an authorized inventory check first" in raw,"Uninitialized component selection is not restricted.")
            else:
                require(len(forms)==1 and forms[0]["attrs"].get("method","").lower()=="post"
                        and "wpi_nonce" in forms[0]["fields"],"Explicit component action unavailable.")
                endpoint(forms[0]["attrs"].get("action",""),"/wp-admin/admin-post.php",{})
            if version in ("0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                require(raw.count(b'class="wpi-component-nav-title"')==9 and raw.count(b'class="wpi-component-nav-group"')==4,
                        "Grouped navigation unavailable.")
                inventory = version in ("0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") and key in ("plugins","themes")
                if inventory:
                    require(b'class="stack wpi-component-inventory-view"' in raw,"Infrastructure-style component inventory workspace unavailable.")
                if version in ("0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") and b"Recorded component detail" in raw and b"retained rows match this selection" in raw and b"No matching retained component detail" not in raw:
                    table = b'class="wpi-component-table wpi-component-inventory"' if inventory else b'class="wpi-component-table"'
                    require(table in raw and b'class="wpi-component-cell-label"' in raw,
                            "Responsive component report markup unavailable.")
                    if inventory:
                        require(b'class="wpi-component-record-identity"' in raw and b'class="wpi-component-record-declarations"' in raw,
                                "Native inventory identity and retained declarations unavailable.")
                if key in ("plugins","themes","updates"):
                    require((b"Native maintenance" in raw or (version in ("0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") and b"native maintenance" in raw)) and b"Check for updates" in raw,"Native maintenance controls unavailable.")
                if version in ("0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                    require(b'class="panel stack wpi-component-toolbar"' in raw and b'class="wpi-component-disclosure"' in raw,"Compact component controls unavailable.")
        if version in ("0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            raw=self.request(route+"&wpi_category=components.vulnerabilities")
            page=Page(raw)
            require("wpi-components" in page.ids and b"Recorded component coverage" in raw and b"WPVulnerability" in raw,
                    "Recorded component advisory workspace unavailable.")
            if version in ("0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65") and b'name="wpi_targets[]"' in raw:
                require(b'class="wpi-component-table"' in raw and b'class="wpi-component-version"' in raw and b'class="wpi-component-identity"' in raw,
                        "Responsive advisory report markup unavailable.")
            script=url(page.ids.get("wp-internals-component-advisory-js",{}).get("src",""))
            require(urllib.parse.urlsplit(script).path=="/wp-content/plugins/"+PLUGIN.split("/")[0]+"/assets/js/component-advisory.js",
                    "Unexpected advisory script URL.")
            require(hashlib.sha256(self.request(script)).hexdigest()==assets["component-advisory.js"],
                    "Advisory script differs from reviewed ZIP.")
            for f in page.forms:
                if f["fields"].get("action",{}).get("value")=="wpi_component_work":
                    require(f["attrs"].get("method","").lower()=="post" and "wpi_nonce" in f["fields"],
                            "Advisory action is not an explicit nonce-protected POST.")
                    endpoint(f["attrs"].get("action",""),"/wp-admin/admin-post.php",{})
            print("PASS: nine grouped routes, maintenance and advisory controls; GET only, no scans or mutations.",flush=True)
            if version in ("0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
                print("PASS: plugin/theme inventory workspace and native disclosure markup where retained detail exists; no new observation.",flush=True)
        raw=self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area=components&wpi_check=components.plugins&wpi_lane=manual_web")
        page=Page(raw)
        require("wpi-history" in page.ids and not any(f["fields"].get("action",{}).get("value")=="wpi_run_diagnostics" for f in page.forms),
                "Recorded-only component history unavailable.")
        print("PASS: component routes and manual history; GET only, no collection or component changes.",flush=True)

    def verify_automation_defaults(self, version, capture_existing=False):
        # Read-only verification. Never submit an automation form or request a live event.
        legacy="/wp-admin/admin.php?page=wp-internals&wpi_view=automation"
        route=legacy
        if version in ("0.0.38","0.0.39","0.0.40","0.0.41","0.0.42","0.0.43","0.0.44","0.0.45","0.0.46","0.0.47","0.0.48","0.0.49","0.0.50","0.0.51","0.0.52","0.0.53","0.0.54","0.0.55","0.0.56","0.0.57","0.0.58","0.0.59","0.0.60","0.0.61","0.0.62","0.0.63","0.0.64","0.0.65"):
            settings_route="/wp-admin/admin.php?page=wp-internals&wpi_view=settings"
            settings=Page(self.request(settings_route))
            route=settings_route+"&wpi_settings_category=automation"
            require("wpi-settings-heading" in settings.ids and "wpi-automation" not in settings.ids
                    and any("wpi_view=settings&wpi_settings_category=automation" in a["href"] for a in settings.links)
                    and not any(a["href"].endswith("wpi_view=automation") for a in settings.links),
                    "Automation relocation from main navigation to Settings not confirmed.")
            for suffix in ("","&wpi_tab=notifications"):
                compat=Page(self.request(legacy+suffix))
                require("wpi-settings-heading" in compat.ids and "wpi-automation" in compat.ids,
                        "Legacy Automation bookmark unavailable.")
            moved=Page(self.request(route))
            require("wpi-settings-heading" in moved.ids and "wpi-automation-heading" in moved.ids
                    and "wpi-settings-duration-seconds" not in moved.ids
                    and not any("wpi_settings_nonce" in f["fields"] for f in moved.forms)
                    and any("wpi_view=settings&wpi_settings_category=automation&wpi_tab=notifications" in a["href"] for a in moved.links),
                    "Independent Automation Settings controls not confirmed.")
            print("PASS: Settings > Automation, both legacy routes, independent controls; read-only navigation.",flush=True)
        raw=self.request(route)
        page=Page(raw)
        require("wpi-automation" in page.ids and "wpi-automation-heading" in page.ids,
                "Automation workspace unavailable.")
        forms=[f["fields"] for f in page.forms if f["fields"].get("action",{}).get("value")=="wpi_automation"]
        profiles=[f for f in forms if f.get("wpi_action",{}).get("value")=="save_profile"]
        require(len(profiles)==3 and {f.get("wpi_profile",{}).get("value") for f in profiles}=={"wordpress","database","php"},
                "Scheduled profiles unavailable.")
        require(all(f.get("wpi_enabled",{}).get("type")=="checkbox"
                    and f.get("wpi_enabled",{}).get("value")=="1"
                    and f.get("wpi_hours",{}).get("type")=="number"
                    and re.fullmatch(r"[1-9][0-9]{0,2}",f.get("wpi_hours",{}).get("value","")) is not None
                    and 1<=int(f["wpi_hours"]["value"])<=168 for f in profiles),
                "Demo scheduling preference shape is invalid or unavailable.")
        preferences=tuple(sorted((f["wpi_profile"]["value"],int(f["wpi_hours"]["value"]),
                                  "checked" in f["wpi_enabled"]) for f in profiles))
        # The checked save controls and native disable forms must agree.
        # Enabled profiles are existing owner grants, never new deployment consent.
        disabled_controls=[(f.get("wpi_profile",{}).get("value"),f.get("wpi_hours",{}).get("value"))
                           for f in forms if f.get("wpi_action",{}).get("value")=="disable_profile"]
        expected_controls=[(key,str(hours)) for key,hours,enabled in preferences if enabled]
        require(len(disabled_controls)==len(expected_controls) and set(disabled_controls)==set(expected_controls),
                "Inconsistent saved scheduling controls.")
        raw=self.request(route+"&wpi_tab=notifications")
        page=Page(raw)
        forms=[f for f in page.forms if f["fields"].get("action",{}).get("value")=="wpi_automation"]
        fields=[f["fields"] for f in forms]
        enable=[f for f in fields if f.get("wpi_action",{}).get("value")=="enable_mail"]
        disable=[f for f in fields if f.get("wpi_action",{}).get("value")=="disable_mail"]
        require("wpi-automation" in page.ids and len(enable)==1 and len(disable)<=1
                and enable[0].get("wpi_consent",{}).get("type")=="checkbox"
                and enable[0]["wpi_consent"].get("value")=="1"
                and "checked" not in enable[0]["wpi_consent"],
                "Demo email consent control unavailable or inconsistent.")
        # The unchecked consent checkbox is a new-authorization form, not saved
        # consent. Only presence of the native disable action indicates opt-in.
        mail=bool(disable)
        severity_forms=[f for f in forms if f["fields"].get("wpi_action",{}).get("value")=="severity"]
        require(len(severity_forms)==1,"Notification preference control unavailable.")
        radios=[a for a in severity_forms[0]["inputs"] if a.get("name")=="wpi_severity"]
        require(len(radios)==2 and all(a.get("type")=="radio" for a in radios)
                and {a.get("value") for a in radios}=={"warning","critical"}
                and sum("checked" in a for a in radios)==1,
                "Invalid notification severity preference.")
        severity=next(a["value"] for a in radios if "checked" in a)
        # Compare only in this process; never print identities, grants, HTML or addresses.
        alerts=tuple(sorted((f["wpi_action"]["value"],f.get("wpi_alert",{}).get("value",""))
                            for f in fields if f.get("wpi_action",{}).get("value") in ("read","dismiss")))
        require(all(v and len(v)<=64 and re.fullmatch(r"[A-Za-z0-9_-]+",v) for _,v in alerts)
                and len(alerts)<=200 and len(set(alerts))==len(alerts)
                and all(("dismiss",v) in alerts for action,v in alerts if action=="read"),
                "Unexpected retained inbox controls.")
        empty=b"No notifications yet." in raw
        require(not empty or not alerts,"Inconsistent retained inbox state.")
        snapshot=(preferences,mail,severity,empty,alerts)
        baseline=getattr(self,"automation_baseline",None)
        if baseline is None:
            if not capture_existing:
                require(not any(enabled for _,_,enabled in preferences) and not mail,
                        "New or previously unobserved Automation state is unexpectedly enabled.")
            self.automation_baseline=snapshot
        else:
            if snapshot[:3]!=baseline[:3]:
                raise AutomationPreservationStop("Saved scheduling, email or notification preferences changed; no settings will be overwritten.")
            # Existing native schedules may append alerts normally. Never infer
            # data loss from additions, but do not claim preservation if a
            # previously visible alert disappeared or its read controls changed.
            old_ids={v for _,v in baseline[4]}
            if {pair for pair in alerts if pair[1] in old_ids}!=set(baseline[4]) or (not baseline[3] and empty):
                raise AutomationPreservationStop("Previously visible inbox state changed; do not overwrite or replay.")
        custom=sum(hours!=24 for _,hours,_ in preferences)
        count=sum(enabled for _,_,enabled in preferences)
        print("PASS: three valid saved schedule profiles (%d enabled, %d non-default intervals); email digest %s; notification preference confirmed; GET only." % (count,custom,"enabled" if mail else "disabled"),flush=True)
        if baseline is not None:
            print("PASS: saved schedule, email and notification preferences and prior visible inbox controls unchanged; no Automation action submitted.",flush=True)

    def verify_function_report(self):
        html=self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_functionality&wpi_detail=functions")
        page=Page(html)
        require("wpi-core-report" in page.ids and "wpi-function-tests" in page.ids,"Functional report route unavailable.")
        for slot in ("function_latest","function_usable","function_cache","function_media"):
            require(page.ids.get("wpi-"+slot,{}).get("data-state") in ("not_tested","complete","partial"),"Functional report state unavailable.")
        for command in ("core_audit_function_tests","core_audit_cache_test","core_audit_media_test"):
            require(('value="'+command+'"').encode() in html,"Independent functional test control unavailable.")
        print("PASS: authenticated functional report and three independent test controls; no functional test on GET.",flush=True)

    def verify_cron_report(self):
        html=self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_cron&wpi_detail=cron")
        page=Page(html)
        require("wpi-core-report" in page.ids and "wpi-cron-test" in page.ids and "wpi-cron-test-status" in page.ids,
                "Cron report or isolated test controls unavailable.")
        require(page.ids["wpi-cron-test-status"].get("data-state") in ("not_verified","pending","not_observed","observed","observed_late","cancelled","schedule_failed"),"Unknown Cron test state.")
        print("PASS: authenticated Cron report and isolated test controls; no event scheduled on GET.",flush=True)

    def verify_security_reports(self):
        # GET-only, fixed current-site report routes; no session continuation,
        # audit execution, account identities or raw report values in logs.
        for category in ("core.audit_security", "core.audit_roles"):
            for slot in ("security_latest", "security_usable"):
                html = self.request("/wp-admin/admin.php?page=wp-internals&wpi_view=core&wpi_category="+category+"&wpi_detail="+slot)
                page = Page(html)
                require("wpi-core-report" in page.ids and "wpi-diagnostic-workspace" in page.ids,
                        "Advanced security report route unavailable.")
                require(b"No readable report in this slot." in html or b"Selected stored primitive grants" in html,
                        "Advanced security report state unavailable.")
        print("PASS: latest and last-complete security report routes for security and roles; no audit requested.", flush=True)

    def verify_site_information_once(self):
        target = "/wp-admin/admin.php?page=wp-internals&wpi_view=site_info"
        raw = self.request(target)
        page = Page(raw)
        nonce = page.ids.get("wpi-dashboard",{}).get("data-wpi-nav-nonce","")
        forms = [f for f in page.forms if f["fields"].get("wpi_info_action",{}).get("value") == "refresh"]
        require(len(forms) == 1 and forms[0]["attrs"].get("method","").lower() == "post","Site Information refresh form unavailable.")
        action, query = endpoint(forms[0]["attrs"].get("action",""),"/wp-admin/admin.php",{"page":"wp-internals","wpi_view":"site_info"})
        require(set(query) == {"page","wpi_view"},"Unexpected Site Information route.")
        form_nonce = forms[0]["fields"].get("wpi_info_nonce",{}).get("value","")
        require(re.fullmatch(r"[a-zA-Z0-9]{10}",form_nonce) is not None and re.fullmatch(r"[a-zA-Z0-9]{10}",nonce) is not None,"Site Information nonce unavailable.")
        data = urllib.parse.urlencode({"wpi_info_action":"refresh","wpi_info_nonce":form_nonce}).encode("ascii")
        packet = json.loads(self.request(action,data,"application/x-www-form-urlencoded",referer=target,nav_nonce=nonce,stage="Owner-authorized Site Information load"))
        require(packet.get("success") is True and packet.get("data",{}).get("version") == TARGET,"Site Information snapshot did not return a confirmed AJAX response.")
        html = packet["data"].get("html","").encode("utf-8")
        fragment = Page(html)
        require(fragment.ids.get("wpi-dashboard",{}).get("data-wpi-view") == "site_info" and b'data-info-pane="wordpress"' in html and b'wpi-info-card-summary' in html and b'wpi-info-card-content' in html and b'No snapshot loaded' not in html,"Populated Site Information snapshot not confirmed.")
        print("PASS: owner-authorized single Site Information AJAX refresh; populated cards and version confirmed; no snapshot values logged.",flush=True)
        print("Site Information database settings card: "+("present" if b'data-info-section="wp-db-global"' in html else "not reported")+"; no database values logged.",flush=True)

    def verify_providers(self):
        # Owner-authorized provider probes only. Never start, advance or cancel a scan.
        target="/wp-admin/admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_vulnerabilities"
        def saved_session(page):
            row=page.ids.get("wpi-core-session",{})
            return tuple(row.get(k) for k in ("data-scan-id","data-phase","data-saved"))
        allowed={"parsed","partial","stale","unreachable","http_error","rate_limited","invalid_response","unsupported_version","no_advisory_list"}
        for provider in ("wpvulnerability","nvd"):
            try:
                before=Page(self.request(target))
                key="wpi-provider-"+provider
                require(key in before.ids,"Provider control unavailable.")
                forms=[f for f in before.forms if f["fields"].get("wpi_choice",{}).get("value")==provider and f["fields"].get("action",{}).get("value")=="wpi_run_diagnostics"]
                require(len(forms)==1 and forms[0]["attrs"].get("method","").lower()=="post","Provider form unavailable.")
                action,query=endpoint(forms[0]["attrs"].get("action",""),"/wp-admin/admin-post.php",{})
                require(not query,"Unexpected provider action.")
                nonce=forms[0]["fields"].get("wpi_nonce",{}).get("value","")
                require(re.fullmatch(r"[a-zA-Z0-9]{10}",nonce) is not None,"Provider nonce unavailable.")
                fields={"action":"wpi_run_diagnostics","wpi_nonce":nonce,"wpi_group":"core_audit_provider_probe","wpi_choice":provider}
                after=Page(self.request(action,urllib.parse.urlencode(fields).encode(),"application/x-www-form-urlencoded",referer=target,stage="explicit advisory provider verification"))
                result=after.ids.get(key,{})
                attempt=result.get("data-attempt","")
                require(re.fullmatch(r"[a-f0-9]{32}",attempt) is not None and attempt!=before.ids[key].get("data-attempt"),"New provider response not recorded.")
                require(result.get("data-state") in allowed,"Unknown provider status.")
                unchanged=saved_session(before)==saved_session(after)
                reason=result.get("data-reason","")
                safe_reasons={"null_advisory_list","unconfirmed_product","invalid_timestamp","invalid_envelope","provider_error","missing_product_data","version_mismatch","missing_advisory_list","invalid_advisory_list","record_limit","empty_body","invalid_json","response_limit","invalid_nvd_page","more_pages","last_page","complete","inconsistent","page_failed","page_limit","storage_limit"}
                detail=(" ("+reason+")") if reason in safe_reasons else ""
                print("LIVE DEMO PROVIDER: "+provider+" "+result["data-state"]+detail+"; "+("saved scan session unchanged" if unchanged else "concurrent session change; preservation not confirmed"),flush=True)
            except Exception:
                # A third-party outage or failed probe must not trigger plugin rollback.
                # Never print credential-bearing request objects, HTML, or raw responses.
                print("LIVE DEMO PROVIDER: "+provider+" verification_not_confirmed",flush=True)


def main():
    global PLUGIN
    parser = argparse.ArgumentParser()
    parser.add_argument("--target", type=Path, required=True)
    parser.add_argument("--target-sha", required=True)
    parser.add_argument("--recovery-dir", type=Path, required=True)
    parser.add_argument("--preflight", action="store_true")
    args = parser.parse_args()
    require(TARGET == "0.0.134", "Expected Core diagnostics engine fixes and CoreConfig release.")
    prior_versions = ("0.0.133",)
    new, assets = checked_zip(args.target, TARGET, args.target_sha)
    c = Client()
    c.login()

    def identities():
        global PLUGIN
        # The owner deleted the retired package. Absence is acceptable only on
        # a recognized, complete native installed-plugin inventory, not on a
        # filtered search or a partial/paginated view. Active legacy stays fatal.
        page = Page(c.request("/wp-admin/plugins.php?plugin_status=all",
                              stage="Read-only complete native plugin inventory"))
        require("the-list" in page.ids and not any(
            set(link.get("class","").split()) & {"next-page","prev-page","first-page","last-page"}
            for link in page.links), "Complete native plugin inventory not confirmed.")
        PLUGIN = LEGACY_PLUGIN
        try:
            legacy = state(page)
        finally:
            PLUGIN = NEW_PLUGIN
        current = state(page)
        require(legacy is None or (not legacy["active"] and legacy["version"] == "0.0.64"),
                "Legacy identity neither absent nor confirmed inactive; stop.")
        require(current and current["active"] and current["version"] in (*prior_versions, TARGET),
                "Current identity or activation unexpected; stop without toggling.")
        print("PASS: exact current plugin active; retired identity "+("absent" if legacy is None else "inactive")+".",flush=True)
        return current

    def observe(version, expected_assets, capture=False):
        display_version = version
        public = Client().request("/")
        require(not re.search(rb"<(?:link|script)\\b[^>]+(?:(?:wp|site)-internals/|(?:wp|site)-internals[^>]*\\.(?:css|js))", public, re.I),
                "Unexpected plugin asset on public homepage.")
        base = "/wp-admin/admin.php?page=wp-internals"
        raw = c.request(base + "&wpi_view=core")
        page = Page(raw)
        root = page.ids.get("wpi-dashboard", {})
        require(root.get("data-wpi-view") == "core" and root.get("data-wpi-version") == display_version
                and root.get("data-shape") == "sharp" and root.get("data-palette") == "custom",
                "Core dashboard/version/theme not confirmed.")
        require(all(k in page.ids for k in ("wpi-core-controls-heading", "wpi-diagnostic-summary", "wpi-diagnostic-workspace")),
                "Core workspace unavailable.")
        require("wpi-core-mode" in page.ids or page.ids.get("wpi-core-session", {}).get("data-active") == "1",
                "Scan controls unavailable.")
        require(b'class="panel wpi-core-overview"' in raw,
                "Expected Core presentation not confirmed.")
        if version == TARGET:
            require("wpi-core-baseline" in page.ids and "wpi-core-baseline-heading" in page.ids,
                    "Baseline catalogue unavailable.")
        if version == TARGET:
            require(b'wpi-core-mode-help' in raw and b'wpi-core-overview' in raw,
                    "Core overview disclosures unavailable.")
        if version == TARGET:
            require(b'data-core-special="vulnerabilities"' in raw or b'wpi-core-special' in raw or b'No measurements available for this result.' in raw,
                    "Core diagnostic presentation unavailable.")
        saved = page.ids.get("wpi-core-session", {})
        fingerprint = tuple(saved.get(k) for k in ("data-scan-id", "data-phase", "data-saved", "data-active"))
        if capture:
            c.scanner_baseline = fingerprint
        elif c.scanner_baseline != fingerprint:
            raise AutomationPreservationStop("Saved scan changed; no reset attempted.")
        for filename, ident, attr, folder in (
            ("uibms.scoped.min.css", "wp-internals-uibms-css", "href", "css"),
            ("uibms-custom.css", "wp-internals-custom-css", "href", "css"),
            ("admin.css", "wp-internals-admin-css", "href", "css"),
            ("core-scan.js", "wp-internals-core-scan-js", "src", "js"),
            ("navigation.js", "wp-internals-navigation-js", "src", "js")):
            link = url(page.ids.get(ident, {}).get(attr, ""))
            require(urllib.parse.urlsplit(link).path == "/wp-content/plugins/site-internals/assets/" + folder + "/" + filename,
                    "Unexpected asset path.")
            require(hashlib.sha256(c.request(link)).hexdigest() == expected_assets[filename], "Deployed asset differs from reviewed archive.")
        for view in ("overview", "database", "runtime", "plugins", "health", "site_info", "infrastructure", "frontend", "findings", "settings"):
            other_raw = c.request(base + "&wpi_view=" + view)
            other = Page(other_raw)
            require(other.ids.get("wpi-dashboard", {}).get("data-wpi-view") == view
                    and other.ids.get("wpi-dashboard", {}).get("data-wpi-version") == display_version
                    and b'class="panel wpi-core-overview"' not in other_raw and "wpi-core-baseline" not in other.ids, "Unexpected other view or Core layout leak.")
            if version == TARGET and view == "overview":
                require(b'data-overview-card="plugins"' in other_raw
                        and b'data-overview-card="components"' not in other_raw
                        and b'data-wpi-nav-key="components"' not in other_raw,
                        "Overview Plugins card or retired components navigation cleanup not confirmed.")
            if version == TARGET:
                if view == "frontend":
                    require("wpi-frontend" in other.ids and "wpi-frontend-page" in other.ids and b"wpi-frontend-toolbar" in other_raw and b"data-frontend-inventory" not in other_raw,
                            "Frontend GET presentation or explicit analysis boundary not confirmed.")
                    link = url(other.ids.get("wp-internals-frontend-inventory-js", {}).get("src", ""))
                    require(urllib.parse.urlsplit(link).path == "/wp-content/plugins/site-internals/assets/js/frontend-inventory.js"
                            and hashlib.sha256(c.request(link)).hexdigest() == expected_assets["frontend-inventory.js"],
                            "Frontend inventory module differs from pinned archive.")
                    require("wpi-frontend-content-search" in other.ids and "wpi-frontend-content-type" in other.selects
                            and [o.get("value") for o in other.selects["wpi-frontend-content-type"]["options"]] == ["all","page","post"]
                            and other.selects["wpi-frontend-page"]["options"][0].get("value") == "home",
                            "Frontend published content selector unavailable.")
                    require(b"data-frontend-combo" in other_raw and b"data-frontend-combo-options" in other_raw
                            and other.selects["wpi-frontend-page"]["attrs"].get("form")=="wpi-frontend-analyze"
                            and re.search(rb'<details class="wpi-frontend-combo"[^>]*>.*?data-frontend-combo-search.*?</details>',other_raw,re.S)
                            and b'data-frontend-combo-search' in other_raw,
                            "Single searchable dropdown markup or form association unavailable.")

                    for kind in ("page","post"):
                        listing_raw = c.request(base + "&wpi_view=frontend&wpi_frontend_type=" + kind)
                        listing = Page(listing_raw)
                        require(listing.ids.get("wpi-dashboard",{}).get("data-wpi-version")==display_version
                                and [o.get("value") for o in listing.selects["wpi-frontend-content-type"]["options"] if "selected" in o]==[kind]
                                and len(listing.selects["wpi-frontend-page"]["options"])<=51
                                and b"data-frontend-inventory" not in listing_raw,
                                "Bounded content type lookup or explicit scan boundary unavailable.")
                    print("PASS: Frontend page/post picker and type filters; no analysis triggered.",flush=True)

                else:
                    require("wpi-frontend" not in other.ids and "wp-internals-frontend-inventory-js" not in other.ids,
                            "Frontend presentation leaked into another view.")
            require("wpi-core-optimization" not in other.ids and "wp-internals-optimization-js" not in other.ids and "wp-internals-optimization-policies-js" not in other.ids and "wpi-policy-optimization" not in other.ids, "Optimization presentation leaked into another view.")
        if version == TARGET:
            alias_raw = c.request(base + "&wpi_view=components", stage="Read-only retired components alias")
            alias = Page(alias_raw)
            require(alias.ids.get("wpi-dashboard", {}).get("data-wpi-view") == "plugins"
                    and alias.ids.get("wpi-dashboard", {}).get("data-wpi-version") == display_version
                    and "wpi-plugin-management" in alias.ids
                    and "wpi-components" not in alias.ids
                    and b'data-wpi-nav-key="components"' not in alias_raw,
                    "Retired components view did not alias cleanly to Plugins.")
            report_raw = c.request(base + "&wpi_view=report")
            report = Page(report_raw)
            require(report.ids.get("wpi-dashboard",{}).get("data-wpi-view")=="report"
                    and report.ids.get("wpi-dashboard",{}).get("data-wpi-version")==display_version
                    and "wpi-full-report" in report.ids
                    and b'name="action" value="wpi_full_report"' in report_raw
                    and b'name="wpi_report_nonce"' in report_raw
                    and report_raw.count(b'name="wpi_sections[]"')==12
                    and b'value="components"' not in report_raw
                    and b'value="security"' in report_raw
                    and all(b'value="'+f+b'"' in report_raw for f in (b"pdf",b"html",b"csv",b"json"))
                    and b'data-wpi-report-count' in report_raw
                    and b'data-wpi-nav-key="report"' in raw,
                    "Dedicated Full Site Report or selection controls unavailable.")
            require(b'wpi-full-report' not in other_raw and b'name="action" value="wpi_full_report"' not in raw,
                    "Report form leaked into another diagnostic view.")
            print("PASS: Full Site Report selection, privacy, preview and export formats; GET only, no report generated.",flush=True)
        # Snapshot all 25 prior switches, login and client choices. No default
        # assumptions: owners may have enabled any control since v0.0.87.
        security_raw = c.request(base + "&wpi_view=security")
        security = Page(security_raw)
        alias_keys = ("content","plugins","themes","uploads","includes")
        def security_snapshot(p, body):
            require(p.ids.get("wpi-dashboard",{}).get("data-wpi-view")=="security"
                    and p.ids.get("wpi-dashboard",{}).get("data-wpi-version")==display_version
                    and "wpi-security" in p.ids and b'data-security-save-status' in body,
                    "WordPress Security workspace unavailable.")
            switches = {k:v for k,v in p.ids.items() if k.startswith("wpi-security-") and v.get("role")=="switch"}
            require(len(switches)==25,
                    "Unexpected security control count.")
            require(len([k for k in p.ids if k.startswith("wpi-security-group-")])==6
                    and b'name="wpi_security_nonce"' in body
                    and b'data-wpi-nav-key="security"' in body,
                    "Security groups, recovery or save markup unavailable.")
            require("wpi-security-client" in p.selects
                    and [o.get("value") for o in p.selects["wpi-security-client"]["options"]]==["none","direct","cloudflare"],
                    "Native client settings not confirmed.")
            mode=[o.get("value") for o in p.selects["wpi-security-client"]["options"] if "selected" in o]
            require(len(mode)==1,"Client source selection unavailable.")
            paths={k:p.ids.get("wpi-security-path-"+k,{}).get("value") for k in alias_keys}
            if version in (prior,TARGET):
                require(all(isinstance(v,str) and re.fullmatch(r"[a-z][a-z0-9-]{2,62}",v) for v in paths.values())
                        and len(set(paths.values()))==5
                        and all("data-security-path" in p.ids.get("wpi-security-path-"+k,{}) for k in alias_keys)
                        and all("data-security-availability" in switches.get("wpi-security-"+k,{}) for k in alias_keys)
                        and b'UIBMS_WPI_SECURITY_DIRECT_CLIENT_IP' not in body
                        and b'UIBMS_WPI_SECURITY_ALIASES' not in body
                        and b'UIBMS_WPI_SECURITY_SERVER_CONTROLS' not in body,
                        "Five native editable alias paths or host status not confirmed.")
            if version == TARGET:
                originals = {"content":"/wp-content/","plugins":"/wp-content/plugins/",
                             "themes":"/wp-content/themes/","uploads":"/wp-content/uploads/",
                             "includes":"/wp-includes/"}
                require(all(p.ids.get("wpi-security-original-"+k,{}).get("data-security-original-path")==v
                            for k,v in originals.items()), "Original WordPress URL path labels unavailable.")
            slug = p.ids.get("wpi-security-slug",{}).get("value")
            require(isinstance(slug,str) and bool(slug),"Login route setting unavailable.")
            return sorted((k,"checked" in v,"disabled" in v) for k,v in switches.items()),slug,mode[0],paths
        baseline, slug, mode, paths = security_snapshot(security, security_raw)
        existing = (tuple((k,on) for k,on,_ in baseline),slug,mode,paths)
        if capture:
            c.security_baseline = existing
        elif c.security_baseline != existing:
            raise AutomationPreservationStop("Existing WordPress Security selections changed; no overwrite attempted.")
        if version == TARGET:
            nonce = root.get("data-wpi-nav-nonce", "")
            packet = json.loads(c.request(base + "&wpi_view=security", nav_nonce=nonce, stage="Read-only Security navigation"))
            require(packet.get("success") is True and packet.get("data",{}).get("version")==version,
                    "Security fragment unavailable.")
            fragment = packet["data"].get("html","").encode("utf-8")
            require(b"<script" not in fragment.lower() and security_snapshot(Page(fragment),fragment)==(baseline,slug,mode,paths),
                    "Security settings or fragment changed on read.")
            print("PASS: all 25 security choices, login selection and client source preserved; five editable custom paths, original URL path labels and AJAX fragment verified.",flush=True)
        # Compare the same native plugin controls and saved path values before
        # and after replacement; never submit a plugin action.
        if version in (*prior_versions,TARGET):
            def plugin_snapshot(body):
                p=Page(body)
                require(p.ids.get("wpi-dashboard",{}).get("data-wpi-view")=="plugins"
                        and p.ids.get("wpi-dashboard",{}).get("data-wpi-version")==display_version
                        and "wpi-plugin-management" in p.ids and "wpi-plugins-heading" in p.ids
                        and b'data-wpi-nav-key="plugins"' in body,
                        "WordPress Plugins page or navigation unavailable.")
                groups={k.removeprefix("wpi-plugin-") for k in p.ids if re.fullmatch(r"wpi-plugin-[0-9a-f]{64}",k)}
                require(0<len(groups)<=50 and b'wpi-plugin-chip' in body,
                        "Plugin accordions unavailable.")
                require(body.count(b'class="wpi-plugin-vulnerability-pill"')==len(groups) and b"Vulnerability check recorded. Review the result above." not in body,
                        "Dedicated advisory status pills or removal of redundant notice not confirmed.")
                found={};path_values={}
                for f in p.forms:
                    if f["fields"].get("action",{}).get("value")!="wpi_plugin_manage":continue
                    fields=f["fields"];file=fields.get("wpi_plugin_file",{}).get("value","")
                    operation=fields.get("wpi_plugin_operation",{}).get("value","")
                    nonce=fields.get("wpi_plugin_nonce",{}).get("value","")
                    before=fields.get("wpi_plugin_before",{}).get("value","")
                    key=hashlib.sha256(file.encode()).hexdigest()
                    require(key in groups and operation in ("activate","deactivate","auto","refresh","vulnerability","custom_path","custom_path_toggle")
                            and before in ("0","1") and re.fullmatch(r"[a-zA-Z0-9]{10}",nonce)
                            and f["attrs"].get("method")=="post",
                            "Plugin action form or nonce unavailable.")
                    endpoint(f["attrs"].get("action",""),"/wp-admin/admin-post.php",{})
                    if operation in ("custom_path","custom_path_toggle"):
                        require(re.fullmatch(r"[a-f0-9]{64}",fields.get("wpi_plugin_revision",{}).get("value","")),
                                "Plugin asset path revision unavailable.")
                        if operation=="custom_path":
                            require("wpi_plugin_path" in fields and "wpi_plugin_path_enabled" not in fields,
                                    "Separate plugin path preference form unavailable.")
                            path_values[key]=(fields["wpi_plugin_path"].get("value",""),before)
                        else:
                            require(fields.get("wpi_plugin_path_enabled",{}).get("value","")==("0" if before=="1" else "1")
                                    and "wpi_plugin_path" not in fields,"Independent plugin path toggle unavailable.")
                    found.setdefault(key,set()).add((operation,before))
                require(set(found)==groups and all(len(ops)==6 and any(op=="custom_path_toggle" for op,_ in ops) and any(op=="custom_path" for op,_ in ops) and any(op=="auto" for op,_ in ops) and any(op=="vulnerability" for op,_ in ops)
                            and any(op=="refresh" for op,_ in ops) and any(op in ("activate","deactivate") for op,_ in ops)
                            for ops in found.values()),"Missing per-plugin management controls.")
                for key in groups:
                    for control in ("activation","auto","path-toggle"):
                        switch=p.ids.get("wpi-plugin-"+control+"-"+key,{})
                        require(switch.get("role")=="switch" and switch.get("aria-checked") in ("true","false")
                                and "wpi-plugin-switch" in switch.get("class","").split(),
                                "Native-layout Plugin switch unavailable.")
                    require("wpi-plugin-vulnerability-"+key in p.ids,"Plugin vulnerability control unavailable.")
                    inspector=p.ids.get("wpi-plugin-inspect-"+key,{})
                    if version in (*prior_versions,TARGET):
                        require(inspector.get("type")=="button" and "data-wpi-inspect-start" in inspector,
                                "Explicit Inspector control unavailable.")
                        results=p.ids.get("wpi-plugin-inspection-results-"+key,{})
                        require("hidden" in results and "data-wpi-inspect-results" in results,
                                "Inspector must not show unexecuted findings.")
                        options=p.selects.get("wpi-inspect-size-"+key,{}).get("options",[])
                        require([o.get("value") for o in options]==["5","10","20","50"],
                                "Approved findings page sizes missing.")
                        if version in (*prior_versions,TARGET):
                            require(all(body.count(('data-wpi-inspect-filter="'+f+'"').encode())==len(groups)
                                        for f in ("all","status_confirmed","status_review","status_exception"))
                                    and body.count(b"data-wpi-inspect-class-filter")==len(groups)
                                    and all(body.count(('value="'+f+'"').encode())>=len(groups)
                                            for f in ("category_security","category_wordpress","category_performance","category_maintainability","category_conventions","category_compatibility","category_php_validation","severity_critical","severity_high","severity_moderate","severity_low","severity_informational")),
                                    "Inspector semantic status, category or severity filters missing.")
                        else:
                            require(all(body.count(('data-wpi-inspect-filter="'+f+'"').encode())==len(groups)
                                        for f in ("all","error","warning")),
                                    "Inspector severity filters missing.")
                    else:
                        require(inspector.get("type")=="button" and "disabled" in inspector,
                                "Prior planned Inspector must remain disabled.")
                    for prefix in ("wpi-plugin-updates-","wpi-plugin-custom-path-"):
                        item=p.ids.get(prefix+key,{})
                        require("wpi-plugin-subsection" in item.get("class","").split() and "open" not in item,
                                "Plugin update or asset path section must be collapsed initially.")
                    disclosure=p.ids.get("wpi-plugin-advisory-details-"+key,{})
                    require("wpi-plugin-vulnerability-details" in disclosure.get("class","").split()
                            and "open" not in disclosure,
                            "Vulnerability details must be present and collapsed by default.")
                if version==TARGET:
                    require(body.count(b"data-wpi-inspect-export-format")==len(groups)
                            and body.count(b"data-wpi-inspect-export disabled")==len(groups)
                            and all(body.count(('value="'+fmt+'"').encode())>=len(groups) for fmt in ("jsonl","csv","json","markdown","html")),
                            "Inspector export format controls unavailable.")
                    require(body.count(b"data-wpi-inspect-saved")==len(groups) and body.count(b"data-saved-nonce=")==len(groups),
                            "Saved report control or scoped nonce missing.")
                    require(body.count(b"data-wpi-inspect-dialog aria-labelledby=")==len(groups)
                            and body.count(b"data-wpi-inspect-minimize")==len(groups)
                            and body.count(b"data-wpi-inspect-progress")==len(groups)
                            and body.count(b"data-wpi-summary-export")==len(groups),
                            "Inspector modal, explicit minimize or assessment export control missing.")
                require(set(path_values)==groups,"Plugin path preferences missing.")
                return found,path_values
            plugin_raw=c.request(base+"&wpi_view=plugins",stage="Read-only Plugins page")
            plugin_state=plugin_snapshot(plugin_raw)
            stamps=re.findall(rb'<small class="wpi-muted" data-quality-stamp>(.*?)</small>',plugin_raw,re.S)
            require(len(stamps)==len(plugin_state[0]),"Saved rating timestamps unavailable.")
            if capture:
                c.quality_stamp_baseline=stamps
            else:
                require(c.quality_stamp_baseline==stamps,"Saved rating assessment timestamps changed; no reset was attempted.")
            if version == TARGET:
                require(plugin_raw.count(b'data-quality-summary')==len(plugin_state[0])
                        and plugin_raw.count(b'data-quality-key=')==6*len(plugin_state[0])
                        and all(plugin_raw.count(('data-quality-key="'+k+'"').encode())==len(plugin_state[0])
                                for k in ("security","wordpress","performance","maintainability","conventions","compatibility"))
                        and plugin_raw.count(b'data-quality-coverage')==len(plugin_state[0])
                        and plugin_raw.count(b'data-quality-validation')==len(plugin_state[0]),
                        "Quality summaries or category breakdown missing.")
                native_quality=c.request("/wp-admin/plugins.php?plugin_status=all",stage="Read-only native quality column")
                require(b'uibms_wpi_quality' in native_quality and b'wpi_plugin_item=' in native_quality,
                        "Native quality column or link missing.")
                require(plugin_raw.count(b'data-quality-grade data-grade=')==len(plugin_state[0])
                        and plugin_raw.count(b'data-quality-compact-grade')==len(plugin_state[0])
                        and plugin_raw.count(b'data-quality-rating-status')==len(plugin_state[0])
                        and b'wpi-grade-large' in plugin_raw and b'Provisional ceiling' not in plugin_raw
                        and b'wpi-native-quality' in native_quality and b'wpi-grade-compact' in native_quality,
                        "Grade boxes or revised rating presentation missing.")
                for page in (Page(plugin_raw),Page(native_quality)):
                    grade_style=url(page.ids.get("wp-internals-quality-grade-css",{}).get("href",""))
                    require(urllib.parse.urlsplit(grade_style).path=="/wp-content/plugins/site-internals/assets/css/quality-grade.css"
                            and hashlib.sha256(c.request(grade_style)).hexdigest()==expected_assets["quality-grade.css"],
                            "Scoped grade stylesheet differs from reviewed source.")
                settings_route=base+"&wpi_view=settings&wpi_settings_category=inspector"
                def reset_form(html):
                    page=Page(html)
                    require(page.ids.get("wpi-dashboard",{}).get("data-wpi-version")==version
                            and "wpi-inspector-reset" in page.ids,"Plugin Inspector settings missing.")
                    forms=[f for f in page.forms if f["fields"].get("action",{}).get("value")=="wpi_inspector_reset"]
                    require(len(forms)==1,"Expected one isolated reset form.")
                    f=forms[0];fields=f["fields"];_,q=endpoint(f["attrs"].get("action",""),"/wp-admin/admin-post.php",{})
                    require(not q and f["attrs"].get("method")=="post"
                            and re.fullmatch(r"[a-zA-Z0-9]{10}",fields.get("wpi_inspector_reset_nonce",{}).get("value",""))
                            and len([i for i in f["inputs"] if i.get("name")=="wpi_inspector_reset_confirm" and i.get("type")=="checkbox"
                                     and i.get("value")=="1" and "required" in i and "checked" not in i])==1,
                            "Inspector reset form lacks explicit unchecked confirmation or nonce.")
                reset_form(c.request(settings_route,stage="Read-only Inspector Settings page"))
                packet=json.loads(c.request(settings_route,nav_nonce=root.get("data-wpi-nav-nonce",""),stage="Read-only Inspector Settings navigation"))
                require(packet.get("success") is True and packet.get("data",{}).get("version")==version,"Inspector Settings fragment unavailable.")
                reset_form(packet["data"]["html"].encode())
                print("PASS: revised grade boxes, exact scoped stylesheet, retained saved rating timestamps and nonce-protected confirmed Settings reset control; GET only, no reset or inspection.",flush=True)
                print("PASS: quality summaries, six categories, coverage, PHP validation and native Plugins links verified without scanning.",flush=True)
                inspector_page=Page(plugin_raw)
                eligible=sum("disabled" not in inspector_page.ids.get("wpi-plugin-inspect-"+k,{}) for k in plugin_state[0])
                print("PASS: Inspector inline controls, hidden initial results, status/category/severity filters, HTML export and 5/10/20/50 page sizes; "+
                      str(eligible)+"/"+str(len(plugin_state[0]))+" installed plugins eligible for inspection.",flush=True)
                require(eligible>0,"No plugins eligible for the native Inspector.")
            if capture:
                c.plugin_path_baseline=plugin_state
            else:
                require(c.plugin_path_baseline==plugin_state,"Saved visible plugin controls or asset paths changed; no overwrite attempted.")
            nonce=root.get("data-wpi-nav-nonce","")
            packet=json.loads(c.request(base+"&wpi_view=plugins",nav_nonce=nonce,stage="Read-only Plugins navigation"))
            require(packet.get("success") is True and packet.get("data",{}).get("version")==version,
                    "Plugins navigation response unavailable.")
            fragment=packet["data"].get("html","").encode()
            require(b"<script" not in fragment.lower() and plugin_snapshot(fragment)==plugin_state,
                    "Plugin action controls or states differ in navigation fragment.")
            # Exercise result presentation using read-only query parameters,
            # never submitting a plugin action or claiming an actual operation.
            key=sorted(plugin_state[0])[0]
            for operation,row,result in (("activate","activation","restricted"),
                                         ("auto","auto","restricted"),
                                         ("refresh","refresh","requested")):
                outcome=c.request(base+"&wpi_view=plugins&wpi_plugin_item="+key+
                                  "&wpi_plugin_result="+result+"&wpi_plugin_feedback="+operation,
                                  stage="Read-only plugin result presentation")
                expected="wpi-plugin-feedback-"+key+"-"+row
                parsed=Page(outcome)
                require([k for k in parsed.ids if k.startswith("wpi-plugin-feedback-")]==[expected]
                        and b'wpi-plugin-result' not in outcome,
                        "Plugin maintenance notice not isolated to its originating row.")
                matched=[f for f in re.findall(rb'<form\b[^>]*>.*?</form>',outcome,re.S)
                         if ('id="'+expected+'"').encode() in f]
                require(len(matched)==1 and ('id="wpi-plugin-'+row+'-'+key+'"').encode() in matched[0],
                        "Plugin maintenance feedback not inside the originating control form.")
                require(("data-wpi-success" in parsed.ids[expected])==(result=="requested"),
                        "Incorrect expiry marker for plugin result.")
            outcome=c.request(base+"&wpi_view=plugins&wpi_plugin_item="+key+"&wpi_plugin_result=path_conflict&wpi_plugin_feedback=custom_path",stage="Read-only asset path result presentation")
            parsed=Page(outcome)
            require("open" in parsed.ids.get("wpi-plugin-custom-path-"+key,{})
                    and "wpi-plugin-feedback-"+key+"-custom_path" in parsed.ids
                    and "open" not in parsed.ids.get("wpi-plugin-updates-"+key,{}),
                    "Asset path feedback must open only its own disclosure.")
            print("PASS: Plugin management controls and saved asset paths, collapsed updates and custom paths, matching AJAX, isolated feedback; GET only.",flush=True)
        # Retired policies are intentionally no longer executable or editable.
        # Compare the surviving visible Core rules, values, scope, and pause state.
        # The overall revision changes from a four-section hash to a Core-only hash.
        keys = ("emoji","embeds","dashicons","migrate","blocks","global_styles","revisions","autosave","heartbeat_admin","heartbeat_front")
        def core_snapshot(policy, body):
            require(policy.ids.get("wpi-dashboard", {}).get("data-wpi-version") == display_version
                    and policy.ids.get("wpi-dashboard", {}).get("data-wpi-view") == "optimization"
                    and policy.ids.get("wpi-policy-optimization", {}).get("data-opt-policy-section") == "core",
                    "Core optimizer version/section unavailable.")
            states = []
            for key in keys:
                switch = policy.ids.get("wpi-policy-" + key, {})
                require(switch.get("role") == "switch" and switch.get("type") == "checkbox", "Core switch unavailable.")
                states.append("checked" in switch)
            forms = [f for f in policy.forms if f["fields"].get("action", {}).get("value") == "wpi_opt_policy"]
            revisions = {f["fields"].get("wpi_policy_revision", {}).get("value", "") for f in forms}
            require(len(revisions) == 1 and re.fullmatch(r"[a-f0-9]{64}", next(iter(revisions))) is not None,
                    "Core configuration revision unavailable.")
            editors = [f for f in forms if "wpi-opt-form" in f["attrs"].get("class","").split()]
            require(len(editors)==1, "Core settings form unavailable.")
            editor = editors[0]
            values = tuple((item["attrs"]["name"], tuple(o.get("value","") for o in item["options"] if "selected" in o))
                           for item in editor.get("selects",[]) if item["attrs"].get("name","").startswith("wpi_policy_"))
            require(len(values)==5, "Core scope and four interval selectors unavailable.")
            scope = tuple(editor["fields"].get("wpi_policy_"+key,{}).get("value") for key in ("include","exclude"))
            require(all(x is not None for x in scope), "Core include/exclude fields absent.")
            require(body.count(b"data-opt-switch-status") == len(keys) and body.count(b"data-opt-scope-required") == 7
                    and body.index(b"wpi-opt-scope") < body.index(b"wpi-opt-group")
                    and b"data-opt-autosave-status" in body and b'class="wpi-opt-form" inert' not in body
                    and b'name="wpi_policy_action" value="save"' not in body
                    and b"permanently deleted" in body and b"restorable backup" in body, "Core scope, warning or autosave markup unavailable.")
            if version == TARGET:
                require(b"data-wpi-opt-menu" not in body and b"data-policy-discover" not in body and b"data-policy-inventory" not in body
                        and "wpi-core-optimization" not in policy.ids and "wp-internals-optimization-js" not in policy.ids
                        and "wp-internals-optimization-policies-js" not in policy.ids and "tmpl-media-frame" not in policy.ids,
                        "Retired optimization UI/assets still present.")
                require(not any("wpi_opt_section="+tab in link["href"] for link in policy.links for tab in ("javascript","css","assets","resources")),
                        "Retired optimization links still present.")
                require(len([k for k in policy.ids if k.startswith("wpi-policy-") and policy.ids[k].get("role")=="switch"])==10,
                        "Unexpected extra optimization switches.")
            visible = (tuple(states), policy.ids["wpi-policy-optimization"].get("data-opt-policy-count"), values, scope,
                       b"data-opt-resume" in body, b'data-opt-state' in body, b'name="wpi_policy_action" value="pause"' in body)
            return visible, next(iter(revisions))
        raw_core = c.request(base + "&wpi_view=optimization&wpi_opt_section=core")
        visible, revision = core_snapshot(Page(raw_core), raw_core)
        if capture:
            c.policy_baseline = visible
        else:
            require(c.policy_baseline == visible, "Saved Core switch, scope, value or pause state changed; no reset attempted.")
        if version == TARGET:
            nonce = root.get("data-wpi-nav-nonce", "")
            require(re.fullmatch(r"[a-zA-Z0-9]{10}", nonce) is not None, "Navigation nonce unavailable.")
            for section in ("core","javascript","css","resources","assets"):
                packet = json.loads(c.request(base + "&wpi_view=optimization&wpi_opt_section=" + section,
                                             nav_nonce=nonce, stage="Read-only Core or retired optimization route"))
                require(packet.get("success") is True and packet.get("data", {}).get("version") == version,
                        "Optimization navigation response not confirmed.")
                html = packet["data"].get("html", "").encode("utf-8")
                frag = Page(html)
                require("wpadminbar" not in frag.ids and b"<script" not in html.lower(), "Unexpected fragment chrome.")
                require(core_snapshot(frag, html) == (visible,revision), "Old route not mapped to identical saved Core configuration.")
            print("PASS: ten Core controls, existing switch/value/scope/pause state, autosave markup and retired route fallback; GET only.", flush=True)
        # Verify all existing live presentation scripts without executing them.
        presentation_scripts=("database-performance.js", "infrastructure.js", "php-performance.js")
        if version == TARGET:
            presentation_scripts+=("plugin-inspector.js",)
        for filename in presentation_scripts:
            target = "/wp-content/plugins/site-internals/assets/js/" + filename + "?ver=" + version
            require(hashlib.sha256(c.request(target)).hexdigest() == expected_assets[filename], "Deployed live presentation script differs from reviewed archive.")
        # 0.0.72 does not change these native controls; use the v0.0.65 shape verifier.
        c.verify_automation_defaults('0.0.65', capture_existing=capture)
        c.verify_monitoring_preferences('0.0.65', capture_existing=capture)
        print("PASS: existing Core session, exact assets, other view isolation and saved settings; GET only.", flush=True)

    current = identities()
    prior = current["version"]
    c.preflight()
    if current["version"] == TARGET:
        observe(TARGET, assets, capture=True)
        print("DEPLOYMENT VERIFIED: already active; read-only observation only.", flush=True)
        return
    _, old_assets = checked_zip(args.recovery_dir / ("site-internals-" + prior + ".zip"), prior, RECOVERY[prior])
    observe(prior, old_assets, capture=True)
    if args.preflight:
        print("PASS: read-only replacement preflight.", flush=True)
        return
    require(identities()["version"] == prior, "Installed version changed before replacement.")
    after = c.install(TARGET, new, current)
    if not after["active"]:
        raise AutomationPreservationStop("Activation lost during replacement; no reactivation attempted.")
    require(identities()["version"] == TARGET, "Exclusive activation not confirmed.")
    observe(TARGET, assets)
    require(identities()["version"] == TARGET, "Final active identity not confirmed.")
    print("DEPLOYMENT VERIFIED: btcy.eu Site Internals " + TARGET + "; in-place replacement; existing settings preserved; read-only Plugins verification.", flush=True)

if __name__ == "__main__":
    try:
        main()
    except Stop as error:
        print("STOP: " + str(error), file=sys.stderr)
        sys.exit(1)
    except Exception:
        print("STOP: unexpected deployment error; no sensitive details logged. Check site state.", file=sys.stderr)
        sys.exit(1)


