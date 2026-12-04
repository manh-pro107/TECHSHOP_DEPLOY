<?php

namespace App\Http\Controllers;



use App\Http\Requests\NhapKhoRequest;
use App\Models\PhieuXuatNhap;
use App\Models\TonKho;
use App\Models\YeuCauDoiTra;
use App\Services\KhoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class PhieuXuatNhapController extends Controller
{
    private const MA_KHO_CHINH = 1;

    /**
     * Nhập hàng mới vào kho.
     * POST /api/phieu-xuat-nhap/nhap-kho
     */
    public function nhapKho(NhapKhoRequest $request, KhoService $khoService)
    {
        $user = auth('sanctum')->user();
        $validated = $request->validated();

        try {
            $result = DB::transaction(function () use ($validated, $user, $khoService) {
                $tonKho = TonKho::where('MaKho', self::MA_KHO_CHINH)
                    ->where('MaSP', $validated['MaSP'])
                    ->lockForUpdate()
                    ->first();

                if (!$tonKho) {
                    $tonKho = TonKho::create([
                        'MaKho' => self::MA_KHO_CHINH,
                        'MaSP' => $validated['MaSP'],
                        'SoLuongTon' => 0,
                        'SoLuongDangGiu' => 0,
                    ]);
                }

                $tonTruoc = (int) $tonKho->SoLuongTon;
                $tonKho->SoLuongTon = $tonTruoc + (int) $validated['SoLuong'];
                $tonKho->save();

                $phieu = $khoService->ghiNhanBienDong([
                    'MaKho' => self::MA_KHO_CHINH,
                    'MaSP' => $validated['MaSP'],
                    'LoaiPhieu' => 'NHAP',
                    'SoLuong' => $validated['SoLuong'],
                    'LyDo' => $validated['LyDo'] ?? 'Nhập hàng vào kho',
                    'MaND' => $user->MaND,
                ]);

                return [
                    'phieu' => $phieu,
                    'SoLuongTonTruoc' => $tonTruoc,
                    'SoLuongTonSau' => (int) $tonKho->SoLuongTon,
                    'SoLuongDangGiu' => (int) $tonKho->SoLuongDangGiu,
                    'SoLuongKhaDung' => max(
                        0,
                        (int) $tonKho->SoLuongTon - (int) $tonKho->SoLuongDangGiu
                    ),
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'Nhập kho thành công.',
                'data' => $result,
            ], 201);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Nhập kho thất bại. Vui lòng kiểm tra dữ liệu và thử lại.',
            ], 500);
        }
    }

    /**
     * Xuất kho thủ công: hàng hỏng, thất thoát, sử dụng nội bộ...
     * Không dùng endpoint này để xuất đơn hàng online vì đơn hàng đã tự trừ kho.
     * POST /api/phieu-xuat-nhap/xuat-kho
     */
    public function xuatKho(Request $request, KhoService $khoService)
    {
        $validated = $request->validate([
            'MaSP' => 'required|integer|exists:san_phams,MaSP',
            'SoLuong' => 'required|integer|min:1',
            'LyDo' => 'required|string|max:255',
        ], [
            'MaSP.required' => 'Vui lòng chọn sản phẩm cần xuất.',
            'MaSP.exists' => 'Sản phẩm không tồn tại.',
            'SoLuong.required' => 'Vui lòng nhập số lượng xuất.',
            'SoLuong.integer' => 'Số lượng xuất phải là số nguyên.',
            'SoLuong.min' => 'Số lượng xuất phải lớn hơn 0.',
            'LyDo.required' => 'Vui lòng nhập lý do xuất kho.',
        ]);

        $user = auth('sanctum')->user();

        try {
            $result = DB::transaction(function () use ($validated, $user, $khoService) {
                $tonKho = TonKho::where('MaKho', self::MA_KHO_CHINH)
                    ->where('MaSP', $validated['MaSP'])
                    ->lockForUpdate()
                    ->first();

                if (!$tonKho) {
                    return [
                        'error' => response()->json([
                            'status' => false,
                            'message' => 'Sản phẩm chưa có dữ liệu tồn kho.',
                        ], 404),
                    ];
                }

                $tonTruoc = (int) $tonKho->SoLuongTon;
                $soLuongDangGiu = (int) $tonKho->SoLuongDangGiu;
                $soLuongKhaDung = max(0, $tonTruoc - $soLuongDangGiu);

                if ((int) $validated['SoLuong'] > $soLuongKhaDung) {
                    return [
                        'error' => response()->json([
                            'status' => false,
                            'message' => 'Số lượng xuất vượt quá số lượng có thể xuất. Hàng đang giữ cho đơn hàng không được xuất thủ công.',
                            'SoLuongTon' => $tonTruoc,
                            'SoLuongDangGiu' => $soLuongDangGiu,
                            'SoLuongKhaDung' => $soLuongKhaDung,
                        ], 422),
                    ];
                }

                $tonKho->SoLuongTon = $tonTruoc - (int) $validated['SoLuong'];
                $tonKho->save();

                $phieu = $khoService->ghiNhanBienDong([
                    'MaKho' => self::MA_KHO_CHINH,
                    'MaSP' => $validated['MaSP'],
                    'LoaiPhieu' => 'XUAT',
                    'SoLuong' => $validated['SoLuong'],
                    'LyDo' => trim($validated['LyDo']),
                    'MaND' => $user->MaND,
                ]);

                return [
                    'phieu' => $phieu,
                    'SoLuongTonTruoc' => $tonTruoc,
                    'SoLuongTonSau' => (int) $tonKho->SoLuongTon,
                    'SoLuongDangGiu' => $soLuongDangGiu,
                    'SoLuongKhaDung' => max(
                        0,
                        (int) $tonKho->SoLuongTon - $soLuongDangGiu
                    ),
                ];
            });

            if (isset($result['error'])) {
                return $result['error'];
            }

            return response()->json([
                'status' => true,
                'message' => 'Xuất kho thành công.',
                'data' => $result,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Xuất kho thất bại. Vui lòng kiểm tra dữ liệu và thử lại.',
            ], 500);
        }
    }

    /**
     * Nhập lại sản phẩm khách trả sau khi kho đã nhận và kiểm tra đạt điều kiện bán lại.
     * POST /api/phieu-xuat-nhap/nhap-hang-doi-tra
     */
    public function nhapHangDoiTra(Request $request, KhoService $khoService)
    {
        $validated = $request->validate([
            'MaYCDT' => 'required|integer|exists:yeu_cau_doi_tras,MaYCDT',
            'KetQuaKiemTra' => 'required|in:Dat,KhongDat',
            'SoLuongNhapLai' => 'nullable|integer|min:1',
            'LyDo' => 'nullable|string|max:255',
        ], [
            'MaYCDT.required' => 'Vui lòng chọn yêu cầu đổi trả.',
            'KetQuaKiemTra.required' => 'Vui lòng xác nhận kết quả kiểm tra hàng trả.',
            'KetQuaKiemTra.in' => 'Kết quả kiểm tra không hợp lệ.',
        ]);

        if ($validated['KetQuaKiemTra'] !== 'Dat') {
            return response()->json([
                'status' => false,
                'message' => 'Sản phẩm không đạt điều kiện bán lại nên không được cộng vào tồn kho khả dụng. Hãy xử lý ngoài kho bán được.',
            ], 422);
        }

        $user = auth('sanctum')->user();

        try {
            $result = DB::transaction(function () use ($validated, $user, $khoService) {
                $yeuCau = YeuCauDoiTra::with('chiTietDonHang')
                    ->where('MaYCDT', $validated['MaYCDT'])
                    ->lockForUpdate()
                    ->first();

                if (!$yeuCau || !$yeuCau->chiTietDonHang) {
                    return ['error' => response()->json([
                        'status' => false,
                        'message' => 'Không tìm thấy yêu cầu hoặc chi tiết đơn hàng liên quan.',
                    ], 404)];
                }

                if (
                    !$yeuCau->NgayNhanHang ||
                    !in_array($yeuCau->TrangThai, ['DaNhanHang', 'DangKiemTra', 'DangXuLy'], true)
                ) {
                    return ['error' => response()->json([
                        'status' => false,
                        'message' => 'Chỉ được nhập lại kho sau khi cửa hàng đã nhận hàng và đang/đã kiểm tra sản phẩm.',
                    ], 422)];
                }

                $maSP = (int) $yeuCau->chiTietDonHang->MaSP;
                $soLuongYeuCau = (int) $yeuCau->SoLuongYeuCau;

                $daNhapLai = (int) PhieuXuatNhap::where('MaKho', self::MA_KHO_CHINH)
                    ->where('MaYCDT', $yeuCau->MaYCDT)
                    ->where('MaSP', $maSP)
                    ->where('LoaiPhieu', 'NHAP')
                    ->sum('SoLuong');

                $soLuongConLai = max(0, $soLuongYeuCau - $daNhapLai);
                $soLuongNhapLai = (int) ($validated['SoLuongNhapLai'] ?? $soLuongConLai);

                if ($soLuongNhapLai < 1 || $soLuongNhapLai > $soLuongConLai) {
                    return ['error' => response()->json([
                        'status' => false,
                        'message' => 'Số lượng nhập lại vượt quá số lượng hàng khách đã trả còn chưa được nhập kho.',
                        'SoLuongYeuCau' => $soLuongYeuCau,
                        'DaNhapLai' => $daNhapLai,
                        'SoLuongConLai' => $soLuongConLai,
                    ], 422)];
                }

                $tonKho = TonKho::where('MaKho', self::MA_KHO_CHINH)
                    ->where('MaSP', $maSP)
                    ->lockForUpdate()
                    ->first();

                if (!$tonKho) {
                    $tonKho = TonKho::create([
                        'MaKho' => self::MA_KHO_CHINH,
                        'MaSP' => $maSP,
                        'SoLuongTon' => 0,
                        'SoLuongDangGiu' => 0,
                    ]);
                }

                $tonKho->SoLuongTon = (int) $tonKho->SoLuongTon + $soLuongNhapLai;
                $tonKho->save();

                $phieu = $khoService->ghiNhanBienDong([
                    'MaKho' => self::MA_KHO_CHINH,
                    'MaSP' => $maSP,
                    'LoaiPhieu' => 'NHAP',
                    'SoLuong' => $soLuongNhapLai,
                    'LyDo' => $validated['LyDo'] ?? ('Nhập lại hàng trả YCDT#' . $yeuCau->MaYCDT . ' sau kiểm tra đạt'),
                    'MaND' => $user->MaND,
                    'MaYCDT' => $yeuCau->MaYCDT,
                ]);

                return [
                    'phieu' => $phieu,
                    'MaYCDT' => $yeuCau->MaYCDT,
                    'SoLuongTonSau' => (int) $tonKho->SoLuongTon,
                    'SoLuongNhapLai' => $soLuongNhapLai,
                    'SoLuongConLaiChuaNhap' => $soLuongConLai - $soLuongNhapLai,
                ];
            });

            if (isset($result['error'])) {
                return $result['error'];
            }

            return response()->json([
                'status' => true,
                'message' => 'Đã nhập lại kho số hàng đổi trả đạt điều kiện bán.',
                'data' => $result,
            ], 201);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Không thể nhập lại hàng đổi trả vào kho.',
            ], 500);
        }
    }

    /**
     * Tra cứu lịch sử nhập/xuất, có thể lọc theo loại phiếu, sản phẩm,
     * đơn hàng, yêu cầu đổi trả và khoảng ngày.
     * GET /api/phieu-xuat-nhap/lich-su
     */
    public function lichSu(Request $request)
    {
        $validated = $request->validate([
            'LoaiPhieu' => 'nullable|in:NHAP,XUAT',
            'MaSP' => 'nullable|integer|exists:san_phams,MaSP',
            'MaDH' => 'nullable|integer|exists:don_hangs,MaDH',
            'MaYCDT' => 'nullable|integer|exists:yeu_cau_doi_tras,MaYCDT',
            'TuNgay' => 'nullable|date',
            'DenNgay' => 'nullable|date|after_or_equal:TuNgay',
            'keyword' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = PhieuXuatNhap::query()
            ->leftJoin('san_phams', 'phieu_xuat_nhaps.MaSP', '=', 'san_phams.MaSP')
            ->leftJoin('khos', 'phieu_xuat_nhaps.MaKho', '=', 'khos.MaKho')
            ->leftJoin('nguoi_dungs', 'phieu_xuat_nhaps.MaND', '=', 'nguoi_dungs.MaND')
            ->select([
                'phieu_xuat_nhaps.*',
                'san_phams.TenSP',
                'san_phams.HinhAnh',
                'khos.TenKho',
                'nguoi_dungs.HoTen as TenNguoiLap',
            ])
            ->where('phieu_xuat_nhaps.MaKho', self::MA_KHO_CHINH);

        if (!empty($validated['LoaiPhieu'])) {
            $query->where('phieu_xuat_nhaps.LoaiPhieu', $validated['LoaiPhieu']);
        }

        foreach (['MaSP', 'MaDH', 'MaYCDT'] as $column) {
            if (!empty($validated[$column])) {
                $query->where('phieu_xuat_nhaps.' . $column, $validated[$column]);
            }
        }

        if (!empty($validated['TuNgay'])) {
            $query->whereDate('phieu_xuat_nhaps.NgayLap', '>=', $validated['TuNgay']);
        }

        if (!empty($validated['DenNgay'])) {
            $query->whereDate('phieu_xuat_nhaps.NgayLap', '<=', $validated['DenNgay']);
        }

        if (!empty($validated['keyword'])) {
            $keyword = trim($validated['keyword']);

            $query->where(function ($builder) use ($keyword) {
                $builder->where('san_phams.TenSP', 'like', '%' . $keyword . '%')
                    ->orWhere('phieu_xuat_nhaps.LyDo', 'like', '%' . $keyword . '%');

                if (ctype_digit($keyword)) {
                    $builder->orWhere('phieu_xuat_nhaps.MaPhieu', (int) $keyword)
                        ->orWhere('phieu_xuat_nhaps.MaDH', (int) $keyword)
                        ->orWhere('phieu_xuat_nhaps.MaYCDT', (int) $keyword);
                }
            });
        }

        $data = $query
            ->orderByDesc('phieu_xuat_nhaps.NgayLap')
            ->orderByDesc('phieu_xuat_nhaps.MaPhieu')
            ->paginate((int) ($validated['per_page'] ?? 20))
            ->appends($request->query());

        return response()->json([
            'status' => true,
            'message' => 'Lấy lịch sử kho thành công.',
            'data' => $data,
        ]);
    }
}
