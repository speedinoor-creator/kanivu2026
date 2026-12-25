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

        $data = ['user' => $user];

        if ($user->can('view-food')) {
            $data['todaysMealsCount'] = FoodSponsorship::active()->forDate($today)->count();
            $data['pendingRemindersCount'] = DonorReminder::pending()->count();
        }

        if ($user->can('view-cms')) {
            $data['openInquiriesCount'] = Inquiry::whereIn('status', ['new', 'in_review'])->count();
        }

        if ($user->can('view-meds')) {
            $data['activeResidentsCount'] = Resident::active()->count();
            $data['todaySchedulesCount'] = MedicineSchedule::query()
                ->whereRelation('resident', 'is_active', true)
                ->activeOnDate($today)
                ->get()
                ->filter(fn (MedicineSchedule $schedule): bool => $schedule->isDueOnDate($today))
                ->count();
            $data['todayDosesGivenCount'] = MedicineLog::forDate($today->toDateString())->where('status', 'given')->count();
        }

        if ($user->can('view-accounting')) {
            $monthStart = $today->copy()->startOfMonth()->toDateString();
            $monthEnd = $today->copy()->endOfMonth()->toDateString();
            $monthCreditPaise = (int) LedgerTransaction::dateRange($monthStart, $monthEnd)->credits()->sum('amount_paise');
            $monthDebitPaise = (int) LedgerTransaction::dateRange($monthStart, $monthEnd)->debits()->sum('amount_paise');
            $data['monthCreditFormatted'] = Money::format($monthCreditPaise);
            $data['monthDebitFormatted'] = Money::format($monthDebitPaise);
            $data['monthNetFormatted'] = Money::format($monthCreditPaise - $monthDebitPaise);
        }

        return view('dashboard', $data);
    }
}
