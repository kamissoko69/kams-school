<?php

namespace App\Http\Controllers\School\Finances;

use App\Http\Controllers\Controller;
use App\Models\FeeInstallment;
use App\Models\Payment;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialReportController extends Controller
{
    public function index(Request $request, School $school)
    {
        $period = $request->input('period', 'all'); // month, quarter, year, all

        $paymentConditions = function ($query) use ($request, $school, $period) {
            $query->where('school_id', $school->id)
                ->whereNull('cancelled_at')
                ->whereNull('deleted_at');

            if ($request->filled('date_from') || $request->filled('date_to')) {
                if ($request->filled('date_from')) {
                    $query->whereDate('payment_date', '>=', $request->input('date_from'));
                }
                if ($request->filled('date_to')) {
                    $query->whereDate('payment_date', '<=', $request->input('date_to'));
                }
            } elseif ($period === 'month') {
                $query->whereDate('payment_date', '>=', now()->startOfMonth()->toDateString())
                    ->whereDate('payment_date', '<=', now()->endOfMonth()->toDateString());
            } elseif ($period === 'quarter') {
                $query->whereDate('payment_date', '>=', now()->startOfQuarter()->toDateString())
                    ->whereDate('payment_date', '<=', now()->endOfQuarter()->toDateString());
            } elseif ($period === 'year') {
                $query->whereDate('payment_date', '>=', now()->startOfYear()->toDateString())
                    ->whereDate('payment_date', '<=', now()->endOfYear()->toDateString());
            }
        };

        $totalCollected = (float) (DB::table('payments')
            ->where(function ($query) use ($paymentConditions) {
                $paymentConditions($query);
            })
            ->sum('amount') ?? 0);

        $paymentsByMethod = DB::table('payments')
            ->where(function ($query) use ($paymentConditions) {
                $paymentConditions($query);
            })
            ->selectRaw('method, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('method')
            ->get();

        $overdueBaseQuery = FeeInstallment::where('school_id', $school->id)
            ->where('status', '!=', 'paid')
            ->whereColumn('amount_paid', '<', 'amount_due');

        $totalOverdue = (float) ((clone $overdueBaseQuery)
            ->selectRaw('SUM(amount_due - amount_paid) as total_balance')
            ->value('total_balance') ?? 0);

        $overdueInstallments = $overdueBaseQuery
            ->with('student')
            ->latest('due_date')
            ->paginate(15)
            ->withQueryString();

        $activeContractsCount = $school->studentFeeContracts()->where('status', 'active')->count();
        $paymentsCount = (int) DB::table('payments')
            ->where(function ($query) use ($paymentConditions) {
                $paymentConditions($query);
            })
            ->count();

        return view('school.finances.reports.index', compact(
            'school',
            'totalCollected',
            'paymentsByMethod',
            'overdueInstallments',
            'totalOverdue',
            'period',
            'activeContractsCount',
            'paymentsCount'
        ));
    }
}
