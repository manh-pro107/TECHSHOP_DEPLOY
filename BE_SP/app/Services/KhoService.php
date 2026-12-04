<?php

namespace App\Services;


use App\Models\PhieuXuatNhap;
use InvalidArgumentException;

/**
 * Service xử lý ghi nhận biến động kho.
 *
 * Dùng chung cho:
 * - Nhập kho thủ công.
 * - Xuất kho thủ công.
 * - Bán hàng.
 * - Hủy đơn hàng.
 * - Xuất sản phẩm đổi cho khách.
 * - Nhập lại hàng đổi trả sau khi kiểm tra đạt.
 *
 * Lưu ý:
 * Service này chỉ ghi nhận phiếu nhập/xuất.
 * Việc cộng/trừ tồn kho phải được thực hiện tại nghiệp vụ gọi Service.
 * Cả hai thao tác phải nằm trong cùng DB::transaction().
 */
class KhoService
{
    /**
     * Ghi nhận một phiếu nhập hoặc xuất kho.
     *
     * @param array $duLieu
     * @return PhieuXuatNhap
     */
    public function ghiNhanBienDong(array $duLieu): PhieuXuatNhap
    {
        // 1. Kiểm tra mã sản phẩm.
        $maSP = (int) ($duLieu['MaSP'] ?? 0);

        if ($maSP <= 0) {
            throw new InvalidArgumentException(
                'Mã sản phẩm không hợp lệ.'
            );
        }

        // 2. Kiểm tra mã kho.
        // Hệ thống hiện sử dụng kho mặc định MaKho = 1.
        $maKho = (int) ($duLieu['MaKho'] ?? 1);

        if ($maKho <= 0) {
            throw new InvalidArgumentException(
                'Mã kho không hợp lệ.'
            );
        }

        // 3. Kiểm tra loại phiếu.
        $loaiPhieu = strtoupper(
            trim((string) ($duLieu['LoaiPhieu'] ?? ''))
        );

        if (!in_array($loaiPhieu, ['NHAP', 'XUAT'], true)) {
            throw new InvalidArgumentException(
                'Loại phiếu kho chỉ được là NHAP hoặc XUAT.'
            );
        }

        // 4. Kiểm tra số lượng.
        $soLuong = (int) ($duLieu['SoLuong'] ?? 0);

        if ($soLuong < 1) {
            throw new InvalidArgumentException(
                'Số lượng ghi phiếu phải lớn hơn 0.'
            );
        }

        // 5. Tạo phiếu nhập/xuất.
        return PhieuXuatNhap::create([
            'MaKho' => $maKho,
            'MaSP' => $maSP,
            'LoaiPhieu' => $loaiPhieu,
            'SoLuong' => $soLuong,

            'LyDo' => $duLieu['LyDo'] ?? null,

            'NgayLap' => $duLieu['NgayLap'] ?? now(),

            // Thông tin liên kết nghiệp vụ.
            'MaND' => $duLieu['MaND'] ?? null,
            'MaDH' => $duLieu['MaDH'] ?? null,
            'MaYCDT' => $duLieu['MaYCDT'] ?? null,
        ]);
    }

    /**
     * Tính số lượng thực tế có thể sử dụng.
     *
     * Công thức:
     * Số lượng khả dụng = Số lượng tồn - Số lượng đang giữ.
     */
    public function soLuongKhaDung(
        int $soLuongTon,
        int $soLuongDangGiu
    ): int {
        return max(0, $soLuongTon - $soLuongDangGiu);
    }
}
