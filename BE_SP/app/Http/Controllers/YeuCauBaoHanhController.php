<?php

namespace App\Http\Controllers;

use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\YeuCauBaoHanh;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class YeuCauBaoHanhController extends Controller
{
    // Những trạng thái được xem là đã kết thúc.
    // Sau khi yêu cầu kết thúc, khách có thể tạo yêu cầu mới
    // nếu sản phẩm vẫn còn thời hạn bảo hành.
    private const TRANG_THAI_KET_THUC = [
        'TuChoi',
        'DaHuy',
        'HoanThanh',
    ];

    // =============================================
    // KIỂM TRA TÀI KHOẢN KHÁCH HÀNG
    // =============================================
    private function kiemTraKhachHang()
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

        if ((int) $user->MaQuyen !== 4) {
            return [
                'error' => response()->json([
                    'status' => false,
                    'message' => 'Chỉ khách hàng mới được thực hiện chức năng này.',
                ], 403),
            ];
        }

        return [
            'user' => $user,
        ];
    }

    // =============================================
    // CÁC QUAN HỆ DÙNG KHI TRẢ DỮ LIỆU
    // =============================================
    private function quanHeChiTiet()
    {
        return [
            'chiTietDonHang.sanPham:MaSP,TenSP,HinhAnh,ThuongHieu',
            'chiTietDonHang.donHang:MaDH,MaND,TrangThaiDH,NgayDat,NgayGiao',
        ];
    }

    // =============================================
    // TÍNH THÔNG TIN BẢO HÀNH TỪ CHÍNH SÁCH LÚC MUA
    // =============================================
    private function tinhThongTinBaoHanh(
        ChiTietDonHang $chiTiet,
        $ngayGiao
    ) {
        $tongThang = $chiTiet->ThoiHanBaoHanhThang;
        $mienPhiThang = $chiTiet->ThoiHanMienPhiThang;
        $tyLeTheoChinhSach = $chiTiet->TyLeShopHoTro;

        // Kiểm tra dữ liệu chính sách có đầy đủ không.
        if (
            $tongThang === null ||
            $mienPhiThang === null ||
            $tyLeTheoChinhSach === null
        ) {
            return [
                'hopLe' => false,
                'message' => 'Đơn hàng chưa lưu đầy đủ chính sách bảo hành tại thời điểm mua. Vui lòng liên hệ cửa hàng.',
                'CanhBaoThieuChinhSachBaoHanh' => true,
            ];
        }

        $tongThang = (int) $tongThang;
        $mienPhiThang = (int) $mienPhiThang;
        $tyLeTheoChinhSach = (float) $tyLeTheoChinhSach;

        if (
            $tongThang <= 0 ||
            $mienPhiThang < 0 ||
            $mienPhiThang > $tongThang ||
            $tyLeTheoChinhSach < 0 ||
            $tyLeTheoChinhSach > 100
        ) {
            return [
                'hopLe' => false,
                'message' => 'Chính sách bảo hành của đơn hàng không hợp lệ. Vui lòng liên hệ cửa hàng.',
                'CanhBaoThieuChinhSachBaoHanh' => true,
            ];
        }

        // Ngày kết thúc bảo hành tổng thể.
        $hanBaoHanh = $ngayGiao->copy()
            ->addMonthsNoOverflow($tongThang);

        // Ngày kết thúc thời gian miễn phí 100%.
        $hanMienPhi = $ngayGiao->copy()
            ->addMonthsNoOverflow($mienPhiThang);

        // So sánh thời điểm hiện tại với hạn bảo hành.
        if (now()->greaterThan($hanBaoHanh)) {
            return [
                'hopLe' => false,
                'message' => 'Sản phẩm đã hết thời hạn bảo hành.',
                'CanhBaoHetHan' => true,
                'NgayGiao' => $ngayGiao->toDateTimeString(),
                'HanBaoHanhDen' => $hanBaoHanh->toDateTimeString(),
                'ThoiHanBaoHanhThang' => $tongThang,
            ];
        }

        // Nếu còn trong thời gian miễn phí thì shop hỗ trợ 100%.
        $trongThoiGianMienPhi =
            $mienPhiThang > 0 &&
            now()->lessThanOrEqualTo($hanMienPhi);

        $tyLeApDung = $trongThoiGianMienPhi
            ? 100
            : $tyLeTheoChinhSach;

        return [
            'hopLe' => true,

            'NgayGiao' => $ngayGiao->toDateTimeString(),

            'HanBaoHanhDen' => $hanBaoHanh->toDateTimeString(),

            'HanMienPhiDen' => $hanMienPhi->toDateTimeString(),

            'ThoiHanBaoHanhThang' => $tongThang,

            'ThoiHanMienPhiThang' => $mienPhiThang,

            'TyLeShopHoTroTheoChinhSach' => $tyLeTheoChinhSach,

            'TyLeShopHoTroApDung' => $tyLeApDung,

            'LoaiHoTro' => $trongThoiGianMienPhi
                ? 'MienPhi100'
                : 'TheoTyLeChinhSach',
        ];
    }

    // =============================================
    // BỔ SUNG THÔNG TIN BẢO HÀNH KHI TRẢ DỮ LIỆU
    // =============================================
    private function themThongTinBaoHanh(
        YeuCauBaoHanh $yeuCau
    ) {
        $chiTiet = $yeuCau->chiTietDonHang;
        $donHang = $chiTiet?->donHang;

        if (!$chiTiet || !$donHang || !$donHang->NgayGiao) {
            $yeuCau->setAttribute('HanBaoHanhDen', null);
            $yeuCau->setAttribute('HanMienPhiDen', null);
            $yeuCau->setAttribute('CanhBaoThieuNgayGiao', true);

            return $yeuCau;
        }

        $thongTin = $this->tinhThongTinBaoHanh(
            $chiTiet,
            $donHang->NgayGiao
        );

        foreach ($thongTin as $key => $value) {
            if ($key !== 'hopLe' && $key !== 'message') {
                $yeuCau->setAttribute($key, $value);
            }
        }

        $yeuCau->setAttribute(
            'CanhBaoThieuNgayGiao',
            false
        );

        return $yeuCau;
    }

    // =============================================
    // 1. KHÁCH HÀNG XEM DANH SÁCH YÊU CẦU BẢO HÀNH
    // =============================================
    public function getData()
    {
        $ketQua = $this->kiemTraKhachHang();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        $data = YeuCauBaoHanh::with(
            $this->quanHeChiTiet()
        )
            ->whereHas(
                'chiTietDonHang.donHang',
                function ($query) use ($user) {
                    $query->where('MaND', $user->MaND);
                }
            )
            ->orderByDesc('NgayYeuCau')
            ->orderByDesc('MaYCBH')
            ->get();

        $data->transform(function ($yeuCau) {
            return $this->themThongTinBaoHanh($yeuCau);
        });

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách yêu cầu bảo hành thành công.',
            'data' => $data,
        ]);
    }

    // =============================================
    // 2. KHÁCH HÀNG XEM CHI TIẾT YÊU CẦU
    // =============================================
    public function show($MaYCBH)
    {
        $ketQua = $this->kiemTraKhachHang();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        $yeuCau = YeuCauBaoHanh::with(
            $this->quanHeChiTiet()
        )
            ->where('MaYCBH', $MaYCBH)
            ->whereHas(
                'chiTietDonHang.donHang',
                function ($query) use ($user) {
                    $query->where('MaND', $user->MaND);
                }
            )
            ->first();

        if (!$yeuCau) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy yêu cầu hoặc bạn không có quyền xem.',
            ], 404);
        }

        $yeuCau = $this->themThongTinBaoHanh($yeuCau);

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết yêu cầu bảo hành thành công.',
            'data' => $yeuCau,
        ]);
    }

    // =============================================
    // 3. KHÁCH HÀNG GỬI YÊU CẦU BẢO HÀNH
    // =============================================
    public function addData(Request $request)
    {
        $ketQua = $this->kiemTraKhachHang();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        // Kiểm tra dữ liệu khách gửi.
        $validated = $request->validate([
            'MaCTDH' => 'required|integer|min:1',

            'TinhTrangLoi' => 'required|string|max:5000',

            // Nhận danh sách URL ảnh minh chứng.
            'HinhAnhMinhChung' => 'nullable|array|max:10',

            'HinhAnhMinhChung.*' => 'required|string|max:2048',

        ], [
            'MaCTDH.required' => 'Vui lòng chọn sản phẩm cần bảo hành.',

            'TinhTrangLoi.required' => 'Vui lòng mô tả tình trạng lỗi.',

            'TinhTrangLoi.max' => 'Mô tả lỗi không được vượt quá 5000 ký tự.',

            'HinhAnhMinhChung.array' => 'Ảnh minh chứng phải là danh sách hình ảnh.',

            'HinhAnhMinhChung.max' => 'Chỉ được gửi tối đa 10 hình ảnh.',
        ]);

        return DB::transaction(function () use (
            $validated,
            $user
        ) {

            // =====================================
            // A. LẤY CHI TIẾT ĐƠN HÀNG
            // =====================================
            $chiTiet = ChiTietDonHang::where(
                'MaCTDH',
                $validated['MaCTDH']
            )
                ->lockForUpdate()
                ->first();

            if (!$chiTiet) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy sản phẩm trong đơn hàng.',
                ], 404);
            }

            // =====================================
            // B. KIỂM TRA QUYỀN SỞ HỮU ĐƠN HÀNG
            // =====================================
            $donHang = DonHang::where(
                'MaDH',
                $chiTiet->MaDH
            )->first();

            if (
                !$donHang ||
                (int) $donHang->MaND !== (int) $user->MaND
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'Sản phẩm không thuộc đơn hàng của bạn.',
                ], 404);
            }

            // =====================================
            // C. KIỂM TRA TRẠNG THÁI ĐƠN HÀNG
            // =====================================
            if ($donHang->TrangThaiDH !== 'DaGiao') {
                return response()->json([
                    'status' => false,
                    'message' => 'Chỉ được gửi yêu cầu bảo hành khi đơn hàng đã giao thành công.',
                ], 422);
            }

            // =====================================
            // D. KIỂM TRA NGÀY GIAO
            // =====================================
            if (!$donHang->NgayGiao) {
                return response()->json([
                    'status' => false,
                    'message' => 'Đơn hàng chưa có ngày giao hàng. Vui lòng liên hệ cửa hàng để kiểm tra.',
                    'CanhBaoThieuNgayGiao' => true,
                ], 422);
            }

            if ($donHang->NgayGiao->greaterThan(now())) {
                return response()->json([
                    'status' => false,
                    'message' => 'Ngày giao hàng không hợp lệ.',
                ], 422);
            }

            // =====================================
            // E. KIỂM TRA CHÍNH SÁCH BẢO HÀNH
            // =====================================
            $thongTinBaoHanh = $this->tinhThongTinBaoHanh(
                $chiTiet,
                $donHang->NgayGiao
            );

            if (!$thongTinBaoHanh['hopLe']) {
                return response()->json([
                    'status' => false,
                    'message' => $thongTinBaoHanh['message'],

                    'CanhBaoHetHan' =>
                        $thongTinBaoHanh['CanhBaoHetHan'] ?? false,

                    'CanhBaoThieuChinhSachBaoHanh' =>
                        $thongTinBaoHanh['CanhBaoThieuChinhSachBaoHanh'] ?? false,

                    'HanBaoHanhDen' =>
                        $thongTinBaoHanh['HanBaoHanhDen'] ?? null,

                ], 422);
            }

            // =====================================
            // F. KIỂM TRA YÊU CẦU BẢO HÀNH ĐANG XỬ LÝ
            // =====================================
            $coYeuCauDangXuLy = YeuCauBaoHanh::where(
                'MaCTDH',
                $chiTiet->MaCTDH
            )
                ->whereNotIn(
                    'TrangThai',
                    self::TRANG_THAI_KET_THUC
                )
                ->exists();

            if ($coYeuCauDangXuLy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Sản phẩm này đang có yêu cầu bảo hành được xử lý. Vui lòng chờ kết quả.',
                ], 422);
            }

            // =====================================
            // G. TẠO YÊU CẦU BẢO HÀNH
            // =====================================
            $yeuCau = YeuCauBaoHanh::create([
                'MaCTDH' => $chiTiet->MaCTDH,

                'TinhTrangLoi' => trim(
                    $validated['TinhTrangLoi']
                ),

                'HinhAnhMinhChung' =>
                    $validated['HinhAnhMinhChung'] ?? null,

                'TrangThai' => 'ChoXacNhan',

                // Lưu tỷ lệ hỗ trợ tại thời điểm khách gửi yêu cầu.
                'TyLeShopHoTroApDung' =>
                    $thongTinBaoHanh['TyLeShopHoTroApDung'],

                // Chưa có báo giá thì để NULL.
                // Nhân viên kiểm tra rồi mới nhập chi phí.
                'ChiPhiDuKien' => null,

                'SoTienKhachTra' => null,

                'NgayYeuCau' => now(),
            ]);

            $yeuCau->load(
                $this->quanHeChiTiet()
            );

            $yeuCau = $this->themThongTinBaoHanh($yeuCau);

            return response()->json([
                'status' => true,
                'message' => 'Gửi yêu cầu bảo hành thành công. Vui lòng chờ cửa hàng tiếp nhận và kiểm tra sản phẩm.',

                'data' => $yeuCau,

                'ThongTinChinhSach' => [
                    'ThoiHanBaoHanhThang' =>
                        $thongTinBaoHanh['ThoiHanBaoHanhThang'],

                    'ThoiHanMienPhiThang' =>
                        $thongTinBaoHanh['ThoiHanMienPhiThang'],

                    'NgayGiao' =>
                        $thongTinBaoHanh['NgayGiao'],

                    'HanBaoHanhDen' =>
                        $thongTinBaoHanh['HanBaoHanhDen'],

                    'HanMienPhiDen' =>
                        $thongTinBaoHanh['HanMienPhiDen'],

                    'TyLeShopHoTroTheoChinhSach' =>
                        $thongTinBaoHanh['TyLeShopHoTroTheoChinhSach'],

                    'TyLeShopHoTroApDung' =>
                        $thongTinBaoHanh['TyLeShopHoTroApDung'],

                    'LoaiHoTro' =>
                        $thongTinBaoHanh['LoaiHoTro'],
                ],
            ], 201);
        });
    }

    // =============================================
// 4. KHÁCH HÀNG ĐỒNG Ý HOẶC TỪ CHỐI BÁO GIÁ
// =============================================
public function phanHoiBaoGia(Request $request)
{
    $user = auth('sanctum')->user();

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'Bạn cần đăng nhập.',
        ], 401);
    }

    if ((int) $user->MaQuyen !== 4) {
        return response()->json([
            'status' => false,
            'message' => 'Chỉ khách hàng mới được phản hồi báo giá.',
        ], 403);
    }

    $validated = $request->validate([
        'MaYCBH' => 'required|integer|min:1',
        'PhanHoi' => 'required|in:DongY,TuChoi',
    ], [
        'MaYCBH.required' => 'Vui lòng chọn yêu cầu bảo hành.',
        'PhanHoi.required' => 'Vui lòng chọn phản hồi báo giá.',
        'PhanHoi.in' => 'Phản hồi báo giá không hợp lệ.',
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

        // Kiểm tra yêu cầu có thuộc đơn hàng của khách không.
        $laChuDonHang = $yeuCau->chiTietDonHang()
            ->whereHas('donHang', function ($query) use ($user) {
                $query->where('MaND', $user->MaND);
            })
            ->exists();

        if (!$laChuDonHang) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền phản hồi yêu cầu bảo hành này.',
            ], 403);
        }

        // Chỉ được phản hồi khi nhân viên đã lập báo giá.
        if ($yeuCau->TrangThai !== 'ChoKhachXacNhanBaoGia') {
            return response()->json([
                'status' => false,
                'message' => 'Yêu cầu hiện không chờ phản hồi báo giá.',
            ], 422);
        }

        if (
            !$yeuCau->NgayBaoGia ||
            $yeuCau->ChiPhiDuKien === null ||
            $yeuCau->SoTienShopHoTro === null ||
            $yeuCau->SoTienKhachTra === null
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Báo giá chưa đầy đủ, vui lòng liên hệ cửa hàng.',
            ], 422);
        }

        $capNhat = [
            'NgayKhachPhanHoiBaoGia' => now(),
        ];

        if ($validated['PhanHoi'] === 'TuChoi') {

            // Khách từ chối báo giá.
            // Shop cần gửi sản phẩm lại cho khách.
            $capNhat['TrangThai'] = 'KhachTuChoiBaoGia';

            $message = 'Bạn đã từ chối báo giá. Cửa hàng sẽ liên hệ và gửi lại sản phẩm cho bạn.';

        } else {

            $soTienKhachTra = (float) $yeuCau->SoTienKhachTra;

            if ($soTienKhachTra <= 0) {

                // Shop hỗ trợ 100%, khách không cần thanh toán.
                $capNhat['TrangThai'] = 'ChoBaoHanh';

                $message = 'Bạn đã đồng ý báo giá. Cửa hàng sẽ tiến hành bảo hành miễn phí.';

            } else {

                // Có phát sinh tiền, khách cần thanh toán trước.
                $capNhat['TrangThai'] = 'ChoThanhToan';

                $message = 'Bạn đã đồng ý báo giá. Vui lòng thanh toán số tiền cần trả để cửa hàng tiến hành bảo hành.';
            }
        }

        $yeuCau->update($capNhat);

        return response()->json([
            'status' => true,
            'message' => $message,

            'data' => $yeuCau->fresh()->load(
                $this->quanHeChiTiet()
            ),
        ]);
    });
}


// =============================================
// 5. KHÁCH HÀNG THÔNG BÁO ĐÃ THANH TOÁN
// =============================================
public function thongBaoThanhToan(Request $request)
{
    $user = auth('sanctum')->user();

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'Bạn cần đăng nhập.',
        ], 401);
    }

    if ((int) $user->MaQuyen !== 4) {
        return response()->json([
            'status' => false,
            'message' => 'Chỉ khách hàng mới được thực hiện chức năng này.',
        ], 403);
    }

    $validated = $request->validate([
        'MaYCBH' => 'required|integer|min:1',

        'PhuongThucThanhToan' => 'required|in:ChuyenKhoan,TienMat',

        'MaGiaoDichThanhToan' => [
            'nullable',
            'string',
            'max:100',
            'required_if:PhuongThucThanhToan,ChuyenKhoan',
        ],
    ], [
        'MaYCBH.required' => 'Vui lòng chọn yêu cầu bảo hành.',

        'PhuongThucThanhToan.required' => 'Vui lòng chọn phương thức thanh toán.',

        'PhuongThucThanhToan.in' => 'Phương thức thanh toán không hợp lệ.',

        'MaGiaoDichThanhToan.required_if' => 'Vui lòng nhập mã giao dịch chuyển khoản.',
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

        // Kiểm tra quyền sở hữu.
        $laChuDonHang = $yeuCau->chiTietDonHang()
            ->whereHas('donHang', function ($query) use ($user) {
                $query->where('MaND', $user->MaND);
            })
            ->exists();

        if (!$laChuDonHang) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền thanh toán yêu cầu này.',
            ], 403);
        }

        // Chỉ được thông báo thanh toán sau khi đã đồng ý báo giá.
        if ($yeuCau->TrangThai !== 'ChoThanhToan') {
            return response()->json([
                'status' => false,
                'message' => 'Yêu cầu hiện không chờ thanh toán.',
            ], 422);
        }

        if (
            $yeuCau->SoTienKhachTra === null ||
            (float) $yeuCau->SoTienKhachTra <= 0
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Yêu cầu này không phát sinh tiền cần thanh toán.',
            ], 422);
        }

        // Lưu thông tin khách đã thanh toán.
        // Chưa ghi NgayThanhToan vì nhân viên phải xác nhận tiền thực nhận.
        $yeuCau->update([
            'PhuongThucThanhToan' =>
                $validated['PhuongThucThanhToan'],

            'MaGiaoDichThanhToan' =>
                $validated['MaGiaoDichThanhToan'] ?? null,

            'TrangThai' => 'ChoXacNhanThanhToan',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Đã ghi nhận thông tin thanh toán. Vui lòng chờ cửa hàng xác nhận.',

            'data' => $yeuCau->fresh()->load(
                $this->quanHeChiTiet()
            ),
        ]);
    });
}
}