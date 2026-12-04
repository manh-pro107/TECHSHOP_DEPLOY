
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ChatbotHistoryController;
use App\Http\Controllers\ChiTietDonHangController;
use App\Http\Controllers\ChiTietSanPhamController;
use App\Http\Controllers\DanhGiaController;
use App\Http\Controllers\DanhMucController;
use App\Http\Controllers\DonHangController;
use App\Http\Controllers\GioHangController;
use App\Http\Controllers\NguoiDungController;
use App\Http\Controllers\PhanQuyenController;
use App\Http\Controllers\PhieuXuatNhapController;
use App\Http\Controllers\SanPhamController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\YeuCauDoiTraController;
use App\Http\Controllers\YeuCauBaoHanhController;
use App\Http\Controllers\YeuCauBaoHanhAdminController;
use App\Http\Controllers\YeuCauDoiTraAdminController;
use App\Http\Controllers\DangKyController;
use App\Http\Controllers\QuenMatKhauController;
use App\Http\Controllers\UploadMinhChungController;
use App\Http\Controllers\ThongTinCaNhanController;
use App\Http\Controllers\KhoController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminBaoCaoDoanhThuController;
use App\Http\Controllers\TtsController;


use Illuminate\Support\Facades\Route;


// =====================================================
// PUBLIC - KHÔNG CẦN ĐĂNG NHẬP
// =====================================================
// Danh mục công khai cho trang chủ khách hàng
Route::get(
    '/client/danh-muc/get-data',
    [DanhMucController::class, 'getDataClient']
);
Route::post('/chatbot/tts', [TtsController::class, 'speak'])->middleware('throttle:20,1');

// =====================================
// QUÊN MẬT KHẨU - OTP GMAIL
// =====================================

// Gửi OTP đặt lại mật khẩu
Route::post(
    '/client/quen-mat-khau/gui-otp',
    [QuenMatKhauController::class, 'guiOtp']
)->middleware('throttle:3,1');

// Xác minh OTP
Route::post(
    '/client/quen-mat-khau/xac-minh-otp',
    [QuenMatKhauController::class, 'xacMinhOtp']
)->middleware('throttle:10,1');

// Đặt mật khẩu mới
Route::post(
    '/client/quen-mat-khau/dat-lai',
    [QuenMatKhauController::class, 'datLaiMatKhau']
)->middleware('throttle:5,1');




// Đăng ký tài khoản - gửi OTP Gmail
Route::post(
    '/client/dang-ky/gui-otp',
    [DangKyController::class, 'guiOtpDangKy']
)->middleware('throttle:5,1');

// Đăng ký tài khoản - xác minh OTP
Route::post(
    '/client/dang-ky/xac-minh-otp',
    [DangKyController::class, 'xacMinhOtpDangKy']
)->middleware('throttle:10,1');

// Đăng nhập khách hàng
Route::post('/client/dang-nhap', [AuthController::class, 'dangNhap']);

// Đăng nhập Admin
Route::post('/admin/dang-nhap', [
    AuthController::class,
    'dangNhapAdmin'
]);

// Kiểm tra token Admin
Route::get('/admin/check-token', [
    AuthController::class,
    'checkTokenAdmin'
])->middleware('check.login');


// Sản phẩm
Route::get('/san-pham/get-data', [SanPhamController::class, 'getData']);
Route::get('/san-pham/tim-kiem/{keyword}', [SanPhamController::class, 'search']);


// Chi tiết sản phẩm
Route::get(
    '/chi-tiet-san-pham/get-data',
    [ChiTietSanPhamController::class, 'getData']
);

Route::get(
    '/chi-tiet-san-pham/get-detail/{MaSP}',
    [ChiTietSanPhamController::class, 'getDetail']
);


// Đánh giá công khai
Route::get('/danh-gia/get-data/{MaSP}', [DanhGiaController::class, 'getData']);


// Chatbot
Route::post('/chatbot', [ChatbotController::class, 'chat']);
Route::get('/chatbot/history', [ChatbotController::class, 'history']);


// =====================================================
// NHẬP KHO
// QUẢN LÝ CỬA HÀNG (1) VÀ NHÂN VIÊN KHO (3)
// =====================================================




// =====================================================
// API CẦN ĐĂNG NHẬP
// GIỮ NGUYÊN CÁC API CŨ
// =====================================================

Route::middleware('check.login')->group(function () {

    Route::get(
        '/voucher/kiem-tra',
        [VoucherController::class, 'kiemTra']
    );


    // -------------------------
    // Tài khoản
    // -------------------------

    Route::get('/client/check-token', [AuthController::class, 'checkToken']);

    Route::post('/client/dang-xuat', [AuthController::class, 'dangXuat']);


    // -------------------------
    // Giỏ hàng
    // -------------------------

    Route::get('/gio-hang/get-data', [GioHangController::class, 'getData']);

    Route::post('/gio-hang/add-data', [GioHangController::class, 'addData']);

    Route::put('/gio-hang/update', [GioHangController::class, 'update']);

    Route::delete('/gio-hang/delete', [GioHangController::class, 'destroy']);


    // -------------------------
    // Đơn hàng của khách hàng
    // -------------------------

    Route::get('/don-hang/get-data', [DonHangController::class, 'getData']);

    Route::post('/don-hang/add-data', [DonHangController::class, 'addData']);

    Route::delete('/don-hang/delete', [DonHangController::class, 'cancel']);


    // -------------------------
    // Chi tiết đơn hàng
    // -------------------------

    Route::get(
        '/chi-tiet-don-hang/get-data/{MaDH}',
        [ChiTietDonHangController::class, 'getData']
    );


    // -------------------------
    // Đánh giá
    // -------------------------

    Route::post('/danh-gia/add-data', [DanhGiaController::class, 'addData']);

    Route::put('/danh-gia/update', [DanhGiaController::class, 'update']);

    Route::delete('/danh-gia/delete', [DanhGiaController::class, 'destroy']);

});

// QUẢN LÝ THÔNG TIN CÁ NHÂN
Route::get(
    '/client/thong-tin-ca-nhan',
    [ThongTinCaNhanController::class, 'show']
);

Route::put(
    '/client/cap-nhat-thong-tin',
    [ThongTinCaNhanController::class, 'update']
);

Route::post(
    '/client/cap-nhat-avatar',
    [ThongTinCaNhanController::class, 'updateAvatar']
);

Route::put(
    '/client/doi-mat-khau',
    [ThongTinCaNhanController::class, 'changePassword']
);

// =====================================================
// KHÁCH HÀNG - YÊU CẦU ĐỔI HÀNG / TRẢ HÀNG
// CHỈ KHÁCH HÀNG (MaQuyen = 4)
// =====================================================

Route::middleware('check.role:4')->group(function () {
    Route::post(
        '/upload/minh-chung',
        [UploadMinhChungController::class, 'upload']
    );
    // Khách hàng đồng ý hoặc từ chối báo giá
Route::put(
    '/bao-hanh/phan-hoi-bao-gia',
    [YeuCauBaoHanhController::class, 'phanHoiBaoGia']
);

// Khách hàng thông báo đã thanh toán
Route::put(
    '/bao-hanh/thong-bao-thanh-toan',
    [YeuCauBaoHanhController::class, 'thongBaoThanhToan']
);

    // Danh sách yêu cầu đổi trả của khách
    Route::get(
        '/doi-tra/get-data',
        [YeuCauDoiTraController::class, 'getData']
    );

    // Chi tiết một yêu cầu
    Route::get(
        '/doi-tra/get-detail/{MaYCDT}',
        [YeuCauDoiTraController::class, 'show']
    );

    // Khách gửi yêu cầu đổi hàng / trả hàng hoàn tiền
    Route::post(
        '/doi-tra/add-data',
        [YeuCauDoiTraController::class, 'addData']
    );



       // Danh sách yêu cầu bảo hành
       Route::get(
        '/bao-hanh/get-data',
        [YeuCauBaoHanhController::class, 'getData']
    );

    // Chi tiết yêu cầu bảo hành
    Route::get(
        '/bao-hanh/get-detail/{MaYCBH}',
        [YeuCauBaoHanhController::class, 'show']
    );

    // Gửi yêu cầu bảo hành
    Route::post(
        '/bao-hanh/add-data',
        [YeuCauBaoHanhController::class, 'addData']
    );

});


// =====================================================
// NHÂN VIÊN BÁN HÀNG
// QUẢN LÝ CỬA HÀNG (1) + NHÂN VIÊN BÁN HÀNG (2)
// =====================================================

Route::middleware('check.role:1,2')->group(function () {
     // Danh sách yêu cầu đổi trả
     Route::get(
        '/admin/doi-tra/get-data',
        [YeuCauDoiTraAdminController::class, 'getData']
    );

    // Chi tiết yêu cầu đổi trả
    Route::get(
        '/admin/doi-tra/get-detail/{MaYCDT}',
        [YeuCauDoiTraAdminController::class, 'show']
    );

    // Cập nhật trạng thái đổi trả
    Route::put(
        '/admin/doi-tra/update-status',
        [YeuCauDoiTraAdminController::class, 'updateStatus']
    );

    // Xác nhận đã hoàn tiền
    Route::put(
        '/admin/doi-tra/xac-nhan-hoan-tien',
        [YeuCauDoiTraAdminController::class, 'xacNhanHoanTien']
    );

// =============================================
// QUẢN LÝ YÊU CẦU BẢO HÀNH
// QUẢN LÝ (1) + NHÂN VIÊN BÁN HÀNG (2)
// =============================================

// Danh sách yêu cầu bảo hành
Route::get(
    '/admin/bao-hanh/get-data',
    [YeuCauBaoHanhAdminController::class, 'getData']
);

// Chi tiết yêu cầu bảo hành
Route::get(
    '/admin/bao-hanh/get-detail/{MaYCBH}',
    [YeuCauBaoHanhAdminController::class, 'show']
);

// Lập báo giá bảo hành
Route::put(
    '/admin/bao-hanh/lap-bao-gia',
    [YeuCauBaoHanhAdminController::class, 'lapBaoGia']
);

// Xác nhận khách đã thanh toán
Route::put(
    '/admin/bao-hanh/xac-nhan-thanh-toan',
    [YeuCauBaoHanhAdminController::class, 'xacNhanThanhToan']
);

// Cập nhật tiến độ bảo hành
Route::put(
    '/admin/bao-hanh/update-status',
    [YeuCauBaoHanhAdminController::class, 'updateStatus']
);
    // -------------------------
    // Quản lý đơn hàng
    // -------------------------

    Route::get(
        '/admin/don-hang/get-data',
        [DonHangController::class, 'getDataAdmin']
    );

    Route::put(
        '/admin/don-hang/update',
        [DonHangController::class, 'update']
    );

    Route::delete(
        '/admin/don-hang/delete',
        [DonHangController::class, 'cancel']
    );


    // -------------------------
    // Quản lý sản phẩm
    // -------------------------

    Route::post('/san-pham/add-data', [SanPhamController::class, 'addData']);

    Route::put('/san-pham/update', [SanPhamController::class, 'update']);

    Route::delete('/san-pham/delete', [SanPhamController::class, 'destroy']);


    // -------------------------
    // Chi tiết sản phẩm
    // -------------------------

    Route::post(
        '/chi-tiet-san-pham/add-data',
        [ChiTietSanPhamController::class, 'addData']
    );

    Route::put(
        '/chi-tiet-san-pham/update',
        [ChiTietSanPhamController::class, 'update']
    );

    Route::delete(
        '/chi-tiet-san-pham/delete',
        [ChiTietSanPhamController::class, 'destroy']
    );


    // -------------------------
    // Quản lý đánh giá
    // -------------------------

    Route::get(
        '/admin/danh-gia/get-data',
        [DanhGiaController::class, 'getDataAdmin']
    );

    Route::put(
        '/admin/danh-gia/update-status',
        [DanhGiaController::class, 'updateStatusAdmin']
    );

    Route::delete(
        '/admin/danh-gia/delete',
        [DanhGiaController::class, 'destroyAdmin']
    );


    // -------------------------
    // Quản lý lịch sử Chatbot AI
    // -------------------------

    Route::get(
        '/admin/chatbot-histories',
        [ChatbotHistoryController::class, 'index']
    );

    Route::get(
        '/admin/chatbot-histories/{id}',
        [ChatbotHistoryController::class, 'show']
    );

});



// =====================================================
// QUẢN LÝ KHO
// QUẢN LÝ CỬA HÀNG (1) + NHÂN VIÊN KHO (3)
// =====================================================

Route::middleware('check.role:1,3')->group(function () {

    // Nhập lại hàng khách trả sau khi kiểm tra đạt
Route::post(
    '/phieu-xuat-nhap/nhap-hang-doi-tra',
    [PhieuXuatNhapController::class, 'nhapHangDoiTra']
);
    // Danh sách tồn kho và thống kê
    Route::get(
        '/kho/ton-kho',
        [KhoController::class, 'index']
    );

    // Chi tiết tồn kho sản phẩm
    Route::get(
        '/kho/ton-kho/{MaSP}',
        [KhoController::class, 'show']
    );

    // Kiểm kê kho
    Route::post(
        '/kho/kiem-ke',
        [KhoController::class, 'kiemKe']
    );

    // Nhập kho
    Route::post(
        '/phieu-xuat-nhap/nhap-kho',
        [PhieuXuatNhapController::class, 'nhapKho']
    );

    // Xuất kho
    Route::post(
        '/phieu-xuat-nhap/xuat-kho',
        [PhieuXuatNhapController::class, 'xuatKho']
    );

    // Lịch sử nhập xuất kho
    Route::get(
        '/phieu-xuat-nhap/lich-su',
        [PhieuXuatNhapController::class, 'lichSu']
    );

});

// =====================================================
// QUẢN TRỊ HỆ THỐNG
// CHỈ QUẢN LÝ CỬA HÀNG (MaQuyen = 1)
// =====================================================

Route::middleware('check.role:1')->group(function () {


    Route::get('/admin/bao-cao-doanh-thu', 
    [AdminBaoCaoDoanhThuController::class, 'index']);
    //tổng quan
    Route::get('/admin/dashboard/thong-ke', 
    [AdminDashboardController::class, 'thongKe']);
    // -------------------------
    // Phân quyền
    // -------------------------

    Route::get('/phan-quyen/get-data', [PhanQuyenController::class, 'getData']);


    
    // -------------------------
    // Người dùng
    // -------------------------

    // Lấy danh sách người dùng
    Route::get('/nguoi-dung/get-data', [NguoiDungController::class, 'getData']);

    // Thêm người dùng
    Route::post('/nguoi-dung/add-data', [NguoiDungController::class, 'addData']);

    // Cập nhật thông tin
    Route::put('/nguoi-dung/update', [NguoiDungController::class, 'update']);

    // Cấp quyền / thay đổi vai trò
    Route::put('/nguoi-dung/phan-quyen', [NguoiDungController::class, 'capQuyen']);

    // Thu hồi quyền quản trị
    Route::put('/nguoi-dung/thu-hoi-quyen', [NguoiDungController::class, 'thuHoiQuyen']);

    // Khóa tài khoản
    Route::put('/nguoi-dung/khoa', [NguoiDungController::class, 'khoaTaiKhoan']);

    // Mở khóa tài khoản
    Route::put('/nguoi-dung/mo-khoa', [NguoiDungController::class, 'moKhoaTaiKhoan']);



    // -------------------------
    // Danh mục
    // -------------------------

    Route::get('/danh-muc/get-data', [DanhMucController::class, 'getData']);

    Route::post('/danh-muc/add-data', [DanhMucController::class, 'addData']);

    Route::put('/danh-muc/update', [DanhMucController::class, 'update']);

    Route::delete('/danh-muc/delete', [DanhMucController::class, 'destroy']);

    Route::put('/danh-muc/restore', [DanhMucController::class, 'restore']);


    // -------------------------
    // Voucher
    // -------------------------

    Route::get('/voucher/get-data', [VoucherController::class, 'getData']);

    Route::post('/voucher/add-data', [VoucherController::class, 'addData']);

    Route::put('/voucher/update', [VoucherController::class, 'update']);

    Route::delete('/voucher/delete', [VoucherController::class, 'destroy']);

});
