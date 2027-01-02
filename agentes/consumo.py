"""Mira el consumo del plan cada minuto y anota en relevo.txt quién redacta: Claude Haiku hasta el 80 %, y el modelo local (Qwen) desde ahí, aunque se
llegue al 100 %. Haiku vuelve cuando dos lecturas seguidas confirman que el consumo se ha renovado. Opus, que revisa todo, para al 90 %.
Uso: python consumo.py [80] [--ver]"""
import os,re,subprocess,sys,time,shutil
from pathlib import Path
TOPE=next((int(a) for a in sys.argv[1:] if a.isdigit()),80); bajas=0
def quien(c,antes):
    global bajas
    if len(c)!=2: return antes  # sin lectura fiable no se cambia
    if max(c)>=TOPE: bajas=0; return 'ollama'
    bajas+=1; return 'claude' if antes=='claude' or bajas>1 else 'ollama'
A=Path(__file__).with_name('relevo.txt'); ENT={k:v for k,v in os.environ.items() if not k.startswith(('ANTHROPIC_','CLAUDE'))}
def consumo():
    t=subprocess.run([shutil.which('claude'),'-p','/usage','--no-session-persistence'],stdin=subprocess.DEVNULL,capture_output=True,text=True,encoding='utf-8',env=ENT,timeout=90).stdout
    return [int(x) for x in re.findall(r'^Current (?:session|week \(all models\)): (\d+)% used',t,re.M)]
def mirar():
    try: c=consumo()
    except Exception as e: c=[]; print('sin lectura',type(e).__name__,flush=True)
    antes=A.read_text().strip() if A.exists() else 'claude'
    ahora=quien(c,antes)
    if ahora!=antes or not A.exists() or '--ver' in sys.argv: print(time.strftime('%H:%M'),'sesión y semana',c,'→',ahora,flush=True)
    A.write_text(ahora)
if __name__=='__main__':
    if '--ver' in sys.argv: mirar(); sys.exit()
    while True: mirar(); time.sleep(60)
