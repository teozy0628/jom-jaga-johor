<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Complaint extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'Pending';
    public const STATUS_UNDER_REVIEW = 'Under Review';
    public const STATUS_IN_PROGRESS = 'In Progress';
    public const STATUS_RESOLVED = 'Resolved';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_IN_PROGRESS,
        self::STATUS_RESOLVED,
    ];

    public const PRIORITY_LOW = 'Low';
    public const PRIORITY_MEDIUM = 'Medium';
    public const PRIORITY_HIGH = 'High';
    public const PRIORITY_CRITICAL = 'Critical';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_MEDIUM,
        self::PRIORITY_HIGH,
        self::PRIORITY_CRITICAL,
    ];

    /**
     * SLA response/resolution limits in hours by AI priority.
     *
     * @var array<string, int>
     */
    public const SLA_HOURS = [
        self::PRIORITY_CRITICAL => 24,
        self::PRIORITY_HIGH => 48,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'complaint_no',
        'user_id',
        'category_id',
        'attraction_id',
        'authority_id',
        'parent_complaint_id',
        'ai_suggested_category_id',
        'ai_suggested_authority_id',
        'ai_priority',
        'ai_confidence',
        'ai_reasoning',
        'ai_provider',
        'ai_triaged_at',
        'description',
        'source_language',
        'translated_description_ms',
        'location',
        'latitude',
        'longitude',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'ai_confidence' => 'float',
            'ai_triaged_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Generate an incremental unique complaint reference number (e.g. CMP-2026-0005).
     * Uses row-level pessimistic locking when executed inside an active transaction.
     */
    public static function generateComplaintNo(): string
    {
        $year = date('Y');
        $prefix = "CMP-{$year}-";

        $query = static::query()
            ->where('complaint_no', 'like', "{$prefix}%")
            ->orderByDesc('id');

        if (static::getConnectionResolver()->connection()->transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $lastComplaint = $query->first();

        if ($lastComplaint && preg_match('/CMP-\d{4}-(\d+)/', $lastComplaint->complaint_no, $matches)) {
            $nextSequence = (int) $matches[1] + 1;
        } else {
            $nextSequence = 1;
        }

        return sprintf('%s%04d', $prefix, $nextSequence);
    }

    /**
     * The tourist or citizen who submitted the complaint.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The category of the complaint.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'category_id');
    }

    /**
     * The tourist attraction linked to this complaint (if any).
     */
    public function attraction(): BelongsTo
    {
        return $this->belongsTo(TouristAttraction::class, 'attraction_id');
    }

    /**
     * The local authority assigned to resolve this complaint.
     */
    public function authority(): BelongsTo
    {
        return $this->belongsTo(Authority::class, 'authority_id');
    }

    /**
     * Category suggested by the AI triage engine.
     */
    public function aiSuggestedCategory(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'ai_suggested_category_id');
    }

    /**
     * Municipal authority suggested by the AI smart routing engine.
     */
    public function aiSuggestedAuthority(): BelongsTo
    {
        return $this->belongsTo(Authority::class, 'ai_suggested_authority_id');
    }

    /**
     * Master complaint if this report was clustered as a duplicate.
     */
    public function parentComplaint(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_complaint_id');
    }

    /**
     * Duplicate citizen complaints linked to this master complaint.
     */
    public function duplicates(): HasMany
    {
        return $this->hasMany(self::class, 'parent_complaint_id')->orderBy('created_at', 'desc');
    }

    /**
     * Photographic evidence uploaded with this complaint.
     */
    public function evidence(): HasMany
    {
        return $this->hasMany(ComplaintEvidence::class, 'complaint_id')->orderBy('id', 'asc');
    }

    /**
     * Pre-restoration citizen evidence photos ("Before").
     */
    public function beforeEvidence(): HasMany
    {
        return $this->hasMany(ComplaintEvidence::class, 'complaint_id')
            ->where('stage', ComplaintEvidence::STAGE_BEFORE)
            ->orderBy('id', 'asc');
    }

    /**
     * Post-restoration officer verification photos ("After").
     */
    public function afterEvidence(): HasMany
    {
        return $this->hasMany(ComplaintEvidence::class, 'complaint_id')
            ->where('stage', ComplaintEvidence::STAGE_AFTER)
            ->orderBy('id', 'asc');
    }

    /**
     * Human-readable label for detected complaint source language.
     */
    public function getSourceLanguageLabelAttribute(): string
    {
        return match ($this->source_language) {
            'zh' => '中文 (Chinese)',
            'ja' => '日本語 (Japanese)',
            'ko' => '한국어 (Korean)',
            'ms' => 'Bahasa Melayu',
            default => 'English',
        };
    }

    /**
     * Check whether this complaint is linked as a duplicate of a master case.
     */
    public function isDuplicate(): bool
    {
        return ! is_null($this->parent_complaint_id);
    }

    /**
     * Target SLA hours for this complaint's AI priority (24h Critical, 48h High).
     */
    public function getSlaTargetHoursAttribute(): ?int
    {
        return self::SLA_HOURS[$this->ai_priority] ?? null;
    }

    /**
     * Deadline timestamp before the complaint breaches SLA.
     */
    public function getSlaDeadlineAttribute(): ?Carbon
    {
        $hours = $this->sla_target_hours;
        if (! $hours || ! $this->created_at) {
            return null;
        }

        return $this->created_at->copy()->addHours($hours);
    }

    /**
     * Determine whether an unresolved Critical/High complaint has exceeded its SLA window.
     */
    public function isSlaBreached(): bool
    {
        if ($this->status === self::STATUS_RESOLVED) {
            return false;
        }

        $deadline = $this->sla_deadline;

        return $deadline !== null && now()->greaterThan($deadline);
    }

    /**
     * Attribute wrapper for SLA overdue check.
     */
    public function getIsSlaOverdueAttribute(): bool
    {
        return $this->isSlaBreached();
    }

    /**
     * Hours elapsed past SLA deadline (0 if compliant or resolved).
     */
    public function getSlaOverdueHoursAttribute(): int
    {
        if (! $this->isSlaBreached() || ! $this->sla_deadline) {
            return 0;
        }

        return (int) $this->sla_deadline->diffInHours(now());
    }

    /**
     * Hours remaining until SLA breach (negative when overdue, null if no SLA applies or resolved).
     */
    public function getSlaRemainingHoursAttribute(): ?int
    {
        if ($this->status === self::STATUS_RESOLVED || ! $this->sla_deadline) {
            return null;
        }

        return (int) now()->diffInHours($this->sla_deadline, false);
    }

    /**
     * Historical progression of status changes.
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ComplaintStatusHistory::class, 'complaint_id')->orderBy('created_at', 'asc');
    }

    /**
     * In-app notifications triggered by this complaint.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'complaint_id');
    }

    /**
     * Tailwind CSS badge classes corresponding to current status.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING => [
                'bg' => 'bg-amber-100 text-amber-800 border-amber-200',
                'dot' => 'bg-amber-500',
                'label' => __('jjj.statuses.Pending'),
            ],
            self::STATUS_UNDER_REVIEW => [
                'bg' => 'bg-sky-100 text-sky-800 border-sky-200',
                'dot' => 'bg-sky-500',
                'label' => __('jjj.statuses.Under Review'),
            ],
            self::STATUS_IN_PROGRESS => [
                'bg' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'dot' => 'bg-indigo-500',
                'label' => __('jjj.statuses.In Progress'),
            ],
            self::STATUS_RESOLVED => [
                'bg' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'dot' => 'bg-emerald-500',
                'label' => __('jjj.statuses.Resolved'),
            ],
            default => [
                'bg' => 'bg-slate-100 text-slate-800 border-slate-200',
                'dot' => 'bg-slate-500',
                'label' => $this->status,
            ],
        };
    }

    /**
     * Tailwind CSS badge classes corresponding to AI priority level.
     */
    public function getPriorityBadgeAttribute(): array
    {
        return match ($this->ai_priority) {
            self::PRIORITY_CRITICAL => [
                'bg' => 'bg-rose-100 text-rose-800 border-rose-300',
                'dot' => 'bg-rose-600 animate-ping',
                'icon' => 'fa-solid fa-fire',
                'label' => __('jjj.priorities.Critical'),
            ],
            self::PRIORITY_HIGH => [
                'bg' => 'bg-orange-100 text-orange-800 border-orange-200',
                'dot' => 'bg-orange-500',
                'icon' => 'fa-solid fa-triangle-exclamation',
                'label' => __('jjj.priorities.High'),
            ],
            self::PRIORITY_MEDIUM => [
                'bg' => 'bg-amber-50 text-amber-800 border-amber-200',
                'dot' => 'bg-amber-500',
                'icon' => 'fa-solid fa-circle-exclamation',
                'label' => __('jjj.priorities.Medium'),
            ],
            self::PRIORITY_LOW => [
                'bg' => 'bg-slate-100 text-slate-700 border-slate-200',
                'dot' => 'bg-slate-400',
                'icon' => 'fa-solid fa-circle-info',
                'label' => __('jjj.priorities.Low'),
            ],
            default => [
                'bg' => 'bg-slate-100 text-slate-500 border-slate-200',
                'dot' => 'bg-slate-400',
                'icon' => 'fa-solid fa-robot',
                'label' => __('jjj.priorities.Untriaged'),
            ],
        };
    }

    /**
     * Scope for pending complaints.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope for under review complaints.
     */
    public function scopeUnderReview(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_UNDER_REVIEW);
    }

    /**
     * Scope for in-progress complaints.
     */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    /**
     * Scope for resolved complaints.
     */
    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    /**
     * Scope for unresolved Critical (>24h) or High (>48h) SLA-breached complaints.
     */
    public function scopeSlaOverdue(Builder $query): Builder
    {
        $criticalCutoff = now()->subHours(self::SLA_HOURS[self::PRIORITY_CRITICAL]);
        $highCutoff = now()->subHours(self::SLA_HOURS[self::PRIORITY_HIGH]);

        return $query->where('status', '!=', self::STATUS_RESOLVED)
            ->where(function (Builder $q) use ($criticalCutoff, $highCutoff) {
                $q->where(function (Builder $cq) use ($criticalCutoff) {
                    $cq->where('ai_priority', self::PRIORITY_CRITICAL)
                        ->where('created_at', '<', $criticalCutoff);
                })->orWhere(function (Builder $hq) use ($highCutoff) {
                    $hq->where('ai_priority', self::PRIORITY_HIGH)
                        ->where('created_at', '<', $highCutoff);
                });
            });
    }
}
