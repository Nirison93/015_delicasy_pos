<?php

namespace App\Http\Controllers;
use Carbon\Carbon;
use App\Models\CompanyInfo;
use App\Models\Product;
use App\Models\Report;
use App\Models\Sale;
use App\Models\CashDrawer;
use App\Models\SaleItem;
use App\Models\Expense;
use App\Models\Refund;
use App\Models\User;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReportController extends Controller
{
    /**
     * Display a listing of the resource.
     */





  public function index(Request $request)
{
    if (!Gate::allows('hasRole', ['Admin'])) {
        abort(403, 'Unauthorized');
    }

    $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
    $productsPerPage = max(1, min(100, (int) $request->input('products_per_page', 10)));
    $sortBy = in_array($request->input('sort_by'), ['total_amount', 'sale_date', 'created_at'], true)
        ? $request->input('sort_by')
        : 'created_at';
    $requestedSortDir = $request->input('sort_dir', 'desc');
    $sortDir = is_string($requestedSortDir) && strtolower($requestedSortDir) === 'asc' ? 'asc' : 'desc';

    $startDateRaw = $request->input('start_date');
    $endDateRaw   = $request->input('end_date');

    $from = $startDateRaw ? Carbon::parse($startDateRaw)->startOfDay() : null;
    $to   = $endDateRaw   ? Carbon::parse($endDateRaw)->endOfDay()     : null;

    $applyCreatedWindow = function ($q, $column = 'created_at') use ($from, $to) {
        if ($from && $to) {
            $q->whereBetween($column, [$from, $to]);
        } elseif ($from) {
            $q->where($column, '>=', $from);
        } elseif ($to) {
            $q->where($column, '<=', $to);
        }
    };

    // -------- Top Products (paginated) --------
    $productsQuery = Product::query()->select([
        'id',
        'name',
        'discount',
        'selling_price',
        'cost_price',
        'created_at',
    ]);
    if ($from || $to) {
        $productsQuery->whereHas('saleItems.sale', function ($q) use ($applyCreatedWindow) {
            $applyCreatedWindow($q);
        });
    }
    $productsPaginated = $productsQuery
        ->orderBy('created_at', 'desc')
        ->paginate($productsPerPage, ['*'], 'products_page');

    $productIds = $productsPaginated->getCollection()->pluck('id');
    $salesQuantities = $productIds->isEmpty()
        ? collect()
        : SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereIn('sale_items.product_id', $productIds)
            ->when($from || $to, fn($query) => $applyCreatedWindow($query, 'sales.created_at'))
            ->select('sale_items.product_id')
            ->selectRaw('SUM(sale_items.quantity) as total_sales_qty')
            ->groupBy('sale_items.product_id')
            ->get()
            ->keyBy('product_id');

    $productsPaginated->getCollection()->transform(function ($product) use ($salesQuantities) {
        $product->sales_qty = (float) ($salesQuantities->get($product->id)->total_sales_qty ?? 0);
        return $product;
    });

    // -------- Sales (paginated) --------
    $salesQuery = Sale::query()
        ->select([
            'id',
            'customer_id',
            'user_id',
            'employee_id',
            'cash_drawer_id',
            'owner_id',
            'order_id',
            'total_amount',
            'total_cost',
            'discount',
            'custom_discount',
            'service_charge',
            'payment_method',
            'sale_date',
            'cash',
            'order_type',
            'bank_name',
            'card_last4',
            'owner_discount_value',
            'created_at',
        ])
        ->with([
            'saleItems:id,sale_id,product_id,quantity,unit_price,total_price',
            'saleItems.product:id,name',
            'customer:id,name',
            'user:id,name',
            'refunds:id,sale_id,amount',
        ]);
    $applyCreatedWindow($salesQuery);

    if (in_array($sortBy, ['total_amount', 'sale_date'])) {
        $salesQuery->orderBy($sortBy, $sortDir);
    } else {
        $salesQuery->orderBy('created_at', $sortDir);
    }
    $salesQuery->orderBy('id', $sortDir);

    $salesPaginated = $salesQuery->paginate($perPage, ['*'], 'sales_page');

    // -------- Aggregate full filtered totals in the database --------
    $allSalesQuery = Sale::query();
    $applyCreatedWindow($allSalesQuery);
    $totals = (clone $allSalesQuery)->selectRaw('
        COALESCE(SUM(total_amount), 0) as total_sale_amount,
        COALESCE(SUM(total_cost), 0) as total_cost,
        COALESCE(SUM(discount), 0) as total_product_discount,
        COALESCE(SUM(custom_discount), 0) as total_custom_discount,
        COALESCE(SUM(owner_discount_value), 0) as total_owner_discount,
        COALESCE(SUM(total_amount + (total_amount * COALESCE(service_charge, 0) / 100)), 0) as total_with_service,
        COALESCE(SUM(total_amount - COALESCE(total_cost, 0)), 0) as page_profit_total,
        COUNT(*) as total_transactions,
        COUNT(DISTINCT customer_id) + CASE WHEN COUNT(*) > COUNT(customer_id) THEN 1 ELSE 0 END as total_customers
    ')->first();

    $totalSaleAmount         = (float) $totals->total_sale_amount;
    $totalCost               = (float) $totals->total_cost;
    $totalProductDiscountLkr = (float) $totals->total_product_discount;
    $totalCustomDiscountLkr  = (float) $totals->total_custom_discount;
    $totalOwnerDiscount      = (float) $totals->total_owner_discount;
    $totalTransactions       = (int) $totals->total_transactions;
    $averageTransactionValue = $totalTransactions > 0 ? ($totalSaleAmount / $totalTransactions) : 0;
    $totalCustomer           = (int) $totals->total_customers;
    $netProfit               = $totalSaleAmount - $totalCost - ($totalProductDiscountLkr + $totalCustomDiscountLkr);

    $totalRefunds = round((float) Refund::query()
        ->whereIn('sale_id', (clone $allSalesQuery)->select('id'))
        ->sum('amount'), 2);

    $categorySales = SaleItem::query()
        ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
        ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
        ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
        ->when($from || $to, fn($query) => $applyCreatedWindow($query, 'sales.created_at'))
        ->selectRaw("COALESCE(categories.name, 'No Category') as category_name, SUM(sale_items.total_price) as total")
        ->groupBy('category_name')
        ->get()
        ->mapWithKeys(fn($row) => [$row->category_name => (float) $row->total])
        ->all();

    $paymentMethodTotals = [];
    (clone $allSalesQuery)
        ->select('payment_method')
        ->selectRaw('SUM(total_amount) as total')
        ->groupBy('payment_method')
        ->get()
        ->each(function ($row) use (&$paymentMethodTotals) {
            $paymentMethodTotals[$row->payment_method ?? 'N/A'] = (float) $row->total;
        });

    $employeeSalesSummary = [];
    Sale::query()
        ->join('employees', 'employees.id', '=', 'sales.employee_id')
        ->when($from || $to, fn($query) => $applyCreatedWindow($query, 'sales.created_at'))
        ->selectRaw('employees.name as employee_name, SUM(sales.total_amount - COALESCE(sales.discount, 0) - COALESCE(sales.custom_discount, 0)) as total_sales_amount')
        ->groupBy('employees.name')
        ->get()
        ->each(function ($row) use (&$employeeSalesSummary) {
            $employeeSalesSummary[$row->employee_name] = [
                'Employee Name' => $row->employee_name,
                'Total Sales Amount' => (float) $row->total_sales_amount,
            ];
        });

    $productQuantities = [];
    SaleItem::query()
        ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
        ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
        ->when($from || $to, fn($query) => $applyCreatedWindow($query, 'sales.created_at'))
        ->selectRaw("COALESCE(products.name, 'N/A') as product_name, SUM(sale_items.quantity) as quantity")
        ->groupBy('product_name')
        ->get()
        ->each(function ($row) use (&$productQuantities) {
            $productQuantities[$row->product_name] = (float) $row->quantity;
        });

    $summaryQuantity = (float) SaleItem::query()
        ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
        ->when($from || $to, fn($query) => $applyCreatedWindow($query, 'sales.created_at'))
        ->sum('sale_items.quantity');

    // Lightweight Cash Drawer summary for the same date range (Section 13 —
    // extends the Sales Report rather than duplicating a Daily Summary page)
    $drawersInRangeQuery = CashDrawer::query();
    if ($from && $to) {
        $drawersInRangeQuery->whereBetween('opened_at', [$from, $to]);
    } elseif ($from) {
        $drawersInRangeQuery->where('opened_at', '>=', $from);
    } elseif ($to) {
        $drawersInRangeQuery->where('opened_at', '<=', $to);
    }
    $drawersInRange = $drawersInRangeQuery
        ->selectRaw("
            COUNT(*) as total_drawers,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN variance ELSE 0 END), 0) as total_variance,
            COALESCE(SUM(CASE WHEN requires_approval = 1 AND approved_at IS NULL THEN 1 ELSE 0 END), 0) as pending_approval_count
        ")
        ->first();
    $cashDrawerSummary = [
        'total_drawers' => (int) $drawersInRange->total_drawers,
        'total_variance' => round((float) $drawersInRange->total_variance, 2),
        'pending_approval_count' => (int) $drawersInRange->pending_approval_count,
    ];

    return Inertia::render('Reports/Index', [
        'products'                  => $productsPaginated,
        'sales'                     => $salesPaginated,

        'totalSaleAmount'           => round($totalSaleAmount, 2),
        'totalDiscountLkr'          => round($totalProductDiscountLkr, 2),
        'totalCustomDiscountLkr'    => round($totalCustomDiscountLkr, 2),
        'netProfit'                 => round($netProfit, 2),
        'totalTransactions'         => $totalTransactions,
        'averageTransactionValue'   => round($averageTransactionValue, 2),
        'totalCustomer'             => $totalCustomer,
        'totalRefunds'              => $totalRefunds,
        'salesSummary'              => [
            'total_quantity' => $summaryQuantity,
            'final_sales_amount' => round(max(
                0,
                (float) $totals->total_with_service - $totalCustomDiscountLkr - $totalOwnerDiscount
            ), 2),
            'total_discounts' => round($totalCustomDiscountLkr + $totalOwnerDiscount, 2),
            'profit' => round((float) $totals->page_profit_total, 2),
        ],
        'cashDrawerSummary'         => $cashDrawerSummary,

        'startDate'                 => $startDateRaw,
        'endDate'                   => $endDateRaw,

        'categorySales'             => $categorySales,
        'employeeSalesSummary'      => $employeeSalesSummary,
        'paymentMethodTotals'       => $paymentMethodTotals,
        'productQuantities'         => $productQuantities,
        'companyInfo'               => CompanyInfo::first(),
    ]);
}

    /**
     * Cash Drawer Report — reconciliation history + payment-method breakdown.
     */
    public function cashDrawerReport(Request $request)
    {
        if (!Gate::allows('hasRole', ['Admin', 'Manager'])) {
            abort(403, 'Unauthorized');
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        $startDateRaw = $request->input('start_date');
        $endDateRaw = $request->input('end_date');
        $userId = $request->input('user_id');
        $drawerId = $request->input('drawer_id');
        $status = $request->input('status'); // open | closed | pending_approval
        $paymentMethod = $request->input('payment_method');

        $from = $startDateRaw ? Carbon::parse($startDateRaw)->startOfDay() : null;
        $to = $endDateRaw ? Carbon::parse($endDateRaw)->endOfDay() : null;

        $applyFilters = function ($query) use ($from, $to, $userId, $drawerId, $status, $paymentMethod) {
            if ($from && $to) {
                $query->whereBetween('cash_drawers.opened_at', [$from, $to]);
            } elseif ($from) {
                $query->where('cash_drawers.opened_at', '>=', $from);
            } elseif ($to) {
                $query->where('cash_drawers.opened_at', '<=', $to);
            }

            if ($userId) {
                $query->where(function ($q) use ($userId) {
                    $q->where('opened_by', $userId)->orWhere('closed_by', $userId);
                });
            }

            if ($drawerId) {
                $query->where('cash_drawers.id', $drawerId);
            }

            if ($status === 'pending_approval') {
                $query->where('requires_approval', true)->whereNull('approved_at');
            } elseif (in_array($status, ['open', 'closed'])) {
                $query->where('status', $status);
            }

            if ($paymentMethod) {
                $query->whereHas('sales', function ($q) use ($paymentMethod) {
                    $q->whereRaw('LOWER(payment_method) = ?', [strtolower($paymentMethod)]);
                });
            }
        };

        // Query for pagination (drawers only)
        $drawerQuery = CashDrawer::with(['openedByUser', 'closedByUser', 'approvedByUser']);
        $applyFilters($drawerQuery);
        $cashDrawersPaginated = $drawerQuery->orderBy('cash_drawers.opened_at', 'desc')->paginate($perPage);

        // Query all drawers (unfiltered by pagination) for statistics
        $allDrawersQuery = CashDrawer::query();
        $applyFilters($allDrawersQuery);
        $drawerTotals = (clone $allDrawersQuery)->selectRaw("
            COUNT(*) as total_drawers,
            COALESCE(SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END), 0) as open_drawers,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END), 0) as closed_drawers,
            COALESCE(SUM(CASE WHEN requires_approval = 1 AND approved_at IS NULL THEN 1 ELSE 0 END), 0) as pending_approval_count,
            COALESCE(SUM(opening_balance), 0) as total_opening_balance,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN closing_balance ELSE 0 END), 0) as total_closing_balance,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN total_expenses ELSE 0 END), 0) as total_expenses,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN variance ELSE 0 END), 0) as total_variance,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN cash_sales ELSE 0 END), 0) as cash_sales,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN card_sales ELSE 0 END), 0) as card_sales,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN qr_sales ELSE 0 END), 0) as qr_sales,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN bank_transfer_sales ELSE 0 END), 0) as bank_transfer_sales,
            COALESCE(SUM(CASE WHEN status = 'closed' THEN other_sales ELSE 0 END), 0) as other_sales
        ")->first();

        // Query expenses within the same date window (for the "Expenses in this
        // period" mini table — some expenses may not be linked to a drawer)
        $expenseQuery = Expense::with('user');
        if ($from && $to) {
            $expenseQuery->whereBetween('created_at', [$from, $to]);
        } elseif ($from) {
            $expenseQuery->where('created_at', '>=', $from);
        } elseif ($to) {
            $expenseQuery->where('created_at', '<=', $to);
        }
        if ($userId) {
            $expenseQuery->where('user_id', $userId);
        }
        $expensesPaginated = $expenseQuery->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'expenses_page');

        // Payment totals and variance groups are aggregated without hydrating every drawer.
        $paymentMethodTotals = [
            'cash' => round((float) $drawerTotals->cash_sales, 2),
            'card' => round((float) $drawerTotals->card_sales, 2),
            'qr' => round((float) $drawerTotals->qr_sales, 2),
            'bank_transfer' => round((float) $drawerTotals->bank_transfer_sales, 2),
            'other' => round((float) $drawerTotals->other_sales, 2),
        ];

        $varianceByUser = (clone $allDrawersQuery)
            ->where('cash_drawers.status', 'closed')
            ->leftJoin('users', 'users.id', '=', 'cash_drawers.opened_by')
            ->select('cash_drawers.opened_by as user_id', 'users.name as user_name')
            ->selectRaw('
                COUNT(*) as count,
                COALESCE(SUM(cash_drawers.variance), 0) as total_variance,
                COALESCE(SUM(cash_drawers.opening_balance), 0) as total_opened,
                COALESCE(SUM(cash_drawers.closing_balance), 0) as total_closed,
                COALESCE(SUM(cash_drawers.total_expenses), 0) as total_expenses
            ')
            ->groupBy('cash_drawers.opened_by', 'users.name')
            ->get()
            ->map(fn($row) => [
                'user_id' => $row->user_id,
                'user_name' => $row->user_name ?? 'Unknown',
                'count' => (int) $row->count,
                'total_variance' => (float) $row->total_variance,
                'total_opened' => (float) $row->total_opened,
                'total_closed' => (float) $row->total_closed,
                'total_expenses' => (float) $row->total_expenses,
            ])
            ->values()
            ->all();

        return Inertia::render('Reports/CashDrawer', [
            'cashDrawers' => $cashDrawersPaginated,
            'expenses' => $expensesPaginated,
            'statistics' => [
                'total_drawers' => (int) $drawerTotals->total_drawers,
                'open_drawers' => (int) $drawerTotals->open_drawers,
                'closed_drawers' => (int) $drawerTotals->closed_drawers,
                'pending_approval_count' => (int) $drawerTotals->pending_approval_count,
                'total_opening_balance' => round((float) $drawerTotals->total_opening_balance, 2),
                'total_closing_balance' => round((float) $drawerTotals->total_closing_balance, 2),
                'total_expenses' => round((float) $drawerTotals->total_expenses, 2),
                'total_variance' => round((float) $drawerTotals->total_variance, 2),
                'payment_method_totals' => $paymentMethodTotals,
            ],
            'varianceByUser' => array_values($varianceByUser),
            'cashiers' => User::whereIn('role_type', ['Admin', 'Manager', 'Cashier'])->select('id', 'name')->orderBy('name')->get(),
            'filters' => [
                'drawer_id' => $drawerId,
                'status' => $status,
                'payment_method' => $paymentMethod,
                'user_id' => $userId,
            ],
            'startDate' => $startDateRaw,
            'endDate' => $endDateRaw,
            'companyInfo' => CompanyInfo::first(),
        ]);
    }

    /**
     * User Activity Report (Cash Drawer + Sales)
     */
    public function userActivityReport(Request $request)
    {
        if (!Gate::allows('hasRole', ['Admin'])) {
            abort(403, 'Unauthorized');
        }

        $startDateRaw = $request->input('start_date');
        $endDateRaw = $request->input('end_date');

        $from = $startDateRaw ? Carbon::parse($startDateRaw)->startOfDay() : null;
        $to = $endDateRaw ? Carbon::parse($endDateRaw)->endOfDay() : null;

        $applyDrawerWindow = function ($query) use ($from, $to) {
            if ($from && $to) {
                $query->whereBetween('opened_at', [$from, $to]);
            } elseif ($from) {
                $query->where('opened_at', '>=', $from);
            } elseif ($to) {
                $query->where('opened_at', '<=', $to);
            }
        };

        $cashDrawerQuery = CashDrawer::with(['openedByUser', 'closedByUser']);
        $applyDrawerWindow($cashDrawerQuery);
        $cashDrawers = $cashDrawerQuery->get();

        $drawerActivityQuery = CashDrawer::query();
        $applyDrawerWindow($drawerActivityQuery);
        $drawerActivity = $drawerActivityQuery
            ->leftJoin('users', 'users.id', '=', 'cash_drawers.opened_by')
            ->select('cash_drawers.opened_by as user_id', 'users.name as user_name')
            ->selectRaw("
                COUNT(*) as cash_drawers_opened,
                COALESCE(SUM(CASE WHEN cash_drawers.status = 'closed' THEN 1 ELSE 0 END), 0) as cash_drawers_closed,
                COALESCE(SUM(cash_drawers.opening_balance), 0) as opening_balance,
                COALESCE(SUM(CASE WHEN cash_drawers.status = 'closed' THEN cash_drawers.closing_balance ELSE 0 END), 0) as closing_balance
            ")
            ->groupBy('cash_drawers.opened_by', 'users.name')
            ->get()
            ->map(fn($row) => [
                'user_id' => $row->user_id,
                'user_name' => $row->user_name ?? 'Unknown',
                'cash_drawers_opened' => (int) $row->cash_drawers_opened,
                'cash_drawers_closed' => (int) $row->cash_drawers_closed,
                'sales_count' => 0,
                'sales_amount' => 0,
                'opening_balance' => (float) $row->opening_balance,
                'closing_balance' => (float) $row->closing_balance,
            ])
            ->all();

        // Aggregate employee sales without hydrating every matching Sale model.
        $salesActivityQuery = Sale::query()
            ->leftJoin('employees', 'employees.id', '=', 'sales.employee_id')
            ->whereNotNull('sales.employee_id');
        if ($from && $to) {
            $salesActivityQuery->whereBetween('sales.created_at', [$from, $to]);
        } elseif ($from) {
            $salesActivityQuery->where('sales.created_at', '>=', $from);
        } elseif ($to) {
            $salesActivityQuery->where('sales.created_at', '<=', $to);
        }

        $salesActivity = $salesActivityQuery
            ->select('sales.employee_id as user_id', 'employees.name as user_name')
            ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(sales.total_amount), 0) as sales_amount')
            ->groupBy('sales.employee_id', 'employees.name')
            ->get()
            ->map(fn($row) => [
                'user_id' => $row->user_id,
                'user_name' => $row->user_name ?? 'Unknown Employee',
                'cash_drawers_opened' => 0,
                'cash_drawers_closed' => 0,
                'sales_count' => (int) $row->sales_count,
                'sales_amount' => (float) $row->sales_amount,
                'opening_balance' => 0,
                'closing_balance' => 0,
            ])
            ->all();

        return Inertia::render('Reports/UserActivity', [
            'userActivity' => array_merge(array_values($drawerActivity), array_values($salesActivity)),
            'cashDrawers' => $cashDrawers,
            'startDate' => $startDateRaw,
            'endDate' => $endDateRaw,
            'companyInfo' => CompanyInfo::first(),
        ]);
    }

    public function exportSales(Request $request)
    {
        if (!Gate::allows('hasRole', ['Admin'])) {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        $from = !empty($validated['start_date'])
            ? Carbon::parse($validated['start_date'])->startOfDay()
            : null;
        $to = !empty($validated['end_date'])
            ? Carbon::parse($validated['end_date'])->endOfDay()
            : null;

        $salesQuery = Sale::query()
            ->select([
                'id',
                'customer_id',
                'order_id',
                'total_amount',
                'service_charge',
                'sale_date',
                'created_at',
            ])
            ->with('customer:id,name')
            ->withSum('saleItems as sales_qty', 'quantity');

        if ($from && $to) {
            $salesQuery->whereBetween('created_at', [$from, $to]);
        } elseif ($from) {
            $salesQuery->where('created_at', '>=', $from);
        } elseif ($to) {
            $salesQuery->where('created_at', '<=', $to);
        }

        $filename = 'Sales_Report_All_' . Carbon::now(config('app.timezone'))->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($salesQuery) {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the sales export stream.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    '#',
                    'Date',
                    'Order Number',
                    'Customer',
                    'Dish Qty',
                    'Total Price',
                    'Service Charge (%)',
                    'Price with Service',
                ]);

                $lastCreatedAt = null;
                $lastId = null;
                $cursorInitialized = false;
                $rowNumber = 0;
                $escapeSpreadsheetText = static function ($value): string {
                    $value = (string) ($value ?? '');
                    return preg_match('/^[\t\r ]*[=+\-@]/', $value) ? "'" . $value : $value;
                };

                do {
                    $batch = (clone $salesQuery)
                        ->when($cursorInitialized, function ($query) use ($lastCreatedAt, $lastId) {
                            if ($lastCreatedAt === null) {
                                $query->whereNull('created_at')->where('id', '<', $lastId);
                                return;
                            }

                            $query->where(function ($query) use ($lastCreatedAt, $lastId) {
                                $query->where('created_at', '<', $lastCreatedAt)
                                    ->orWhere(function ($query) use ($lastCreatedAt, $lastId) {
                                        $query->where('created_at', '=', $lastCreatedAt)
                                            ->where('id', '<', $lastId);
                                    })
                                    ->orWhereNull('created_at');
                            });
                        })
                        ->orderByDesc('created_at')
                        ->orderByDesc('id')
                        ->limit(500)
                        ->get();

                    foreach ($batch as $sale) {
                        $total = (float) $sale->total_amount;
                        $serviceCharge = (float) ($sale->service_charge ?? 0);
                        $priceWithService = $total + ($total * $serviceCharge / 100);

                        fputcsv($output, [
                            ++$rowNumber,
                            $sale->sale_date,
                            $escapeSpreadsheetText($sale->order_id ?: 'Service - '),
                            $escapeSpreadsheetText($sale->customer->name ?? 'N/A'),
                            (int) ($sale->sales_qty ?? 0),
                            number_format($total, 2, '.', ''),
                            number_format($serviceCharge, 2, '.', ''),
                            number_format($priceWithService, 2, '.', ''),
                        ]);
                    }

                    if ($batch->isNotEmpty()) {
                        $lastSale = $batch->last();
                        $lastCreatedAt = $lastSale->getRawOriginal('created_at');
                        $lastId = $lastSale->id;
                        $cursorInitialized = true;
                    }
                } while ($batch->count() === 500);
            } finally {
                fclose($output);
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }




}
