<?php

namespace App\Http\Controllers;

use App\Models\YeuCauDoiTra;
use App\Models\SanPham;
use App\Models\TonKho;
use App\Services\KhoService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class YeuCauDoiTraAdminController extends Controller
{
    // =============================================
    // KIỂM TRA QUYỀN QUẢN LÝ VÀ NHÂN VIÊN BÁN HÀNG
    // =============================================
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
                    'message' => 'Bạn không có quyền xử lý yêu cầu đổi trả.',
                ], 403),
            ];
        }

        return ['user' => $user];
    }

    // =============================================
    // QUAN HỆ DÙNG KHI TRẢ DỮ LIỆU
    // =============================================
    private function quanHeDoiTra()
    {
        return [
            'chiTietDonHang.sanPham:MaSP,TenSP,HinhAnh,ThuongHieu,TrangThaiSP',
            'chiTietDonHang.donHang:MaDH,MaND,NgayDat,NgayGiao,TrangThaiDH',
            'chiTietDonHang.donHang.nguoiDung:MaND,HoTen,Email,SoDienThoai',
            'sanPhamDoi:MaSP,TenSP,HinhAnh,GiaBan,TrangThaiSP',
        ];
    }

    // =============================================
    // 1. DANH SÁCH YÊU CẦU ĐỔI TRẢ
    // =============================================
    public function getData(Request $request)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $query = YeuCauDoiTra::with(
            $this->quanHeDoiTra()
        )
            ->orderByDesc('NgayYeuCau')
            ->orderByDesc('MaYCDT');

        if ($request->filled('TrangThai')) {
            $query->where('TrangThai', $request->TrangThai);
        }

        if ($request->filled('LoaiYeuCau')) {
            $query->where('LoaiYeuCau', $request->LoaiYeuCau);
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);

            $query->where(function ($q) use ($keyword) {

                $q->where(
                    'LyDoYeuCau',
                    'like',
                    '%' . $keyword . '%'
                )
                    ->orWhere(
                        'MoTaChiTiet',
                        'like',
                        '%' . $keyword . '%'
                    )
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
                            $nd->where(
                                'HoTen',
                                'like',
                                '%' . $keyword . '%'
                            )
                                ->orWhere(
                                    'Email',
                                    'like',
                                    '%' . $keyword . '%'
                                )
                                ->orWhere(
                                    'SoDienThoai',
                                    'like',
                                    '%' . $keyword . '%'
                                );
                        }
                    );
            });
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách yêu cầu đổi trả thành công.',
            'data' => $query->get(),
        ]);
    }

    // =============================================
    // 2. CHI TIẾT YÊU CẦU ĐỔI TRẢ
    // =============================================
    public function show($MaYCDT)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $yeuCau = YeuCauDoiTra::with(
            $this->quanHeDoiTra()
        )
            ->where('MaYCDT', $MaYCDT)
            ->first();

        if (!$yeuCau) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy yêu cầu đổi trả.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết yêu cầu đổi trả thành công.',
            'data' => $yeuCau,
        ]);
    }

    // =============================================
    // 3. CẬP NHẬT TRẠNG THÁI YÊU CẦU ĐỔI TRẢ
    // =============================================
    public function updateStatus(
        Request $request,
        KhoService $khoService
    ) {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        // Lấy tài khoản nhân viên đang đăng nhập.
        $user = $ketQua['user'];

        $validated = $request->validate([
            'MaYCDT' => 'required|integer|min:1',
            'TrangThai' => 'required|string|max:50',
            'LyDoTuChoi' => 'nullable|string|max:255',
        ], [
            'MaYCDT.required' => 'Vui lòng chọn yêu cầu đổi trả.',
            'TrangThai.required' => 'Vui lòng chọn trạng thái.',
            'LyDoTuChoi.max' => 'Lý do từ chối không được vượt quá 255 ký tự.',
        ]);

        return DB::transaction(function () use (
            $validated,
            $khoService,
            $user
        ) {

            $yeuCau = YeuCauDoiTra::where(
                'MaYCDT',
                $validated['MaYCDT']
            )
                ->lockForUpdate()
                ->first();

            if (!$yeuCau) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy yêu cầu đổi trả.',
                ], 404);
            }

            $trangThaiHienTai = $yeuCau->TrangThai;
            $trangThaiYeuCau = $validated['TrangThai'];

            // =====================================
            // LUỒNG TRẠNG THÁI ĐỔI TRẢ
            // =====================================

            $luongTrangThai = [

                'ChoXacNhan' => [
                    'DaXacNhan',
                    'TuChoi',
                ],

                'DaXacNhan' => [
                    'ChoKhachGuiHang',
                    'DaNhanHang',
                    'TuChoi',
                ],

                'ChoKhachGuiHang' => [
                    'DangVanChuyenVeShop',
                    'DaNhanHang',
                    'TuChoi',
                ],

                'DangVanChuyenVeShop' => [
                    'DaNhanHang',
                ],

                'DaNhanHang' => [
                    'DangKiemTra',
                ],

                'DangKiemTra' => [
                    'DangXuLy',
                    'TuChoi',
                ],

                'DangXuLy' => [
                    'DangVanChuyenHangDoi',
                    'TuChoi',
                ],

                'DangVanChuyenHangDoi' => [
                    'DaGiaoHangDoi',
                ],

                'DaGiaoHangDoi' => [
                    'HoanThanh',
                ],

                'DaHoanTien' => [
                    'HoanThanh',
                ],

                'DangVanChuyenTraKhach' => [
                    'DaGiaoLaiKhach',
                ],

                'DaGiaoLaiKhach' => [
                    'HoanThanh',
                ],
            ];

            if (
                !isset($luongTrangThai[$trangThaiHienTai]) ||
                !in_array(
                    $trangThaiYeuCau,
                    $luongTrangThai[$trangThaiHienTai],
                    true
                )
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không thể chuyển trạng thái theo trình tự xử lý đổi trả.',
                    'TrangThaiHienTai' => $trangThaiHienTai,
                    'TrangThaiDuocPhep' =>
                        $luongTrangThai[$trangThaiHienTai] ?? [],
                ], 422);
            }

            // =====================================
            // KIỂM TRA LOẠI YÊU CẦU
            // =====================================

            // Chỉ yêu cầu đổi hàng mới được giao hàng đổi.
            if (
                $trangThaiYeuCau === 'DangVanChuyenHangDoi' &&
                $yeuCau->LoaiYeuCau !== 'DoiHang'
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'Chỉ yêu cầu đổi hàng mới có thể giao sản phẩm đổi.',
                ], 422);
            }

            // =====================================
            // XỬ LÝ TỪ CHỐI
            // =====================================

            $lyDoTuChoi = trim(
                $validated['LyDoTuChoi'] ?? ''
            );

            if ($trangThaiYeuCau === 'TuChoi') {

                if ($lyDoTuChoi === '') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Vui lòng nhập lý do từ chối.',
                    ], 422);
                }

                // Nếu shop đã nhận hàng thì phải gửi trả sản phẩm cho khách.
                // Không kết thúc yêu cầu khi sản phẩm vẫn đang ở cửa hàng.
                if ($yeuCau->NgayNhanHang) {
                    $trangThaiYeuCau = 'DangVanChuyenTraKhach';
                }
            }

            // =====================================
            // XUẤT KHO KHI GỬI SẢN PHẨM ĐỔI
            // =====================================

            if ($trangThaiYeuCau === 'DangVanChuyenHangDoi') {

                // Phải có mã sản phẩm đổi.
                if (!$yeuCau->MaSPDoi) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Yêu cầu chưa có sản phẩm đổi.',
                    ], 422);
                }

                // Lấy sản phẩm và khóa bản ghi.
                $sanPhamDoi = SanPham::where(
                    'MaSP',
                    $yeuCau->MaSPDoi
                )
                    ->lockForUpdate()
                    ->first();

                if (!$sanPhamDoi) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Sản phẩm đổi không còn tồn tại.',
                    ], 422);
                }

                // Chỉ giao sản phẩm đang kinh doanh.
                if ($sanPhamDoi->TrangThaiSP !== 'DangBan') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Sản phẩm đổi đã ngừng kinh doanh.',
                    ], 422);
                }

                // Lấy và khóa dữ liệu tồn kho.
                $tonKho = TonKho::where('MaKho', 1)
                    ->where('MaSP', $sanPhamDoi->MaSP)
                    ->lockForUpdate()
                    ->first();

                if (!$tonKho) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Không tìm thấy dữ liệu tồn kho của sản phẩm đổi.',
                    ], 422);
                }

                // Số lượng thực tế có thể giao.
                $soLuongCoTheGiao = max(
                    0,
                    (int) $tonKho->SoLuongTon
                        - (int) $tonKho->SoLuongDangGiu
                );

                $soLuongCanGiao = (int) $yeuCau->SoLuongYeuCau;

                // Không cho giao vượt tồn khả dụng.
                if (
                    $soLuongCanGiao < 1 ||
                    $soLuongCoTheGiao < $soLuongCanGiao
                ) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Sản phẩm đổi hiện không đủ số lượng để giao.',
                        'SoLuongCoTheGiao' => $soLuongCoTheGiao,
                        'SoLuongCanGiao' => $soLuongCanGiao,
                    ], 422);
                }

                // =====================================
                // TRỪ TỒN KHO SẢN PHẨM ĐỔI
                // =====================================

                $tonKho->SoLuongTon =
                    (int) $tonKho->SoLuongTon - $soLuongCanGiao;

                $tonKho->save();

                // =====================================
                // GHI PHIẾU XUẤT KHO
                // =====================================

                $khoService->ghiNhanBienDong([
                    'MaKho' => 1,
                    'MaSP' => $sanPhamDoi->MaSP,
                    'LoaiPhieu' => 'XUAT',
                    'SoLuong' => $soLuongCanGiao,
                    'LyDo' =>
                        'Xuất sản phẩm đổi theo yêu cầu #'
                        . $yeuCau->MaYCDT,
                    'MaND' => $user->MaND,
                    'MaYCDT' => $yeuCau->MaYCDT,
                ]);
            }

            // =====================================
            // CẬP NHẬT TRẠNG THÁI VÀ NGÀY NHẬN HÀNG
            // =====================================

            $capNhat = [
                'TrangThai' => $trangThaiYeuCau,
            ];

            if (
                $trangThaiYeuCau === 'DaNhanHang' &&
                !$yeuCau->NgayNhanHang
            ) {
                $capNhat['NgayNhanHang'] = now();
            }

            if (
                $trangThaiYeuCau === 'TuChoi' ||
                $trangThaiYeuCau === 'DangVanChuyenTraKhach'
            ) {
                $capNhat['LyDoTuChoi'] = $lyDoTuChoi;
            }

            $yeuCau->update($capNhat);

            return response()->json([
                'status' => true,
                'message' => 'Cập nhật trạng thái yêu cầu đổi trả thành công.',
                'data' => $yeuCau->fresh()->load(
                    $this->quanHeDoiTra()
                ),
            ]);
        });
    }

    // =============================================
    // 4. XÁC NHẬN HOÀN TIỀN CHO KHÁCH
    // =============================================
    public function xacNhanHoanTien(Request $request)
    {
        $ketQua = $this->kiemTraNhanVien();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $validated = $request->validate([
            'MaYCDT' => 'required|integer|min:1',

            'SoTienHoan' =>
                'required|numeric|min:0|max:9999999999999.99',

            'PhuongThucHoanTien' =>
                'required|string|max:50',
        ], [
            'MaYCDT.required' => 'Vui lòng chọn yêu cầu trả hàng.',
            'SoTienHoan.required' => 'Vui lòng nhập số tiền hoàn.',
            'SoTienHoan.numeric' => 'Số tiền hoàn phải là số.',
            'SoTienHoan.min' => 'Số tiền hoàn không được nhỏ hơn 0.',
            'PhuongThucHoanTien.required' =>
                'Vui lòng chọn phương thức hoàn tiền.',
        ]);

        return DB::transaction(function () use ($validated) {

            $yeuCau = YeuCauDoiTra::where(
                'MaYCDT',
                $validated['MaYCDT']
            )
                ->lockForUpdate()
                ->first();

            if (!$yeuCau) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy yêu cầu đổi trả.',
                ], 404);
            }

            if ($yeuCau->LoaiYeuCau !== 'TraHangHoanTien') {
                return response()->json([
                    'status' => false,
                    'message' => 'Chỉ yêu cầu trả hàng hoàn tiền mới được thực hiện hoàn tiền.',
                ], 422);
            }

            if ($yeuCau->TrangThai !== 'DangXuLy') {
                return response()->json([
                    'status' => false,
                    'message' => 'Yêu cầu phải được kiểm tra và chuyển sang đang xử lý trước khi hoàn tiền.',
                ], 422);
            }

            // Lưu số tiền và thời điểm hoàn tiền thực tế.
            $yeuCau->update([
                'SoTienHoan' => round(
                    (float) $validated['SoTienHoan'],
                    2
                ),

                'PhuongThucHoanTien' =>
                    trim($validated['PhuongThucHoanTien']),

                'NgayHoanTien' => now(),

                'TrangThai' => 'DaHoanTien',
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Đã xác nhận hoàn tiền cho khách hàng.',
                'data' => $yeuCau->fresh()->load(
                    $this->quanHeDoiTra()
                ),
            ]);
        });
    }
}
