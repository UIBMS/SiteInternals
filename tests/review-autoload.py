"""POL-07 actual PHP view, disposable synthetic metadata: no target database changes."""
from pathlib import Path
import subprocess
from playwright.sync_api import sync_playwright, expect
ROOT=Path(__file__).resolve().parents[1]
def markup(case):
    html=subprocess.check_output(["php",str(ROOT/"tests/render-dashboard.php"),"database","sample",case],text=True)
    for asset in ["uibms.scoped.min.css","uibms-custom.css","admin.css"]:
        path="site-internals/assets/css/"+asset
        html=html.replace('<link rel="stylesheet" href="'+path+'">','<style>'+(ROOT/path).read_text()+'</style>')
    return html
CASES={k:markup(k) for k in ("","autoload-inventory","autoload-preview","autoload-result","maintenance-restricted")}
with sync_playwright() as pw:
    n=0
    for engine in ("chromium","firefox","webkit"):
        browser=getattr(pw,engine).launch()
        for width in (320,768,1440):
            for case,html in CASES.items():
                page=browser.new_page(viewport={"width":width,"height":920},reduced_motion="reduce")
                page.set_content(html)
                root=page.locator("#wpi-autoload")
                assert root.count()==1
                if case=="autoload-inventory":
                    assert root.locator(".wpi-autoload-row").count()==4
                    assert root.locator("form").count()==2
                    assert "acme_secret_token" not in root.inner_text()
                    assert "800 KB" in root.inner_text()
                    expect(root.get_by_role("button",name="Review disable")).to_be_visible()
                    expect(root.get_by_role("button",name="Review enable")).to_be_visible()
                elif case=="autoload-preview":
                    button=root.get_by_role("button",name="Apply autoload change")
                    expect(button).to_be_visible()
                    assert button.evaluate("(b)=>!b.form.checkValidity()")
                    root.locator("[name=wpi_al_confirm]").check()
                    root.locator("[name=wpi_al_backup]").check()
                    assert button.evaluate("(b)=>b.form.checkValidity()")
                elif case=="autoload-result":
                    root.get_by_text("Recent autoload changes & recovery",exact=True).click()
                    expect(root.get_by_role("button",name="Review restore")).to_be_visible()
                    assert root.get_by_role("button",name="Apply autoload change").count()==0
                else:
                    assert root.locator("form").count()==0
                assert page.evaluate("document.documentElement.scrollWidth<=innerWidth+1")
                assert root.evaluate("(e)=>e.scrollWidth<=e.clientWidth+1")
                page.close();n+=1
        browser.close()
    print(f"PASS: POL-07 {n} actual layouts, inspection, protected options, confirmation, recovery and responsive geometry.")
