<?php

namespace App\Http\Controllers;

use App\Models\YeuCauBaoHanh;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class YeuCauBaoHanhAdminController extends Controller
{
    // Các quan hệ dùng chung
    private function quanHeBaoHanh()
    {
        return [
            'chiTietDonHang.sanPham:MaSP,TenSP,HinhAnh,ThuongHieu',
            'chiTietDonHang.donHang:MaDH,MaND,NgayDat,NgayGiao,TrangThaiDH',
            'chiTietDonHang.donHang.nguoiDung:MaND,HoTen,Email,SoDienThoai',
            'nhanVienXuLy:MaND,HoTen,Email',
        ];
    }

    // Kiểm tra quyền quản lý và nhân viên bán hàng
    private function kiemTraNhanVien()
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return [
                'error' => response()->json([
                    'status' => false,
                    'message' => 'Bạn cần đăng nhập.',
                ], 401),
            ];
        }

        if (!in_array((int) $user->MaQuyen, [1, 2], true)) {
            return [
                'error' => response()->json([
                    'status' => false,
                    'message' => 'Bạn không có quyền xử lý yêu cầu bảo hành.',
                ], 403),
            ];
        }

        return ['user' => $user];
    }

    // =============================================
    // 1. DANH SÁCH YÊU CẦU BẢO HÀNH
    // =============================================
    public function getData(Request $request)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $query = YeuCauBaoHanh::with($this->quanHeBaoHanh())
            ->orderByDesc('NgayYeuCau')
            ->orderByDesc('MaYCBH');

        // Lọc theo trạng thái
        if ($request->filled('TrangThai')) {
            $query->where('TrangThai', $request->TrangThai);
        }

        // Tìm kiếm theo tên sản phẩm hoặc khách hàng
        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);

            $query->where(function ($q) use ($keyword) {
                $q->where('TinhTrangLoi', 'like', '%' . $keyword . '%')
                    ->orWhereHas(
                        'chiTietDonHang.sanPham',
                        function ($sp) use ($keyword) {
                            $sp->where(
                                'TenSP',
                                'like',
                                '%' . $keyword . '%'
                            );
                        }
                    )
                    ->orWhereHas(
                        'chiTietDonHang.donHang.nguoiDung',
                        function ($nd) use ($keyword) {
                            $nd->where('HoTen', 'like', '%' . $keyword . '%')
                                ->orWhere('Email', 'like', '%' . $keyword . '%')
                                ->orWhere('SoDienThoai', 'like', '%' . $keyword . '%');
                        }
                    );
            });
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách yêu cầu bảo hành thành công.',
            'data' => $query->get(),
        ]);
    }

    // =============================================
    // 2. CHI TIẾT YÊU CẦU BẢO HÀNH
    // =============================================
    public function show($MaYCBH)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $yeuCau = YeuCauBaoHanh::with($this->quanHeBaoHanh())
            ->where('MaYCBH', $MaYCBH)
            ->first();

        if (!$yeuCau) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy yêu cầu bảo hành.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết yêu cầu bảo hành thành công.',
            'data' => $yeuCau,
        ]);
    }

    // =============================================
    // 3. LẬP BÁO GIÁ BẢO HÀNH
    // =============================================
    public function lapBaoGia(Request $request)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        $validated = $request->validate([
            'MaYCBH' => 'required|integer|min:1',

            'ChiPhiDuKien' => 'required|numeric|min:0|max:9999999999999.99',

            'GhiChuBaoGia' => 'nullable|string|max:5000',
        ], [
            'MaYCBH.required' => 'Vui lòng chọn yêu cầu bảo hành.',
            'ChiPhiDuKien.required' => 'Vui lòng nhập chi phí sửa chữa dự kiến.',
            'ChiPhiDuKien.numeric' => 'Chi phí sửa chữa phải là số.',
            'ChiPhiDuKien.min' => 'Chi phí sửa chữa không được nhỏ hơn 0.',
            'GhiChuBaoGia.max' => 'Ghi chú báo giá không được vượt quá 5000 ký tự.',
        ]);

        return DB::transaction(function () use ($validated, $user) {

            $yeuCau = YeuCauBaoHanh::where(
                'MaYCBH',
                $validated['MaYCBH']
            )
                ->lockForUpdate()
                ->first();

            if (!$yeuCau) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy yêu cầu bảo hành.',
                ], 404);
            }

            if ($yeuCau->TrangThai !== 'DangKiemTra') {
                return response()->json([
                    'status' => false,
                    'message' => 'Chỉ có thể lập báo giá sau khi đã tiếp nhận và kiểm tra sản phẩm.',
                ], 422);
            }

            if ($yeuCau->TyLeShopHoTroApDung === null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Yêu cầu chưa có tỷ lệ hỗ trợ bảo hành. Vui lòng kiểm tra chính sách lúc khách mua hàng.',
                ], 422);
            }

            $tyLeHoTro = (float) $yeuCau->TyLeShopHoTroApDung;

            if ($tyLeHoTro < 0 || $tyLeHoTro > 100) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tỷ lệ hỗ trợ bảo hành không hợp lệ.',
                ], 422);
            }

            // Chi phí sửa chữa trước khi trừ hỗ trợ
            $chiPhi = round((float) $validated['ChiPhiDuKien'], 2);

            // Số tiền cửa hàng hỗ trợ
            $tienShopHoTro = round(
                $chiPhi * $tyLeHoTro / 100,
                2
            );

            // Số tiền khách cần thanh toán
            $tienKhachTra = round(
                max(0, $chiPhi - $tienShopHoTro),
                2
            );

            $yeuCau->update([
                'ChiPhiDuKien' => $chiPhi,
                'SoTienShopHoTro' => $tienShopHoTro,
                'SoTienKhachTra' => $tienKhachTra,

                'GhiChuBaoGia' => $validated['GhiChuBaoGia'] ?? null,

                'NgayBaoGia' => now(),

                'TrangThai' => 'ChoKhachXacNhanBaoGia',

                'MaNDXuLy' => $user->MaND,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Lập báo giá bảo hành thành công. Vui lòng chờ khách hàng phản hồi.',

                'data' => $yeuCau->fresh()->load(
                    $this->quanHeBaoHanh()
                ),

                'ThongTinBaoGia' => [
                    'ChiPhiDuKien' => $chiPhi,
                    'TyLeShopHoTroApDung' => $tyLeHoTro,
                    'SoTienShopHoTro' => $tienShopHoTro,
                    'SoTienKhachTra' => $tienKhachTra,
                ],
            ]);
        });
    }

    // =============================================
    // 4. NHÂN VIÊN XÁC NHẬN ĐÃ NHẬN ĐƯỢC THANH TOÁN
    // =============================================
    public function xacNhanThanhToan(Request $request)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        $validated = $request->validate([
            'MaYCBH' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($validated, $user) {

            $yeuCau = YeuCauBaoHanh::where(
                'MaYCBH',
                $validated['MaYCBH']
            )
                ->lockForUpdate()
                ->first();

            if (!$yeuCau) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy yêu cầu bảo hành.',
                ], 404);
            }

            if ($yeuCau->TrangThai !== 'ChoXacNhanThanhToan') {
                return response()->json([
                    'status' => false,
                    'message' => 'Yêu cầu chưa có thông tin thanh toán cần xác nhận.',
                ], 422);
            }

            if ((float) $yeuCau->SoTienKhachTra <= 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Yêu cầu này không phát sinh số tiền khách phải thanh toán.',
                ], 422);
            }

            if (!$yeuCau->PhuongThucThanhToan) {
                return response()->json([
                    'status' => false,
                    'message' => 'Chưa có phương thức thanh toán do khách cung cấp.',
                ], 422);
            }

            $yeuCau->update([
                'TrangThai' => 'DaThanhToan',
                'NgayThanhToan' => now(),
                'MaNDXuLy' => $user->MaND,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Đã xác nhận thanh toán bảo hành.',
                'data' => $yeuCau->fresh()->load(
                    $this->quanHeBaoHanh()
                ),
            ]);
        });
    }

    // =============================================
    // 5. CẬP NHẬT TIẾN ĐỘ XỬ LÝ BẢO HÀNH
    // =============================================
    public function updateStatus(Request $request)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        $validated = $request->validate([
            'MaYCBH' => 'required|integer|min:1',
            'TrangThai' => 'required|string|max:50',
            'LyDoTuChoi' => 'nullable|string|max:255',
            'KetQuaXuLy' => 'nullable|string|max:5000',
        ], [
            'MaYCBH.required' => 'Vui lòng chọn yêu cầu bảo hành.',
            'TrangThai.required' => 'Vui lòng chọn trạng thái mới.',
            'LyDoTuChoi.max' => 'Lý do từ chối không được vượt quá 255 ký tự.',
            'KetQuaXuLy.max' => 'Kết quả xử lý không được vượt quá 5000 ký tự.',
        ]);

        return DB::transaction(function () use ($validated, $user) {

            $yeuCau = YeuCauBaoHanh::where(
                'MaYCBH',
                $validated['MaYCBH']
            )
                ->lockForUpdate()
                ->first();

            if (!$yeuCau) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy yêu cầu bảo hành.',
                ], 404);
            }

            // Luồng trạng thái hợp lệ
            $luongTrangThai = [
                'ChoXacNhan' => [
                    'DaXacNhan',
                    'TuChoi'
                ],

                'DaXacNhan' => [
                    'ChoKhachGuiHang',
                    'DaNhanHang',
                    'TuChoi'
                ],

                'ChoKhachGuiHang' => [
                    'DangVanChuyenVeShop',
                    'DaNhanHang',
                    'TuChoi'
                ],

                'DangVanChuyenVeShop' => [
                    'DaNhanHang'
                ],

                'DaNhanHang' => [
                    'DangKiemTra',
                    'TuChoi'
                ],

                'DangKiemTra' => [
                    'TuChoi'
                ],

                'ChoBaoHanh' => [
                    'DangBaoHanh'
                ],

                'DaThanhToan' => [
                    'DangBaoHanh'
                ],

                'DangBaoHanh' => [
                    'HoanTatBaoHanh'
                ],

                'HoanTatBaoHanh' => [
                    'DangVanChuyenTraKhach'
                ],

                'KhachTuChoiBaoGia' => [
                    'DangVanChuyenTraKhach'
                ],

                'TuChoi' => [
                    'DangVanChuyenTraKhach'
                ],

                'DangVanChuyenTraKhach' => [
                    'DaGiaoLaiKhach'
                ],

                'DaGiaoLaiKhach' => [
                    'HoanThanh'
                ],
            ];

            $trangThaiHienTai = $yeuCau->TrangThai;
            $trangThaiMoi = $validated['TrangThai'];

            if (
                !isset($luongTrangThai[$trangThaiHienTai]) ||
                !in_array(
                    $trangThaiMoi,
                    $luongTrangThai[$trangThaiHienTai],
                    true
                )
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không thể chuyển trạng thái theo trình tự xử lý bảo hành.',
                    'TrangThaiHienTai' => $trangThaiHienTai,
                    'TrangThaiDuocPhep' =>
                        $luongTrangThai[$trangThaiHienTai] ?? [],
                ], 422);
            }

            // Nếu từ chối phải có lý do
            if (
                $trangThaiMoi === 'TuChoi' &&
                empty(trim($validated['LyDoTuChoi'] ?? ''))
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'Vui lòng nhập lý do từ chối bảo hành.',
                ], 422);
            }

            // Khi hoàn tất sửa chữa phải có kết quả
            if (
                $trangThaiMoi === 'HoanTatBaoHanh' &&
                empty(trim($validated['KetQuaXuLy'] ?? ''))
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'Vui lòng nhập kết quả sửa chữa/bảo hành.',
                ], 422);
            }

            $capNhat = [
                'TrangThai' => $trangThaiMoi,
                'MaNDXuLy' => $user->MaND,
            ];

            // Ghi nhận ngày cửa hàng thực sự nhận sản phẩm
            if (
                $trangThaiMoi === 'DaNhanHang' &&
                !$yeuCau->NgayTiepNhan
            ) {
                $capNhat['NgayTiepNhan'] = now();
            }

            // Ghi nhận ngày hoàn tất sửa chữa
            if ($trangThaiMoi === 'HoanTatBaoHanh') {
                $capNhat['NgayHoanTat'] = now();
                $capNhat['KetQuaXuLy'] = trim(
                    $validated['KetQuaXuLy']
                );
            }

            // Ghi nhận ngày giao lại sản phẩm cho khách
            if ($trangThaiMoi === 'DaGiaoLaiKhach') {
                $capNhat['NgayGiaoLai'] = now();
            }

            if ($trangThaiMoi === 'TuChoi') {
                $capNhat['LyDoTuChoi'] = trim(
                    $validated['LyDoTuChoi']
                );
            }

            $yeuCau->update($capNhat);

            return response()->json([
                'status' => true,
                'message' => 'Cập nhật trạng thái bảo hành thành công.',
                'data' => $yeuCau->fresh()->load(
                    $this->quanHeBaoHanh()
                ),
            ]);
        });
    }
}