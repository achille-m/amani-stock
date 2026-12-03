#!/usr/bin/env python3
"""Build the Perfex installable ZIP from the module directory only."""
from pathlib import Path
import re
import zipfile

root = Path(__file__).resolve().parents[1]
module = root / 'modules' / 'amani_stock'
version = re.search(r'^Version:\s*(\S+)', (module / 'amani_stock.php').read_text(), re.M).group(1)
out = root / 'dist' / f'amani_stock-{version}.zip'
out.parent.mkdir(exist_ok=True)
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as archive:
    for path in sorted(module.rglob('*')):
        if path.is_file():
            archive.write(path, path.relative_to(module.parent))
with zipfile.ZipFile(out) as archive:
    assert archive.testzip() is None
    assert 'amani_stock/amani_stock.php' in archive.namelist()
    assert all(name.startswith('amani_stock/') and '..' not in Path(name).parts for name in archive.namelist())
print(out)
