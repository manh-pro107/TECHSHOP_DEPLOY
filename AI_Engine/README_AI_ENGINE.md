# TechShop AI Engine

## Tạo user MySQL chỉ đọc (chạy bằng tài khoản quản trị MySQL)
```sql
CREATE USER 'techshop_ai'@'127.0.0.1' IDENTIFIED BY 'mat_khau_manh';
GRANT SELECT ON ten_database.san_phams       TO 'techshop_ai'@'127.0.0.1';
GRANT SELECT ON ten_database.danh_mucs       TO 'techshop_ai'@'127.0.0.1';
GRANT SELECT ON ten_database.ton_khos        TO 'techshop_ai'@'127.0.0.1';
GRANT SELECT ON ten_database.chi_tiet_s_p_s  TO 'techshop_ai'@'127.0.0.1';
```
Agent chỉ cần 4 bảng này, không cấp quyền với người dùng, đơn hàng, token...

## Chạy
```
uv sync
copy .env.example .env      # rồi điền giá trị
uv run uvicorn vxnqr.server:app --host 127.0.0.1 --port 8001
```
Chỉ chạy MỘT worker. Nạp tài liệu: `POST /ingest` (header X-Api-Key) khi server đang chạy.

## Thử nhanh
```
curl -X POST http://127.0.0.1:8001/chat -H "Content-Type: application/json" -H "X-Api-Key: <khóa>" ^
  -d "{\"message\":\"Tư vấn laptop gaming dưới 25 triệu\",\"history\":[]}"
```
Kết quả: `{"reply": "...", "recommended_ma_sp": [..], "steps": n, "tools": [...]}`
