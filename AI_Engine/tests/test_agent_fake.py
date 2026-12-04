import sys, types, os, hashlib, re, json, sqlite3, tempfile, pathlib
from types import SimpleNamespace as NS
import numpy as np

class FakeST:
    def __init__(self, n): pass
    def encode(self, texts, **k):
        out=[]
        for t in texts:
            v=np.zeros(64)
            for w in re.findall(r"\w+", t.lower()): v[int(hashlib.md5(w.encode()).hexdigest(),16)%64]+=1
            n=np.linalg.norm(v); out.append(v/n if n else v)
        return np.array(out)
sys.modules["sentence_transformers"] = NS(SentenceTransformer=FakeST)

tmp = pathlib.Path(tempfile.mkdtemp())
os.environ.update(KNOWLEDGE_DIR=str(tmp/"kb"), CHROMA_DIR=str(tmp/"ch"), AI_ENGINE_SECRET="s3", GROQ_API_KEY="x", MAX_AGENT_STEPS="4")
sys.path.insert(0, "src")

# ---- DB giả bằng sqlite (cùng schema với migration) ----
con = sqlite3.connect(":memory:", check_same_thread=False); con.row_factory = sqlite3.Row
con.executescript("""
CREATE TABLE danh_mucs(MaDM INTEGER PRIMARY KEY, TenDM TEXT);
CREATE TABLE san_phams(MaSP INTEGER PRIMARY KEY, TenSP TEXT, HinhAnh TEXT, GiaBan REAL, TrangThaiSP TEXT, MaDM INT,
  ThuongHieu TEXT, ThoiHanBaoHanhThang INT, ThoiHanMienPhiThang INT, TyLeShopHoTro REAL);
CREATE TABLE ton_khos(MaKho INT, MaSP INT, SoLuongTon INT, SoLuongDangGiu INT);
CREATE TABLE chi_tiet_s_p_s(MaSP INT, ThongSo TEXT, MoTaChiTiet TEXT);
INSERT INTO danh_mucs VALUES (1,'Laptop'),(2,'Chuột');
INSERT INTO san_phams VALUES
 (1,'Laptop ASUS TUF F15',NULL,22000000,'DangBan',1,'ASUS',24,12,50),
 (2,'Laptop Acer Aspire 5',NULL,14000000,'DangBan',1,'Acer',12,6,30),
 (3,'Laptop MSI Katana',NULL,24000000,'DangBan',1,'MSI',12,6,30),
 (4,'Laptop cũ Dell',NULL,9000000,'NgungBan',1,'Dell',12,6,30),
 (5,'Chuột Logitech G102',NULL,400000,'DangBan',2,'Logitech',12,0,0);
INSERT INTO ton_khos VALUES (1,1,5,1),(1,2,10,0),(1,3,3,3),(1,4,7,0),(1,5,20,0);
INSERT INTO chi_tiet_s_p_s VALUES
 (1,'{"CPU":"i7-12700H","GPU":"RTX 4060","RAM":"16GB"}','Laptop gaming'),
 (2,'{"CPU":"i5-1235U","GPU":"Iris Xe","RAM":"8GB"}','Laptop văn phòng'),
 (3,'{"CPU":"i7-13620H","GPU":"RTX 4060","RAM":"16GB"}','Laptop gaming'),
 (4,'{}',''),(5,'{"DPI":"8000"}','');
""")
import vxnqr.db as db
def fake_query(sql, params=()):
    return [dict(r) for r in con.execute(sql.replace("%s","?"), params).fetchall()]
db.query = fake_query

from fastapi.testclient import TestClient
import vxnqr.server as server
from vxnqr.agent import Agent

def call(name, args, cid="c1"):
    return NS(id=cid, function=NS(name=name, arguments=args if isinstance(args,str) else json.dumps(args)))
def reply(content=None, calls=None):
    return NS(choices=[NS(message=NS(content=content, tool_calls=calls))])

class FakeClient:
    def __init__(self, script): self.script=list(script); self.seen=[]
    @property
    def chat(self): return NS(completions=NS(create=self._create))
    def _create(self, **kw):
        self.seen.append({"tool_choice": kw["tool_choice"], "n_msgs": len(kw["messages"])})
        item = self.script.pop(0) if self.script else self.loop
        return item
    loop = None

def make(script, loop=None):
    a = Agent(); fc = FakeClient(script); fc.loop = loop; a.client = fc
    server.get_agent = lambda: a
    return fc

H = {"X-Api-Key": "s3"}
with TestClient(server.app) as c:
    # 1. chào hỏi: không gọi tool
    make([reply("Chào anh/chị! Em giúp gì được ạ? 😊")])
    r = c.post("/chat", json={"message":"xin chào","history":[]}, headers=H).json(); print("1.", r)

    # 2. tư vấn: search -> show (mã 1 hợp lệ, 3 hết hàng, 4 ngừng bán, 99 không tồn tại) -> trả lời
    fc = make([
        reply(None, [call("search_products", {"danh_muc":"laptop","keyword":"RTX","gia_max":25000000})]),
        reply(None, [call("show_products", {"ma_sp_list":[1,3,4,99]}, "c2")]),
        reply("Em gợi ý Laptop ASUS TUF F15 giá 22.000.000 VNĐ ạ."),
    ])
    r = c.post("/chat", json={"message":"laptop gaming dưới 25 triệu","history":[{"role":"user","content":"hi"},{"role":"assistant","content":"chào"}]}, headers=H).json()
    print("2.", r, "| tool_choice:", [s["tool_choice"] for s in fc.seen])

    # 3. đọc kết quả search thật mà model nhận được
    from vxnqr.tools.registry import execute_tool, ToolContext
    ctx = ToolContext()
    out = json.loads(execute_tool("search_products", json.dumps({"danh_muc":"laptop","gia_max":25000000}), ctx))
    print("3. search (chỉ còn hàng, đang bán):", [(p["ma_sp"], p["so_luong_co_the_ban"]) for p in out["san_pham"]])
    out = json.loads(execute_tool("search_products", json.dumps({"danh_muc":"laptop","chi_con_hang":False}), ctx))
    print("   chi_con_hang=false:", [p["ma_sp"] for p in out["san_pham"]], "(4 ngừng bán bị loại)")
    print("   injection trong keyword:", json.loads(execute_tool("search_products", json.dumps({"keyword":"x' OR 1=1 --; DROP TABLE san_phams"}), ctx))["so_ket_qua"], "| bảng còn:", con.execute("select count(*) from san_phams").fetchone()[0])
    print("   JSON hỏng:", execute_tool("get_product", "{khong phai json", ctx)[:80])
    print("   so sánh:", [p["ten"] for p in json.loads(execute_tool("compare_products", '{"ma_sp_list":[1,3]}', ctx))["san_pham"]])
    print("   RAG rỗng:", execute_tool("search_knowledge_base", '{"query":"bảo hành"}', ctx))

    # 4. model cứ gọi tool mãi -> phải dừng ở bước 4, bước cuối tool_choice=none, trả 502 để Laravel dùng Gemini
    fc = make([], loop=reply(None, [call("get_product", {"ma_sp":1})]))
    resp = c.post("/chat", json={"message":"x","history":[]}, headers=H)
    print("4.", resp.status_code, resp.json(), "| tool_choice:", [s["tool_choice"] for s in fc.seen])

    # 5. bảo mật + kiểm tra đầu vào
    print("5. không key:", c.post("/chat", json={"message":"a","history":[]}).status_code,
          "| history 9 tin:", c.post("/chat", json={"message":"a","history":[{"role":"user","content":"x"}]*9}, headers=H).status_code,
          "| role lạ:", c.post("/chat", json={"message":"a","history":[{"role":"system","content":"x"}]}, headers=H).status_code)
