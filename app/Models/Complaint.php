<?php

namespace App\Models;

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
        'description',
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
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Generate an incremental unique complaint reference number (e.g. CMP-2026-0005).
     */
    public static function generateComplaintNo(): string
    {
        $year = date('Y');
        $prefix = "CMP-{$year}-";

        $lastComplaint = static::query()
            ->where('complaint_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->first();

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
     * Photographic evidence uploaded with this complaint.
     */
    public function evidence(): HasMany
    {
        return $this->hasMany(ComplaintEvidence::class, 'complaint_id');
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
                'label' => 'Pending Review',
            ],
            self::STATUS_UNDER_REVIEW => [
                'bg' => 'bg-sky-100 text-sky-800 border-sky-200',
                'dot' => 'bg-sky-500',
                'label' => 'Under Review',
            ],
            self::STATUS_IN_PROGRESS => [
                'bg' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'dot' => 'bg-indigo-500',
                'label' => 'In Progress',
            ],
            self::STATUS_RESOLVED => [
                'bg' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'dot' => 'bg-emerald-500',
                'label' => 'Resolved',
            ],
            default => [
                'bg' => 'bg-slate-100 text-slate-800 border-slate-200',
                'dot' => 'bg-slate-500',
                'label' => $this->status,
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
}
