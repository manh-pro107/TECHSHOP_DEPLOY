<?php

namespace App\Http\Controllers;

use App\Models\DanhMuc;
use Illuminate\Http\Request;
use App\Http\Requests\ThemDanhMucRequest;
use App\Http\Requests\SuaDanhMucRequest;

class DanhMucController extends Controller
{

    // Lấy danh mục đang hoạt động cho trang chủ khách hàng
        public function getDataClient()
        {
            $data = DanhMuc::where('TrangThaiDM', 'Hien')
                ->orderBy('MaDM', 'asc')
                ->get([
                    'MaDM',
                    'TenDM',
                    'TrangThaiDM'
                ]);

            return response()->json([
                'status' => true,
                'message' => 'Lấy danh mục khách hàng thành công',
                'data' => $data
            ]);
        }
    // Lấy tất cả danh mục, bao gồm cả danh mục đã ẩn
    public function getData()
    {
        $data = DanhMuc::orderBy('MaDM', 'desc')->get();

        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu danh mục thành công',
            'data' => $data
        ]);
    }

    // Thêm danh mục
    public function addData(ThemDanhMucRequest $request)
    {
        $data = DanhMuc::create([
            'TenDM' => $request->TenDM,
            'MoTa' => $request->MoTa,
            'TrangThaiDM' => 'Hien',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Thêm danh mục thành công',
            'data' => $data
        ]);
    }

    // Cập nhật tên và mô tả danh mục
    public function update(SuaDanhMucRequest $request)
    {
        $danhMuc = DanhMuc::find($request->id);

        if (!$danhMuc) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy danh mục'
            ], 404);
        }

        $danhMuc->TenDM = $request->TenDM;

        if ($request->has('MoTa')) {
            $danhMuc->MoTa = $request->MoTa;
        }

        $danhMuc->save();

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật danh mục thành công',
            'data' => $danhMuc
        ]);
    }

    // Ẩn danh mục thay vì xóa
    public function destroy(Request $request)
    {
        $request->validate([
            'id' => 'required|integer'
        ]);

        $danhMuc = DanhMuc::find($request->id);

        if (!$danhMuc) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy danh mục'
            ], 404);
        }

        $danhMuc->TrangThaiDM = 'An';
        $danhMuc->save();

        return response()->json([
            'status' => true,
            'message' => 'Ẩn danh mục thành công',
            'data' => $danhMuc
        ]);
    }

    // Hiện lại danh mục
    public function restore(Request $request)
    {
        $request->validate([
            'id' => 'required|integer'
        ]);

        $danhMuc = DanhMuc::find($request->id);

        if (!$danhMuc) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy danh mục'
            ], 404);
        }

        $danhMuc->TrangThaiDM = 'Hien';
        $danhMuc->save();

        return response()->json([
            'status' => true,
            'message' => 'Hiện danh mục thành công',
            'data' => $danhMuc
        ]);
    }
}