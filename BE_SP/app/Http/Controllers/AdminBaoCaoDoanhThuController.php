<?php

namespace App\Http\Controllers;




use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminBaoCaoDoanhThuController extends Controller
{
    public function index(Request $request)
    {
        try {
            // 1. Tham số lọc
            $days = (int) $request->query('days', 30);
            $margin = (int) $request->query('margin', 15);

            if (!in_array($days, [7, 30, 90, 365])) {
                $days = 30;
            }

            if (!in_array($margin, [10, 15, 20])) {
                $margin = 15;
            }

            $endDate = Carbon::now()->endOfDay();
            $startDate = Carbon::now()
                ->subDays($days - 1)
                ->startOfDay();

            // 2. Đơn hàng đã giao thành công
            $ordersQuery = DB::table('don_hangs')
                ->whereIn('TrangThaiDH', ['DaGiao'])
                ->whereBetween('NgayDat', [$startDate, $endDate]);

            $orders = (clone $ordersQuery)->get();

            // 3. Tổng doanh thu và số đơn
            $revenue = (float) $orders->sum('TongTien');
            $orderCount = $orders->count();

            $profit = round($revenue * $margin / 100);
            $estimatedCost = $revenue - $profit;
            $average = $orderCount > 0
                ? round($revenue / $orderCount)
                : 0;

            // 4. Dữ liệu biểu đồ
            $chart = [];

            if ($days <= 30) {
                // Biểu đồ theo ngày
                for ($i = 0; $i < $days; $i++) {
                    $date = $startDate->copy()->addDays($i);
                    $label = $date->format('d/m');

                    $dayOrders = $orders->filter(function ($order) use ($date) {
                        return Carbon::parse($order->NgayDat)->isSameDay($date);
                    });

                    $dayRevenue = (float) $dayOrders->sum('TongTien');

                    $chart[] = [
                        'label' => $label,
                        'revenue' => $dayRevenue,
                        'orders' => $dayOrders->count(),
                        'profit' => round($dayRevenue * $margin / 100),
                    ];
                }
            } else {
                // Biểu đồ theo tháng
                $monthCount = $days === 90 ? 3 : 12;

                for ($i = $monthCount - 1; $i >= 0; $i--) {
                    $month = Carbon::now()
                        ->startOfMonth()
                        ->subMonths($i);

                    $monthOrders = $orders->filter(function ($order) use ($month) {
                        return Carbon::parse($order->NgayDat)
                            ->format('Y-m') === $month->format('Y-m');
                    });

                    $monthRevenue = (float) $monthOrders->sum('TongTien');

                    $chart[] = [
                        'label' => $month->format('m/Y'),
                        'revenue' => $monthRevenue,
                        'orders' => $monthOrders->count(),
                        'profit' => round($monthRevenue * $margin / 100),
                    ];
                }
            }

            // 5. Cơ cấu doanh thu theo danh mục
            $categoryRows = DB::table('chi_tiet_don_hangs as ct')
                ->join('don_hangs as dh', 'ct.MaDH', '=', 'dh.MaDH')
                ->join('san_phams as sp', 'ct.MaSP', '=', 'sp.MaSP')
                ->join('danh_mucs as dm', 'sp.MaDM', '=', 'dm.MaDM')
                ->whereIn('dh.TrangThaiDH', ['DaGiao'])
                ->whereBetween('dh.NgayDat', [$startDate, $endDate])
                ->select(
                    'dm.MaDM',
                    'dm.TenDM',
                    DB::raw('SUM(ct.SoLuong * ct.GiaBan) as doanhThu')
                )
                ->groupBy('dm.MaDM', 'dm.TenDM')
                ->orderByDesc('doanhThu')
                ->get();

            $categoryTotal = (float) $categoryRows->sum('doanhThu');

            $categories = $categoryRows->map(function ($item) use ($categoryTotal) {
                return [
                    'MaDM' => $item->MaDM,
                    'name' => $item->TenDM,
                    'revenue' => (float) $item->doanhThu,
                    'percent' => $categoryTotal > 0
                        ? round($item->doanhThu / $categoryTotal * 100, 2)
                        : 0,
                ];
            });

            // 6. Bảng thống kê theo khoảng thời gian
            $table = [];

            if ($days <= 30) {
                // Gom 5 ngày thành một nhóm, riêng 7 ngày gom một nhóm
                $groupSize = $days === 7 ? 7 : 5;

                for ($i = 0; $i < count($chart); $i += $groupSize) {
                    $group = array_slice($chart, $i, $groupSize);

                    $groupRevenue = collect($group)->sum('revenue');
                    $groupOrders = collect($group)->sum('orders');

                    $table[] = [
                        'label' => $group[0]['label']
                            . ' - '
                            . $group[count($group) - 1]['label'],
                        'orders' => $groupOrders,
                        'revenue' => $groupRevenue,
                        'profit' => round($groupRevenue * $margin / 100),
                        'average' => $groupOrders > 0
                            ? round($groupRevenue / $groupOrders)
                            : 0,
                    ];
                }
            } else {
                foreach ($chart as $item) {
                    $table[] = [
                        'label' => $item['label'],
                        'orders' => $item['orders'],
                        'revenue' => $item['revenue'],
                        'profit' => $item['profit'],
                        'average' => $item['orders'] > 0
                            ? round($item['revenue'] / $item['orders'])
                            : 0,
                    ];
                }
            }

            // 7. Trả dữ liệu
            return response()->json([
                'status' => true,
                'message' => 'Thống kê báo cáo doanh thu thành công',
                'data' => [
                    'filters' => [
                        'days' => $days,
                        'margin' => $margin,
                        'startDate' => $startDate->format('Y-m-d'),
                        'endDate' => $endDate->format('Y-m-d'),
                    ],
                    'summary' => [
                        'revenue' => $revenue,
                        'orders' => $orderCount,
                        'profit' => $profit,
                        'estimatedCost' => $estimatedCost,
                        'margin' => $margin,
                        'average' => $average,
                    ],
                    'chart' => $chart,
                    'categories' => $categories,
                    'table' => $table,
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Lỗi khi thống kê báo cáo doanh thu',
            ], 500);
        }
    }
}
