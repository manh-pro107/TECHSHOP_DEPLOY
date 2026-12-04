<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLoginMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = $request->user('sanctum');

        // Kiểm tra đăng nhập
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để thực hiện chức năng này'
            ], 401);
        }

        // Kiểm tra tài khoản có bị khóa không
        if ($user->TrangThai !== 'HoatDong') {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản đã bị khóa'
            ], 403);
        }

        return $next($request);
    }
}
