#!/usr/bin/env python3
"""Build the Perfex installable ZIP from the module directory only."""
from pathlib import Path
import re
import zipfile

root = Path(__file__).resolve().parents[1]
for name in ['amani_stock', 'amani_purchases']:
    module = root / 'modules' / name
    if not module.exists():
        continue
    version = re.search(r'^Version:\s*(\S+)', (module / f'{name}.php').read_text(), re.M).group(1)
    out = root / 'dist' / f'{name}-{version}.zip'
    out.parent.mkdir(exist_ok=True)
    with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as archive:
        for path in sorted(module.rglob('*')):
            if path.is_file():
                archive.write(path, path.relative_to(module.parent))
    with zipfile.ZipFile(out) as archive:
        assert archive.testzip() is None
        assert f'{name}/{name}.php' in archive.namelist()
        assert all(entry.startswith(f'{name}/') and '..' not in Path(entry).parts for entry in archive.namelist())
    print(out)
