# Gắn Agent vào ChatbotController.php (Gemini giữ làm dự phòng)

## 1. `.env` và `config/services.php`
```env
AI_ENGINE_URL=http://127.0.0.1:8001
AI_ENGINE_KEY=cung-gia-tri-voi-AI_ENGINE_SECRET-ben-Python
AI_ENGINE_MODE=agent      # đặt "gemini" để tắt agent ngay lập tức
```
```php
'ai_engine' => [
    'url'  => env('AI_ENGINE_URL'),
    'key'  => env('AI_ENGINE_KEY'),
    'mode' => env('AI_ENGINE_MODE', 'gemini'),
],
```

## 2. Thêm 3 hàm vào class `ChatbotController`

```php
/** Hỏi Agent. Trả null nếu tắt/lỗi/quá thời gian -> chạy tiếp code Gemini như cũ. */
private function goiAgent(string $message, ?ChatbotConversation $conversation): ?array
{
    $url = config('services.ai_engine.url');
    if (!$url || config('services.ai_engine.mode') !== 'agent') {
        return null;
    }

    $history = [];
    if ($conversation) {
        $history = $conversation->messages()
            ->orderByDesc('id')->limit(8)->get()->reverse()
            ->map(fn ($m) => [
                'role' => $m->sender === 'user' ? 'user' : 'assistant',
                'content' => mb_substr((string) $m->content, 0, 2000),
            ])->values()->all();
    }

    try {
        $res = Http::timeout(28)
            ->withHeaders(['X-Api-Key' => (string) config('services.ai_engine.key')])
            ->post(rtrim($url, '/') . '/chat', [
                'message' => $message,
                'history' => $history,
            ]);

        if (!$res->successful()) {
            Log::warning('Agent trả lỗi', ['status' => $res->status()]);
            return null;
        }

        $reply = trim((string) $res->json('reply', ''));
        if ($reply === '') {
            return null;
        }

        return [
            'reply' => $reply,
            'ma_sp' => array_values((array) $res->json('recommended_ma_sp', [])),
        ];
    } catch (\Throwable $e) {
        Log::warning('Không gọi được Agent', ['error' => $e->getMessage()]);
        return null;
    }
}

/** Dựng card sản phẩm; kiểm tra lại với DB: tồn tại, đang bán, còn hàng, tối đa 3. */
private function taoSanPhamDeXuat(array $ids): array
{
    $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, 3);
    if (!$ids) {
        return [];
    }

    $sanPhams = SanPham::with('tonKho')->whereIn('MaSP', $ids)->get()->keyBy('MaSP');
    $out = [];

    foreach ($ids as $id) {
        $sp = $sanPhams->get($id);
        if (!$sp || ($sp->TrangThaiSP ?? 'DangBan') !== 'DangBan') {
            continue;
        }
        $ton  = $sp->tonKho ? (int) $sp->tonKho->SoLuongTon : 0;
        $giu  = $sp->tonKho ? (int) $sp->tonKho->SoLuongDangGiu : 0;
        $conBan = max(0, $ton - $giu);
        if ($conBan <= 0) {
            continue;
        }
        $out[] = [
            'MaSP' => $sp->MaSP,
            'TenSP' => $sp->TenSP,
            'GiaBan' => (float) $sp->GiaBan,
            'HinhAnh' => $sp->HinhAnh,
            'SoLuongTon' => $ton,
            'SoLuongCoTheBan' => $conBan,
            'TrangThaiSP' => $sp->TrangThaiSP ?? 'DangBan',
        ];
    }
    return $out;
}

/** Lưu lịch sử + trả JSON cho Vue (gom từ mục 11, 12, 13 cũ để cả hai nhánh dùng chung). */
private function luuVaTraKetQua(
    ?ChatbotConversation $conversation,
    array $validated,
    string $answer,
    array $recommendedProducts,
    ?string $customerCode,
    string $customerName,
    ?string $visitorKey
) {
    try {
        ChatbotHistory::create([
            'question' => $validated['message'],
            'answer' => $answer,
        ]);
    } catch (\Throwable $e) {
        Log::error('Lỗi lưu lịch sử chatbot', ['error' => $e->getMessage()]);
    }

    try {
        $conversation = DB::transaction(function () use (
            $conversation, $validated, $answer, $customerCode, $customerName, $visitorKey
        ) {
            if (!$conversation) {
                $conversation = ChatbotConversation::create([
                    'conversation_uuid' => (string) Str::uuid(),
                    'visitor_key' => $visitorKey,
                    'customer_code' => $customerCode,
                    'customer_name' => $customerName,
                    'last_message' => $answer,
                    'last_message_at' => now(),
                ]);
            } elseif ($customerCode !== null) {
                $conversation->update(['customer_name' => $customerName]);
            }

            $conversation->messages()->create(['sender' => 'user', 'content' => $validated['message']]);
            $conversation->messages()->create(['sender' => 'assistant', 'content' => $answer]);
            $conversation->update(['last_message' => $answer, 'last_message_at' => now()]);

            return $conversation;
        });
    } catch (\Throwable $e) {
        Log::error('Lỗi lưu cuộc hội thoại', ['error' => $e->getMessage()]);

        return response()->json([
            'status' => true,
            'message' => 'AI đã trả lời nhưng chưa lưu được cuộc hội thoại.',
            'data' => $answer,
            'recommended_products' => $recommendedProducts,
            'conversation_uuid' => null,
        ]);
    }

    return response()->json([
        'status' => true,
        'message' => 'Chatbot trả lời thành công.',
        'data' => $answer,
        'recommended_products' => $recommendedProducts,
        'conversation_uuid' => $conversation->conversation_uuid,
    ]);
}
```

## 3. Sửa trong `chat()`

**a)** Ngay đầu hàm (sau `$validated = ...`): agent + Gemini dự phòng có thể mất hơn 30 giây, vượt giới hạn mặc định của PHP.
```php
set_time_limit(150);
```

**b)** Chèn ngay SAU mục 3 (đoạn tìm `$conversation`), TRƯỚC mục 4 (nạp toàn bộ sản phẩm):
```php
$agent = $this->goiAgent($validated['message'], $conversation);
if ($agent !== null) {
    return $this->luuVaTraKetQua(
        $conversation,
        $validated,
        $agent['reply'],
        $this->taoSanPhamDeXuat($agent['ma_sp']),
        $customerCode,
        $customerName,
        $visitorKey
    );
}
```
(Nếu Agent thành công thì không cần nạp toàn bộ sản phẩm vào prompt: tiết kiệm truy vấn và token.)

**c)** Thay mục 11, 12, 13 cũ ở cuối `chat()` bằng:
```php
return $this->luuVaTraKetQua(
    $conversation, $validated, $answer, $recommendedProducts,
    $customerCode, $customerName, $visitorKey
);
```

Lưu ý: nhánh Gemini vẫn kiểm tra `services.gemini.api_key` ở đầu hàm, nên giữ khóa Gemini trong `.env` để làm dự phòng.
