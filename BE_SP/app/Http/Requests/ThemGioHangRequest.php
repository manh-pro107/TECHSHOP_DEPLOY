<?php



namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ThemGioHangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'MaSP'    => 'required|integer|exists:san_phams,MaSP',
            'SoLuong' => 'required|integer|min:1',
            'MauSac'  => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'MaSP.required' => 'Mã sản phẩm không được để trống',
            'MaSP.integer'  => 'Mã sản phẩm phải là số nguyên',
            'MaSP.exists'   => 'Sản phẩm không tồn tại',

            'SoLuong.required' => 'Số lượng không được để trống',
            'SoLuong.integer'  => 'Số lượng phải là số nguyên',
            'SoLuong.min'      => 'Số lượng phải lớn hơn 0',

            'MauSac.string' => 'Màu sắc không hợp lệ',
            'MauSac.max'    => 'Tên màu sắc không được vượt quá 100 ký tự',
        ];
    }
}
