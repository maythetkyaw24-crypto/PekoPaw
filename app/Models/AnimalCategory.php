<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnimalCategory extends Model
{
    protected $table = 'animal_categories';
    public $timestamps = false;
    protected $primaryKey = 'animal_category_id';

    protected $fillable = ['name', 'description'];

    public function pets(): HasMany { return $this->hasMany(Pet::class, 'animal_category_id'); }
    public function products(): HasMany { return $this->hasMany(Product::class, 'animal_category_id'); }
}
