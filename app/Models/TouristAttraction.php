<?php

namespace App\Models;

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
        'description',
        'image_url',
    ];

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
