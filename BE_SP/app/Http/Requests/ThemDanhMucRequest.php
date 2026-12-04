<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ThemDanhMucRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'TenDM' => 'required|string|min:2|max:100|unique:danh_mucs,TenDM',
            'MoTa' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'TenDM.required' => 'Tên danh mục không được để trống',
            'TenDM.string' => 'Tên danh mục phải là chuỗi ký tự',
            'TenDM.min' => 'Tên danh mục phải có ít nhất :min ký tự',
            'TenDM.max' => 'Tên danh mục không được vượt quá :max ký tự',
            'TenDM.unique' => 'Tên danh mục đã tồn tại',
            'MoTa.string' => 'Mô tả phải là chuỗi ký tự',
            'MoTa.max' => 'Mô tả không được vượt quá :max ký tự',
        ];
    }
}






