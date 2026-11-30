"""Ejecuta las comprobaciones PHP dentro de WordPress conservando UTF-8."""
from pathlib import Path
import subprocess
import sys

base = Path(__file__).resolve().parent.parent
permitidos = {'crear-contenido.php', 'verificar-sitio.php'}
if len(sys.argv) != 2 or sys.argv[1] not in permitidos:
    raise SystemExit('Uso: python scripts/ejecutar_php.py crear-contenido.php | verificar-sitio.php')
resultado = subprocess.run(
    ['docker', 'compose', 'exec', '-T', '--user', 'www-data', 'wordpress', 'php'],
    cwd=base,
    input=(base / 'scripts' / sys.argv[1]).read_bytes(),
    stdout=subprocess.PIPE,
    stderr=subprocess.PIPE,
)
sys.stdout.reconfigure(encoding='utf-8')
sys.stderr.reconfigure(encoding='utf-8')
sys.stdout.write(resultado.stdout.decode('utf-8', errors='replace'))
sys.stderr.write(resultado.stderr.decode('utf-8', errors='replace'))
raise SystemExit(resultado.returncode)
