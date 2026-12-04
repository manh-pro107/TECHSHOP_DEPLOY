# RAG, Embedding và Vector Database

## RAG là gì?
RAG (Retrieval-Augmented Generation) là cách kết hợp truy xuất thông tin với mô hình ngôn ngữ. Thay vì chỉ dựa vào kiến thức đã học, hệ thống tìm các đoạn tài liệu liên quan đến câu hỏi rồi đưa chúng vào ngữ cảnh để mô hình trả lời.

## Quy trình ingestion
1. Đọc tài liệu từ thư mục knowledge_base.
2. Trích xuất văn bản.
3. Chia văn bản thành các đoạn nhỏ gọi là chunks.
4. Tạo embedding cho từng chunk.
5. Lưu vector cùng metadata vào vector database.

## Embedding là gì?
Embedding là biểu diễn dữ liệu (ví dụ câu hoặc đoạn văn) thành một vector số. Các câu có ý nghĩa gần nhau thường có vector gần nhau trong không gian embedding, tùy vào mô hình và cách đo khoảng cách.

## BGE-M3
BAAI/bge-m3 là một mô hình embedding đa ngôn ngữ, có thể hỗ trợ nhiều ngôn ngữ, trong đó có tiếng Việt. Trong dự án mẫu, mô hình này được dùng để biến các chunks thành vector phục vụ tìm kiếm ngữ nghĩa.

## ChromaDB
ChromaDB là một vector database có thể lưu embedding, văn bản và metadata. Khi người dùng đặt câu hỏi, hệ thống tạo embedding cho câu hỏi, tìm các vector gần nhất và trả về những chunks liên quan.

## RAG khác truy vấn SQL như thế nào?
SQL phù hợp với dữ liệu có cấu trúc và câu hỏi cần kết quả chính xác như mã sản phẩm, giá, số lượng tồn kho hoặc trạng thái bán. RAG phù hợp với tài liệu dạng văn bản như hướng dẫn sử dụng, chính sách, giải thích khái niệm và quy trình.

Ví dụ:
- “Laptop mã LT001 còn bao nhiêu chiếc?”: truy vấn database sản phẩm.
- “Nên chọn RAM bao nhiêu để chạy máy ảo?”: có thể dùng RAG để tìm tài liệu tư vấn.
- “Chính sách đổi trả mẫu quy định thế nào?”: tìm trong tài liệu RAG.

## Giới hạn
RAG không đảm bảo câu trả lời luôn đúng. Chất lượng phụ thuộc vào tài liệu, cách chia chunks, embedding, truy xuất và hướng dẫn cho mô hình. Nếu không tìm thấy căn cứ phù hợp, chatbot nên nói rõ chưa có thông tin thay vì tự suy đoán.
