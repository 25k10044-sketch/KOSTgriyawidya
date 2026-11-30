<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\PaymentProof;
use App\Models\Room;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role === 'tenant') {
            return redirect()->route('resident.bills');
        }

        if ($user->role === 'warden') {
            return redirect()->route('warden.bills');
        }

        abort_unless($user->role === 'owner', 403);

        $currentMonth = now()->startOfMonth();
        $chartStart = $currentMonth->copy()->subMonths(5);
        $paidBillsByMonth = Bill::where('status', 'paid')
            ->whereDate('billing_month', '>=', $chartStart->toDateString())
            ->whereDate('billing_month', '<=', $currentMonth->toDateString())
            ->get(['billing_month', 'amount'])
            ->groupBy(fn (Bill $bill): string => $bill->billing_month->format('Y-m'))
            ->map(fn ($bills): int => (int) $bills->sum('amount'));

        $revenueChart = collect(range(0, 5))
            ->map(function (int $offset) use ($chartStart, $paidBillsByMonth): array {
                $month = $chartStart->copy()->addMonths($offset);

                return [
                    'label' => $month->translatedFormat('M'),
                    'amount' => $paidBillsByMonth->get($month->format('Y-m'), 0),
                ];
            });
        $maxChartRevenue = max(1, (int) $revenueChart->max('amount'));
        $revenueChart = $revenueChart->map(function (array $month) use ($maxChartRevenue): array {
            $month['height'] = $month['amount'] > 0
                ? max(8, (int) round($month['amount'] / $maxChartRevenue * 100))
                : 0;

            return $month;
        });

        return view('owner.dashboard', [
            'revenue' => $paidBillsByMonth->get($currentMonth->format('Y-m'), 0),
            'revenueChart' => $revenueChart,
            'occupiedRooms' => Room::where('status', 'occupied')->count(),
            'vacantRooms' => Room::where('status', 'vacant')->count(),
            'totalRooms' => Room::count(),
            'activeTenants' => User::where('role', 'tenant')->where('is_active', true)->count(),
            'rooms' => Room::latest()->limit(6)->get(),
            'recentProofs' => PaymentProof::with('bill.tenant')->latest()->limit(8)->get(),
            'proofCount' => PaymentProof::where('status', 'pending')->count(),
        ]);
    }
}
