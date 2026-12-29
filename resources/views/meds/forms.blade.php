<dialog id="add-resident" x-ref="resident" aria-labelledby="resident-title"
        @if ($errors->getBag('resident')->any())
            x-init="$nextTick(() => $el.showModal())"
        @elseif (request()->query('open') === 'add-resident')
            x-init="$nextTick(() => { resetResidentForm(); const url = new URL(location.href); url.searchParams.delete('open'); history.replaceState(null, '', url.pathname + url.search + url.hash); $el.showModal() })"
        @endif
        @close="resetResidentForm()"
        class="m-auto max-h-[92dvh] w-[min(38rem,94vw)] overflow-y-auto rounded-2xl bg-white text-slate-900 shadow-xl backdrop:bg-slate-950/50">
    <form method="POST" enctype="multipart/form-data"
          :action="residentForm.id ? '{{ route('meds.residents.update', ['resident' => '__resident_id__']) }}'.replace('__resident_id__', residentForm.id) : '{{ route('meds.residents.store') }}'">
        @csrf
        <template x-if="residentForm.id">
            @method('PUT')
        </template>
        <input type="hidden" name="_resident_id" :value="residentForm.id || ''">
        <input type="hidden" name="_error_bag" value="resident">
        <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4">
            <h2 id="resident-title" class="text-lg font-extrabold" x-text="residentForm.id ? 'Edit Resident' : 'Add Resident'">Add Resident</h2>
            <button type="button" aria-label="Close" @click="$refs.resident.close()" class="size-9 cursor-pointer rounded-full bg-slate-100 text-xl hover:bg-slate-200">&times;</button>
        </header>
        <div class="space-y-4 p-5">
            @if ($errors->getBag('resident')->any())
                <ul role="alert" class="list-inside list-disc rounded-lg bg-rose-50 p-3 text-sm text-rose-800">
                    @foreach ($errors->getBag('resident')->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <section class="space-y-3">
                <h3 class="text-sm font-extrabold text-kanivu-800">Application &amp; Personal Details</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="meds-application_number" class="mb-1 block text-xs font-bold text-slate-600">Application / Form No</label>
                        <input id="meds-application_number" type="text" name="application_number" value="{{ old('application_number') }}" x-model="residentForm.application_number" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-photo" class="mb-1 block text-xs font-bold text-slate-600">Photo</label>
                        <input id="meds-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">JPEG, PNG or WebP; max 5 MB.</p>
                    </div>
                </div>
                <div x-show="residentForm.photo_url" class="flex items-center gap-3">
                    <img :src="residentForm.photo_url" :alt="residentForm.full_name" class="size-16 rounded-lg object-cover">
                    <span class="text-xs text-slate-600">Current photo</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="meds-full_name" class="mb-1 block text-xs font-bold text-slate-600">Name (English) *</label>
                        <input id="meds-full_name" type="text" name="full_name" value="{{ old('full_name') }}" x-model="residentForm.full_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-name_ml" class="mb-1 block text-xs font-bold text-slate-600">Name (Malayalam)</label>
                        <input id="meds-name_ml" type="text" name="name_ml" value="{{ old('name_ml') }}" x-model="residentForm.name_ml" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="meds-age" class="mb-1 block text-xs font-bold text-slate-600">Age</label>
                        <input id="meds-age" type="number" name="age" value="{{ old('age') }}" x-model="residentForm.age" min="1" max="120" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-gender" class="mb-1 block text-xs font-bold text-slate-600">Gender *</label>
                        <select id="meds-gender" name="gender" x-model="residentForm.gender" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($genders as $key => $label)
                                <option value="{{ $key }}" @selected(old('gender') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="meds-category" class="mb-1 block text-xs font-bold text-slate-600">Category</label>
                        <select id="meds-category" name="category" x-model="residentForm.category" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Select category</option>
                            @foreach (['വികലാംഗ', 'അനാഥ', 'അഗതി', 'Other'] as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="meds-address" class="mb-1 block text-xs font-bold text-slate-600">Address</label>
                    <textarea id="meds-address" name="address" x-model="residentForm.address" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('address') }}</textarea>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="meds-room_number" class="mb-1 block text-xs font-bold text-slate-600">Room/Ward</label>
                        <input id="meds-room_number" type="text" name="room_number" value="{{ old('room_number') }}" x-model="residentForm.room_number" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-education" class="mb-1 block text-xs font-bold text-slate-600">Education</label>
                        <input id="meds-education" type="text" name="education" value="{{ old('education') }}" x-model="residentForm.education" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </section>
            <section class="space-y-3 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-extrabold text-kanivu-800">Guardian &amp; Livelihood</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="meds-guardian_name" class="mb-1 block text-xs font-bold text-slate-600">Guardian Name</label>
                        <input id="meds-guardian_name" type="text" name="guardian_name" value="{{ old('guardian_name') }}" x-model="residentForm.guardian_name" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-guardian_relationship" class="mb-1 block text-xs font-bold text-slate-600">Relationship</label>
                        <input id="meds-guardian_relationship" type="text" name="guardian_relationship" value="{{ old('guardian_relationship') }}" x-model="residentForm.guardian_relationship" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label for="meds-guardian_address" class="mb-1 block text-xs font-bold text-slate-600">Guardian Address</label>
                    <textarea id="meds-guardian_address" name="guardian_address" x-model="residentForm.guardian_address" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('guardian_address') }}</textarea>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="meds-guardian_phone" class="mb-1 block text-xs font-bold text-slate-600">Guardian Phone</label>
                        <input id="meds-guardian_phone" type="text" name="guardian_phone" value="{{ old('guardian_phone') }}" x-model="residentForm.guardian_phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-occupation" class="mb-1 block text-xs font-bold text-slate-600">Job / Occupation</label>
                        <input id="meds-occupation" type="text" name="occupation" value="{{ old('occupation') }}" x-model="residentForm.occupation" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-monthly_income" class="mb-1 block text-xs font-bold text-slate-600">Monthly Income</label>
                        <input id="meds-monthly_income" type="text" name="monthly_income" value="{{ old('monthly_income') }}" x-model="residentForm.monthly_income" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </section>
            <section class="space-y-3 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-extrabold text-kanivu-800">Care &amp; Application</h3>
                <div>
                    <label for="meds-health_conditions" class="mb-1 block text-xs font-bold text-slate-600">Health Condition</label>
                    <textarea id="meds-health_conditions" name="health_conditions" x-model="residentForm.health_conditions" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('health_conditions') }}</textarea>
                </div>
                <div>
                    <label for="meds-allergies" class="mb-1 block text-xs font-bold text-slate-600">Allergies</label>
                    <input id="meds-allergies" type="text" name="allergies" value="{{ old('allergies') }}" x-model="residentForm.allergies" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="meds-identification_marks" class="mb-1 block text-xs font-bold text-slate-600">Identification Marks</label>
                    <textarea id="meds-identification_marks" name="identification_marks" x-model="residentForm.identification_marks" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('identification_marks') }}</textarea>
                </div>
                <div>
                    <label for="meds-joining_reason" class="mb-1 block text-xs font-bold text-slate-600">Reason / Circumstances for Joining</label>
                    <textarea id="meds-joining_reason" name="joining_reason" x-model="residentForm.joining_reason" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('joining_reason') }}</textarea>
                </div>
                <div>
                    <label for="meds-emergency_contact" class="mb-1 block text-xs font-bold text-slate-600">Emergency Contact</label>
                    <input id="meds-emergency_contact" type="text" name="emergency_contact" value="{{ old('emergency_contact') }}" x-model="residentForm.emergency_contact" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </section>
            <section class="space-y-3 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-extrabold text-kanivu-800">Declaration &amp; Office Use</h3>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="meds-declarant_name" class="mb-1 block text-xs font-bold text-slate-600">Declarant Name</label>
                        <input id="meds-declarant_name" type="text" name="declarant_name" value="{{ old('declarant_name') }}" x-model="residentForm.declarant_name" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="meds-declaration_date" class="mb-1 block text-xs font-bold text-slate-600">Date</label>
                        <input id="meds-declaration_date" type="date" name="declaration_date" value="{{ old('declaration_date') }}" x-model="residentForm.declaration_date" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label for="meds-office_care_of" class="mb-1 block text-xs font-bold text-slate-600">Office Use: C/O</label>
                    <input id="meds-office_care_of" type="text" name="office_care_of" value="{{ old('office_care_of') }}" x-model="residentForm.office_care_of" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </section>
        </div>
        <footer class="sticky bottom-0 flex items-center justify-end gap-3 border-t border-slate-200 bg-white px-5 py-4 text-sm font-bold">
            <button type="button" @click="$refs.resident.close()" class="cursor-pointer rounded-xl px-4 py-2.5 text-slate-700 hover:bg-slate-100">Cancel</button>
            <button type="submit" class="cursor-pointer rounded-xl bg-kanivu-700 px-5 py-2.5 text-white hover:bg-kanivu-900" x-text="residentForm.id ? 'Update Resident' : 'Save Resident'">Save Resident</button>
        </footer>
    </form>
</dialog>

<dialog id="add-schedule" x-ref="schedule" aria-labelledby="schedule-title"
        @if ($errors->getBag('schedule')->any())
            x-init="$nextTick(() => $el.showModal())"
        @elseif ($activeResidents->isNotEmpty())
            x-init="if (location.hash === '#add-schedule') { history.replaceState(null, '', location.pathname + location.search); $nextTick(() => $el.showModal()) }"
        @endif
        class="m-auto max-h-[92dvh] w-[min(38rem,94vw)] overflow-y-auto rounded-2xl bg-white text-slate-900 shadow-xl backdrop:bg-slate-950/50">
    <form action="{{ route('meds.schedules.store') }}" method="POST"
          x-data="{
              frequency: @js(old('frequency', 'daily')),
              slots: @js(collect((array) old('administration_times', ['08:00']))->values()->map(fn ($time, $index) => [
                  'time' => $time,
                  'dosage' => old('dosages.' . $index, ''),
                  'mealRelation' => old('meal_relations.' . $index, 'before_food'),
              ])->all()),
              setPreset(preset) {
                  const presetTimes = {
                      1: ['08:00'],
                      2: ['08:00', '20:00'],
                      3: ['08:00', '13:30', '20:30'],
                      4: ['07:00', '12:00', '17:00', '21:30'],
                  };
                  const mealRelation = this.slots[0]?.mealRelation ?? 'before_food';
                  this.slots = presetTimes[preset].map(time => ({ time, dosage: '', mealRelation }));
              },
              addTime() {
                  if (this.slots.length < 8) {
                      const previousSlot = this.slots[this.slots.length - 1];
                      this.slots.push({
                          time: previousSlot.time,
                          dosage: previousSlot.dosage,
                          mealRelation: previousSlot.mealRelation,
                      });
                  }
              },
              removeTime(idx) {
                  if (this.slots.length > 1) this.slots.splice(idx, 1);
              }
          }">
        @csrf
        <input type="hidden" name="_error_bag" value="schedule">
        <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4">
            <h2 id="schedule-title" class="text-lg font-extrabold">Add Medicine Schedule</h2>
            <button type="button" aria-label="Close" @click="$refs.schedule.close()" class="size-9 cursor-pointer rounded-full bg-slate-100 text-xl hover:bg-slate-200">&times;</button>
        </header>
        <div class="space-y-4 p-5">
            @if ($errors->getBag('schedule')->any())
                <ul role="alert" class="list-inside list-disc rounded-lg bg-rose-50 p-3 text-sm text-rose-800">
                    @foreach ($errors->getBag('schedule')->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <div>
                <label for="meds-resident_id" class="block text-xs font-bold text-slate-600 mb-1">Resident *</label>
                <select id="meds-resident_id" name="resident_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Choose a resident</option>
                    @foreach ($activeResidents as $res)
                        <option value="{{ $res->id }}" @selected((string) old('resident_id', request()->query('resident_id')) === (string) $res->id)>{{ filled($res->application_number) ? $res->application_number.' - ' : '' }}{{ $res->full_name }} ({{ $res->room_number ?? 'Resident' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="meds-medicine_name" class="block text-xs font-bold text-slate-600 mb-1">Medicine Name *</label>
                <input id="meds-medicine_name" type="text" name="medicine_name" value="{{ old('medicine_name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <!-- Frequency: Daily / Weekly / Monthly -->
            <div>
                <label for="meds-frequency" class="block text-xs font-bold text-slate-600 mb-1">Frequency *</label>
                <select id="meds-frequency" name="frequency" x-model="frequency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach ($frequencies as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Weekly Day Checkboxes -->
            <div x-show="frequency === 'weekly'" x-transition class="bg-kanivu-50/70 border border-kanivu-100 rounded-xl p-3">
                <p class="text-[11px] font-bold text-kanivu-800 mb-2">Select Day(s) of Week *</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($weekdays as $dayKey => $dayLabel)
                        <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-kanivu-200 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="days_of_week[]" value="{{ $dayKey }}"
                                   @checked(in_array($dayKey, (array) old('days_of_week', []), true))
                                   class="rounded border-slate-300 text-kanivu-700">
                            <span>{{ $dayLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Monthly Day Selector -->
            <div x-show="frequency === 'monthly'" x-transition class="bg-amber-50/70 border border-amber-200 rounded-xl p-3">
                <label for="meds-day_of_month" class="block text-[11px] font-bold text-amber-900 mb-1">Day of Month *</label>
                <select id="meds-day_of_month" name="day_of_month" class="w-full rounded-lg border border-amber-300 px-3 py-2 text-sm bg-white">
                    @for ($d = 1; $d <= 31; $d++)
                        <option value="{{ $d }}" @selected((int) old('day_of_month', 1) === $d)>Day {{ $d }} of every month</option>
                    @endfor
                </select>
                <p class="text-[10px] text-amber-800 mt-1">Shorter months (like February) automatically use the last day of the month.</p>
            </div>

            <!-- Multiple Times per Day -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="text-xs font-bold text-slate-700">Time Slot(s) *</label>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="setPreset(1)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">1&times;</button>
                        <button type="button" @click="setPreset(2)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">2&times;</button>
                        <button type="button" @click="setPreset(3)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">3&times;</button>
                        <button type="button" @click="setPreset(4)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">4&times;</button>
                    </div>
                </div>

                <template x-for="(slot, idx) in slots" :key="idx">
                    <div class="grid grid-cols-1 min-[381px]:grid-cols-[repeat(3,minmax(0,1fr))_auto] items-end gap-2">
                        <label class="min-w-0">
                            <span class="mb-1 block text-[10px] font-bold text-slate-500">Time</span>
                            <input type="time" :name="'administration_times[' + idx + ']'" x-model="slot.time" required
                                   :aria-label="'Time slot ' + (idx + 1)" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                        </label>
                        <label class="min-w-0">
                            <span class="mb-1 block text-[10px] font-bold text-slate-500">Dosage *</span>
                            <input type="text" :name="'dosages[' + idx + ']'" x-model="slot.dosage" required maxlength="80"
                                   placeholder="1, 1/2, 0.5, 5ml" :aria-label="'Dosage for time slot ' + (idx + 1)"
                                   class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                        </label>
                        <label class="min-w-0">
                            <span class="mb-1 block text-[10px] font-bold text-slate-500">Food Relation *</span>
                            <select :name="'meal_relations[' + idx + ']'" x-model="slot.mealRelation" required class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                @foreach ($mealRelations as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="button" x-show="slots.length > 1" @click="removeTime(idx)"
                                class="mb-0.5 px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100"
                                title="Remove time">&times;</button>
                    </div>
                </template>

                <button type="button" @click="addTime()" x-show="slots.length < 8"
                        class="w-full py-1.5 rounded-lg border border-dashed border-emerald-400 bg-white text-emerald-700 text-xs font-bold hover:bg-emerald-50 transition">
                    + Add Another Time
                </button>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="meds-start_date" class="block text-xs font-bold text-slate-600 mb-1">Start Date *</label>
                    <input id="meds-start_date" type="date" name="start_date" value="{{ old('start_date', today()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="meds-end_date" class="block text-xs font-bold text-slate-600 mb-1">End Date</label>
                    <input id="meds-end_date" type="date" name="end_date" value="{{ old('end_date') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="meds-instructions" class="block text-xs font-bold text-slate-600 mb-1">Instructions</label>
                <textarea id="meds-instructions" name="instructions" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('instructions') }}</textarea>
            </div>
        </div>
        <footer class="sticky bottom-0 flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 bg-white px-5 py-4 text-sm font-bold">
            <button type="button" @click="$refs.schedule.close()" class="cursor-pointer rounded-xl px-4 py-2.5 text-slate-700 hover:bg-slate-100">Cancel</button>
            <button type="submit" class="cursor-pointer rounded-xl bg-kanivu-700 px-5 py-2.5 text-white hover:bg-kanivu-900">Save Schedule</button>
            <button type="submit" name="action" value="save_and_add_more" class="cursor-pointer rounded-xl border border-kanivu-200 bg-white px-5 py-2.5 text-kanivu-700 hover:bg-kanivu-50">Save &amp; Add More</button>
        </footer>
    </form>
</dialog>
