# Chính sách mua hàng mẫu của TechShop

> QUAN TRỌNG: Đây là chính sách giả lập để kiểm thử RAG. Không được trình bày như chính sách thật của cửa hàng. Hãy thay thế bằng chính sách đã được TechShop xác nhận trước khi triển khai cho khách hàng.

## Đặt hàng
Khách hàng chọn sản phẩm, xác nhận mã sản phẩm, số lượng, giá và thông tin nhận hàng trước khi đặt. Hệ thống cần kiểm tra trạng thái kinh doanh và tồn kho từ database tại thời điểm xác nhận.

## Thanh toán
Các phương thức thanh toán trong bản mẫu:
- Thanh toán khi nhận hàng, nếu cửa hàng hỗ trợ.
- Chuyển khoản ngân hàng theo thông tin chính thức do cửa hàng cung cấp.
- Thanh toán qua cổng thanh toán được cửa hàng tích hợp.

Chatbot không được tự tạo số tài khoản, đường dẫn thanh toán hoặc xác nhận giao dịch khi chưa có kết quả từ hệ thống thanh toán.

## Giao hàng
Phí giao hàng, khu vực phục vụ và thời gian giao phụ thuộc địa chỉ, đơn vị vận chuyển và chính sách thực tế. Chatbot cần tra cứu hệ thống hoặc chuyển nhân viên xác nhận; không tự cam kết thời gian giao.

## Đổi trả và bảo hành
Điều kiện đổi trả và thời hạn bảo hành phụ thuộc từng sản phẩm, hóa đơn và chính sách được công bố tại thời điểm mua. Cần kiểm tra thông tin trên hóa đơn hoặc hệ thống bảo hành.

## Câu trả lời an toàn cho chatbot
Nếu khách hỏi thông tin chưa có trong tài liệu, chatbot nên trả lời: “Thông tin này hiện chưa có trong dữ liệu tôi được cung cấp. Bạn vui lòng liên hệ nhân viên TechShop để được xác nhận.”

Không được tự bịa:
- Thời hạn bảo hành.
- Số ngày đổi trả.
- Phí vận chuyển.
- Thời gian giao hàng.
- Tài khoản ngân hàng.
- Giá bán và số lượng tồn kho.
