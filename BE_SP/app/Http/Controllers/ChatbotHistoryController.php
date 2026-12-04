<?php

namespace App\Http\Controllers;

use App\Models\ChatbotConversation;
use Illuminate\Http\Request;

class ChatbotHistoryController extends Controller
{
    // Danh sách cuộc hội thoại cho Admin
    public function index(Request $request)
    {
        $query = ChatbotConversation::query()
            ->withCount('messages')
            ->orderByRaw(
                'COALESCE(last_message_at, created_at) DESC'
            );

        // Tìm theo tên khách, mã khách hoặc nội dung tin nhắn cuối
        if ($request->filled('q')) {
            $keyword = $request->input('q');

            $query->where(function ($q) use ($keyword) {
                $q->where('customer_name', 'like', "%{$keyword}%")
                    ->orWhere('visitor_key', 'like', "%{$keyword}%")
                    ->orWhere('last_message', 'like', "%{$keyword}%");
            });
        }

        return response()->json([
            'status' => true,
            'data' => $query->paginate(10),
        ]);
    }

    // Xem toàn bộ tin nhắn trong một cuộc hội thoại
    public function show($id)
    {
        $conversation = ChatbotConversation::with([
            'messages' => function ($query) {
                $query->orderBy('id', 'asc');
            }
        ])->find($id);

        if (!$conversation) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy cuộc hội thoại',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $conversation,
        ]);
    }
}

