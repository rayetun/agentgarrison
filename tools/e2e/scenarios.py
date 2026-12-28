import json,sys,subprocess,re
W=sys.argv[1]; PHP=sys.argv[2]; exec(open("mcp.py").read().replace("CREDS=json.load(open(sys.argv[1])) if len(sys.argv)>1 else None","CREDS=json.load(open('creds.json'))"))
def ctl(*a): return subprocess.run([PHP,"-d","extension=pdo_sqlite","-d","extension=sqlite3","ctl.php",W,*a],capture_output=True,text=True).stdout
def names(c):
    r=c.call("mcp-adapter-discover-abilities",{}); 
    try: return sorted(a["name"] for a in json.loads(r["result"]["content"][0]["text"])["abilities"])
    except Exception: return ("ERR",json.dumps(r)[:300])
def run(c,ab,params={}):
    a={"ability_name":ab}; 
    if params is not None: a["parameters"]=params
    r=c.call("mcp-adapter-execute-ability",a)
    if "error" in r: return "PROTOCOL-ERR "+r["error"].get("message","")[:90]
    res=r["result"]; txt=res["content"][0]["text"] if res.get("content") else ""
    return ("ERROR " if res.get("isError") else "OK ")+txt[:90]
def info(c,ab):
    r=c.call("mcp-adapter-get-ability-info",{"ability_name":ab}); res=r.get("result",{})
    return ("ERROR " if res.get("isError") else "OK ")+(res.get("content",[{}])[0].get("text","")[:70])
fail=0
def check(label,got,cond):
    global fail
    ok=cond(got) if callable(cond) else got==cond
    fail+= not ok; print(f"{'PASS' if ok else 'FAIL'}  {label}\n        -> {got}")
AG=lambda n: [x for x in n if x.startswith(("agtest","agother"))] if isinstance(n,list) else n

print("== A. Exposure NOT managed (default) =="); ctl("set",json.dumps({"manage_exposure":False})); ctl("clear")
c=Client("admin"); n=names(c)
check("all public test abilities listed, hidden one not", AG(n), ['agother/ping','agtest/bad-output','agtest/delete-note','agtest/fail','agtest/read-note'])
check("delete-note runs", run(c,"agtest/delete-note"), lambda g:g.startswith("OK"))

print("\n== B. Managed: block category agtest, allow read-note, allow hidden ==")
ctl("set",json.dumps({"manage_exposure":True,"expose_enabled":True,"categories":{"agtest":"block"},"abilities":{"agtest/read-note":"allow","agtest/hidden":"allow"}})); ctl("clear")
c=Client("admin"); n=names(c)
check("discover: only read-note from agtest, agother still listed", AG(n), ['agother/ping','agtest/read-note'])
check("core abilities still listed", [x for x in n if x.startswith("core/")], lambda g: len(g)>=3)
check("execute blocked delete-note refused", run(c,"agtest/delete-note"), lambda g: not g.startswith("OK"))
check("get-info blocked delete-note refused", info(c,"agtest/delete-note"), lambda g: not g.startswith("OK"))
check("execute allowed read-note works", run(c,"agtest/read-note"), lambda g:g.startswith("OK"))
check("'allow' does not widen: hidden stays hidden", run(c,"agtest/hidden"), lambda g: not g.startswith("OK"))
lg=ctl("log"); print("   log:"); print(lg)
check("each refused delete-note call (execute + get-info) logged once as blocked", lg.count("agtest/delete-note | blocked"), 2)
check("not-public ability (not blocked by policy) not logged as blocked", "agtest/hidden | blocked" in lg, False)

print("== C. Managed: single ability block only ==")
ctl("set",json.dumps({"manage_exposure":True,"expose_enabled":True,"categories":{},"abilities":{"agother/ping":"block"}}))
c=Client("admin"); n=names(c)
check("ping hidden, all agtest public ones listed", AG(n), ['agtest/bad-output','agtest/delete-note','agtest/fail','agtest/read-note'])
ctl("clear"); check("ping refused", run(c,"agother/ping"), lambda g: not g.startswith("OK"))
check("ping refusal logged as blocked", ctl("log"), lambda g: "agother/ping | blocked" in g)

print("\n== D. Managed: master switch off ==")
ctl("set",json.dumps({"manage_exposure":True,"expose_enabled":False}))
c=Client("admin")
t=c.tools(); print("   tools/list:",t)
n=names(c) if "mcp-adapter-discover-abilities" in t else "(discover tool gone)"
check("nothing from agtest/agother reachable", AG(n) if isinstance(n,list) else n, lambda g: g==[] or g=="(discover tool gone)" or (isinstance(g,tuple)))
check("execute read-note refused", run(c,"agtest/read-note") if "mcp-adapter-execute-ability" in t else "refused (tool gone)", lambda g: not g.startswith("OK"))

print("\n== E. Activity log (not managed) ==")
ctl("set",json.dumps({"manage_exposure":False})); ctl("clear")
c=Client("admin")
print("   read-note:",run(c,"agtest/read-note")); print("   fail:",run(c,"agtest/fail")); print("   bad-output:",run(c,"agtest/bad-output"))
log=ctl("log"); print("   log:"); print(log)
check("success logged", log, lambda g: "agtest/read-note | success" in g)
check("callback error logged", log, lambda g: "agtest/fail | error" in g)
check("output-validation failure logged", log, lambda g: "agtest/bad-output | error" in g)

print("\n== F. Permissions still apply (Subscriber, not managed) ==")
c=Client("sub"); print("   sub read-note:", run(c,"agtest/read-note"))
print("\nFAILED:",fail if fail else 0)
