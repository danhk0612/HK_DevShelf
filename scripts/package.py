#!/usr/bin/env python3
"""Create explicit-allowlist install/source archives; never traverse private runtime paths."""
from pathlib import Path
import hashlib, json, zipfile, sys
ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'dist'
OUT.mkdir(exist_ok=True)
if not (ROOT/'public/index.html').is_file() or not (ROOT/'vendor/autoload.php').is_file():
    sys.exit('Build frontend and install Composer dependencies first.')
if not (ROOT/'public/api.php').is_file(): sys.exit('PHP entrypoint missing')
version=json.loads((ROOT/'frontend/package.json').read_text())['version']
if not __import__('re').fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+',version): sys.exit('Invalid release version')
roots=['backend','vendor','public','docs','deploy']
files=['composer.json','composer.lock','config/example.php','README.md','README.en.md','LICENSE','CHANGELOG.md','PRODUCT.md','DESIGN.md','AGENTS.md','THIRD_PARTY_NOTICES.txt','SECURITY.md','CONTRIBUTING.md']
def candidates(source=False):
    selected=set()
    dirs=roots if not source else ['backend','frontend/src','frontend/static','public','docs','deploy','scripts','tests','.github','.agents']
    fixed=files if not source else [*files,'Dockerfile','compose.yaml','compose.database.yaml','compose.image.yaml','.gitattributes','.env.example','.gitignore','.dockerignore','frontend/package.json','frontend/package-lock.json','frontend/vite.config.ts','frontend/tsconfig.json']
    for folder in dirs:
        for p in (ROOT/folder).rglob('*'):
            if p.is_file() and not p.is_symlink(): selected.add(p)
    for item in fixed:
        p=ROOT/item
        if p.is_file(): selected.add(p)
    for p in sorted(selected):
        rel=p.relative_to(ROOT).as_posix()
        if not source and rel=='public/router.php': continue
        if '/node_modules/' in rel or '/.git/' in rel or rel.endswith('.log'): continue
        if not source and rel.startswith('vendor/') and any(x in p.parts for x in ['test','tests','.github']): continue
        yield p,rel
for source in [False,True]:
    name='devshelf-'+version+'-'+('source' if source else 'install')+'.zip'
    manifest={}
    with zipfile.ZipFile(OUT/name,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as z:
        for path,rel in candidates(source):
            content=path.read_bytes();manifest[rel]=hashlib.sha256(content).hexdigest()
            info=zipfile.ZipInfo('devshelf/'+rel,(2026,11,29,0,0,0));info.external_attr=0o100644<<16;info.compress_type=zipfile.ZIP_DEFLATED
            z.writestr(info,content)
        z.writestr('devshelf/MANIFEST.sha256',''.join(f'{sha}  {rel}\n' for rel,sha in sorted(manifest.items())))
    with zipfile.ZipFile(OUT/name) as z:
        assert z.testzip() is None
        assert 'devshelf/.env' not in z.namelist()
        assert not any(x in '/'+entry for entry in z.namelist() for x in ['/config/local.php','/storage/','/node_modules/','/.git/'])
        for rel,sha in manifest.items(): assert hashlib.sha256(z.read('devshelf/'+rel)).hexdigest()==sha
    print(name,len(manifest),'files', (OUT/name).stat().st_size,'bytes')
(OUT/'SHA256SUMS').write_text(''.join(hashlib.sha256(p.read_bytes()).hexdigest()+'  '+p.name+'\n' for p in sorted(OUT.glob('*.zip'))))
