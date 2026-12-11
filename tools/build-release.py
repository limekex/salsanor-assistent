"""Build an installable ZIP from the local plugin, without tests or design sources."""
import argparse,hashlib,json,re,zipfile
from pathlib import Path
plugin=Path(__file__).resolve().parents[1]
parser=argparse.ArgumentParser(description=__doc__)
parser.add_argument('--output-dir',type=Path,default=plugin/'dist')
args=parser.parse_args()
version=re.search(r'Version:\s*([0-9.]+)',(plugin/'salsanor-assistent.php').read_text()).group(1)
declared=re.search(r"const VERSION = '([^']+)'",(plugin/'salsanor-assistent.php').read_text()).group(1)
if declared != version: raise ValueError('Plugin header and VERSION constant disagree')
contract=json.loads((plugin/'assets/rive/runtime-contract.json').read_text())
if contract['pluginVersion'] != version: raise ValueError('Runtime contract has a different plugin version')
# A stale module URL can preserve old code behind a CDN even after a new ZIP is installed.
sources=[plugin/'salsanor-assistent.php',*(plugin/'src').rglob('*.php'),*(plugin/'assets').rglob('*')]
for source in sources:
 if source.suffix in {'.js','.html','.php'} and 'tests' not in source.relative_to(plugin).parts:
  for linked in re.findall(r'\?v=(0\.\d+\.\d+)(?![\d.])',source.read_text()):
   if linked != version: raise ValueError(f'Stale plugin asset version in {source.relative_to(plugin)}: {linked}')
out=args.output_dir;out.mkdir(exist_ok=True)
archive=out/f'salsanor-assistent-v{version}.zip'
manifest=json.loads((plugin/'assets/orchestra/ensemble.json').read_text())
if str(manifest['version']) != contract['assetVersion']: raise ValueError('Orchestra manifest and Rive contract disagree')
assert manifest['integratedIntoPlugin'] and manifest['stageAudioClockIntegrated']
assert len(manifest['members'])==10 and manifest['durationSeconds']==4
assert manifest['riveSha256']==hashlib.sha256((plugin/'assets/rive/SalsaNor-Assistants.riv').read_bytes()).hexdigest()
assert next(m for m in manifest['members'] if m['id']=='Mikrofon')['defaultMuted']
seasons=['spring','summer','autumn','christmas','halloween','newyear','easter','winter','congress','nationalday']
concert_files=['assets/orchestra/'+f for f in ['player.js','scene.js','modal.js','orchestra.css','ensemble.json','stage/layout.json','stage/Orchestra_Wide.svg','stage/Orchestra_Portrait.svg']]
for member in manifest['members']:
 audio='assets/orchestra/'+member['wav'];assert hashlib.sha256((plugin/audio).read_bytes()).hexdigest()==member['sha256']
 concert_files.extend([audio,'assets/figures/SalsaNor-'+member['id']+'-A-pose.png'])
 concert_files.extend('assets/figures/seasonal/'+member['id']+'-'+season+'.webp' for season in seasons)
assert all((plugin/file).is_file() for file in concert_files)
development={'tests','tools','design','docs','node_modules','dist','verification','package.json','package-lock.json'}
packaged=[file for file in sorted(plugin.rglob('*')) if file.is_file()
          and file.relative_to(plugin).parts[0] not in development
          and not any(part.startswith('.') for part in file.relative_to(plugin).parts)]
with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as z:
 for file in packaged:
  # A checkout's timestamps/umask must not change the release checksum.
  info=zipfile.ZipInfo('salsanor-assistent/'+file.relative_to(plugin).as_posix(),date_time=(1980,1,1,0,0,0))
  info.create_system=3;info.external_attr=0o100644 << 16
  z.writestr(info,file.read_bytes(),compress_type=zipfile.ZIP_DEFLATED,compresslevel=9)
with zipfile.ZipFile(archive) as z:
 assert z.testzip() is None
 for file in packaged:
  assert z.read('salsanor-assistent/'+file.relative_to(plugin).as_posix())==file.read_bytes(),str(file)
 for file in concert_files:
  assert z.read('salsanor-assistent/'+file)==(plugin/file).read_bytes(),file
 for required in ['salsanor-assistent.php','src/faq.php','src/cache.php','src/spanish.php','src/statistics.php','src/events.php','src/questions.php','src/beat.php','assets/beat.js','assets/beat/player.html','assets/beat/player.js','assets/beat/player.css','assets/bubble.js','assets/shortcuts.js','assets/knowledge.js','assets/settings.js','src/seasons.php','assets/rive/SalsaNor-Assistants.riv','assets/rive/runtime.js','assets/rive/rive.wasm','assets/rive/rive_fallback.wasm','assets/rive/LICENSE-rive-wasm.txt','assets/rive/LICENSE-rive-runtime.txt']:
  assert f'salsanor-assistent/{required}' in z.namelist(),required
for required in ['src/invitations.php','src/invitation-help.php','src/invitation-settings.php','assets/invitations.js','assets/invitation-history.js','assets/invitation-rotation.js','assets/invitation-settings.js','src/insights.php','src/editorial.php','assets/insights.js','src/course-levels.php','src/context-help.php','assets/context-help.js','src/context.php','src/context-settings.php','src/context-lookup.php','assets/context.js','assets/context-lookup.js']:
  assert f'salsanor-assistent/{required}' in z.namelist(),required
checksum=hashlib.sha256(archive.read_bytes()).hexdigest()
archive.with_suffix('.zip.sha256').write_text(f'{checksum}  {archive.name}\n')
print(archive,archive.stat().st_size,'bytes')
print('SHA-256',checksum)
