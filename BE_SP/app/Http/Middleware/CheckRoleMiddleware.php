<?php

namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        $user = $request->user('sanctum');

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập'
            ], 401);
        }

        // Kiểm tra tài khoản bị khóa
        if ($user->TrangThai !== 'HoatDong') {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản đã bị khóa'
            ], 403);
        }

        // Kiểm tra vai trò
        if (!in_array((string) $user->MaQuyen, $roles, true)) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền thực hiện chức năng này'
            ], 403);
        }

        return $next($request);
    }
}