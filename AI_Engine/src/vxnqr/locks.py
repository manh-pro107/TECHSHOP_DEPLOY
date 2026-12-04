import threading

# Chroma local + model embedding chỉ nên chạy một việc tại một thời điểm
rag_lock = threading.Lock()
