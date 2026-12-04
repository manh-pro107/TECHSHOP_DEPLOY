"""Truy vấn sản phẩm TechShop. Mọi câu SQL đều cố định + tham số hóa; model KHÔNG tự sinh SQL."""
import json
import re
from decimal import Decimal

from .. import db
from ..config import WAREHOUSE_ID, STATUS_ACTIVE

_SELECT = """
SELECT sp.MaSP, sp.TenSP, sp.GiaBan, sp.ThuongHieu, sp.TrangThaiSP,
       sp.ThoiHanBaoHanhThang, sp.ThoiHanMienPhiThang, sp.TyLeShopHoTro,
       dm.TenDM,
       COALESCE(tk.SoLuongTon, 0) AS SoLuongTon,
       COALESCE(tk.SoLuongDangGiu, 0) AS SoLuongDangGiu,
       ct.ThongSo, ct.MoTaChiTiet
FROM san_phams sp
JOIN danh_mucs dm ON dm.MaDM = sp.MaDM
LEFT JOIN ton_khos tk ON tk.MaSP = sp.MaSP AND tk.MaKho = %s
LEFT JOIN chi_tiet_s_p_s ct ON ct.MaSP = sp.MaSP
"""

_TOKEN = re.compile(r"[^\W_]+", re.UNICODE)


def _vnd(value) -> int:
    return int(Decimal(value or 0))


def _specs(raw, limit: int) -> str:
    if raw is None or raw == "":
        return ""
    try:
        data = json.loads(raw) if isinstance(raw, (str, bytes)) else raw
        text = json.dumps(data, ensure_ascii=False, separators=(",", ":"))
    except (ValueError, TypeError):
        text = str(raw)
    return text if len(text) <= limit else text[:limit] + "…"


def _card(row: dict, spec_limit: int, detail: bool = False) -> dict:
    con_ban = max(0, int(row["SoLuongTon"]) - int(row["SoLuongDangGiu"]))
    item = {
        "ma_sp": int(row["MaSP"]),
        "ten": row["TenSP"],
        "gia_vnd": _vnd(row["GiaBan"]),
        "danh_muc": row["TenDM"],
        "thuong_hieu": row["ThuongHieu"],
        "so_luong_co_the_ban": con_ban,
        "con_hang": con_ban > 0,
        "thong_so": _specs(row["ThongSo"], spec_limit),
    }
    if detail:
        item["trang_thai"] = row["TrangThaiSP"]
        item["bao_hanh_thang"] = row["ThoiHanBaoHanhThang"]
        item["bao_hanh_mien_phi_thang"] = row["ThoiHanMienPhiThang"]
        item["ty_le_shop_ho_tro_phan_tram"] = float(row["TyLeShopHoTro"]) if row["TyLeShopHoTro"] is not None else None
        mo_ta = (row["MoTaChiTiet"] or "").strip()
        item["mo_ta"] = mo_ta[:1000] + ("…" if len(mo_ta) > 1000 else "")
    return item


def search_products(keyword="", danh_muc="", thuong_hieu="", gia_min=None, gia_max=None,
                    chi_con_hang=True, sap_xep="gia_tang", so_luong=5) -> dict:
    where, params = ["sp.TrangThaiSP = %s"], [STATUS_ACTIVE]

    for token in _TOKEN.findall(str(keyword or ""))[:5]:
        like = f"%{token}%"
        where.append("(sp.TenSP LIKE %s OR sp.ThuongHieu LIKE %s OR CAST(ct.ThongSo AS CHAR) LIKE %s)")
        params += [like, like, like]

    cat = " ".join(_TOKEN.findall(str(danh_muc or "")))
    if cat:
        where.append("dm.TenDM LIKE %s")
        params.append(f"%{cat}%")

    brand = " ".join(_TOKEN.findall(str(thuong_hieu or "")))
    if brand:
        where.append("sp.ThuongHieu LIKE %s")
        params.append(f"%{brand}%")

    if gia_min not in (None, ""):
        where.append("sp.GiaBan >= %s")
        params.append(max(0, int(float(gia_min))))
    if gia_max not in (None, ""):
        where.append("sp.GiaBan <= %s")
        params.append(max(0, int(float(gia_max))))

    order = "DESC" if sap_xep == "gia_giam" else "ASC"
    limit = max(1, min(int(so_luong or 5), 8))

    # Lọc "còn hàng" trong Python (SoLuongTon - SoLuongDangGiu), nên lấy dư rồi cắt
    rows = db.query(
        _SELECT + " WHERE " + " AND ".join(where) + f" ORDER BY sp.GiaBan {order} LIMIT %s",
        tuple([WAREHOUSE_ID] + params + [60]),
    )
    items = [_card(r, 350) for r in rows]
    if chi_con_hang:
        items = [i for i in items if i["con_hang"]]
    items = items[:limit]

    result = {"ok": True, "so_ket_qua": len(items), "san_pham": items}
    if not items:
        result["goi_y"] = "Không có kết quả. Thử bỏ bớt từ khóa, nới khoảng giá hoặc đặt chi_con_hang=false."
    return result


def _by_ids(ma_sp_list) -> list[dict]:
    ids = []
    for x in ma_sp_list or []:
        try:
            n = int(x)
        except (TypeError, ValueError):
            continue
        if n not in ids:
            ids.append(n)
    ids = ids[:4]
    if not ids:
        return []
    marks = ",".join(["%s"] * len(ids))
    rows = db.query(_SELECT + f" WHERE sp.MaSP IN ({marks})", tuple([WAREHOUSE_ID] + ids))
    by_id = {int(r["MaSP"]): r for r in rows}
    return [by_id[i] for i in ids if i in by_id]


def get_product(ma_sp) -> dict:
    rows = _by_ids([ma_sp])
    if not rows:
        return {"ok": False, "error": "Không tìm thấy sản phẩm với mã này."}
    return {"ok": True, "san_pham": _card(rows[0], 2500, detail=True)}


def compare_products(ma_sp_list) -> dict:
    rows = _by_ids(ma_sp_list)
    if len(rows) < 2:
        return {"ok": False, "error": "Cần ít nhất 2 mã sản phẩm hợp lệ để so sánh."}
    return {"ok": True, "san_pham": [_card(r, 1800, detail=True) for r in rows]}


def validate_for_display(ma_sp_list) -> tuple[list[int], list[int]]:
    """Chỉ cho hiển thị card với sản phẩm tồn tại, đang bán và còn hàng. Tối đa 3."""
    requested = []
    for x in ma_sp_list or []:
        try:
            n = int(x)
        except (TypeError, ValueError):
            continue
        if n not in requested:
            requested.append(n)
    requested = requested[:3]
    ok = []
    for r in _by_ids(requested):
        con_ban = int(r["SoLuongTon"]) - int(r["SoLuongDangGiu"])
        if r["TrangThaiSP"] == STATUS_ACTIVE and con_ban > 0:
            ok.append(int(r["MaSP"]))
    return ok, [i for i in requested if i not in ok]
