<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TouristAttraction extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'district_id',
        'attraction_name',
        'location',
        'latitude',
        'longitude',
        'description',
        'image_url',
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
        ];
    }

    /**
     * Resolve local /images/... attraction paths to an absolute URL for Web & Mobile clients.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if (! $value) {
                return null;
            }
            if (str_starts_with($value, '/')) {
                return url($value);
            }
            return $value;
        });
    }

    /**
     * District where the attraction is located.
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Complaints filed for this attraction.
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'attraction_id');
    }
}
