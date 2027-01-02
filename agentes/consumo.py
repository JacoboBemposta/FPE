"""Mira el consumo del plan cada minuto y anota en relevo.txt quién redacta: Claude hasta el 80 %, el modelo local desde ahí y nadie desde el 90 %,
porque ya no queda consumo para que Opus revise. Al renovarse se sigue solo. Uso: python consumo.py [80 [90]] [--ver]"""
import os,re,subprocess,sys,time,shutil
from pathlib import Path
N=[int(a) for a in sys.argv[1:] if a.isdigit()]; TOPE=N[0] if N else 80; PARO=N[1] if len(N)>1 else 90
def quien(c): return 'parado' if max(c)>=PARO else 'ollama' if max(c)>=TOPE else 'claude'
A=Path(__file__).with_name('relevo.txt'); ENT={k:v for k,v in os.environ.items() if not k.startswith(('ANTHROPIC_','CLAUDE'))}
def consumo():
    t=subprocess.run([shutil.which('claude'),'-p','/usage','--no-session-persistence'],stdin=subprocess.DEVNULL,capture_output=True,text=True,encoding='utf-8',env=ENT,timeout=90).stdout
    return [int(x) for x in re.findall(r'^Current (?:session|week \(all models\)): (\d+)% used',t,re.M)]
def mirar():
    try: c=consumo()
    except Exception as e: c=[]; print('sin lectura',type(e).__name__,flush=True)
    antes=A.read_text().strip() if A.exists() else 'claude'
    ahora=quien(c) if len(c)==2 else antes  # sin lectura fiable no se cambia
    if ahora!=antes or not A.exists() or '--ver' in sys.argv: print(time.strftime('%H:%M'),'sesión y semana',c,'→',ahora,flush=True)
    A.write_text(ahora)
if __name__=='__main__':
    if '--ver' in sys.argv: mirar(); sys.exit()
    while True: mirar(); time.sleep(60)
