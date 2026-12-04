<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

use App\Services\KhoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class KhoController extends Controller
{
    /**
     * GET /api/kho/ton-kho
     *
     * Danh sách tồn kho và thống kê tổng quan.
     */
    public function index(Request $request)
    {
        $nguongSapHet = max(
            1,
            (int) $request->input('NguongSapHet', 5)
        );

        // Truy vấn tồn kho tại kho chính MaKho = 1.
        $query = DB::table('san_phams as sp')
            ->leftJoin('ton_khos as tk', function ($join) {
                $join->on('sp.MaSP', '=', 'tk.MaSP')
                    ->where('tk.MaKho', '=', 1);
            })
            ->select(
                'sp.*',
                DB::raw('COALESCE(tk.SoLuongTon, 0) as SoLuongTon'),
                DB::raw('COALESCE(tk.SoLuongDangGiu, 0) as SoLuongDangGiu'),
                DB::raw(
                    'GREATEST(
                        COALESCE(tk.SoLuongTon, 0) -
                        COALESCE(tk.SoLuongDangGiu, 0),
                        0
                    ) as SoLuongKhaDung'
                )
            );

        // Tìm kiếm theo mã hoặc tên sản phẩm.
        if ($request->filled('TuKhoa')) {
            $tuKhoa = trim($request->TuKhoa);

            $query->where(function ($q) use ($tuKhoa) {
                $q->where('sp.TenSP', 'like', "%{$tuKhoa}%")
                    ->orWhere('sp.MaSP', 'like', "%{$tuKhoa}%");
            });
        }

        // Lọc tình trạng tồn kho.
        $trangThai = $request->input('TrangThaiTonKho');

        if ($trangThai === 'ConHang') {
            $query->whereRaw(
                'COALESCE(tk.SoLuongTon, 0) -
                 COALESCE(tk.SoLuongDangGiu, 0) > 0'
            );
        } elseif ($trangThai === 'SapHet') {
            $query->whereRaw(
                'COALESCE(tk.SoLuongTon, 0) -
                 COALESCE(tk.SoLuongDangGiu, 0) > 0'
            )->whereRaw(
                'COALESCE(tk.SoLuongTon, 0) -
                 COALESCE(tk.SoLuongDangGiu, 0) <= ?',
                [$nguongSapHet]
            );
        } elseif ($trangThai === 'HetHang') {
            $query->whereRaw(
                'COALESCE(tk.SoLuongTon, 0) -
                 COALESCE(tk.SoLuongDangGiu, 0) <= 0'
            );
        }

        // Thống kê toàn bộ sản phẩm, không phụ thuộc bộ lọc.
        $thongKe = DB::table('san_phams as sp')
            ->leftJoin('ton_khos as tk', function ($join) {
                $join->on('sp.MaSP', '=', 'tk.MaSP')
                    ->where('tk.MaKho', '=', 1);
            })
            ->selectRaw('COUNT(DISTINCT sp.MaSP) as TongSanPham')
            ->selectRaw(
                'COALESCE(SUM(tk.SoLuongTon), 0) as TongSoLuongTon'
            )
            ->selectRaw(
                'COALESCE(SUM(tk.SoLuongDangGiu), 0) as TongSoLuongDangGiu'
            )
            ->selectRaw(
                'COALESCE(SUM(
                    GREATEST(
                        COALESCE(tk.SoLuongTon, 0) -
                        COALESCE(tk.SoLuongDangGiu, 0),
                        0
                    )
                ), 0) as TongSoLuongKhaDung'
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE
                    WHEN COALESCE(tk.SoLuongTon, 0) -
                         COALESCE(tk.SoLuongDangGiu, 0) > 0
                     AND COALESCE(tk.SoLuongTon, 0) -
                         COALESCE(tk.SoLuongDangGiu, 0) <= ?
                    THEN sp.MaSP
                END) as SoSanPhamSapHetHang',
                [$nguongSapHet]
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE
                    WHEN COALESCE(tk.SoLuongTon, 0) -
                         COALESCE(tk.SoLuongDangGiu, 0) <= 0
                    THEN sp.MaSP
                END) as SoSanPhamHetHang'
            )
            ->first();

        // Phân trang.
        $perPage = min(
            100,
            max(1, (int) $request->input('per_page', 10))
        );

        $danhSach = $query
            ->orderBy('sp.MaSP', 'desc')
            ->paginate($perPage);

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách tồn kho thành công.',
            'thongKe' => [
                'TongSanPham' => (int) $thongKe->TongSanPham,
                'TongSoLuongTon' => (int) $thongKe->TongSoLuongTon,
                'TongSoLuongDangGiu' => (int) $thongKe->TongSoLuongDangGiu,
                'TongSoLuongKhaDung' => (int) $thongKe->TongSoLuongKhaDung,
                'SoSanPhamSapHetHang' => (int) $thongKe->SoSanPhamSapHetHang,
                'SoSanPhamHetHang' => (int) $thongKe->SoSanPhamHetHang,
                'NguongSapHet' => $nguongSapHet,
            ],
            'danhSach' => $danhSach,
        ]);
    }

    /**
     * GET /api/kho/ton-kho/{MaSP}
     *
     * Chi tiết tồn kho và lịch sử biến động của một sản phẩm.
     */
    public function show(int $MaSP)
    {
        $sanPham = DB::table('san_phams')
            ->where('MaSP', $MaSP)
            ->first();

        if (!$sanPham) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy sản phẩm.',
            ], 404);
        }

        $tonKho = DB::table('ton_khos')
            ->where('MaKho', 1)
            ->where('MaSP', $MaSP)
            ->first();

        $lichSu = DB::table('phieu_xuat_nhaps')
            ->where('MaKho', 1)
            ->where('MaSP', $MaSP)
            ->orderByDesc('NgayLap')
            ->limit(20)
            ->get();

        $soLuongTon = (int) ($tonKho->SoLuongTon ?? 0);
        $soLuongDangGiu = (int) ($tonKho->SoLuongDangGiu ?? 0);

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết tồn kho thành công.',
            'sanPham' => $sanPham,
            'tonKho' => [
                'MaKho' => 1,
                'MaSP' => $MaSP,
                'SoLuongTon' => $soLuongTon,
                'SoLuongDangGiu' => $soLuongDangGiu,
                'SoLuongKhaDung' => max(
                    0,
                    $soLuongTon - $soLuongDangGiu
                ),
            ],
            'lichSuBienDong' => $lichSu,
        ]);
    }

    /**
     * POST /api/kho/kiem-ke
     *
     * Kiểm kê thực tế và tự động ghi phiếu chênh lệch.
     */
    public function kiemKe(Request $request, KhoService $khoService)
    {
        $validator = Validator::make($request->all(), [
            'MaSP' => 'required|integer|min:1|exists:san_phams,MaSP',
            'SoLuongThucTe' => 'required|integer|min:0',
            'LyDo' => 'required|string|max:500',
        ], [
            'MaSP.required' => 'Vui lòng chọn sản phẩm.',
            'MaSP.exists' => 'Sản phẩm không tồn tại.',
            'SoLuongThucTe.required' => 'Vui lòng nhập số lượng thực tế.',
            'SoLuongThucTe.integer' => 'Số lượng thực tế phải là số nguyên.',
            'SoLuongThucTe.min' => 'Số lượng thực tế không được âm.',
            'LyDo.required' => 'Vui lòng nhập lý do kiểm kê.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $ketQua = DB::transaction(function () use (
                $request,
                $khoService
            ) {
                $maSP = (int) $request->MaSP;
                $soLuongThucTe = (int) $request->SoLuongThucTe;

                // Khóa dòng tồn kho để tránh hai người kiểm kê
                // cùng lúc làm sai số liệu.
                $tonKho = DB::table('ton_khos')
                    ->where('MaKho', 1)
                    ->where('MaSP', $maSP)
                    ->lockForUpdate()
                    ->first();

                // Nếu sản phẩm chưa có dòng tồn kho thì tạo mới.
                if (!$tonKho) {
                    DB::table('ton_khos')->insert([
                        'MaKho' => 1,
                        'MaSP' => $maSP,
                        'SoLuongTon' => 0,
                        'SoLuongDangGiu' => 0,
                    ]);

                    $tonKho = DB::table('ton_khos')
                        ->where('MaKho', 1)
                        ->where('MaSP', $maSP)
                        ->lockForUpdate()
                        ->first();
                }

                $soLuongCu = (int) $tonKho->SoLuongTon;
                $soLuongDangGiu = (int) $tonKho->SoLuongDangGiu;

                // Không cho phép kiểm kê thấp hơn số lượng
                // đang được giữ cho đơn hàng.
                if ($soLuongThucTe < $soLuongDangGiu) {
                    throw new \InvalidArgumentException(
                        'Số lượng thực tế không được nhỏ hơn số lượng đang giữ.'
                    );
                }

                $chenhLech = $soLuongThucTe - $soLuongCu;

                // Cập nhật số lượng tồn thực tế.
                DB::table('ton_khos')
                    ->where('MaKho', 1)
                    ->where('MaSP', $maSP)
                    ->update([
                        'SoLuongTon' => $soLuongThucTe,
                    ]);

                // Chỉ ghi phiếu khi có chênh lệch.
                if ($chenhLech !== 0) {
                    $nguoiDung = Auth::user();

                    $khoService->ghiNhanBienDong([
                        'MaKho' => 1,
                        'MaSP' => $maSP,
                        'LoaiPhieu' => $chenhLech > 0 ? 'NHAP' : 'XUAT',
                        'SoLuong' => abs($chenhLech),
                        'LyDo' => 'Kiểm kê kho: ' . $request->LyDo,
                        'MaND' => $nguoiDung?->MaND,
                    ]);
                }

                return [
                    'SoLuongCu' => $soLuongCu,
                    'SoLuongThucTe' => $soLuongThucTe,
                    'SoLuongDangGiu' => $soLuongDangGiu,
                    'SoLuongKhaDung' => max(
                        0,
                        $soLuongThucTe - $soLuongDangGiu
                    ),
                    'ChenhLech' => $chenhLech,
                    'LoaiDieuChinh' => $chenhLech > 0
                        ? 'NHAP'
                        : ($chenhLech < 0 ? 'XUAT' : 'KHONG_DOI'),
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'Kiểm kê kho thành công.',
                'data' => $ketQua,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi kiểm kê kho.',
            ], 500);
        }
    }
}
