<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ComplaintEvidence extends Model
{
    use HasFactory;

    public const STAGE_BEFORE = 'before';
    public const STAGE_AFTER = 'after';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'complaint_evidence';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'complaint_id',
        'file_path',
        'file_type',
        'stage',
        'uploaded_by',
        'caption',
        'uploaded_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * The parent complaint.
     */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /**
     * User or officer who uploaded this photo.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Whether this photo is pre-restoration evidence.
     */
    public function isBefore(): bool
    {
        return ($this->stage ?? self::STAGE_BEFORE) === self::STAGE_BEFORE;
    }

    /**
     * Whether this photo is post-restoration enforcement verification.
     */
    public function isAfter(): bool
    {
        return $this->stage === self::STAGE_AFTER;
    }

    /**
     * Get accessible URL for this evidence file.
     */
    public function getUrlAttribute(): string
    {
        if (Str::startsWith($this->file_path, ['http://', 'https://'])) {
            return $this->file_path;
        }

        return Storage::url($this->file_path);
    }

    /**
     * Check if evidence is an image format.
     */
    public function isImage(): bool
    {
        if ($this->file_type && Str::startsWith($this->file_type, 'image/')) {
            return true;
        }

        $extension = pathinfo($this->file_path, PATHINFO_EXTENSION);
        return in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    }
}
