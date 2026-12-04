<?php


namespace App\Http\Controllers;

use App\Models\ChatbotConversation;
use App\Models\ChatbotHistory;
use App\Models\ChiTietSP;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    /**
     * CHATBOT TECHSHOP AI
     */
    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'conversation_uuid' => 'nullable|uuid',
            'visitor_key' => 'nullable|string|max:64',
        ]);

        set_time_limit(150);

        // ==========================================
        // 1. CẤU HÌNH GEMINI
        // ==========================================

        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-3.8-flash');
        $fallbackModel = config(
            'services.gemini.fallback_model',
            'gemini-3.5-flash-lite'
        );



        // ==========================================
        // 2. LẤY THÔNG TIN NGƯỜI DÙNG
        // ==========================================

        $nguoiDung = $request->user('sanctum');

        $customerCode = $nguoiDung
            ? (string) $nguoiDung->getKey()
            : null;

        $customerName = 'Khách vãng lai';

        if ($nguoiDung) {
            $customerName =
                $nguoiDung->getAttribute('HoTen')
                ?: $nguoiDung->getAttribute('TenND')
                ?: $nguoiDung->getAttribute('Email')
                ?: 'Khách hàng';
        }

        $visitorKey = $validated['visitor_key'] ?? null;

        // ==========================================
        // 3. TÌM CUỘC HỘI THOẠI
        // ==========================================

        $conversation = null;

        if (!empty($validated['conversation_uuid'])) {

            $query = ChatbotConversation::where(
                'conversation_uuid',
                $validated['conversation_uuid']
            );

            if ($customerCode !== null) {
                $query->where('customer_code', $customerCode);
            } else {
                $query->whereNull('customer_code');

                if ($visitorKey) {
                    $query->where('visitor_key', $visitorKey);
                }
            }

            $conversation = $query->first();
        }

        // Nếu chưa có UUID, lấy cuộc trò chuyện gần nhất của người dùng.
        if (!$conversation && $customerCode !== null) {
            $conversation = ChatbotConversation::where(
                'customer_code',
                $customerCode
            )
                ->orderByDesc('id')
                ->first();
        }
if (!$conversation && $customerCode === null && $visitorKey) {
            $conversation = ChatbotConversation::whereNull('customer_code')
                ->where('visitor_key', $visitorKey)
                ->orderByDesc('id')
                ->first();
        }

        // ==========================================
        // 3.5. GỌI PYTHON AI AGENT (NẾU BẬT)
        // ==========================================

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
        // Chỉ dùng Gemini khi Python Agent không trả lời được.
        if (empty($apiKey)) {
            return response()->json([
                'status' => false,
                'message' => 'Python AI Agent không phản hồi và chưa cấu hình API Gemini dự phòng.',
                'data' => null,
            ], 500);
        }

        // ==========================================
        // 4. LẤY DỮ LIỆU SẢN PHẨM TỪ DATABASE
        // ==========================================

        $san_phams = SanPham::with('tonKho')->get();

        $maSPList = $san_phams
            ->pluck('MaSP')
            ->filter()
            ->values();

        $chiTietMap = ChiTietSP::whereIn('MaSP', $maSPList)
            ->get()
            ->keyBy('MaSP');

        $productMap = [];
        $du_lieu = '';

        foreach ($san_phams as $san_pham) {

            $chi_tiet = $chiTietMap->get($san_pham->MaSP);

            // Tồn kho
            $soLuongTon = $san_pham->tonKho
                ? (int) $san_pham->tonKho->SoLuongTon
                : 0;

            $soLuongDangGiu = $san_pham->tonKho
                ? (int) $san_pham->tonKho->SoLuongDangGiu
                : 0;

            $soLuongCoTheBan = max(
                0,
                $soLuongTon - $soLuongDangGiu
            );

            // Thông số kỹ thuật
            $thongSoText = '';

            if ($chi_tiet && !empty($chi_tiet->ThongSo)) {

                $thongSoText = is_string($chi_tiet->ThongSo)
                    ? $chi_tiet->ThongSo
                    : json_encode(
                        $chi_tiet->ThongSo,
                        JSON_UNESCAPED_UNICODE
                    );
            }

            // Lưu sản phẩm để trả về Vue
            $productMap[(string) $san_pham->MaSP] = [
                'MaSP' => $san_pham->MaSP,
                'TenSP' => $san_pham->TenSP,
                'GiaBan' => (float) $san_pham->GiaBan,
                'HinhAnh' => $san_pham->HinhAnh,
'SoLuongTon' => $soLuongTon,
                'SoLuongCoTheBan' => $soLuongCoTheBan,
                'TrangThaiSP' => $san_pham->TrangThaiSP ?? 'DangBan',
            ];

            // Dữ liệu gửi Gemini
            $du_lieu .= "- Mã sản phẩm: {$san_pham->MaSP}\n";

            $du_lieu .= "- Tên sản phẩm: "
                . ($san_pham->TenSP ?? 'Chưa cập nhật') . "\n";

            $du_lieu .= "- Trạng thái: "
                . ($san_pham->TrangThaiSP ?? 'DangBan') . "\n";

            $du_lieu .= "- Giá bán: "
                . number_format(
                    (float) $san_pham->GiaBan,
                    0,
                    ',',
                    '.'
                )
                . " VNĐ\n";

            $du_lieu .= "- Số lượng tồn: {$soLuongTon}\n";

            $du_lieu .= "- Số lượng đang giữ: {$soLuongDangGiu}\n";

            $du_lieu .= "- Số lượng có thể bán: {$soLuongCoTheBan}";

            if ($soLuongCoTheBan <= 0) {
                $du_lieu .= " (HẾT HÀNG)";
            }

            $du_lieu .= "\n";

            if ($thongSoText !== '') {
                $du_lieu .= "- Thông số kỹ thuật: "
                    . $thongSoText . "\n";
            }

            $du_lieu .= "\n";
        }

        if ($du_lieu === '') {
            $du_lieu = 'Hiện tại cửa hàng chưa có dữ liệu sản phẩm.';
        }

        // ==========================================
        // 5. SYSTEM INSTRUCTION
        // ==========================================

        $systemInstruction = <<<PROMPT
Bạn là TechShop AI, nhân viên tư vấn khách hàng của cửa hàng TechShop.

NHIỆM VỤ:
Tư vấn laptop, máy tính PC, linh kiện và phụ kiện máy tính.
Hỗ trợ khách hàng chọn sản phẩm, so sánh sản phẩm và giải đáp thắc mắc.

PHONG CÁCH GIAO TIẾP:

- Nói chuyện tự nhiên, thân thiện và gần gũi như nhân viên bán hàng thật.
- Xưng em, gọi khách là anh/chị tùy ngữ cảnh.
- Trả lời bằng tiếng Việt tự nhiên, dễ hiểu.
- Không nói chuyện máy móc như robot.
- Không trình bày theo kiểu báo cáo dữ liệu.
- Không nhắc đến API, JSON, database hoặc dữ liệu hệ thống.
- Sử dụng emoji vừa phải.
- Câu hỏi đơn giản thì trả lời ngắn gọn.
- Câu hỏi tư vấn thì phân tích kỹ hơn.
- Không lặp lại câu chào ở mọi tin nhắn.

QUY TẮC TƯ VẤN:

1. Khi khách hỏi sản phẩm phù hợp ngân sách:
   - Chọn sản phẩm có giá phù hợp với ngân sách.
   - Ưu tiên sản phẩm còn hàng.
   - Phân tích sự phù hợp với mục đích sử dụng.
   - Nêu giá chính xác theo dữ liệu.

2. Khi khách hỏi so sánh:
   - So sánh giá bán.
   - So sánh thông số kỹ thuật.
   - Phân tích ưu điểm và hạn chế.
   - Đưa ra kết luận sản phẩm nào phù hợp hơn với nhu cầu.
   - Không được kết luận tùy tiện khi thiếu thông tin.

3. Khi khách hỏi tình trạng sản phẩm:
   - Dựa vào số lượng có thể bán.
- Nếu số lượng có thể bán bằng 0 thì phải nói rõ sản phẩm đang hết hàng.
   - Không được nhầm số lượng tồn với số lượng có thể bán.

4. Khi khách hỏi giá:
   - Sử dụng đúng giá bán trong dữ liệu.
   - Không tự giảm giá hoặc bịa chương trình khuyến mãi.

5. Khi khách hỏi về cấu hình:
   - Dựa trên thông số kỹ thuật được cung cấp.
   - Không tự suy đoán những thông số không có.

6. Tuyệt đối không tự bịa sản phẩm, mã sản phẩm, giá bán, thông số hoặc tồn kho.

7. Nếu không có sản phẩm phù hợp, hãy nói:
   "Hiện tại shop chưa có sản phẩm phù hợp với yêu cầu này ạ 😥"

8. Nếu khách chỉ chào hỏi hoặc trò chuyện thông thường:
   - Trả lời tự nhiên.
   - Không tự ý giới thiệu sản phẩm.
   - Không đưa sản phẩm vào danh sách đề xuất.

9. Nếu khách chưa nói rõ ngân sách hoặc nhu cầu:
   - Hỏi thêm một câu ngắn để hiểu nhu cầu.
   - Không tự suy đoán ngân sách.

QUY TẮC ĐỀ XUẤT SẢN PHẨM:

- Chỉ đề xuất sản phẩm có mã MaSP nằm trong dữ liệu được cung cấp.
- Mỗi lần đề xuất tối đa 3 sản phẩm.
- Không đề xuất sản phẩm không tồn tại.
- Nếu khách hỏi sản phẩm cụ thể nhưng sản phẩm đó hết hàng, phải nói rõ.
- Nếu không có sản phẩm phù hợp thì trả mảng rỗng.

ĐỊNH DẠNG ĐẦU RA:

Bắt buộc trả về DUY NHẤT một JSON hợp lệ.
Không sử dụng Markdown.
Không thêm nội dung bên ngoài JSON.

Cấu trúc:

{
    "reply": "Câu trả lời tự nhiên dành cho khách hàng",
    "recommended_ma_sp": ["mã sản phẩm 1", "mã sản phẩm 2"]
}

Lưu ý:
- reply chỉ chứa nội dung trả lời khách hàng.
- Không được đưa JSON vào bên trong reply.
- recommended_ma_sp là mảng mã sản phẩm chính xác.
- Nếu không đề xuất sản phẩm thì dùng [].
- Không tự tạo mã sản phẩm.

DỮ LIỆU SẢN PHẨM HIỆN CÓ CỦA TECHSHOP:

{$du_lieu}
PROMPT;

        // ==========================================
        // 6. LẤY LỊCH SỬ HỘI THOẠI
        // ==========================================

        $contents = [];

        if ($conversation) {

            $recentMessages = $conversation->messages()
                ->orderByDesc('id')
                ->limit(8)
                ->get()
                ->reverse();

            foreach ($recentMessages as $msg) {

                $contents[] = [
                    'role' => $msg->sender === 'user'
                        ? 'user'
                        : 'model',

                    'parts' => [
                        [
                            'text' => (string) $msg->content,
                        ],
                    ],
                ];
            }
        }

        // Tin nhắn hiện tại
        $contents[] = [
            'role' => 'user',
            'parts' => [
                [
                    'text' => $validated['message'],
                ],
            ],
        ];

        // ==========================================
        // 7. GỌI GEMINI API
        // ==========================================
$models = array_values(array_unique(array_filter([
            $model,
            $fallbackModel,
        ])));

        $payload = [
            'system_instruction' => [
                'parts' => [
                    [
                        'text' => $systemInstruction,
                    ],
                ],
            ],

            'contents' => $contents,

            'generationConfig' => [
                'temperature' => 0.65,
                'maxOutputTokens' => 1800,
                'responseMimeType' => 'application/json',
            ],
        ];

        $response = null;
        $modelUsed = null;

        foreach ($models as $currentModel) {

            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent";

            // Thử tối đa 2 lần trên mỗi model
            for ($attempt = 1; $attempt <= 2; $attempt++) {

                try {

                    $currentResponse = Http::timeout(60)
                        ->withHeaders([
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->post($endpoint, $payload);

                    $response = $currentResponse;

                    if ($currentResponse->successful()) {

                        $modelUsed = $currentModel;

                        break 2;
                    }

                    $status = $currentResponse->status();

                    Log::warning('Gemini API gặp lỗi', [
                        'model' => $currentModel,
                        'status' => $status,
                        'attempt' => $attempt,
                    ]);

                    // Lỗi cấu hình hoặc API key: không thử tiếp
                    if (in_array($status, [400, 401, 403])) {
                        break 2;
                    }

                    // Những lỗi có thể tạm thời
                    if (!in_array(
                        $status,
                        [408, 429, 500, 502, 503, 504]
                    )) {
                        break;
                    }

                    if ($attempt < 2) {
                        usleep(1200000 * $attempt);
                    }

                } catch (\Throwable $e) {

                    Log::warning('Không kết nối được Gemini', [
                        'model' => $currentModel,
                        'attempt' => $attempt,
                        'error' => $e->getMessage(),
                    ]);

                    if ($attempt < 2) {
                        usleep(1200000 * $attempt);
                    }
                }
            }
        }

        // ==========================================
        // 8. KIỂM TRA KẾT QUẢ GEMINI
        // ==========================================

        if (!$response || !$response->successful()) {

            Log::error('Gemini không thể trả lời', [
'status' => $response
                    ? $response->status()
                    : null,

                'body' => $response
                    ? $response->body()
                    : null,
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Trợ lý AI đang bận, anh/chị vui lòng thử lại sau nhé!',
                'data' => null,
            ], 502);
        }

        $rawText = trim((string) data_get(
            $response->json(),
            'candidates.0.content.parts.0.text',
            ''
        ));

        // Loại bỏ Markdown nếu Gemini tự thêm
        $rawText = preg_replace(
            '/^```(?:json)?\s*/i',
            '',
            $rawText
        );

        $rawText = preg_replace(
            '/\s*```$/',
            '',
            $rawText
        );

        $rawText = trim($rawText);

        // ==========================================
        // 9. PHÂN TÍCH JSON VÀ LẤY CÂU TRẢ LỜI
        // ==========================================

        $decoded = json_decode($rawText, true);

        // Nếu JSON không hợp lệ, thử trích riêng reply
        if (!is_array($decoded) || !isset($decoded['reply'])) {

            $decoded = null;

            if (preg_match(
                '/"reply"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/s',
                $rawText,
                $matches
            )) {

                $extractedReply = json_decode(
                    '"' . $matches[1] . '"'
                );

                if (
                    is_string($extractedReply)
                    && trim($extractedReply) !== ''
                ) {

                    $decoded = [
                        'reply' => $extractedReply,
                        'recommended_ma_sp' => [],
                    ];
                }
            }
        }

        // Chỉ lấy văn bản trả lời, không để JSON thô lọt xuống Vue
        if (
            is_array($decoded)
            && isset($decoded['reply'])
            && is_string($decoded['reply'])
            && trim($decoded['reply']) !== ''
        ) {

            $answer = trim($decoded['reply']);

        } elseif (
            $rawText !== ''
            && !str_starts_with($rawText, '{')
            && !str_starts_with($rawText, '[')
        ) {

            // Trường hợp Gemini trả văn bản thuần
            $answer = $rawText;

            $decoded = [
                'reply' => $answer,
                'recommended_ma_sp' => [],
            ];

        } else {

            Log::warning('Gemini trả về JSON không hợp lệ', [
                'model' => $modelUsed,
                'response' => $rawText,
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Em chưa xử lý được câu hỏi này, anh/chị thử hỏi lại giúp em nhé!',
                'data' => null,
            ], 502);
        }
// ==========================================
        // 10. LẤY DANH SÁCH SẢN PHẨM ĐỀ XUẤT
        // ==========================================

        $recommendedMaSpList = is_array(
            $decoded['recommended_ma_sp'] ?? null
        )
            ? array_slice(
                $decoded['recommended_ma_sp'],
                0,
                3
            )
            : [];

        $recommendedProducts = [];

        foreach ($recommendedMaSpList as $maSp) {

            $key = (string) $maSp;

            if (isset($productMap[$key])) {

                $recommendedProducts[] = $productMap[$key];
            }
        }

        // ==========================================
        // 11-13. LƯU LỊCH SỬ & TRẢ KẾT QUẢ VỀ VUE
        // ==========================================

        return $this->luuVaTraKetQua(
            $conversation,
            $validated,
            $answer,
            $recommendedProducts,
            $customerCode,
            $customerName,
            $visitorKey
        );
    }

    /**
     * LẤY LỊCH SỬ CHAT
     */
    public function history(Request $request)
    {
        $nguoiDung = $request->user('sanctum');

        $conversationUuid = $request->query('conversation_uuid');
        $visitorKey = $request->query('visitor_key');

        $conversation = null;

        // Ưu tiên tìm theo UUID
        if ($conversationUuid) {

            $query = ChatbotConversation::where(
                'conversation_uuid',
                $conversationUuid
            );

            if ($nguoiDung) {

                $query->where(
                    'customer_code',
                    (string) $nguoiDung->getKey()
                );

            } else {

                $query->whereNull('customer_code');

                if ($visitorKey) {
                    $query->where('visitor_key', $visitorKey);
                }
            }

            $conversation = $query->first();
        }

        // Nếu không truyền UUID, lấy cuộc hội thoại gần nhất
        if (!$conversation && $nguoiDung) {

            $conversation = ChatbotConversation::where(
                'customer_code',
                (string) $nguoiDung->getKey()
            )
                ->orderByDesc('id')
                ->first();
        }

        if (
            !$conversation
            && !$nguoiDung
            && $visitorKey
        ) {

            $conversation = ChatbotConversation::whereNull('customer_code')
                ->where('visitor_key', $visitorKey)
                ->orderByDesc('id')
                ->first();
        }

        if (!$conversation) {

            return response()->json([
                'status' => true,
                'conversation_uuid' => null,
                'data' => [],
            ]);
        }

        $messages = $conversation->messages()
            ->orderBy('id')
            ->get([
                'sender',
'content',
                'created_at',
            ]);

        return response()->json([
            'status' => true,
            'conversation_uuid' => $conversation->conversation_uuid,

            'data' => $messages->map(function ($message) {

                return [
                    'type' => $message->sender === 'user'
                        ? 'user'
                        : 'bot',

                    'text' => $message->content,

                    'created_at' => $message->created_at,
                ];

            })->values(),
        ]);
    }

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
            $ton = $sp->tonKho ? (int) $sp->tonKho->SoLuongTon : 0;
$giu = $sp->tonKho ? (int) $sp->tonKho->SoLuongDangGiu : 0;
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
}
