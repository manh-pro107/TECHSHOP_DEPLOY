<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HuyDonHangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Kiểm tra mã đơn hàng khi hủy
    public function rules(): array
    {
        return [
            'id' => 'required|integer|exists:don_hangs,MaDH',
            'LyDoHuy' => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'Mã đơn hàng không được để trống',
            'id.integer'  => 'Mã đơn hàng phải là số nguyên',
            'id.exists'   => 'Đơn hàng không tồn tại',

            'LyDoHuy.required' => 'Vui lòng chọn lý do hủy đơn.',
            'LyDoHuy.string' => 'Lý do hủy phải là văn bản.',
            'LyDoHuy.max' => 'Lý do hủy không được vượt quá 255 ký tự.',
        ];
    }
}