<?php


namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ThemChiTietSanPhamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'MaSP' => 'required|integer|exists:san_phams,MaSP|unique:chi_tiet_s_p_s,MaSP',
            'ThongSo' => 'nullable|array',
            'MoTaChiTiet' => 'nullable|string',
            'HinhAnhChiTiet' => 'nullable|array',

            // Danh sách màu sắc
            'MauSac' => 'nullable|array',
            'MauSac.*' => 'array',
            'MauSac.*.TenMau' => 'required|string|max:100',
            'MauSac.*.HinhAnh' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'MaSP.required' => 'Mã sản phẩm không được để trống',
            'MaSP.integer' => 'Mã sản phẩm phải là số nguyên',
            'MaSP.exists' => 'Sản phẩm không tồn tại',
            'MaSP.unique' => 'Sản phẩm đã có chi tiết',

            'ThongSo.array' => 'Thông số phải có dạng danh sách',
            'MoTaChiTiet.string' => 'Mô tả chi tiết phải là chuỗi ký tự',
            'HinhAnhChiTiet.array' => 'Hình ảnh chi tiết phải có dạng danh sách',

            'MauSac.array' => 'Danh sách màu sắc không hợp lệ',
            'MauSac.*.array' => 'Thông tin từng màu sắc không hợp lệ',
            'MauSac.*.TenMau.required' => 'Tên màu không được để trống',
            'MauSac.*.TenMau.string' => 'Tên màu phải là chuỗi ký tự',
            'MauSac.*.TenMau.max' => 'Tên màu không được vượt quá 100 ký tự',
            'MauSac.*.HinhAnh.string' => 'Đường dẫn hình ảnh màu không hợp lệ',
            'MauSac.*.HinhAnh.max' => 'Đường dẫn hình ảnh màu không được vượt quá 255 ký tự',
        ];
    }
}
