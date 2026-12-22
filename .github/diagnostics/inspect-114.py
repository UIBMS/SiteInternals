import sys, pathlib, hashlib, json, re, time, urllib.parse
sys.path.insert(0,str(pathlib.Path.cwd()/'ci/demo'))
from deploy import Client, Page, Stop, require, endpoint, NEW_PLUGIN
def main():
    c=Client()
    c.login()
    page=Page(c.request('/wp-admin/admin.php?page=wp-internals&wpi_view=plugins&wpi_plugin_item='+hashlib.sha256(NEW_PLUGIN.encode()).hexdigest(),stage='Read-only inspector page'))
    choices=[p for p in page.inspections if p.get('data-file')==NEW_PLUGIN and p.get('data-version')=='0.0.114' and p.get('data-profile')=='native']
    require(len(choices)==1,'Exact Site Internals inspection target unavailable.')
    p=choices[0]; target,_=endpoint(p['data-endpoint'],'/wp-admin/admin-post.php',{})
    def request(op,nonce,token='',generation=0):
        require(re.fullmatch(r'[A-Za-z0-9]{10}',nonce) is not None,'Missing scoped nonce.')
        fields={'action':'wpi_plugin_inspect','wpi_inspect_operation':op,'wpi_plugin_file':NEW_PLUGIN,'wpi_plugin_version':'0.0.114','wpi_inspect_profile':'native','wpi_inspect_token':token,'wpi_inspect_nonce':nonce,'wpi_inspect_generation':str(generation),'wpi_inspect_size':'5'}
        started=time.monotonic()
        raw=c.request(target,urllib.parse.urlencode(fields).encode(),kind='application/x-www-form-urlencoded',stage='Inspector live '+op)
        try: q=json.loads(raw)
        except (ValueError,TypeError): raise Stop('Inspection response not valid JSON.') from None
        require(q.get('success') is True and isinstance(q.get('data'),dict),'Unexpected successful inspection packet.')
        v=q['data']; j=v.get('job',{})
        require(v.get('code') in ('ready','incomplete','complete'),'Unexpected response state.')
        print('Inspection '+op+': HTTP 200; state='+v['code']+'; phase='+str(j.get('phase') if j.get('phase') in ('cleanup','scan','verify','done') else 'unknown')+'; generation='+str(int(j.get('generation',0)))+'; PHP files='+str(int(j.get('php_files',0)))+'; elapsed='+str(round(time.monotonic()-started,2))+'s',flush=True)
        return v
    v=request('start',p['data-nonce'])
    token=v['job']['token']; require(re.fullmatch(r'[a-f0-9]{64}',token) is not None,'Invalid inspection lease.')
    while v['code']=='ready':
        j=v['job']; require(j.get('file')==NEW_PLUGIN and j.get('version')=='0.0.114' and j.get('token')==token,'Inspection identity changed.')
        v=request('advance',v['nonces']['advance'],token,j['generation'])
    print('Inspection reached completion; no retry or further scan submitted.',flush=True)
try:
    main()
except Stop as e:
    print('DIAGNOSIS: '+str(e),flush=True); sys.exit(1)
except Exception:
    print('DIAGNOSIS: unexpected local probe error (details withheld).',flush=True); sys.exit(1)
