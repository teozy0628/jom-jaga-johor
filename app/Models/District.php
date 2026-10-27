<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class District extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'district_name',
    ];

    /**
     * Authorities operating in this district.
     */
    public function authorities(): HasMany
    {
        return $this->hasMany(Authority::class);
    }

    /**
     * Tourist attractions located in this district.
     */
    public function touristAttractions(): HasMany
    {
        return $this->hasMany(TouristAttraction::class);
    }

    /**
     * Complaints linked to attractions in this district.
     */
    public function complaints(): HasManyThrough
    {
        return $this->hasManyThrough(Complaint::class, TouristAttraction::class, 'district_id', 'attraction_id');
    }
}
