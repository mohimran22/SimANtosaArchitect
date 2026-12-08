<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasUuids;

    protected $table = 'projects';
    protected $keyType = 'string';
    public $incrementing = false;
    
    protected $fillable = [
        'project_code',
        'parent_project_id',
        'project_name',
        'project_type',
        'project_location',
        'province_id',
        'city_id',
        'district_id',
        'sub_district_id',
        'postal_code_id',
        'customer_id',
        'employee_id',
        'affiliator_id',
        'end_date',
        'start_date',
        'project_status',
        'bobot_locked',
        'description',
        'masa_pemeliharaan',
        'cover_image'
    ];

    public const TYPE_DESIGN = 1;
    public const TYPE_RAB = 2;
    public const TYPE_BUILD = 3;

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function subDistrict()
    {
        return $this->belongsTo(SubDistrict::class);
    }

    public function postalCode()
    {
        return $this->belongsTo(PostalCode::class, 'postal_code_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function affiliator()
    {
        return $this->belongsTo(Affiliator::class, 'affiliator_id');
    }

    /**
     * Kontraktor yang ditugaskan ke proyek ini (hanya relevan untuk proyek Build).
     */
    public function contractors()
    {
        return $this->belongsToMany(Contractor::class, 'project_contractor')
            ->withTimestamps();
    }

    /**
     * Apakah proyek ini proyek Build yang ditugaskan ke kontraktor (user) tersebut.
     */
    public function isAssignedToContractorUser(User $user): bool
    {
        if ((int) $this->project_type !== self::TYPE_BUILD) {
            return false;
        }

        $contractorId = $user->contractor?->id;

        if (! $contractorId) {
            return false;
        }

        return $this->contractors()->whereKey($contractorId)->exists();
    }

    public function levels()
    {
        return $this->hasMany(ProjectLevel::class);
    }

    public function consultation()
    {
        return $this->hasOne(Consultation::class);
    }

        public function planning()
    {
        return $this->hasOne(Planning::class);
    }

            public function survey()
    {
        return $this->hasOne(Survey::class);
    }

    public function offer()
    {
        return $this->hasOne(Offer::class);
    }

        public function offerBuild()
    {
        return $this->hasOne(OfferBuild::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

        public function invoicebuilds()
    {
        return $this->hasMany(InvoiceBuild::class);
    }

        public function tasks()
    {
        return $this->hasMany(ProjectTask::class);
    }

        public function rab()
    {
        return $this->hasOne(RabProcess::class);
    }

        public function finalDocument()
    {
        return $this->hasOne(FinalProject::class);
    }

        public function finalBuild()
    {
        return $this->hasOne(FinalBuild::class);
    }

    public function buildItems()
    {
        return $this->hasMany(BuildProcessItem::class);
    }

    public function dailyReports()
    {
        return $this->hasMany(BuildDailyReport::class,'project_id')
                    ->orderBy('tanggal','desc');
    }

    public function weeklyPlans()
    {
        return $this->hasMany(BuildPlans::class);
    }

    public function weeklyReports()
    {
        return $this->hasMany(WeeklyReport::class);
    }

    public function progressSnapshots()
    {
        return $this->hasMany(BuildProgressSnapshot::class);
    }

    public function buildTermins()
    {
        return $this->hasMany(BuildTermin::class)
            ->orderBy('termin_no');
    }

    public function technicalJustifications(): HasMany
    {
        return $this->hasMany(
            TechnicalJustification::class,
            'project_id'
        );
    }
public function target() { return $this->hasOne(ProjectTarget::class); }
public function getNilaiKontrakAttribute(): int
{
    return (int) ($this->offer?->total_akhir ?? 0);
}
    public function getCurrentLevelAttribute()
    {
        return $this->levels()
            ->where('is_completed', false)
            ->orderBy('level_order')
            ->first();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($project) {

            if (!$project->id) {
                $project->id = (string) Str::uuid();
            }

            if (!$project->project_code) {
                $project->project_code = 'PRJ-' . strtoupper(Str::random(6));
            }
        });
    }

        public function getCustomerNameAttribute()
    {
        return $this->customer?->display_name ?? '-';
    }

    public function getEmployeeNameAttribute()
    {
        return $this->employee?->display_name ?? '-';
    }

    public function latestSurveyInvoice()
    {
        return $this->invoices()
            ->where('invoice_type', Invoice::TYPE_SURVEY)
            ->where('status', '!=', 'obsolete')
            ->latest() 
            ->first();
    }

    public function generateLevels()
    {
        $levels = match ((int) $this->project_type) {
            1 => [
                    ['level_order' => 1, 'level_name' => 'Konsultasi'],
                    ['level_order' => 2, 'level_name' => 'Rencana Survei'],
                    ['level_order' => 3, 'level_name' => 'Survei'],
                    ['level_order' => 4, 'level_name' => 'Penawaran Jasa Desain'],
                    ['level_order' => 5, 'level_name' => 'Kontrak Desain'],
                    ['level_order' => 6, 'level_name' => 'Invoice Desain DP'],
                    ['level_order' => 7, 'level_name' => 'Proses Pengerjaan'],
                    ['level_order' => 8, 'level_name' => 'Invoice Pelunasan Desain'],
                    ['level_order' => 9, 'level_name' => 'Cetak & Softcopy'],
                ],
            2 => [
                    ['level_order' => 1, 'level_name' => 'Konsultasi'],
                    ['level_order' => 2, 'level_name' => 'Rencana Survei'],
                    ['level_order' => 3, 'level_name' => 'Survei'],
                    ['level_order' => 4, 'level_name' => 'Penawaran Pembuatan RAB'],
                    ['level_order' => 5, 'level_name' => 'Invoice RAB'],
                    ['level_order' => 6, 'level_name' => 'Proses Pengerjaan RAB'],
                ],
            3 => [
                    ['level_order' => 1, 'level_name' => 'Konsultasi'],
                    ['level_order' => 2, 'level_name' => 'Rencana Survei'],
                    ['level_order' => 3, 'level_name' => 'Survei'],
                    ['level_order' => 4, 'level_name' => 'Penawaran Jasa Build'],
                    ['level_order' => 5, 'level_name' => 'Setting Termin'],
                    ['level_order' => 6, 'level_name' => 'Kontrak Kerja'],
                    ['level_order' => 7, 'level_name' => 'Invoice Termin'],
                    ['level_order' => 8, 'level_name' => 'Pelaksanaan'],
                    ['level_order' => 9, 'level_name' => 'Serah Terima'],
                ],
            default => throw new \Exception('Jenis proyek tidak valid'),
        };

        $this->levels()->createMany($levels);
    }
    public function getKurvaSData()
    {
        $weeks = count($this->week_labels);

        $items = $this->buildItems()
            ->with('weeklyProgresses')
            ->get();

        $data = [];

        for ($w=1; $w <= $weeks; $w++) {

            $total = 0;

            foreach ($items as $item) {

                $sum = $item->weeklyProgresses
                    ->filter(fn($p) => $p->week_no <= $w)
                    ->sum('progress_percent');

                $total += $sum * ($item->bobot_percent / 100);
            }

            $data[] = [
                'week' => $w,
                'progress' => round($total, 2)
            ];
        }

        return $data;
    }
    /**
     * Kurva rencana kumulatif per minggu.
     * Sumber: BuildPlanWeek (plan_percent per item per minggu), bukan BuildPlans.
     * Minggu Justek tidak punya rencana (progress = null, garis berhenti).
     */
    public function getKurvaRencanaData()
    {
        $this->loadMissing('weeklyPlans.weeks');

        $perMinggu = $this->weeklyPlans
            ->flatMap->weeks
            ->groupBy('week_no')
            ->map(fn ($rows) => (float) $rows->sum('plan_percent'));

        $jalan = 0.0;
        $data  = [];

        foreach ($this->week_labels as $label) {

            $w = $label['week_no'];

            if (!empty($label['is_justek'])) {
                $data[] = ['week' => $w, 'progress' => null];
                continue;
            }

            $jalan += (float) $perMinggu->get($w, 0);

            $data[] = ['week' => $w, 'progress' => round($jalan, 2)];
        }

        return $data;
    }

    public function getWeekLabelsAttribute()
    {
        if (!$this->start_date || !$this->end_date) return [];

        $start = Carbon::parse($this->start_date);
        $end   = Carbon::parse($this->end_date);

        $labels = [];
        $w = 1;

        // ===== minggu kontrak (logika lama, tidak diubah) =====
        while ($start <= $end) {

            $weekEnd = $start->copy()->addDays(6)->min($end);

            $labels[] = [
                'week_no'   => $w,
                'start'     => $start->format('d/m/Y'),
                'end'       => $weekEnd->format('d/m/Y'),
                'label'     => $start->format('d M') . ' - ' . $weekEnd->format('d M Y'),
                'is_justek' => false,
            ];

            $start->addWeek();
            $w++;
        }

        // ===== minggu tambahan dari job_duration Justek =====
        $extraDays = $this->technicalJustifications
            ->sum(fn ($j) => (int) preg_replace('/\D/', '', (string) $j->job_duration));

        if ($extraDays > 0) {

            $extraStart = $end->copy()->addDay();
            $extraEnd   = $end->copy()->addDays($extraDays);

            while ($extraStart <= $extraEnd) {

                $weekEnd = $extraStart->copy()->addDays(6)->min($extraEnd);

                $labels[] = [
                    'week_no'   => $w,
                    'start'     => $extraStart->format('d/m/Y'),
                    'end'       => $weekEnd->format('d/m/Y'),
                    'label'     => $extraStart->format('d M') . ' - ' . $weekEnd->format('d M Y'),
                    'is_justek' => true,
                ];

                $extraStart->addWeek();
                $w++;
            }
        }

        return $labels;
    }
    public function getFinalRouteAttribute()
    {
        return $this->project_type == 3
            ? route('projects.finals-build.store', $this->id)
            : route('projects.finals.store', $this->id);
    }
    public function getJobDurationAttribute()
    {
        if (!$this->start_date || !$this->end_date) {
            return null;
        }

        return Carbon::parse($this->start_date)
            ->diffInDays(Carbon::parse($this->end_date)) + 1;
    }
}