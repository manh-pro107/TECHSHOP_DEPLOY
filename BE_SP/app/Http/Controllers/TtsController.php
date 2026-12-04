<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TtsController extends Controller
{
    public function speak(Request $request)
    {
        $data = $request->validate([
            'text' => 'required|string|max:1500',
        ]);

        $text  = trim($data['text']);
        $key   = config('services.gemini.api_key');
        $model = config('services.gemini.tts_model', 'gemini-3.1-flash-tts-preview');
        $voice = config('services.gemini.tts_voice', 'Achernar');

        if (!$key) {
            return response()->json(['status' => false, 'message' => 'Thiếu API key'], 500);
        }

        // Câu lệnh phong cách: giọng nữ vui vẻ, dễ thương
        $prompt = "Bạn là một cô nhân viên tư vấn trẻ, giọng nữ miền Nam hoặc Bắc tự nhiên, "
    . "nói chuyện vui vẻ, ngọt ngào, dễ thương như đang trò chuyện với bạn bè. "
    . "Ngắt nghỉ tự nhiên theo dấu câu, nhấn nhá cảm xúc, không đọc đều đều như robot. "
    . "Hãy đọc đoạn sau: " . $text;

        // Cache để câu giống nhau không tốn thêm quota
        $cacheKey = 'tts_' . md5($model . $voice . $text);

        $wav = Cache::remember($cacheKey, now()->addDay(), function () use ($key, $model, $voice, $prompt) {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout(60)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'responseModalities' => ['AUDIO'],
                        'speechConfig' => [
                            'voiceConfig' => [
                                'prebuiltVoiceConfig' => ['voiceName' => $voice],
                            ],
                        ],
                    ],
                ]);

            if (!$response->successful()) {
                Log::error('Gemini TTS lỗi', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return null;
            }

            $b64 = data_get($response->json(), 'candidates.0.content.parts.0.inlineData.data');
            if (!$b64) {
                Log::error('Gemini TTS không có audio', ['body' => $response->body()]);
                return null;
            }

            // Gemini trả PCM thô (24kHz, mono, 16-bit) -> bọc thành WAV để trình duyệt phát được
            return $this->pcmToWav(base64_decode($b64));
        });

        if (!$wav) {
            Cache::forget($cacheKey);
            return response()->json(['status' => false, 'message' => 'Không tạo được giọng đọc'], 502);
        }

        return response($wav, 200, [
            'Content-Type'   => 'audio/wav',
            'Content-Length' => strlen($wav),
        ]);
    }

    private function pcmToWav(string $pcm, int $rate = 24000, int $channels = 1, int $bits = 16): string
    {
        $byteRate   = $rate * $channels * $bits / 8;
        $blockAlign = $channels * $bits / 8;
        $len        = strlen($pcm);

        return 'RIFF' . pack('V', 36 + $len) . 'WAVE'
            . 'fmt ' . pack('VvvVVvv', 16, 1, $channels, $rate, $byteRate, $blockAlign, $bits)
            . 'data' . pack('V', $len) . $pcm;
    }
}