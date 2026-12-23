"""Jalankan setelah check.php pada salinan sekali pakai. Memerlukan Python 3 dan PHP CLI."""
import subprocess as sp,os,pathlib,time
root=pathlib.Path(__file__).resolve().parent
php=[os.getenv('PHP_CLI','php')]
def execute(code):
 return sp.check_output(php+['-r',base+code],cwd=root,text=True).strip()
base="""require '../pdo/actions.php';$p=connectSL();need($p->query('SELECT DATABASE()')->fetchColumn()==='secondlife_test');"""
def race(a,b):
 gate=sp.Popen(php+['-r',base+"""$p->beginTransaction();itemLock($p,1);echo "locked\\n";fgets(STDIN);$p->commit();"""],cwd=root,stdin=sp.PIPE,stdout=sp.PIPE,text=True)
 if gate.stdout.readline().strip()!='locked':raise RuntimeError('gate')
 jobs=[sp.Popen(php+['check.php',str(i),op],cwd=root,stdout=sp.PIPE,text=True) for i,op in [a,b]]
 time.sleep(1);gate.communicate('go\n',timeout=10)
 results=[j.communicate(timeout=30)[0].strip() for j in jobs]
 if sorted(results)!=['BLOCK','COMMIT'] or any(j.returncode for j in jobs):raise RuntimeError(results)
 print(a,b,results)
race((1,'approve'),(2,'approve'))
winner=execute("""need(q($p,"SELECT COUNT(*) FROM transactions WHERE item_id=1 AND status='closed'")->fetchColumn()==1);
need(q($p,"SELECT status FROM offers WHERE request_key='loser'")->fetchColumn()==='superseded');
echo row($p,"SELECT id FROM transactions WHERE item_id=1 AND status='reserved'")['id'];""")
print('OK 14, 15')
race((winner,'complete'),(winner,'cancel'))
print(execute("""$r=row($p,"SELECT t.status,i.sale_status FROM transactions t JOIN items i ON i.id=t.item_id WHERE t.item_id=1 AND t.status IN ('cancelled','completed')");
need(in_array([$r['status'],$r['sale_status']],[['completed','sold'],['cancelled','available']],true));echo 'OK 18 '.implode(' / ',$r);"""))
