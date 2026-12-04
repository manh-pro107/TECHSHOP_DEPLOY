<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadMinhChungController extends Controller
{
    public function upload(Request $request)
    {
        // Kiểm tra dữ liệu ảnh
        $validated = $request->validate([
            'files' => 'required|array|min:1|max:10',
            'files.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'files.required' => 'Vui lòng chọn ít nhất một ảnh minh chứng.',
            'files.max' => 'Mỗi yêu cầu chỉ được tải tối đa 10 ảnh.',
            'files.*.image' => 'Tệp tải lên phải là hình ảnh.',
            'files.*.mimes' => 'Chỉ chấp nhận JPG, JPEG, PNG hoặc WEBP.',
            'files.*.max' => 'Mỗi ảnh không được vượt quá 5MB.',
        ]);

        $storedPaths = [];

        try {
            foreach ($validated['files'] as $file) {

                // Lưu ảnh vào storage/app/public/minh-chung
                $path = $file->store('minh-chung', 'public');

                if (!$path) {
                    throw new \RuntimeException(
                        'Không thể lưu ảnh minh chứng.'
                    );
                }

                $storedPaths[] = $path;
            }

            // Tạo URL cho từng ảnh
            $urls = [];

                foreach ($storedPaths as $path) {
                    $urls[] = asset('storage/' . $path);
                }

            return response()->json([
                'status' => true,
                'message' => 'Tải ảnh minh chứng thành công.',
                'data' => [
                    'urls' => $urls
                ]
            ], 201);

        } catch (\Throwable $e) {

            // Nếu lỗi giữa chừng thì xóa các ảnh đã lưu
            if (!empty($storedPaths)) {
                Storage::disk('public')->delete($storedPaths);
            }

            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Không thể tải ảnh minh chứng lên máy chủ.'
            ], 500);
        }
    }
}