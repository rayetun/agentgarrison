import json,sys,base64,urllib.request,urllib.error
CREDS=json.load(open(sys.argv[1])) if len(sys.argv)>1 else None
URL="http://127.0.0.1:8899/?rest_route=/mcp/mcp-adapter-default-server"
class Client:
    def __init__(s,user):
        s.auth="Basic "+base64.b64encode(f"{user}:{CREDS[user]}".encode()).decode(); s.sid=None; s.i=0
        r=s.rpc("initialize",{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"agtest","version":"1"}})
        s.rpc("notifications/initialized",None,notify=True)
    def rpc(s,method,params,notify=False):
        body={"jsonrpc":"2.0","method":method}
        if params is not None: body["params"]=params
        if not notify: s.i+=1; body["id"]=s.i
        h={"Content-Type":"application/json","Accept":"application/json, text/event-stream","Authorization":s.auth}
        if s.sid: h["Mcp-Session-Id"]=s.sid
        req=urllib.request.Request(URL,json.dumps(body).encode(),h)
        try: resp=urllib.request.urlopen(req,timeout=60)
        except urllib.error.HTTPError as e: resp=e
        s.sid=resp.headers.get("Mcp-Session-Id") or s.sid
        raw=resp.read().decode("utf-8","replace")
        if not raw.strip(): return None
        if raw.lstrip().startswith("event:") or raw.lstrip().startswith("data:"):
            raw="\n".join(l[5:] for l in raw.splitlines() if l.startswith("data:"))
        try: return json.loads(raw)
        except Exception: return {"raw":raw[:400],"status":getattr(resp,'status',None)}
    def tools(s): return [t["name"] for t in s.rpc("tools/list",{})["result"]["tools"]]
    def call(s,name,args): return s.rpc("tools/call",{"name":name,"arguments":args})
