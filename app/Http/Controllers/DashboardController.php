<?php

namespace App\Http\Controllers;

use App\Models\DonorReminder;
use App\Models\FoodSponsorship;
use App\Models\Inquiry;
use App\Models\LedgerTransaction;
use App\Models\MedicineLog;
use App\Models\MedicineSchedule;
use App\Models\Resident;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = today();

        $todaysMealsCount = FoodSponsorship::active()->forDate($today)->count();
        $pendingRemindersCount = DonorReminder::pending()->count();
        $openInquiriesCount = Inquiry::whereIn('status', ['new', 'in_review'])->count();
        $activeResidentsCount = Resident::active()->count();
        $todaySchedulesCount = MedicineSchedule::query()
            ->whereHas('resident', fn ($q) => $q->where('is_active', true))
            ->activeOnDate($today)
            ->get()
            ->filter(fn (MedicineSchedule $s) => $s->isDueOnDate($today))
            ->count();
        $todayDosesGivenCount = MedicineLog::forDate($today->toDateString())->where('status', 'given')->count();

        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $monthEnd = $today->copy()->endOfMonth()->toDateString();
        $monthCreditPaise = (int) LedgerTransaction::dateRange($monthStart, $monthEnd)->credits()->sum('amount_paise');
        $monthDebitPaise = (int) LedgerTransaction::dateRange($monthStart, $monthEnd)->debits()->sum('amount_paise');

        return view('dashboard', [
            'user' => $user,
            'todaysMealsCount' => $todaysMealsCount,
            'pendingRemindersCount' => $pendingRemindersCount,
            'openInquiriesCount' => $openInquiriesCount,
            'activeResidentsCount' => $activeResidentsCount,
            'todaySchedulesCount' => $todaySchedulesCount,
            'todayDosesGivenCount' => $todayDosesGivenCount,
            'monthCreditFormatted' => Money::format($monthCreditPaise),
            'monthDebitFormatted' => Money::format($monthDebitPaise),
            'monthNetFormatted' => Money::format($monthCreditPaise - $monthDebitPaise),
        ]);
    }
}

