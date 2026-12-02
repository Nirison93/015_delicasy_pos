<?php

namespace App\Http\Controllers;

use App\Models\CompanyInfo;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Services\CashDrawerReconciliationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SubReportController extends Controller
{
    // ─────────────────────────────────────────────────────────────
    //  Shared: parse date range from request
    // ─────────────────────────────────────────────────────────────
    private function dateRange(Request $request): array
    {
        $startRaw = $request->input('start_date');
        $endRaw   = $request->input('end_date');
        return [
            $startRaw ? Carbon::parse($startRaw)->startOfDay() : null,
            $endRaw   ? Carbon::parse($endRaw)->endOfDay()     : null,
            $startRaw,
            $endRaw,
        ];
    }

    private function applyWindow($query, $from, $to, string $column = 'created_at'): void
    {
        if ($from && $to)   { $query->whereBetween($column, [$from, $to]); }
        elseif ($from)      { $query->where($column, '>=', $from); }
        elseif ($to)        { $query->where($column, '<=', $to); }
    }

    // ─────────────────────────────────────────────────────────────
    //  1. Category Wise Sales
    // ─────────────────────────────────────────────────────────────
    public function categoryWiseSales(Request $request)
    {
        if (!Gate::allows('hasRole', ['Admin'])) abort(403);

        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        [$from, $to, $startRaw, $endRaw] = $this->dateRange($request);

        $categoryQuery = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id');
        $this->applyWindow($categoryQuery, $from, $to, 'sales.created_at');
        $categoryQuery
            ->selectRaw("
                COALESCE(categories.name, 'Uncategorised') as category,
                COALESCE(MIN(categories.id), 0) as category_id,
                SUM(sale_items.quantity) as qty,
                SUM(sale_items.total_price) as total,
                COUNT(DISTINCT sales.id) as transactions
            ")
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->orderBy('category');

        $categoryRows = $categoryQuery->get();
        $currentPage = LengthAwarePaginator::resolveCurrentPage('page');
        $rows = new LengthAwarePaginator(
            $categoryRows->forPage($currentPage, $perPage)->values(),
            $categoryRows->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
        $rows->withQueryString();

        $salesCountQuery = Sale::query();
        $this->applyWindow($salesCountQuery, $from, $to, 'sales.created_at');

        $summary = [
            'category_count' => $categoryRows->count(),
            'total_qty' => (float) $categoryRows->sum(fn ($row) => (float) $row->qty),
            'total_revenue' => (float) $categoryRows->sum(fn ($row) => (float) $row->total),
            'total_transactions' => (int) $salesCountQuery->distinct('sales.id')->count('sales.id'),
        ];

        return Inertia::render('Reports/CategoryWiseSales', [
            'rows'        => $rows,
            'chartRows'   => $categoryRows->values(),
            'summary'     => $summary,
            'startDate'   => $startRaw,
            'endDate'     => $endRaw,
            'companyInfo' => CompanyInfo::first(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    //  2. Order Type Report
    // ─────────────────────────────────────────────────────────────
    public function orderTypeReport(Request $request)
    {
        if (!Gate::allows('hasRole', ['Admin'])) abort(403);

        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        [$from, $to, $startRaw, $endRaw] = $this->dateRange($request);

        $salesQuery = Sale::query();
        $this->applyWindow($salesQuery, $from, $to);
        $rows = $salesQuery
            ->selectRaw("
                COALESCE(NULLIF(order_type, ''), 'Unknown') as order_type,
                COUNT(*) as transactions,
                COALESCE(SUM(total_amount), 0) as total,
                COALESCE(SUM(discount), 0) as discount,
                COALESCE(SUM(total_amount - COALESCE(total_cost, 0)), 0) as profit
            ")
            ->groupByRaw("COALESCE(NULLIF(order_type, ''), 'Unknown')")
            ->orderByDesc('total')
            ->orderBy('order_type')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Reports/OrderTypeReport', [
            'rows'        => $rows,
            'startDate'   => $startRaw,
            'endDate'     => $endRaw,
            'companyInfo' => CompanyInfo::first(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    //  3. Bar Sales Report  (categories whose category_type = 'bar'
    //     OR whose name contains 'bar', case-insensitive)
    // ─────────────────────────────────────────────────────────────
    public function barSalesReport(Request $request)
    {
        if (!Gate::allows('hasRole', ['Admin'])) abort(403);

        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        [$from, $to, $startRaw, $endRaw] = $this->dateRange($request);

        $barCategories = Category::where('category_type', 1)->orderBy('name')->pluck('name')->toArray();

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('categories.category_type', 1);
        $this->applyWindow($rows, $from, $to, 'sales.created_at');
        $rows = $rows
            ->selectRaw("
                products.name as product,
                COALESCE(MIN(categories.name), 'N/A') as category,
                SUM(sale_items.quantity) as qty,
                SUM(sale_items.total_price) as total
            ")
            ->groupBy('products.name')
            ->orderByDesc('total')
            ->orderBy('product')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Reports/BarSalesReport', [
            'rows'          => $rows,
            'barCategories' => $barCategories,
            'startDate'     => $startRaw,
            'endDate'       => $endRaw,
            'companyInfo'   => CompanyInfo::first(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    //  4. Payment Method Report
    // ─────────────────────────────────────────────────────────────
    public function paymentMethodReport(Request $request, CashDrawerReconciliationService $service)
    {
        if (!Gate::allows('hasRole', ['Admin'])) abort(403);

        [$from, $to, $startRaw, $endRaw] = $this->dateRange($request);

        $salesQuery = Sale::query();
        $this->applyWindow($salesQuery, $from, $to);
        $salesByMethod = $salesQuery
            ->select('payment_method')
            ->selectRaw('COUNT(*) as transactions, SUM(total_amount) as total')
            ->groupBy('payment_method')
            ->get();

        $labels = [
            'cash' => 'Cash',
            'card' => 'Card',
            'qr' => 'QR / Online',
            'bank_transfer' => 'Bank Transfer',
            'other' => 'Other',
        ];

        $buckets = [];
        foreach ($labels as $key => $label) {
            $buckets[$key] = ['method' => $label, 'transactions' => 0, 'total' => 0.0];
        }

        foreach ($salesByMethod as $sale) {
            $bucket = $service->bucketPaymentMethod($sale->payment_method);
            $buckets[$bucket]['transactions'] += (int) $sale->transactions;
            $buckets[$bucket]['total'] += (float) $sale->total;
        }

        $grandTotal = array_sum(array_column($buckets, 'total'));
        foreach ($buckets as &$row) {
            $row['total'] = round($row['total'], 2);
            $row['percent'] = $grandTotal > 0 ? round(($row['total'] / $grandTotal) * 100, 1) : 0;
        }
        unset($row);

        return Inertia::render('Reports/PaymentMethod', [
            'buckets'     => array_values($buckets),
            'grandTotal'  => round($grandTotal, 2),
            'startDate'   => $startRaw,
            'endDate'     => $endRaw,
            'companyInfo' => CompanyInfo::first(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    //  5. Expense Report
    // ─────────────────────────────────────────────────────────────
    public function expenseReport(Request $request)
    {
        if (!Gate::allows('hasRole', ['Admin'])) abort(403);

        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        [$from, $to, $startRaw, $endRaw] = $this->dateRange($request);

        $userId = $request->input('user_id');
        $category = $request->input('category');
        $paymentMethod = $request->input('payment_method');

        $applyFilters = function ($query) use ($from, $to, $userId, $category, $paymentMethod) {
            $this->applyWindow($query, $from, $to);
            if ($userId) {
                $query->where('user_id', $userId);
            }
            if ($category) {
                $query->where('category', $category);
            }
            if ($paymentMethod) {
                $query->where('payment_method', $paymentMethod);
            }
        };

        $expenseQuery = Expense::with(['user', 'cashDrawer']);
        $applyFilters($expenseQuery);
        $expensesPaginated = $expenseQuery->orderBy('created_at', 'desc')->paginate($perPage);

        $allExpensesQuery = Expense::query();
        $applyFilters($allExpensesQuery);
        $expenseTotals = (clone $allExpensesQuery)
            ->selectRaw('COALESCE(SUM(amount), 0) as total_amount, COUNT(*) as total_count')
            ->first();

        $totalsByPaymentMethod = [];
        (clone $allExpensesQuery)
            ->select('payment_method')
            ->selectRaw('SUM(amount) as total_amount')
            ->groupBy('payment_method')
            ->get()
            ->each(function ($row) use (&$totalsByPaymentMethod) {
                $totalsByPaymentMethod[$row->payment_method ?? 'N/A'] = round((float) $row->total_amount, 2);
            });

        $categories = Expense::whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return Inertia::render('Reports/Expense', [
            'expenses'              => $expensesPaginated,
            'totalExpenses'         => round((float) $expenseTotals->total_amount, 2),
            'totalCount'            => (int) $expenseTotals->total_count,
            'totalsByPaymentMethod' => $totalsByPaymentMethod,
            'categories'            => $categories,
            'cashiers'              => User::whereIn('role_type', ['Admin', 'Manager', 'Cashier'])->select('id', 'name')->orderBy('name')->get(),
            'filters' => [
                'user_id' => $userId,
                'category' => $category,
                'payment_method' => $paymentMethod,
            ],
            'startDate'   => $startRaw,
            'endDate'     => $endRaw,
            'companyInfo' => CompanyInfo::first(),
        ]);
    }
}
