<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SuaSanPhamRequest extends FormRequest
{
    // Cho phép thực hiện request
    public function authorize(): bool
    {
        return true;
    }

    // Kiểm tra dữ liệu khi sửa sản phẩm
    public function rules(): array
    {
        return [
            'MaSP'        => 'required|integer|exists:san_phams,MaSP',
            'TenSP'       => 'required|string|max:255',
            'HinhAnh'     => 'nullable|string|max:255',
            'GiaBan'      => 'required|numeric|min:0',
            'SoLuongTon'  => 'required|integer|min:0',
            'TrangThaiSP' => 'nullable|string|max:30',
            'MaDM'        => 'required|integer|exists:danh_mucs,MaDM',
            'ThongSo'         => 'sometimes|nullable|array',
            'MoTaChiTiet'     => 'sometimes|nullable|string',
            'HinhAnhChiTiet'  => 'sometimes|nullable|array',

            // Thương hiệu: không gửi trường thì giữ nguyên dữ liệu đang có.
            'ThuongHieu'    => 'nullable|string|max:100',
            'AnhThuongHieu' => 'nullable|string|max:255',

            // Chính sách bảo hành: có thể bỏ trống cả 3 để xóa chính sách.
            // Nếu gửi một trường có giá trị thì phải gửi đủ cả 3 trường.
            'ThoiHanBaoHanhThang' => 'nullable|integer|min:1|max:65535|required_with:ThoiHanMienPhiThang,TyLeShopHoTro',
            'ThoiHanMienPhiThang' => 'nullable|integer|min:0|max:65535|required_with:ThoiHanBaoHanhThang,TyLeShopHoTro',
            'TyLeShopHoTro'       => 'nullable|numeric|min:0|max:100|required_with:ThoiHanBaoHanhThang,ThoiHanMienPhiThang',
        ];
    }

    // Kiểm tra quan hệ giữa tổng thời hạn và thời hạn miễn phí
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $cacTruongBaoHanh = [
                'ThoiHanBaoHanhThang',
                'ThoiHanMienPhiThang',
                'TyLeShopHoTro',
            ];

            $duLieuGuiLen = $this->all();
            $coGuiTruongBaoHanh = false;

            foreach ($cacTruongBaoHanh as $truong) {
                if (array_key_exists($truong, $duLieuGuiLen)) {
                    $coGuiTruongBaoHanh = true;
                    break;
                }
            }

            // Không gửi trường nào: giữ nguyên chính sách hiện tại.
            // Đã gửi một trường: phải gửi đủ cả 3, kể cả khi muốn xóa bằng null.
            if ($coGuiTruongBaoHanh) {
                foreach ($cacTruongBaoHanh as $truong) {
                    if (!array_key_exists($truong, $duLieuGuiLen)) {
                        $validator->errors()->add(
                            $truong,
                            'Khi cập nhật chính sách bảo hành, vui lòng gửi đủ cả 3 trường.'
                        );
                    }
                }
            }

            $tongThang = $this->input('ThoiHanBaoHanhThang');
            $mienPhiThang = $this->input('ThoiHanMienPhiThang');

            if (
                is_numeric($tongThang) &&
                is_numeric($mienPhiThang) &&
                (int) $mienPhiThang > (int) $tongThang
            ) {
                $validator->errors()->add(
                    'ThoiHanMienPhiThang',
                    'Thời hạn miễn phí không được lớn hơn tổng thời hạn bảo hành.'
                );
            }
        });
    }

    // Thông báo lỗi bằng tiếng Việt
    public function messages(): array
    {
        return [
            'MaSP.required'       => 'Mã sản phẩm không được để trống',
            'MaSP.integer'        => 'Mã sản phẩm phải là số nguyên',
            'MaSP.exists'         => 'Sản phẩm không tồn tại',

            'TenSP.required'      => 'Tên sản phẩm không được để trống',
            'TenSP.string'        => 'Tên sản phẩm phải là chuỗi ký tự',
            'TenSP.max'           => 'Tên sản phẩm không được vượt quá :max ký tự',

            'HinhAnh.string'      => 'Hình ảnh phải là chuỗi ký tự',
            'HinhAnh.max'         => 'Hình ảnh không được vượt quá :max ký tự',

            'GiaBan.required'     => 'Giá bán không được để trống',
            'GiaBan.numeric'      => 'Giá bán phải là số',
            'GiaBan.min'          => 'Giá bán không được nhỏ hơn 0',

            'SoLuongTon.required' => 'Số lượng tồn không được để trống',
            'SoLuongTon.integer'  => 'Số lượng tồn phải là số nguyên',
            'SoLuongTon.min'      => 'Số lượng tồn không được nhỏ hơn 0',

            'TrangThaiSP.string'  => 'Trạng thái sản phẩm phải là chuỗi ký tự',
            'TrangThaiSP.max'     => 'Trạng thái sản phẩm không được vượt quá :max ký tự',

            'MaDM.required'       => 'Mã danh mục không được để trống',
            'MaDM.integer'        => 'Mã danh mục phải là số nguyên',
            'MaDM.exists'         => 'Danh mục không tồn tại',

            'ThuongHieu.string' => 'Thương hiệu phải là chuỗi ký tự',
            'ThuongHieu.max'    => 'Tên thương hiệu không được vượt quá :max ký tự',
            'AnhThuongHieu.string' => 'Ảnh thương hiệu phải là đường dẫn hoặc URL dạng chuỗi',
            'AnhThuongHieu.max'    => 'Đường dẫn ảnh thương hiệu không được vượt quá :max ký tự',

            'ThoiHanBaoHanhThang.integer' => 'Thời hạn bảo hành phải là số nguyên tháng',
            'ThoiHanBaoHanhThang.min'     => 'Thời hạn bảo hành phải lớn hơn 0 tháng',
            'ThoiHanBaoHanhThang.max'     => 'Thời hạn bảo hành vượt quá giới hạn cho phép',
            'ThoiHanBaoHanhThang.required_with' => 'Vui lòng nhập đủ thời hạn bảo hành, thời hạn miễn phí và tỷ lệ shop hỗ trợ.',

            'ThoiHanMienPhiThang.integer' => 'Thời hạn miễn phí phải là số nguyên tháng',
            'ThoiHanMienPhiThang.min'     => 'Thời hạn miễn phí không được nhỏ hơn 0',
            'ThoiHanMienPhiThang.max'     => 'Thời hạn miễn phí vượt quá giới hạn cho phép',
            'ThoiHanMienPhiThang.required_with' => 'Vui lòng nhập đủ thời hạn bảo hành, thời hạn miễn phí và tỷ lệ shop hỗ trợ.',

            'TyLeShopHoTro.numeric' => 'Tỷ lệ shop hỗ trợ phải là số',
            'TyLeShopHoTro.min'     => 'Tỷ lệ shop hỗ trợ không được nhỏ hơn 0%',
            'TyLeShopHoTro.max'     => 'Tỷ lệ shop hỗ trợ không được lớn hơn 100%',
            'TyLeShopHoTro.required_with' => 'Vui lòng nhập đủ thời hạn bảo hành, thời hạn miễn phí và tỷ lệ shop hỗ trợ.',
        ];
    }
}
