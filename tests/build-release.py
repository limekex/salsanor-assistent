"""Exercise the release gate in a disposable copy, without changing the checkout."""
import hashlib
import json
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import zipfile

plugin = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix='salsanor-build-test-') as temporary:
    fixture = Path(temporary) / 'plugin'
    shutil.copytree(plugin, fixture, ignore=shutil.ignore_patterns('.git', 'node_modules', 'dist', 'verification', '__pycache__'))
    for hidden in ['.git/config', 'assets/.private/key.txt']:
        path = fixture / hidden
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text('must-not-ship')
    build = [sys.executable, str(fixture / 'tools/build-release.py')]
    subprocess.run(build, check=True, capture_output=True)
    archive = next((fixture / 'dist').glob('*.zip'))
    digest = lambda: hashlib.sha256(archive.read_bytes()).hexdigest()
    baseline = digest()
    with zipfile.ZipFile(archive) as package:
        names = package.namelist()
        assert all(not any(part.startswith('.') for part in Path(name).parts) for name in names)
        assert all(Path(name).parts[1] not in ['tests', 'tools', 'design', 'docs', 'node_modules', 'dist', 'verification', 'package.json', 'package-lock.json'] for name in names)
    changes = [
        ('salsanor-assistent.php', lambda text: text.replace("const VERSION = '", "const VERSION = '999."), 'VERSION constant'),
        ('assets/rive/runtime-contract.json', lambda text: text.replace('"pluginVersion": "', '"pluginVersion": "999.'), 'contract'),
        ('assets/orchestra/modal.js', lambda text: text.replace('?v=0.', '?v=0.999'), 'Stale plugin asset'),
        ('assets/orchestra/ensemble.json', lambda text: text.replace('"version": "', '"version": "999.'), 'Rive contract'),
    ]
    for filename, mutate, expected in changes:
        path = fixture / filename
        original = path.read_text()
        assert mutate(original) != original
        try:
            path.write_text(mutate(original))
            result = subprocess.run(build, capture_output=True, text=True)
            assert result.returncode != 0 and expected in result.stderr, result.stderr
            assert digest() == baseline, 'Failed validation replaced the existing release'
        finally:
            path.write_text(original)
    subprocess.run(build, check=True, capture_output=True)
    assert digest() == baseline, 'Source timestamps changed the release'
    print(json.dumps({'passed': True, 'checks': ['Hidden directories and development files excluded', 'Header/constant consistency', 'Runtime contract consistency', 'No stale plugin cache URLs', 'Matching orchestra/Rive versions', 'Failed validation preserves prior ZIP', 'Reproducible ZIP after timestamp changes'], 'sha256': baseline}))
