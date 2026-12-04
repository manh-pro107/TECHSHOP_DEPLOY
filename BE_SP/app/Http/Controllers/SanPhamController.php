<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Models\TonKho;
use App\Models\GioHang;
use App\Models\ChiTietDonHang;
use App\Models\DanhMuc;
use App\Models\ChiTietSP;

use App\Http\Requests\ThemSanPhamRequest;
use App\Http\Requests\SuaSanPhamRequest;
use App\Http\Requests\XoaSanPhamRequest;

use Illuminate\Support\Facades\DB;

class SanPhamController extends Controller
{
    // Lấy danh sách sản phẩm
    public function getData()
    {
        $data = SanPham::with(['tonKho', 'chiTietSanPham'])->get();

        foreach ($data as $sanPham) {
            $sanPham->SoLuongTon = $sanPham->tonKho
                ? $sanPham->tonKho->SoLuongTon
                : 0;
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu sản phẩm thành công',
            'data' => $data
        ]);
    }

    // Thêm sản phẩm
    public function addData(ThemSanPhamRequest $request)
    {
        // Kiểm tra danh mục có tồn tại và đang hiển thị không
        $danhMuc = DanhMuc::where('MaDM', $request->MaDM)
            ->where('TrangThaiDM', 'Hien')
            ->first();

        if (!$danhMuc) {
            return response()->json([
                'status' => false,
                'message' => 'Danh mục không tồn tại hoặc đã bị ẩn'
            ], 422);
        }

        DB::beginTransaction();

        try {
            $data = SanPham::create([
                'TenSP'       => $request->TenSP,
                'HinhAnh'     => $request->HinhAnh,
                'GiaBan'      => $request->GiaBan,
                'TrangThaiSP' => $request->TrangThaiSP ?? 'DangBan',
                'MaDM'        => $request->MaDM,

                // Thương hiệu
                'ThuongHieu'    => $request->input('ThuongHieu'),
                'AnhThuongHieu' => $request->input('AnhThuongHieu'),

                // Chính sách bảo hành
                'ThoiHanBaoHanhThang' => $request->input('ThoiHanBaoHanhThang'),
                'ThoiHanMienPhiThang' => $request->input('ThoiHanMienPhiThang'),
                'TyLeShopHoTro'       => $request->input('TyLeShopHoTro'),
            ]);

            TonKho::create([
                'MaKho'          => 1,
                'MaSP'           => $data->MaSP,
                'SoLuongTon'     => $request->SoLuongTon,
                'SoLuongDangGiu' => 0,
            ]);

            // Tạo thông tin chi tiết sản phẩm nếu request có gửi dữ liệu
            $duLieuChiTiet = $request->only([
                'ThongSo',
                'MoTaChiTiet',
                'HinhAnhChiTiet'
            ]);

            if (count($duLieuChiTiet) > 0) {
                ChiTietSP::create(array_merge(
                    ['MaSP' => $data->MaSP],
                    $duLieuChiTiet
                ));
            }

            DB::commit();

            $data->load(['tonKho', 'chiTietSanPham']);

            $data->SoLuongTon = $data->tonKho
                ? $data->tonKho->SoLuongTon
                : 0;

            return response()->json([
                'status' => true,
                'message' => 'Thêm sản phẩm thành công',
                'data' => $data
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Thêm sản phẩm thất bại'
            ], 500);
        }
    }

    // Cập nhật sản phẩm
    public function update(SuaSanPhamRequest $request)
    {
        // Chỉ kiểm tra khi sản phẩm được chuyển sang danh mục khác
        $sanPhamHienTai = SanPham::where('MaSP', $request->MaSP)->first();

        if (
            $sanPhamHienTai &&
            (int) $sanPhamHienTai->MaDM !== (int) $request->MaDM
        ) {
            $danhMuc = DanhMuc::where('MaDM', $request->MaDM)
                ->where('TrangThaiDM', 'Hien')
                ->first();

            if (!$danhMuc) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không thể chuyển sản phẩm sang danh mục không tồn tại hoặc đã bị ẩn'
                ], 422);
            }
        }

        DB::beginTransaction();

        try {
            $sanPham = SanPham::where('MaSP', $request->MaSP)
                ->lockForUpdate()
                ->first();

            if (!$sanPham) {
                DB::rollBack();

                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy sản phẩm'
                ], 404);
            }

            // Lấy tồn kho và khóa bản ghi trong lúc cập nhật
            $tonKho = TonKho::where('MaKho', 1)
                ->where('MaSP', $sanPham->MaSP)
                ->lockForUpdate()
                ->first();

            // Không cho tồn kho thấp hơn số lượng đang giữ
            if (
                $tonKho &&
                (int) $request->SoLuongTon < (int) $tonKho->SoLuongDangGiu
            ) {
                DB::rollBack();

                return response()->json([
                    'status' => false,
                    'message' => 'Số lượng tồn không được thấp hơn số lượng đang giữ',
                    'SoLuongDangGiu' => $tonKho->SoLuongDangGiu
                ], 422);
            }

            // Cập nhật thông tin sản phẩm
            $sanPham->update([
                'TenSP'       => $request->TenSP,
                'HinhAnh'     => $request->HinhAnh,
                'GiaBan'      => $request->GiaBan,
                'TrangThaiSP' => $request->TrangThaiSP,
                'MaDM'        => $request->MaDM,

                // Nếu API không gửi các trường mới thì giữ nguyên dữ liệu cũ.
                // Nếu gửi null thì cho phép xóa giá trị tương ứng.
                'ThuongHieu'    => $request->input('ThuongHieu', $sanPham->ThuongHieu),
                'AnhThuongHieu' => $request->input('AnhThuongHieu', $sanPham->AnhThuongHieu),

                'ThoiHanBaoHanhThang' => $request->input(
                    'ThoiHanBaoHanhThang',
                    $sanPham->ThoiHanBaoHanhThang
                ),
                'ThoiHanMienPhiThang' => $request->input(
                    'ThoiHanMienPhiThang',
                    $sanPham->ThoiHanMienPhiThang
                ),
                'TyLeShopHoTro' => $request->input(
                    'TyLeShopHoTro',
                    $sanPham->TyLeShopHoTro
                ),
            ]);

            // Chỉ cập nhật SoLuongTon, giữ nguyên SoLuongDangGiu
            if ($tonKho) {
                $tonKho->update([
                    'SoLuongTon' => $request->SoLuongTon,
                ]);
            } else {
                // Tạo tồn kho nếu sản phẩm chưa có bản ghi kho
                TonKho::create([
                    'MaKho'          => 1,
                    'MaSP'           => $sanPham->MaSP,
                    'SoLuongTon'     => $request->SoLuongTon,
                    'SoLuongDangGiu' => 0,
                ]);
            }

            // Cập nhật hoặc tạo thông tin chi tiết sản phẩm
            $duLieuChiTiet = $request->only([
                'ThongSo',
                'MoTaChiTiet',
                'HinhAnhChiTiet'
            ]);

            if (count($duLieuChiTiet) > 0) {
                $chiTiet = ChiTietSP::firstOrNew([
                    'MaSP' => $sanPham->MaSP
                ]);

                foreach ($duLieuChiTiet as $truong => $giaTri) {
                    $chiTiet->{$truong} = $giaTri;
                }

                $chiTiet->save();
            }

            DB::commit();

            $sanPham->load(['tonKho', 'chiTietSanPham']);

            $sanPham->SoLuongTon = $sanPham->tonKho
                ? $sanPham->tonKho->SoLuongTon
                : 0;

            return response()->json([
                'status' => true,
                'message' => 'Cập nhật sản phẩm thành công',
                'data' => $sanPham
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Cập nhật sản phẩm thất bại',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Xóa sản phẩm
    // public function destroy(XoaSanPhamRequest $request)
    // {
    //     DB::beginTransaction();

    //     try {
    //         $sanPham = SanPham::where('MaSP', $request->id)
    //             ->lockForUpdate()
    //             ->first();

    //         if (!$sanPham) {
    //             DB::rollBack();

    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Không tìm thấy sản phẩm'
    //             ], 404);
    //         }

    //         TonKho::where('MaKho', 1)
    //             ->where('MaSP', $sanPham->MaSP)
    //             ->delete();

    //         $sanPham->delete();

    //         DB::commit();

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Xóa sản phẩm thành công'
    //         ]);

    //     } catch (\Exception $e) {
    //         DB::rollBack();

    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Xóa sản phẩm thất bại',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }


    // Xóa sản phẩm
// Xóa sản phẩm
public function destroy(XoaSanPhamRequest $request)
{
    DB::beginTransaction();

    try {
        $sanPham = SanPham::where('MaSP', $request->id)
            ->lockForUpdate()
            ->first();

        if (!$sanPham) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy sản phẩm'
            ], 404);
        }

        $maSP = $sanPham->MaSP;

        // 1. Kiểm tra lịch sử đơn hàng
        $coDonHang = DB::table('chi_tiet_don_hangs')
            ->where('MaSP', $maSP)
            ->exists();

        // 2. Kiểm tra lịch sử xuất nhập khoqq
        $coLichSuKho = DB::table('phieu_xuat_nhaps')
            ->where('MaSP', $maSP)
            ->exists();

        // 3. Kiểm tra đánh giá sản phẩm
        $coDanhGia = DB::table('danh_gias')
            ->where('MaSP', $maSP)
            ->exists();

        // 4. Kiểm tra sản phẩm đã được chọn làm hàng đổi
        $coYeuCauDoiHang = DB::table('yeu_cau_doi_tras')
            ->where('MaSPDoi', $maSP)
            ->exists();

        // Nếu có dữ liệu lịch sử hoặc yêu cầu đổi hàng
        // thì chỉ chuyển sang ngừng kinh doanh, không xóa thật.
        if (
            $coDonHang ||
            $coLichSuKho ||
            $coDanhGia ||
            $coYeuCauDoiHang
        ) {
            $sanPham->update([
                'TrangThaiSP' => 'NgungBan'
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Sản phẩm đã được chuyển sang ngừng kinh doanh để bảo toàn lịch sử dữ liệu',
                'action' => 'ngung_kinh_doanh',
                'data' => [
                    'MaSP' => $maSP,
                    'TrangThaiSP' => 'NgungBan'
                ]
            ]);
        }

        // 5. Khóa và kiểm tra tồn kho tại tất cả các kho
        $tonKhos = TonKho::where('MaSP', $maSP)
            ->lockForUpdate()
            ->get();

        $soLuongDangGiu = (int) $tonKhos->sum('SoLuongDangGiu');

        if ($soLuongDangGiu > 0) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Không thể xóa sản phẩm vì vẫn còn hàng đang được giữ',
                'SoLuongDangGiu' => $soLuongDangGiu
            ], 422);
        }

        // 6. Không có lịch sử cần bảo toàn và không còn hàng đang giữ
        // Database tự xử lý các dữ liệu liên quan theo cấu hình khóa ngoại.
        $sanPham->delete();

        DB::commit();

        return response()->json([
            'status' => true,
            'message' => 'Xóa sản phẩm thành công',
            'action' => 'xoa_vinh_vien',
            'MaSP' => $maSP
        ]);

    } catch (\Throwable $e) {
        DB::rollBack();

        report($e);

        return response()->json([
            'status' => false,
            'message' => 'Xóa sản phẩm thất bại. Vui lòng thử lại.'
        ], 500);
    }
}
}
