<?php

namespace App\Http\Controllers;

use App\Models\MedicineLog;
use App\Models\MedicineSchedule;
use App\Models\Resident;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MedicineController extends Controller
{
    public function qrPortal(): View
    {
        $data = $this->buildDailyMedicineBoard();

        return view('meds.qr-portal', $data);
    }

    public function index(Request $request): View
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $query = Resident::query()->with([
            'medicineSchedules' => fn (HasMany $schedules): HasMany => $schedules->orderBy('administration_time'),
        ]);
        if ($search !== '') {
            $query->whereAny(['full_name', 'room_number'], 'like', "%{$search}%");
        }
        $status = $request->query('status');
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('is_active', $status === 'active');
        }

        [$column, $direction] = match ($request->query('sort')) {
            'name_desc' => ['full_name', 'desc'],
            'room' => ['room_number', 'asc'],
            'age' => ['age', 'desc'],
            'newest' => ['id', 'desc'],
            default => ['full_name', 'asc'],
        };

        $residents = $query->orderBy($column, $direction)
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString()
            ->fragment('residents');
        $now = now();

        return view('meds.index', [
            'residents' => $residents,
            'search' => $search,
            'now' => $now,
            'todayLogs' => MedicineLog::forDate($now->toDateString())
                ->whereIn('resident_id', $residents->getCollection()->modelKeys())
                ->get()->keyBy('medicine_schedule_id'),
            'activeResidents' => $request->user()->can('manage-meds')
                ? Resident::active()->orderBy('full_name')->get(['id', 'full_name', 'room_number', 'application_number'])
                : collect(),
            'genders' => Resident::GENDERS,
            'mealRelations' => MedicineSchedule::MEAL_RELATIONS,
            'frequencies' => MedicineSchedule::FREQUENCIES,
            'weekdays' => MedicineSchedule::WEEKDAYS,
        ]);
    }

    public function storeResident(Request $request): RedirectResponse
    {
        $validated = $this->validatedResidentData($request);
        $photoPath = $this->storeResidentPhoto($request);
        if ($photoPath !== null) {
            $validated['photo_path'] = $photoPath;
        }

        $resident = Resident::create(array_merge($validated, ['is_active' => true]));

        return to_route('meds.index', ['sort' => 'newest'])
            ->with('open_resident', $resident->id)
            ->with('status', 'Resident profile added.');
    }

    public function updateResident(Request $request, Resident $resident): RedirectResponse
    {
        $validated = $this->validatedResidentData($request);
        $oldPhotoPath = $resident->photo_path;
        $newPhotoPath = $this->storeResidentPhoto($request);
        if ($newPhotoPath !== null) {
            $validated['photo_path'] = $newPhotoPath;
        }

        $resident->update($validated);

        if (
            $newPhotoPath !== null
            && $oldPhotoPath !== null
            && $oldPhotoPath !== $newPhotoPath
            && dirname($oldPhotoPath) === 'residents'
        ) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return to_route('meds.index')
            ->with('open_resident', $resident->id)
            ->with('status', 'Resident profile updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedResidentData(Request $request): array
    {
        $validated = $request->validate([
            'application_number' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'full_name' => ['required', 'string', 'max:150'],
            'name_ml' => ['nullable', 'string', 'max:150'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
            'gender' => ['required', 'in:'.implode(',', array_keys(Resident::GENDERS))],
            'address' => ['nullable', 'string', 'max:5000'],
            'room_number' => ['nullable', 'string', 'max:30'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relationship' => ['nullable', 'string', 'max:100'],
            'guardian_address' => ['nullable', 'string', 'max:5000'],
            'guardian_phone' => ['nullable', 'string', 'max:50'],
            'occupation' => ['nullable', 'string', 'max:150'],
            'monthly_income' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'in:വികലാംഗ,അനാഥ,അഗതി,Other'],
            'health_conditions' => ['nullable', 'string', 'max:1000'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'education' => ['nullable', 'string', 'max:150'],
            'identification_marks' => ['nullable', 'string', 'max:3000'],
            'joining_reason' => ['nullable', 'string', 'max:5000'],
            'emergency_contact' => ['nullable', 'string', 'max:120'],
            'declarant_name' => ['nullable', 'string', 'max:150'],
            'declaration_date' => ['nullable', 'date'],
            'office_care_of' => ['nullable', 'string', 'max:150'],
        ]);

        unset($validated['photo']);

        return $validated;
    }

    private function storeResidentPhoto(Request $request): ?string
    {
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('residents', 'public');
            if ($photoPath === false) {
                throw ValidationException::withMessages(['photo' => 'The resident photo could not be saved.']);
            }

            return $photoPath;
        }

        return null;
    }

    public function toggleResident(Resident $resident): RedirectResponse
    {
        $resident->update(['is_active' => ! $resident->is_active]);

        return back()->with('status', 'Resident status updated.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $frequencyKeys = implode(',', array_keys(MedicineSchedule::FREQUENCIES));
        $weekdayKeys = implode(',', array_keys(MedicineSchedule::WEEKDAYS));

        $validated = $request->validate([
            'resident_id' => ['required', 'exists:residents,id'],
            'medicine_name' => ['required', 'string', 'max:150'],
            'administration_times' => ['required', 'array', 'list', 'min:1', 'max:8'],
            'administration_times.*' => ['required', 'date_format:H:i', 'distinct'],
            'dosages' => ['required', 'array', 'list', 'min:1', 'max:8', 'size:'.count((array) $request->input('administration_times', []))],
            'dosages.*' => ['required', 'string', 'max:80'],
            'meal_relations' => ['required', 'array', 'list', 'min:1', 'max:8', 'size:'.count((array) $request->input('administration_times', []))],
            'meal_relations.*' => ['required', 'in:'.implode(',', array_keys(MedicineSchedule::MEAL_RELATIONS))],
            'frequency' => ['nullable', "in:{$frequencyKeys}"],
            'days_of_week' => ['nullable', 'required_if:frequency,weekly', 'array', 'min:1'],
            'days_of_week.*' => ["in:{$weekdayKeys}"],
            'day_of_month' => ['nullable', 'required_if:frequency,monthly', 'integer', 'min:1', 'max:31'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ], [
            'administration_times.*.distinct' => 'Each schedule slot must have a different time. You cannot add the same medicine twice at the same time.',
        ]);

        $frequency = $validated['frequency'] ?? 'daily';
        $daysOfWeek = $frequency === 'weekly'
            ? array_values(array_unique($validated['days_of_week'] ?? []))
            : null;
        $dayOfMonth = $frequency === 'monthly'
            ? (int) $validated['day_of_month']
            : null;

        $slots = collect($validated['administration_times'])
            ->values()
            ->map(fn (string $time, int $index): array => [
                'time' => $time,
                'dosage' => $validated['dosages'][$index],
                'meal_relation' => $validated['meal_relations'][$index],
            ])
            ->sortBy('time')
            ->values();

        DB::transaction(function () use ($slots, $validated, $frequency, $daysOfWeek, $dayOfMonth, $request): void {
            foreach ($slots as $slot) {
                MedicineSchedule::create([
                    'resident_id' => $validated['resident_id'],
                    'medicine_name' => $validated['medicine_name'],
                    'dosage' => $slot['dosage'],
                    'administration_time' => $slot['time'].':00',
                    'meal_relation' => $slot['meal_relation'],
                    'frequency' => $frequency,
                    'days_of_week' => $daysOfWeek,
                    'day_of_month' => $dayOfMonth,
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'] ?? null,
                    'instructions' => $validated['instructions'] ?? null,
                    'is_active' => true,
                    'created_by' => $request->user()?->id,
                ]);
            }
        });

        $slotCount = $slots->count();
        $freqText = ucfirst($frequency);
        $successMessage = sprintf(
            '%s schedule saved for %s (%d time slot%s).',
            $freqText,
            $validated['medicine_name'],
            $slotCount,
            $slotCount === 1 ? '' : 's'
        );

        if ($request->input('action') === 'save_and_add_more') {
            $residentId = (int) $validated['resident_id'];

            return redirect()->to(route('meds.index', ['resident_id' => $residentId]).'#add-schedule')
                ->with('status', $successMessage.' Ready to add another medicine for this resident.');
        }

        return back()->with('open_resident', (int) $validated['resident_id'])->with('status', $successMessage);
    }

    public function updateSchedule(Request $request, MedicineSchedule $schedule): RedirectResponse
    {
        $frequencyKeys = implode(',', array_keys(MedicineSchedule::FREQUENCIES));
        $weekdayKeys = implode(',', array_keys(MedicineSchedule::WEEKDAYS));

        $validated = $request->validate([
            'medicine_name' => ['required', 'string', 'max:150'],
            'dosage' => ['required', 'string', 'max:80'],
            'administration_time' => ['required', 'date_format:H:i'],
            'meal_relation' => ['required', 'in:'.implode(',', array_keys(MedicineSchedule::MEAL_RELATIONS))],
            'frequency' => ['nullable', "in:{$frequencyKeys}"],
            'days_of_week' => ['nullable', 'required_if:frequency,weekly', 'array', 'min:1'],
            'days_of_week.*' => ["in:{$weekdayKeys}"],
            'day_of_month' => ['nullable', 'required_if:frequency,monthly', 'integer', 'min:1', 'max:31'],
            'end_date' => ['nullable', 'date'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $frequency = $validated['frequency'] ?? ($schedule->frequency ?? 'daily');

        $schedule->update([
            'medicine_name' => $validated['medicine_name'],
            'dosage' => $validated['dosage'],
            'administration_time' => $validated['administration_time'].':00',
            'meal_relation' => $validated['meal_relation'],
            'frequency' => $frequency,
            'days_of_week' => $frequency === 'weekly'
                ? array_values(array_unique($validated['days_of_week'] ?? []))
                : null,
            'day_of_month' => $frequency === 'monthly'
                ? (int) $validated['day_of_month']
                : null,
            'end_date' => $validated['end_date'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Medicine schedule updated.');
    }

    public function destroySchedule(MedicineSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('open_resident', $schedule->resident_id)->with('status', 'Medicine schedule removed.');
    }

    public function logDose(Request $request, MedicineSchedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:given,skipped'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $now = now();
        $logDate = $now->toDateString();
        $dose = [
            ...$validated,
            'administered_by' => $request->user()->id,
            'administered_at' => $now,
        ];

        $log = MedicineLog::forDate($logDate)->firstOrCreate(
            ['medicine_schedule_id' => $schedule->id],
            ['log_date' => $logDate, 'resident_id' => $schedule->resident_id, ...$dose],
        );

        if (! $log->wasRecentlyCreated) {
            $log->update($log->status === $validated['status'] ? $validated : $dose);
        }

        return back()->with('open_resident', $schedule->resident_id)->with('status', sprintf(
            '%s for %s marked as %s.',
            $schedule->medicine_name,
            $schedule->resident->full_name,
            strtoupper($validated['status'])
        ));
    }

    private function buildDailyMedicineBoard(): array
    {
        $now = now();
        $todayStr = $now->toDateString();

        $activeResidents = Resident::active()->orderBy('full_name')->get();

        $todaySchedules = MedicineSchedule::query()
            ->with('resident')
            ->whereHas('resident', fn ($q) => $q->where('is_active', true))
            ->activeOnDate($todayStr)
            ->orderedByTime()
            ->get()
            ->filter(fn (MedicineSchedule $schedule) => $schedule->isDueOnDate($now))
            ->values();

        $todayLogs = MedicineLog::query()
            ->with('administrator')
            ->forDate($todayStr)
            ->get()
            ->keyBy('medicine_schedule_id');

        $dueNow = $todaySchedules->filter(function (MedicineSchedule $schedule) use ($now, $todayLogs): bool {
            return $schedule->isDueAround($now, 60) && ! $todayLogs->has($schedule->id);
        });

        $overdueUnlogged = $todaySchedules->filter(function (MedicineSchedule $schedule) use ($now, $todayLogs): bool {
            return $schedule->isOverdue($now, 60) && ! $todayLogs->has($schedule->id);
        });

        return [
            'now' => $now,
            'activeResidents' => $activeResidents,
            'todaySchedules' => $todaySchedules,
            'todayLogs' => $todayLogs,
            'dueNow' => $dueNow,
            'overdueUnlogged' => $overdueUnlogged,
            'mealRelations' => MedicineSchedule::MEAL_RELATIONS,
            'frequencies' => MedicineSchedule::FREQUENCIES,
            'weekdays' => MedicineSchedule::WEEKDAYS,
            'genders' => Resident::GENDERS,
        ];
    }
}
