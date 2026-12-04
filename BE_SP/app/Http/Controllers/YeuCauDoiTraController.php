<?php

namespace App\Http\Controllers;

use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\SanPham;
use App\Models\TonKho;
use App\Models\YeuCauDoiTra;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class YeuCauDoiTraController extends Controller
{
    // Chính sách thời hạn đang áp dụng
    private const HAN_TRA_HANG_NGAY = 3;

    // Tạm đặt 1 ngày theo phương án đang bàn.
    // Có thể đổi thành 3 nếu chính sách cuối cùng chọn 3 ngày.
    private const HAN_DOI_HANG_NGAY = 1;

    // Trạng thái được xem là yêu cầu đã bị từ chối/hủy,
    // không tính vào số lượng đã sử dụng.
    private const TRANG_THAI_KHONG_TINH =
        [
            'TuChoi',
            'DaHuy',
            'DaGiaoLaiKhach',
        ];

    // Các trạng thái đã kết thúc.
    private const TRANG_THAI_KET_THUC =
        [
            'TuChoi',
            'DaHuy',
            'DaGiaoLaiKhach',
            'HoanThanh',
            'DaHoanTien',
            'DaGiaoHangDoi',
        ];

    // Kiểm tra tài khoản khách hàng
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

        return ['user' => $user];
    }

    // Xác định thời hạn theo loại yêu cầu
    private function laySoNgayChoPhep($loaiYeuCau)
    {
        return $loaiYeuCau === 'DoiHang'
            ? self::HAN_DOI_HANG_NGAY
            : self::HAN_TRA_HANG_NGAY;
    }

    // Bổ sung cảnh báo thời hạn vào dữ liệu trả về
    private function themThongTinHan(YeuCauDoiTra $yeuCau)
    {
        $donHang = $yeuCau->chiTietDonHang?->donHang;
        $ngayGiao = $donHang?->NgayGiao;

        $soNgay = $this->laySoNgayChoPhep(
            $yeuCau->LoaiYeuCau
        );

        $yeuCau->setAttribute('SoNgayChoPhep', $soNgay);

        if (!$ngayGiao) {
            $yeuCau->setAttribute('HanYeuCau', null);
            $yeuCau->setAttribute('CanhBaoQuaHan', false);
            $yeuCau->setAttribute('CanhBaoThieuNgayGiao', true);

            return $yeuCau;
        }

        $hanYeuCau = $ngayGiao->copy()->addDays($soNgay);

        $yeuCau->setAttribute(
            'HanYeuCau',
            $hanYeuCau->toDateTimeString()
        );

        $yeuCau->setAttribute(
            'CanhBaoQuaHan',
            now()->greaterThan($hanYeuCau)
        );

        $yeuCau->setAttribute('CanhBaoThieuNgayGiao', false);

        return $yeuCau;
    }

    // Quan hệ được dùng chung khi trả dữ liệu
    private function quanHeChiTiet()
    {
        return [
            'chiTietDonHang.sanPham:MaSP,TenSP,HinhAnh,TrangThaiSP',
            'chiTietDonHang.donHang:MaDH,MaND,TrangThaiDH,NgayDat,NgayGiao',
            'sanPhamDoi:MaSP,TenSP,HinhAnh,GiaBan,TrangThaiSP',
        ];
    }

    // =============================================
    // 1. KHÁCH HÀNG XEM DANH SÁCH YÊU CẦU CỦA MÌNH
    // =============================================
    public function getData()
    {
        $ketQua = $this->kiemTraKhachHang();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        $data = YeuCauDoiTra::with(
            $this->quanHeChiTiet()
        )
            ->whereHas(
                'chiTietDonHang.donHang',
                function ($query) use ($user) {
                    $query->where('MaND', $user->MaND);
                }
            )
            ->orderByDesc('NgayYeuCau')
            ->orderByDesc('MaYCDT')
            ->get();

        $data->transform(function ($yeuCau) {
            return $this->themThongTinHan($yeuCau);
        });

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách yêu cầu đổi trả thành công.',
            'data' => $data,
        ]);
    }

    // =============================================
    // 2. KHÁCH HÀNG XEM CHI TIẾT MỘT YÊU CẦU
    // =============================================
    public function show($MaYCDT)
    {
        $ketQua = $this->kiemTraKhachHang();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        $yeuCau = YeuCauDoiTra::with(
            $this->quanHeChiTiet()
        )
            ->where('MaYCDT', $MaYCDT)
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

        $yeuCau = $this->themThongTinHan($yeuCau);

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết yêu cầu thành công.',
            'data' => $yeuCau,
        ]);
    }

    // =============================================
    // 3. KHÁCH HÀNG GỬI YÊU CẦU ĐỔI HÀNG / TRẢ HÀNG
    // =============================================
    public function addData(Request $request)
    {
        $ketQua = $this->kiemTraKhachHang();

        if (isset($ketQua['error'])) {
            return $ketQua['error'];
        }

        $user = $ketQua['user'];

        // Kiểm tra dữ liệu đầu vào
        $validated = $request->validate([
            'MaCTDH' => 'required|integer|min:1',

            'LoaiYeuCau' => 'required|in:DoiHang,TraHangHoanTien',

            'SoLuongYeuCau' => 'required|integer|min:1',

            'MaSPDoi' => 'nullable|integer|min:1',

            'LyDoYeuCau' => 'required|string|max:255',

            'MoTaChiTiet' => 'nullable|string|max:5000',

            // Nhận danh sách đường dẫn ảnh.
            // Chưa nhận file ảnh nhị phân trực tiếp.
            'HinhAnhMinhChung' => 'nullable|array|max:10',

            'HinhAnhMinhChung.*' => 'required|string|max:2048',
        ], [
            'MaCTDH.required' => 'Vui lòng chọn sản phẩm trong đơn hàng.',
            'LoaiYeuCau.required' => 'Vui lòng chọn loại yêu cầu.',
            'LoaiYeuCau.in' => 'Loại yêu cầu không hợp lệ.',
            'SoLuongYeuCau.required' => 'Vui lòng nhập số lượng yêu cầu.',
            'SoLuongYeuCau.min' => 'Số lượng yêu cầu phải lớn hơn 0.',
            'MaSPDoi.integer' => 'Mã sản phẩm đổi không hợp lệ.',
            'LyDoYeuCau.required' => 'Vui lòng nhập lý do đổi trả.',
            'LyDoYeuCau.max' => 'Lý do không được vượt quá 255 ký tự.',
            'HinhAnhMinhChung.array' => 'Hình ảnh minh chứng phải là danh sách đường dẫn.',
            'HinhAnhMinhChung.max' => 'Chỉ được gửi tối đa 10 hình ảnh.',
        ]);

        $loaiYeuCau = $validated['LoaiYeuCau'];

        // Nếu đổi hàng thì bắt buộc chọn sản phẩm mới.
        if (
            $loaiYeuCau === 'DoiHang' &&
            empty($validated['MaSPDoi'])
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Vui lòng chọn sản phẩm muốn đổi sang.',
            ], 422);
        }

        // Nếu trả hàng hoàn tiền thì không được gửi sản phẩm đổi.
        if (
            $loaiYeuCau === 'TraHangHoanTien' &&
            !empty($validated['MaSPDoi'])
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Yêu cầu trả hàng hoàn tiền không cần chọn sản phẩm đổi.',
            ], 422);
        }

        return DB::transaction(function () use (
            $validated,
            $user,
            $loaiYeuCau
        ) {
            // =====================================
            // A. LẤY CHI TIẾT ĐƠN HÀNG VÀ KHÓA DÒNG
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
            // B. KIỂM TRA ĐƠN HÀNG CÓ THUỘC KHÁCH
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
            // C. CHỈ TIẾP NHẬN ĐƠN ĐÃ GIAO
            // =====================================
            if ($donHang->TrangThaiDH !== 'DaGiao') {
                return response()->json([
                    'status' => false,
                    'message' => 'Chỉ được gửi yêu cầu khi đơn hàng đã giao thành công.',
                ], 422);
            }

            // Không dùng NgayDat thay thế NgayGiao.
            // Nếu thiếu ngày giao thì không thể tính thời hạn chính xác.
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
            // D. KIỂM TRA SỐ LƯỢNG CÒN ĐƯỢC YÊU CẦU
            // =====================================
            $soLuongDaYeuCau = YeuCauDoiTra::where(
                'MaCTDH',
                $chiTiet->MaCTDH
            )
                ->whereNotIn(
                    'TrangThai',
                    self::TRANG_THAI_KHONG_TINH
                )
                ->sum('SoLuongYeuCau');

            $soLuongConLai = max(
                0,
                (int) $chiTiet->SoLuong - (int) $soLuongDaYeuCau
            );

            $soLuongYeuCau = (int) $validated['SoLuongYeuCau'];

            if ($soLuongConLai <= 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Sản phẩm này đã được xử lý đổi trả hết số lượng.',
                ], 422);
            }

            if ($soLuongYeuCau > $soLuongConLai) {
                return response()->json([
                    'status' => false,
                    'message' => 'Số lượng yêu cầu vượt quá số lượng còn được đổi trả.',
                    'SoLuongDaMua' => (int) $chiTiet->SoLuong,
                    'SoLuongDaYeuCau' => (int) $soLuongDaYeuCau,
                    'SoLuongConLai' => $soLuongConLai,
                ], 422);
            }

            // =====================================
            // E. KHÔNG CHO GỬI TRÙNG KHI ĐANG XỬ LÝ
            // =====================================
            $coYeuCauDangXuLy = YeuCauDoiTra::where(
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
                    'message' => 'Sản phẩm này đang có yêu cầu đổi trả được xử lý. Vui lòng chờ kết quả.',
                ], 422);
            }

            // =====================================
            // F. NẾU ĐỔI HÀNG, KIỂM TRA SẢN PHẨM MỚI
            // =====================================
            if ($loaiYeuCau === 'DoiHang') {
                $sanPhamDoi = SanPham::where(
                    'MaSP',
                    $validated['MaSPDoi']
                )
                    ->lockForUpdate()
                    ->first();

                if (!$sanPhamDoi) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Sản phẩm muốn đổi không tồn tại hoặc đã bị xóa.',
                    ], 422);
                }

                if ((int) $sanPhamDoi->MaSP === (int) $chiTiet->MaSP) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Không thể đổi sang chính sản phẩm đã mua.',
                    ], 422);
                }

                if ($sanPhamDoi->TrangThaiSP !== 'DangBan') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Sản phẩm muốn đổi hiện đã ngừng kinh doanh. Vui lòng chọn sản phẩm khác.',
                    ], 422);
                }

                // Kiểm tra tồn kho tại kho chính.
                // Chỉ kiểm tra, KHÔNG giữ hoặc trừ hàng ở bước này.
                $tonKhoDoi = TonKho::where('MaKho', 1)
                    ->where('MaSP', $sanPhamDoi->MaSP)
                    ->lockForUpdate()
                    ->first();

                if (!$tonKhoDoi) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Sản phẩm muốn đổi chưa có dữ liệu tồn kho.',
                    ], 422);
                }

                $soLuongCoTheDoi = max(
                    0,
                    (int) $tonKhoDoi->SoLuongTon
                        - (int) $tonKhoDoi->SoLuongDangGiu
                );

                if ($soLuongCoTheDoi < $soLuongYeuCau) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Sản phẩm muốn đổi không đủ số lượng tồn kho.',
                        'SoLuongCoTheDoi' => $soLuongCoTheDoi,
                    ], 422);
                }
            }

            // =====================================
            // G. KIỂM TRA THỜI HẠN VÀ TẠO CẢNH BÁO
            // =====================================
            $soNgayChoPhep = $this->laySoNgayChoPhep(
                $loaiYeuCau
            );

            $hanYeuCau = $donHang->NgayGiao
                ->copy()
                ->addDays($soNgayChoPhep);

            $quaHan = now()->greaterThan($hanYeuCau);

            // QUÁ HẠN VẪN CHO GỬI.
            // Nhân viên sẽ xem xét và quyết định sau.

            // =====================================
            // H. TẠO YÊU CẦU
            // =====================================
            $yeuCau = YeuCauDoiTra::create([
                'MaCTDH' => $chiTiet->MaCTDH,
                'LoaiYeuCau' => $loaiYeuCau,
                'SoLuongYeuCau' => $soLuongYeuCau,

                'MaSPDoi' => $loaiYeuCau === 'DoiHang'
                    ? $validated['MaSPDoi']
                    : null,

                'LyDoYeuCau' => trim($validated['LyDoYeuCau']),
                'MoTaChiTiet' => $validated['MoTaChiTiet'] ?? null,

                'HinhAnhMinhChung' =>
                    $validated['HinhAnhMinhChung'] ?? null,

                'TrangThai' => 'ChoXacNhan',

                'NgayYeuCau' => now(),
            ]);

            $yeuCau->load(
                $this->quanHeChiTiet()
            );

            $yeuCau = $this->themThongTinHan($yeuCau);

            return response()->json([
                'status' => true,
                'message' => $quaHan
                    ? 'Gửi yêu cầu thành công. Yêu cầu đã quá thời hạn thông thường và sẽ được nhân viên xem xét.'
                    : 'Gửi yêu cầu đổi trả thành công.',

                'CanhBaoQuaHan' => $quaHan,
                'SoNgayChoPhep' => $soNgayChoPhep,
                'HanYeuCau' => $hanYeuCau->toDateTimeString(),

                'data' => $yeuCau,
            ], 201);
        });
    }
}