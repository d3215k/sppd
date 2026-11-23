<?php

namespace App\Livewire;

use App\Enums\SppdStatus;
use App\Filament\Resources\SppdResource;
use App\Models\BudgetAccount;
use App\Models\ClassificationCode;
use App\Models\Destination;
use App\Models\Employee;
use App\Models\SchoolSetting;
use App\Models\Sppd;
use App\Models\TravelRate;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

class SppdDocumentEditor extends Component
{
    public ?int $sppdId = null;

    public bool $readOnly = false;

    public string $activeTab = 'surat-perintah';

    public int $activeParticipantIndex = 0;

    public string $paperSize = 'f4';

    public bool $showDigitalSignature = false;

    public string $sequenceNumber = '';

    public ?int $classificationCodeId = null;

    public string $classificationCode = '';

    public string $letterNumber = '';

    public ?string $sheetNumber = null;

    public string $issuedDate = '';

    public string $bkuDateLabel = '';

    public string $paymentDateLabel = '';

    public ?string $basisSender = null;

    public ?string $basisNumber = null;

    public ?string $basisDate = null;

    public ?string $basisSubject = null;

    public bool $showBasisEditor = false;

    public bool $showBulkAddPanel = false;

    /**
     * @var array<int, int|string>
     */
    public array $bulkEmployeeIds = [];

    public string $activityName = '';

    public ?string $academicYear = null;

    public ?string $purposeOverride = null;

    public string $departurePlace = '';

    public ?int $destinationId = null;

    public string $destinationName = '';

    public ?string $destinationAddress = null;

    public string $destinationCity = '';

    public ?string $destinationRegency = null;

    public ?int $travelRateId = null;

    public ?int $distanceKm = null;

    public ?int $maxFuelLiters = null;

    public string $transportMode = '';

    public string $departureDate = '';

    public string $returnDate = '';

    public int $durationDays = 1;

    public ?string $eventTime = null;

    public bool $showArrivalBox = true;

    public ?int $budgetAccountId = null;

    public ?string $budgetAgency = null;

    public ?string $budgetAccount = null;

    public ?string $otherNotes = null;

    public ?string $resultNotes = null;

    public string $stop1Location = '';

    public ?string $stop1Arrival = null;

    public ?string $stop1Departure = null;

    public string $stop2Location = '';

    public ?string $stop2Arrival = null;

    public ?string $initialPaidAmount = null;

    public ?string $dailyAllowanceNote = 'Terlampir';

    public ?string $accommodationNote = null;

    public ?string $transportNote = null;

    public string $status = 'issued';

    public string $principalTitle = '';

    public string $principalFullTitle = '';

    public string $paKpaTitle = '';

    public string $principalName = '';

    public string $principalRank = '';

    public string $principalNip = '';

    public string $treasurerTitle = '';

    public string $treasurerName = '';

    public string $treasurerNip = '';

    /**
     * @var array<int, array{
     *     employee_id: int|null,
     *     is_coordinator: bool,
     *     employee_name: string,
     *     employee_nip: string,
     *     employee_rank_grade: string,
     *     employee_position: string,
     *     travel_cost_level: string,
     *     daily_rate: int,
     *     daily_days: int,
     *     pocket_money_rate: int,
     *     pocket_money_days: int,
     *     accommodation_rate: int,
     *     accommodation_days: int,
     *     hotel_name: string,
     *     transport_cost: int,
     *     bbm_cost: int,
     *     toll_cost: int,
     *     ticket_cost: int,
     *     airline_name: string,
     *     booking_code: string,
     *     ticket_number: string,
     *     representation_cost: int,
     *     signature_image: string|null
     * }>
     */
    public array $participants = [];

    public function mount(?int $sppdId = null, bool $readOnly = false): void
    {
        $this->sppdId = $sppdId;
        $this->readOnly = $readOnly;

        $settings = SchoolSetting::current();
        $this->paperSize = in_array($settings->default_paper_size, ['f4', 'a4'], true)
            ? $settings->default_paper_size
            : 'f4';
        $this->showDigitalSignature = $settings->show_digital_signature;

        if ($sppdId !== null) {
            $sppd = Sppd::query()->with(['participants.employee', 'travelRate'])->findOrFail($sppdId);
            $this->fillFromRecord($sppd, $settings);

            return;
        }

        $this->fillDefaults($settings);
    }

    private function fillDefaults(SchoolSetting $settings): void
    {
        $this->sequenceNumber = Sppd::nextSequenceNumber();
        $this->classificationCode = $settings->default_classification_code ?? 'HM.02.07';
        $this->classificationCodeId = ClassificationCode::query()
            ->where('code', $this->classificationCode)
            ->value('id');
        $this->letterNumber = Sppd::composeLetterNumber(
            $this->sequenceNumber,
            $this->classificationCode,
            $settings->school_code,
        );

        $today = CarbonImmutable::today();
        $this->issuedDate = $today->format('Y-m-d');
        $this->departureDate = $today->format('Y-m-d');
        $this->returnDate = $today->format('Y-m-d');
        $this->durationDays = 1;
        $this->bkuDateLabel = $today->settings(['locale' => 'id'])->translatedFormat('F Y');
        $this->paymentDateLabel = $this->bkuDateLabel;

        $this->activityName = 'Pengantaran Siswa Praktik Kerja Lapangan (PKL)';
        $this->academicYear = $settings->default_academic_year;
        $this->departurePlace = $settings->district;
        $this->transportMode = $settings->default_transport_mode;
        $this->budgetAgency = $settings->default_budget_agency;
        $this->budgetAccount = $settings->default_budget_account;
        $this->dailyAllowanceNote = 'Terlampir';
        $this->status = SppdStatus::Issued->value;

        $this->fillSigners($settings->toSignerSnapshot(), $settings);

        $this->participants = [
            $this->makeEmptyParticipantRow(isCoordinator: true),
        ];
    }

    private function fillFromRecord(Sppd $sppd, SchoolSetting $settings): void
    {
        $this->sequenceNumber = $sppd->sequence_number;
        $this->classificationCodeId = $sppd->classification_code_id;
        $this->classificationCode = $sppd->classification_code;
        $this->letterNumber = $sppd->letter_number;
        $this->sheetNumber = $sppd->sheet_number;
        $this->issuedDate = $sppd->issued_date->format('Y-m-d');
        $this->bkuDateLabel = $sppd->bku_date_label ?? $sppd->formattedBkuPeriod();
        $this->paymentDateLabel = $sppd->payment_date_label ?? $this->bkuDateLabel;

        $this->basisSender = $sppd->basis_sender;
        $this->basisNumber = $sppd->basis_number;
        $this->basisDate = $sppd->getAttribute('basis_date') !== null ? $sppd->basis_date->format('Y-m-d') : null;
        $this->basisSubject = $sppd->basis_subject;
        $this->showBasisEditor = $sppd->hasBasis();

        $this->activityName = $sppd->activity_name;
        $this->academicYear = $sppd->academic_year;
        $this->purposeOverride = $sppd->purpose_override;
        $this->departurePlace = $sppd->departure_place;
        $this->destinationId = $sppd->destination_id;
        $this->destinationName = $sppd->destination_name;
        $this->destinationAddress = $sppd->destination_address;
        $this->destinationCity = $sppd->destination_city;
        $this->destinationRegency = $sppd->destination_regency;
        $this->travelRateId = $sppd->travel_rate_id;
        $this->distanceKm = $sppd->travelRate !== null ? $sppd->travelRate->distance_km : null;
        $this->maxFuelLiters = $sppd->travelRate !== null ? $sppd->travelRate->max_fuel_liters : null;
        $this->transportMode = $sppd->transport_mode;

        $this->departureDate = $sppd->departure_date->format('Y-m-d');
        $this->returnDate = $sppd->return_date->format('Y-m-d');
        $this->durationDays = max(1, $sppd->duration_days);
        $this->eventTime = $sppd->event_time;
        $this->showArrivalBox = $sppd->show_arrival_box;

        $this->budgetAccountId = $sppd->budget_account_id;
        $this->budgetAgency = $sppd->budget_agency;
        $this->budgetAccount = $sppd->budget_account;
        $this->otherNotes = $sppd->other_notes;
        $this->resultNotes = $sppd->result_notes;

        $stops = array_values($sppd->transit_stops ?? []);
        $this->stop1Location = (string) ($stops[0]['location'] ?? '');
        $this->stop1Arrival = isset($stops[0]['arrival_date']) && filled($stops[0]['arrival_date'])
            ? (string) $stops[0]['arrival_date']
            : null;
        $this->stop1Departure = isset($stops[0]['departure_date']) && filled($stops[0]['departure_date'])
            ? (string) $stops[0]['departure_date']
            : null;
        $this->stop2Location = (string) ($stops[1]['location'] ?? '');
        $this->stop2Arrival = isset($stops[1]['arrival_date']) && filled($stops[1]['arrival_date'])
            ? (string) $stops[1]['arrival_date']
            : null;

        $this->initialPaidAmount = $sppd->initial_paid_amount !== null ? (string) $sppd->initial_paid_amount : null;
        $this->dailyAllowanceNote = $sppd->daily_allowance_note;
        $this->accommodationNote = $sppd->accommodation_note;
        $this->transportNote = $sppd->transport_note;
        $this->status = $sppd->status->value;

        $this->fillSigners($sppd->signer_snapshot ?? [], $settings);

        $rows = [];
        foreach ($sppd->participants as $participant) {
            $rows[] = [
                'employee_id' => $participant->employee_id,
                'is_coordinator' => $participant->is_coordinator,
                'employee_name' => $participant->employee_name,
                'employee_nip' => $participant->employee_nip ?? '',
                'employee_rank_grade' => $participant->employee_rank_grade ?? '',
                'employee_position' => $participant->employee_position ?? '',
                'travel_cost_level' => $participant->travel_cost_level ?? '',
                'daily_rate' => $participant->daily_rate,
                'daily_days' => $participant->daily_days,
                'pocket_money_rate' => $participant->pocket_money_rate,
                'pocket_money_days' => $participant->pocket_money_days,
                'accommodation_rate' => $participant->accommodation_rate,
                'accommodation_days' => $participant->accommodation_days,
                'hotel_name' => $participant->hotel_name ?? '',
                'transport_cost' => $participant->transport_cost,
                'bbm_cost' => $participant->bbm_cost,
                'toll_cost' => $participant->toll_cost,
                'ticket_cost' => $participant->ticket_cost,
                'airline_name' => $participant->airline_name ?? '',
                'booking_code' => $participant->booking_code ?? '',
                'ticket_number' => $participant->ticket_number ?? '',
                'representation_cost' => $participant->representation_cost,
                'signature_image' => $participant->employee?->signature_image,
            ];
        }

        $this->participants = $rows !== [] ? $rows : [$this->makeEmptyParticipantRow(isCoordinator: true)];
    }

    /**
     * @param  array<string, string|null>  $snapshot
     */
    private function fillSigners(array $snapshot, SchoolSetting $settings): void
    {
        $this->principalTitle = (string) ($snapshot['principal_title'] ?? $settings->principal_title);
        $this->principalFullTitle = (string) ($snapshot['principal_full_title'] ?? $settings->principal_full_title);
        $this->paKpaTitle = (string) ($snapshot['pa_kpa_title'] ?? $settings->pa_kpa_title);
        $this->principalName = (string) ($snapshot['principal_name'] ?? $settings->principal_name ?? '');
        $this->principalRank = (string) ($snapshot['principal_rank'] ?? $settings->principal_rank ?? '');
        $this->principalNip = (string) ($snapshot['principal_nip'] ?? $settings->principal_nip ?? '');
        $this->treasurerTitle = (string) ($snapshot['treasurer_title'] ?? $settings->treasurer_title);
        $this->treasurerName = (string) ($snapshot['treasurer_name'] ?? $settings->treasurer_name ?? '');
        $this->treasurerNip = (string) ($snapshot['treasurer_nip'] ?? $settings->treasurer_nip ?? '');
    }

    /**
     * @return array{
     *     employee_id: int|null,
     *     is_coordinator: bool,
     *     employee_name: string,
     *     employee_nip: string,
     *     employee_rank_grade: string,
     *     employee_position: string,
     *     travel_cost_level: string,
     *     daily_rate: int,
     *     daily_days: int,
     *     pocket_money_rate: int,
     *     pocket_money_days: int,
     *     accommodation_rate: int,
     *     accommodation_days: int,
     *     hotel_name: string,
     *     transport_cost: int,
     *     bbm_cost: int,
     *     toll_cost: int,
     *     ticket_cost: int,
     *     airline_name: string,
     *     booking_code: string,
     *     ticket_number: string,
     *     representation_cost: int,
     *     signature_image: string|null
     * }
     */
    private function makeEmptyParticipantRow(bool $isCoordinator = false, int $defaultDailyRate = 0): array
    {
        return [
            'employee_id' => null,
            'is_coordinator' => $isCoordinator,
            'employee_name' => '',
            'employee_nip' => '',
            'employee_rank_grade' => '',
            'employee_position' => '',
            'travel_cost_level' => '',
            'daily_rate' => $defaultDailyRate,
            'daily_days' => max(1, $this->durationDays),
            'pocket_money_rate' => 0,
            'pocket_money_days' => 0,
            'accommodation_rate' => 0,
            'accommodation_days' => 0,
            'hotel_name' => '',
            'transport_cost' => 0,
            'bbm_cost' => 0,
            'toll_cost' => 0,
            'ticket_cost' => 0,
            'airline_name' => '',
            'booking_code' => '',
            'ticket_number' => '',
            'representation_cost' => 0,
            'signature_image' => null,
        ];
    }

    public function setActiveTab(string $tab): void
    {
        $allowed = ['surat-perintah', 'spd', 'rincian-biaya', 'rampung', 'kwitansi', 'daftar-pembayaran'];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    public function setActiveParticipant(int $index): void
    {
        if (array_key_exists($index, $this->participants)) {
            $this->activeParticipantIndex = $index;
        }
    }

    public function togglePaperSize(): void
    {
        $this->paperSize = $this->paperSize === 'f4' ? 'a4' : 'f4';
    }

    public function toggleDigitalSignature(): void
    {
        $this->showDigitalSignature = ! $this->showDigitalSignature;
    }

    public function toggleBasisEditor(): void
    {
        if ($this->readOnly) {
            return;
        }

        $this->showBasisEditor = ! $this->showBasisEditor;
    }

    public function toggleArrivalBox(): void
    {
        if ($this->readOnly) {
            return;
        }

        $this->showArrivalBox = ! $this->showArrivalBox;
    }

    public function toggleBulkAddPanel(): void
    {
        if ($this->readOnly) {
            return;
        }

        $this->showBulkAddPanel = ! $this->showBulkAddPanel;
    }

    public function applyTravelRate(mixed $value): void
    {
        if ($this->readOnly || ! is_numeric($value)) {
            return;
        }

        $rate = TravelRate::query()->find((int) $value);

        if ($rate === null) {
            return;
        }

        $this->travelRateId = $rate->id;
        $this->distanceKm = $rate->distance_km;
        $this->maxFuelLiters = $rate->max_fuel_liters;
        $this->destinationRegency = $rate->destination_region;

        foreach ($this->participants as $index => $row) {
            if ((int) $row['daily_rate'] === 0) {
                $this->participants[$index]['daily_rate'] = $rate->daily_rate;
            }
        }
    }

    public function updatedClassificationCodeId(mixed $value): void
    {
        $this->applyClassificationCode($value);
    }

    public function applyClassificationCode(mixed $value): void
    {
        if ($this->readOnly || ! is_numeric($value)) {
            return;
        }

        $code = ClassificationCode::query()->find((int) $value);

        if ($code === null) {
            return;
        }

        $this->classificationCodeId = $code->id;
        $this->classificationCode = $code->code;
        $this->recomposeLetterNumber();
    }

    public function updatedSequenceNumber(): void
    {
        $this->recomposeLetterNumber();
    }

    public function updatedClassificationCode(): void
    {
        $this->recomposeLetterNumber();
    }

    private function recomposeLetterNumber(): void
    {
        if (filled($this->sequenceNumber) && filled($this->classificationCode)) {
            $this->letterNumber = Sppd::composeLetterNumber(
                $this->sequenceNumber,
                $this->classificationCode,
                SchoolSetting::current()->school_code,
            );
        }
    }

    public function updatedDestinationId(mixed $value): void
    {
        $this->applyDestination($value);
    }

    public function applyDestination(mixed $value): void
    {
        if ($this->readOnly || ! is_numeric($value)) {
            return;
        }

        $destination = Destination::query()->with('travelRate')->find((int) $value);

        if ($destination === null) {
            return;
        }

        $this->destinationId = $destination->id;
        $this->destinationName = $destination->name;
        $this->destinationAddress = $destination->address;
        $this->destinationCity = $destination->city;
        $this->destinationRegency = $destination->regency ?? $destination->city;

        if ($destination->travelRate !== null) {
            $this->travelRateId = $destination->travelRate->id;
            $this->distanceKm = $destination->travelRate->distance_km;
            $this->maxFuelLiters = $destination->travelRate->max_fuel_liters;
        }

        $effectiveRate = $destination->effectiveDailyRate();

        if ($effectiveRate !== null && $effectiveRate > 0) {
            foreach ($this->participants as $index => $row) {
                if ((int) $row['daily_rate'] === 0) {
                    $this->participants[$index]['daily_rate'] = $effectiveRate;
                }
            }
        }
    }

    public function updatedBudgetAccountId(mixed $value): void
    {
        $this->applyBudgetAccount($value);
    }

    public function applyBudgetAccount(mixed $value): void
    {
        if ($this->readOnly || ! is_numeric($value)) {
            return;
        }

        $account = BudgetAccount::query()->find((int) $value);

        if ($account === null) {
            return;
        }

        $this->budgetAccountId = $account->id;
        $this->budgetAgency = $account->agency;
        $this->budgetAccount = $account->account_code;
    }

    public function updatedDepartureDate(): void
    {
        $this->recalculateDuration();
    }

    public function updatedReturnDate(): void
    {
        $this->recalculateDuration();
    }

    private function recalculateDuration(): void
    {
        $start = $this->parseDateSafe($this->departureDate);
        $end = $this->parseDateSafe($this->returnDate);

        if ($end->lt($start)) {
            $end = $start;
            $this->returnDate = $start->format('Y-m-d');
        }

        $previousDuration = $this->durationDays;
        $this->durationDays = max(1, (int) $start->diffInDays($end, false) + 1);

        foreach ($this->participants as $index => $row) {
            if ((int) $row['daily_days'] === $previousDuration) {
                $this->participants[$index]['daily_days'] = $this->durationDays;
            }
        }
    }

    public function selectEmployeeForParticipant(int $index, mixed $employeeId): void
    {
        if (! array_key_exists($index, $this->participants)) {
            return;
        }

        if (! is_numeric($employeeId)) {
            $this->participants[$index]['employee_id'] = null;
            $this->participants[$index]['signature_image'] = null;

            return;
        }

        $employee = Employee::query()->find((int) $employeeId);

        if ($employee === null) {
            return;
        }

        $this->participants[$index]['employee_id'] = $employee->id;
        $this->participants[$index]['employee_name'] = $employee->name;
        $this->participants[$index]['employee_nip'] = $employee->nip ?? '';
        $this->participants[$index]['employee_rank_grade'] = $employee->rank_grade;
        $this->participants[$index]['employee_position'] = $employee->position ?? '';
        $this->participants[$index]['travel_cost_level'] = $employee->travel_cost_level ?? '';
        $this->participants[$index]['signature_image'] = $employee->signature_image;

        if ((int) $this->participants[$index]['daily_rate'] === 0 && $this->destinationId !== null) {
            $destination = Destination::query()->find($this->destinationId);

            if ($destination?->default_daily_rate) {
                $this->participants[$index]['daily_rate'] = $destination->default_daily_rate;
            }
        }
    }

    public function addParticipant(): void
    {
        if ($this->readOnly) {
            return;
        }

        $defaultRate = $this->resolveDefaultDailyRate();

        $this->participants[] = $this->makeEmptyParticipantRow(
            isCoordinator: $this->participants === [],
            defaultDailyRate: $defaultRate,
        );
    }

    public function addBulkParticipants(): void
    {
        if ($this->readOnly || $this->bulkEmployeeIds === []) {
            return;
        }

        $ids = array_values(array_unique(array_map('intval', $this->bulkEmployeeIds)));
        $employees = Employee::query()->whereIn('id', $ids)->orderBy('name')->get();

        if ($employees->isEmpty()) {
            return;
        }

        $filtered = [];
        $existingIds = [];

        foreach ($this->participants as $row) {
            if (blank($row['employee_name']) && $row['employee_id'] === null) {
                continue;
            }

            $filtered[] = $row;

            if ($row['employee_id'] !== null) {
                $existingIds[] = $row['employee_id'];
            }
        }

        $defaultRate = $this->resolveDefaultDailyRate();

        foreach ($employees as $employee) {
            if (in_array($employee->id, $existingIds, true)) {
                continue;
            }

            $row = $this->makeEmptyParticipantRow(
                isCoordinator: $filtered === [],
                defaultDailyRate: $defaultRate,
            );
            $row['employee_id'] = $employee->id;
            $row['employee_name'] = $employee->name;
            $row['employee_nip'] = $employee->nip ?? '';
            $row['employee_rank_grade'] = $employee->rank_grade;
            $row['employee_position'] = $employee->position ?? '';
            $row['travel_cost_level'] = $employee->travel_cost_level ?? '';
            $row['signature_image'] = $employee->signature_image;

            $filtered[] = $row;
        }

        if ($filtered !== []) {
            $this->participants = $filtered;
        }

        $this->bulkEmployeeIds = [];
        $this->showBulkAddPanel = false;
    }

    private function resolveDefaultDailyRate(): int
    {
        if ($this->travelRateId !== null) {
            $rate = TravelRate::query()->whereKey($this->travelRateId)->value('daily_rate');

            if (is_numeric($rate) && (int) $rate > 0) {
                return (int) $rate;
            }
        }

        if ($this->destinationId !== null) {
            $destination = Destination::query()->with('travelRate')->find($this->destinationId);

            if ($destination !== null && $destination->effectiveDailyRate() !== null) {
                return $destination->effectiveDailyRate();
            }
        }

        if (isset($this->participants[0]['daily_rate'])) {
            return max(0, (int) $this->participants[0]['daily_rate']);
        }

        return 0;
    }

    public function removeParticipant(int $index): void
    {
        if ($this->readOnly || count($this->participants) <= 1 || ! array_key_exists($index, $this->participants)) {
            return;
        }

        unset($this->participants[$index]);
        $this->participants = array_values($this->participants);

        $hasCoordinator = collect($this->participants)->contains(static fn (array $row): bool => (bool) $row['is_coordinator']);

        if (! $hasCoordinator && isset($this->participants[0])) {
            $this->participants[0]['is_coordinator'] = true;
        }

        if ($this->activeParticipantIndex >= count($this->participants)) {
            $this->activeParticipantIndex = max(0, count($this->participants) - 1);
        }
    }

    public function setCoordinator(int $index): void
    {
        if ($this->readOnly || ! array_key_exists($index, $this->participants)) {
            return;
        }

        foreach ($this->participants as $i => $row) {
            $this->participants[$i]['is_coordinator'] = ($i === $index);
        }
    }

    public function save(): void
    {
        if ($this->readOnly) {
            return;
        }

        $this->validate([
            'sequenceNumber' => ['required', 'string', 'max:30'],
            'classificationCode' => ['required', 'string', 'max:50'],
            'letterNumber' => [
                'required',
                'string',
                'max:120',
                Rule::unique('sppds', 'letter_number')->ignore($this->sppdId),
            ],
            'issuedDate' => ['required', 'date'],
            'activityName' => ['required', 'string', 'max:255'],
            'departurePlace' => ['required', 'string', 'max:100'],
            'destinationName' => ['required', 'string', 'max:200'],
            'destinationCity' => ['required', 'string', 'max:100'],
            'transportMode' => ['required', 'string', 'max:100'],
            'departureDate' => ['required', 'date'],
            'returnDate' => ['required', 'date', 'after_or_equal:departureDate'],
            'status' => ['required', Rule::enum(SppdStatus::class)],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*.employee_name' => ['required', 'string', 'max:150'],
        ], [
            'letterNumber.required' => 'Nomor surat wajib diisi.',
            'letterNumber.unique' => 'Nomor surat sudah digunakan oleh SPPD lain.',
            'activityName.required' => 'Nama kegiatan wajib diisi.',
            'destinationName.required' => 'Nama instansi/perusahaan tujuan wajib diisi.',
            'destinationCity.required' => 'Kota tujuan wajib diisi.',
            'participants.*.employee_name.required' => 'Nama pegawai pada setiap baris wajib diisi.',
        ]);

        $wasNew = $this->sppdId === null;

        $transitStops = [];
        if (filled($this->stop1Location)) {
            $transitStops[] = [
                'location' => trim($this->stop1Location),
                'arrival_date' => $this->stop1Arrival,
                'departure_date' => $this->stop1Departure,
            ];
        }
        if (filled($this->stop2Location)) {
            $transitStops[] = [
                'location' => trim($this->stop2Location),
                'arrival_date' => $this->stop2Arrival,
                'departure_date' => null,
            ];
        }

        $signerSnapshot = [
            'principal_title' => $this->principalTitle,
            'principal_full_title' => $this->principalFullTitle,
            'pa_kpa_title' => $this->paKpaTitle,
            'principal_name' => $this->principalName,
            'principal_rank' => $this->principalRank,
            'principal_nip' => $this->principalNip,
            'treasurer_title' => $this->treasurerTitle,
            'treasurer_name' => $this->treasurerName,
            'treasurer_nip' => $this->treasurerNip,
        ];

        $initialPaid = is_numeric($this->initialPaidAmount) ? max(0, (int) $this->initialPaidAmount) : null;

        /** @var Sppd $sppd */
        $sppd = DB::transaction(function () use ($transitStops, $signerSnapshot, $initialPaid): Sppd {
            $sppd = $this->sppdId !== null
                ? Sppd::query()->findOrFail($this->sppdId)
                : new Sppd;

            $userId = auth()->id();

            $sppd->fill([
                'sequence_number' => trim($this->sequenceNumber),
                'classification_code_id' => $this->classificationCodeId,
                'classification_code' => trim($this->classificationCode),
                'letter_number' => trim($this->letterNumber),
                'sheet_number' => filled($this->sheetNumber) ? trim((string) $this->sheetNumber) : null,
                'issued_date' => $this->issuedDate,
                'bku_date_label' => filled($this->bkuDateLabel) ? trim($this->bkuDateLabel) : null,
                'payment_date_label' => filled($this->paymentDateLabel) ? trim($this->paymentDateLabel) : null,
                'basis_sender' => filled($this->basisSender) ? trim((string) $this->basisSender) : null,
                'basis_number' => filled($this->basisNumber) ? trim((string) $this->basisNumber) : null,
                'basis_date' => filled($this->basisDate) ? $this->basisDate : null,
                'basis_subject' => filled($this->basisSubject) ? trim((string) $this->basisSubject) : null,
                'activity_name' => trim($this->activityName),
                'academic_year' => filled($this->academicYear) ? trim((string) $this->academicYear) : null,
                'purpose_override' => filled($this->purposeOverride) ? trim((string) $this->purposeOverride) : null,
                'departure_place' => trim($this->departurePlace),
                'destination_id' => $this->destinationId,
                'destination_name' => trim($this->destinationName),
                'destination_address' => filled($this->destinationAddress) ? trim((string) $this->destinationAddress) : null,
                'destination_city' => trim($this->destinationCity),
                'destination_regency' => filled($this->destinationRegency) ? trim((string) $this->destinationRegency) : null,
                'travel_rate_id' => $this->travelRateId,
                'transport_mode' => trim($this->transportMode),
                'departure_date' => $this->departureDate,
                'return_date' => $this->returnDate,
                'duration_days' => max(1, $this->durationDays),
                'event_time' => filled($this->eventTime) ? trim((string) $this->eventTime) : null,
                'show_arrival_box' => $this->showArrivalBox,
                'budget_account_id' => $this->budgetAccountId,
                'budget_agency' => filled($this->budgetAgency) ? trim((string) $this->budgetAgency) : null,
                'budget_account' => filled($this->budgetAccount) ? trim((string) $this->budgetAccount) : null,
                'other_notes' => filled($this->otherNotes) ? trim((string) $this->otherNotes) : null,
                'result_notes' => filled($this->resultNotes) ? trim((string) $this->resultNotes) : null,
                'transit_stops' => $transitStops !== [] ? $transitStops : null,
                'initial_paid_amount' => $initialPaid,
                'daily_allowance_note' => filled($this->dailyAllowanceNote) ? trim((string) $this->dailyAllowanceNote) : null,
                'accommodation_note' => filled($this->accommodationNote) ? trim((string) $this->accommodationNote) : null,
                'transport_note' => filled($this->transportNote) ? trim((string) $this->transportNote) : null,
                'signer_snapshot' => $signerSnapshot,
                'status' => $this->status,
            ]);

            if (! $sppd->exists && is_int($userId)) {
                $sppd->created_by = $userId;
            }

            $sppd->save();

            $sppd->participants()->delete();

            foreach (array_values($this->participants) as $index => $row) {
                $sppd->participants()->create([
                    'employee_id' => $row['employee_id'],
                    'sort_order' => $index + 1,
                    'is_coordinator' => (bool) $row['is_coordinator'],
                    'employee_name' => trim((string) $row['employee_name']),
                    'employee_nip' => filled($row['employee_nip']) ? trim((string) $row['employee_nip']) : null,
                    'employee_rank_grade' => filled($row['employee_rank_grade']) ? trim((string) $row['employee_rank_grade']) : null,
                    'employee_position' => filled($row['employee_position']) ? trim((string) $row['employee_position']) : null,
                    'travel_cost_level' => filled($row['travel_cost_level']) ? trim((string) $row['travel_cost_level']) : null,
                    'daily_rate' => max(0, (int) $row['daily_rate']),
                    'daily_days' => max(0, (int) $row['daily_days']),
                    'pocket_money_rate' => max(0, (int) $row['pocket_money_rate']),
                    'pocket_money_days' => max(0, (int) $row['pocket_money_days']),
                    'accommodation_rate' => max(0, (int) $row['accommodation_rate']),
                    'accommodation_days' => max(0, (int) $row['accommodation_days']),
                    'hotel_name' => filled($row['hotel_name']) ? trim($row['hotel_name']) : null,
                    'transport_cost' => max(0, (int) $row['transport_cost']),
                    'bbm_cost' => max(0, (int) $row['bbm_cost']),
                    'toll_cost' => max(0, (int) $row['toll_cost']),
                    'ticket_cost' => max(0, (int) $row['ticket_cost']),
                    'airline_name' => filled($row['airline_name']) ? trim($row['airline_name']) : null,
                    'booking_code' => filled($row['booking_code']) ? trim($row['booking_code']) : null,
                    'ticket_number' => filled($row['ticket_number']) ? trim($row['ticket_number']) : null,
                    'representation_cost' => max(0, (int) $row['representation_cost']),
                ]);
            }

            return $sppd;
        });

        $this->sppdId = $sppd->id;

        Notification::make()
            ->title($wasNew ? 'SPPD baru berhasil dibuat' : 'Perubahan SPPD berhasil disimpan')
            ->body("Nomor Surat: {$sppd->letter_number}")
            ->success()
            ->send();

        if ($wasNew) {
            $this->redirect(SppdResource::getUrl('edit', ['record' => $sppd]));
        }
    }

    public function getTotalDailyAllowance(): int
    {
        $sum = 0;

        foreach ($this->participants as $row) {
            $sum += max(0, (int) $row['daily_rate']) * max(0, (int) $row['daily_days']);
        }

        return $sum;
    }

    public function getTotalPocketMoney(): int
    {
        $sum = 0;

        foreach ($this->participants as $row) {
            $sum += max(0, (int) $row['pocket_money_rate']) * max(0, (int) $row['pocket_money_days']);
        }

        return $sum;
    }

    public function getTotalAccommodation(): int
    {
        $sum = 0;

        foreach ($this->participants as $row) {
            $sum += max(0, (int) $row['accommodation_rate']) * max(0, (int) $row['accommodation_days']);
        }

        return $sum;
    }

    public function getTotalTransport(): int
    {
        $sum = 0;

        foreach ($this->participants as $row) {
            $breakdown = max(0, (int) $row['bbm_cost'])
                + max(0, (int) $row['toll_cost'])
                + max(0, (int) $row['ticket_cost']);
            $sum += $breakdown > 0 ? $breakdown : max(0, (int) $row['transport_cost']);
        }

        return $sum;
    }

    public function getTotalRepresentation(): int
    {
        $sum = 0;

        foreach ($this->participants as $row) {
            $sum += max(0, (int) $row['representation_cost']);
        }

        return $sum;
    }

    public function getGrandTotal(): int
    {
        return $this->getTotalDailyAllowance()
            + $this->getTotalPocketMoney()
            + $this->getTotalAccommodation()
            + $this->getTotalTransport()
            + $this->getTotalRepresentation();
    }

    public function getEffectiveInitialPaid(): int
    {
        return is_numeric($this->initialPaidAmount)
            ? max(0, (int) $this->initialPaidAmount)
            : $this->getGrandTotal();
    }

    public function getRemainingAmount(): int
    {
        return $this->getGrandTotal() - $this->getEffectiveInitialPaid();
    }

    /**
     * @return array<string, mixed>
     */
    public function getCoordinator(): array
    {
        foreach ($this->participants as $row) {
            if ($row['is_coordinator']) {
                return $row;
            }
        }

        return $this->participants[0] ?? $this->makeEmptyParticipantRow(isCoordinator: true);
    }

    public function formattedScheduleLabel(): string
    {
        $start = $this->parseDateSafe($this->departureDate)->settings(['locale' => 'id']);
        $end = $this->parseDateSafe($this->returnDate)->settings(['locale' => 'id']);

        if ($start->isSameDay($end)) {
            return $start->translatedFormat('l, d F Y');
        }

        return $start->translatedFormat('l, d F Y').' s.d. '.$end->translatedFormat('l, d F Y');
    }

    public function formattedActivityHeading(): string
    {
        $text = 'Kegiatan '.ucfirst(trim($this->activityName));

        if (filled($this->academicYear)) {
            $text .= ' tahun Pelajaran '.$this->academicYear;
        }

        return $text;
    }

    public function formattedDestinationRegion(): string
    {
        return filled($this->destinationRegency) ? (string) $this->destinationRegency : $this->destinationCity;
    }

    public function formatDateId(?string $value): string
    {
        if (blank($value)) {
            return '';
        }

        return $this->parseDateSafe($value)->settings(['locale' => 'id'])->translatedFormat('d F Y');
    }

    public function formatDayDateId(?string $value): string
    {
        if (blank($value)) {
            return '';
        }

        return $this->parseDateSafe($value)->settings(['locale' => 'id'])->translatedFormat('l, d F Y');
    }

    public function isSingleDayTrip(): bool
    {
        return $this->parseDateSafe($this->departureDate)->isSameDay($this->parseDateSafe($this->returnDate));
    }

    private function parseDateSafe(?string $value): CarbonImmutable
    {
        if (filled($value)) {
            try {
                return CarbonImmutable::parse((string) $value);
            } catch (Throwable) {
                return CarbonImmutable::today();
            }
        }

        return CarbonImmutable::today();
    }

    public function hasBasis(): bool
    {
        return filled($this->basisSender)
            || filled($this->basisNumber)
            || filled($this->basisDate)
            || filled($this->basisSubject);
    }

    public function formattedBasisText(): string
    {
        if (! $this->hasBasis()) {
            return '';
        }

        $parts = [];

        if (filled($this->basisSender)) {
            $sender = trim((string) $this->basisSender);
            $parts[] = str_starts_with(mb_strtolower($sender), 'surat') ? $sender : 'Surat '.$sender;
        } else {
            $parts[] = 'Surat';
        }

        if (filled($this->basisNumber)) {
            $parts[] = 'Nomor '.trim((string) $this->basisNumber);
        }

        if (filled($this->basisDate)) {
            $parts[] = 'tanggal '.$this->formatDateId($this->basisDate);
        }

        if (filled($this->basisSubject)) {
            $parts[] = 'perihal '.trim((string) $this->basisSubject);
        }

        return implode(' ', $parts).'.';
    }

    public function render(): View
    {
        $employees = Employee::query()->where('is_active', true)->orderBy('name')->get();
        $destinations = Destination::query()->orderBy('name')->get();
        $travelRates = TravelRate::query()->orderBy('distance_km')->get();
        $classificationCodes = ClassificationCode::query()->orderBy('code')->get();
        $budgetAccounts = BudgetAccount::query()->orderBy('account_code')->get();

        return view('livewire.sppd-document-editor', [
            'settings' => SchoolSetting::current(),
            'employeeOptions' => $employees
                ->mapWithKeys(static fn (Employee $item): array => [
                    $item->id => filled($item->nip) ? "{$item->name} — {$item->nip}" : $item->name,
                ])
                ->all(),
            'destinationOptions' => $destinations
                ->mapWithKeys(static fn (Destination $item): array => [$item->id => "{$item->name} ({$item->city})"])
                ->all(),
            'travelRateOptions' => $travelRates
                ->mapWithKeys(static fn (TravelRate $rate): array => [$rate->id => $rate->formattedOptionLabel()])
                ->all(),
            'classificationOptions' => $classificationCodes
                ->mapWithKeys(static fn (ClassificationCode $item): array => [$item->id => "{$item->code} — {$item->name}"])
                ->all(),
            'budgetAccountOptions' => $budgetAccounts
                ->mapWithKeys(static fn (BudgetAccount $item): array => [$item->id => "{$item->account_code} — {$item->agency}"])
                ->all(),
            'statuses' => SppdStatus::cases(),
        ]);
    }
}
