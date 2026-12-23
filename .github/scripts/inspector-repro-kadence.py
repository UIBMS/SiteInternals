"""One owner-authorized live diagnostic attempt, Kadence Blocks only. No raw responses or findings logged."""
import sys, json, re, urllib.request, urllib.error, urllib.parse
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "ci/demo"))
from deploy import Client, Page, endpoint, require, Stop, ORIGIN, TARGET

REASONS = {"storage_report","storage_session","storage_retry","storage_database","storage_schema","storage_rating","storage_permission","storage_cursor","inspection_internal","unavailable","limited","unsupported","stale","busy","expired","failed","restricted","nonce","invalid","reset_pending"}
PAGE = "/wp-admin/admin.php?page=wp-internals&wpi_view=plugins"
def main():
    require(TARGET == "0.0.118", "Unexpected demo target; no inspection started.")
    c=Client()
    c.login()
    panel=Page(c.request(PAGE,stage="Read-only Plugins page"))
    require(panel.ids.get("wpi-dashboard",{}).get("data-wpi-version")==TARGET,"Installed version unconfirmed; no inspection started.")
    matches=[p for p in panel.inspections if p.get("data-file","").split("/")[0]=="kadence-blocks"]
    require(len(matches)==1,"Exact Kadence Blocks panel unavailable.")
    p=matches[0]
    file=p["data-file"]; ver=p["data-version"]; nonce=p.get("data-nonce","")
    require(re.fullmatch(r"kadence-blocks/[A-Za-z0-9_.-]+\.php",file) and p.get("data-profile")=="native" and re.fullmatch(r"[a-zA-Z0-9]{10}",nonce),"Invalid plugin identity or nonce.")
    dest,q=endpoint(p.get("data-endpoint",""),"/wp-admin/admin-post.php",{})
    require(not q,"Unexpected inspection endpoint query.")
    def post(op,token,nonce,generation=0):
        fields={"action":"wpi_plugin_inspect","wpi_inspect_operation":op,"wpi_plugin_file":file,"wpi_plugin_version":ver,"wpi_inspect_profile":"native","wpi_inspect_token":token,"wpi_inspect_nonce":nonce,"wpi_inspect_generation":str(generation),"wpi_inspect_size":"5"}
        req=urllib.request.Request(dest,data=urllib.parse.urlencode(fields).encode(),headers={"User-Agent":"WPInternals-demo-deployer/1","Accept":"application/json","Content-Type":"application/x-www-form-urlencoded","Origin":ORIGIN,"Referer":ORIGIN+PAGE,"Cache-Control":"no-cache"})
        try:
            with c.http.open(req,timeout=90) as response:
                require(response.geturl()==dest,"Inspection redirected; stopped without retry.")
                body=response.read(2200001)
                require(len(body)<=2200000,"Oversized response; stopped.")
        except urllib.error.HTTPError as error:
            body=error.read(65536)
            try:
                payload=json.loads(body).get("data",{})
                reason=payload.get("reason",payload.get("code"))
            except (ValueError,TypeError,AttributeError):
                reason=None
            require(False,"Inspector "+op+" HTTP "+str(error.code)+" classified "+(reason if reason in REASONS else "unclassified"))
        packet=json.loads(body)
        require(packet.get("success") is True and isinstance(packet.get("data"),dict),"Unexpected response; stopped.")
        return packet["data"]
    data=post("start","",nonce)
    require(data.get("code")=="ready","Start did not return a ready job.")
    job=data.get("job",{}); token=job.get("token","")
    require(re.fullmatch(r"[a-f0-9]{64}",token),"Invalid lease.")
    while True:
        job=data.get("job",{})
        require(job.get("token")==token and job.get("file")==file and job.get("version")==ver and job.get("profile")=="native","Lease identity changed.")
        require(all(type(job.get(k)) is int and job[k]>=0 for k in ("generation","php_files","errors","warnings")),"Invalid progress.")
        print("Committed generation %d: %d PHP files, %d findings; phase %s."%(job["generation"],job["php_files"],job["errors"]+job["warnings"],job.get("phase") if job.get("phase") in ("cleanup","scan","verify","done") else "unknown"),flush=True)
        if data.get("code")=="incomplete":
            require(isinstance(data.get("report",{}).get("assessment"),dict),"Final rating absent.")
            print("PASS: authorized Kadence Blocks inspection completed; final rating saved. No findings logged.",flush=True)
            return
        require(data.get("code")=="ready","Unexpected job status.")
        next_nonce=data.get("nonces",{}).get("advance","")
        require(re.fullmatch(r"[a-zA-Z0-9]{10}",next_nonce),"Advance nonce unavailable.")
        previous=job["generation"]
        data=post("advance",token,next_nonce,previous)
        require(data.get("job",{}).get("generation",-1)>previous,"No generation advance; stopped without replay.")
if __name__=="__main__":
    try: main()
    except Stop as e:
        print("STOP: "+str(e),flush=True);sys.exit(1)
    except Exception:
        print("STOP: unexpected probe failure; no retry or raw response logged.",flush=True);sys.exit(1)
