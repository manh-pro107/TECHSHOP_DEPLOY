<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NhapKhoRequest extends FormRequest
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
            'LyDo'    => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'MaSP.required'    => 'Mã sản phẩm không được để trống',
            'MaSP.integer'     => 'Mã sản phẩm phải là số nguyên',
            'MaSP.exists'      => 'Sản phẩm không tồn tại',

            'SoLuong.required' => 'Số lượng nhập không được để trống',
            'SoLuong.integer'  => 'Số lượng nhập phải là số nguyên',
            'SoLuong.min'      => 'Số lượng nhập phải lớn hơn 0',

            'LyDo.string'      => 'Lý do phải là chuỗi ký tự',
            'LyDo.max'         => 'Lý do không được vượt quá :max ký tự',
        ];
    }
}