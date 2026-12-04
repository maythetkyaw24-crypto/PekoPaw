<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pet extends Model
{
    /**
     * v3: the five most popular breeds per animal, shown in the "Breed" dropdown on the pet form.
     * The owner can also pick "Other" and type any breed.
     */
    public const POPULAR_BREEDS = [
        'Dog' => ['Golden Retriever', 'Labrador Retriever', 'Poodle', 'Shih Tzu', 'Pomeranian'],
        'Cat' => ['Persian', 'British Shorthair', 'Siamese', 'Ragdoll', 'Maine Coon'],
    ];

    /** Popular breeds for an animal name ("Dog" / "Cat"); empty for other animals. */
    public static function popularBreeds(?string $animal): array
    {
        return self::POPULAR_BREEDS[$animal] ?? [];
    }

    const GENDERS = ['male', 'female', 'unknown'];

    /** v2.3 – customers pick a size instead of typing a weight. size => [name, weight guide] */
    const SIZES = [
        'small' => ['Small', 'under 10 kg'],
        'medium' => ['Medium', '10 – 25 kg'],
        'large' => ['Large', 'over 25 kg'],
    ];

    protected $table = 'pets';
    const UPDATED_AT = null;
    protected $primaryKey = 'pet_id';

    protected $fillable = ['user_id', 'animal_category_id', 'name', 'breed', 'date_of_birth', 'gender', 'weight_kg', 'size', 'medical_notes'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'weight_kg' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    /** Age as [years, months] (null when unknown) – the pet form asks for these instead of a date of birth. */
    public function ageParts(): ?array
    {
        if (! $this->date_of_birth) return null;
        $d = $this->date_of_birth->diff(today());

        return [$d->invert ? 0 : $d->y, $d->invert ? 0 : $d->m];
    }

    /** "2 yrs 3 mos", "5 mos", "under 1 mo" – null when unknown. */
    public function ageLabel(): ?string
    {
        if (! $parts = $this->ageParts()) return null;
        [$y, $m] = $parts;
        $out = trim(($y ? $y.' yr'.($y > 1 ? 's' : '') : '').' '.($m ? $m.' mo'.($m > 1 ? 's' : '') : ''));

        return $out !== '' ? $out : 'under 1 mo';
    }

    /** Size name (from the chosen size, or worked out from an old weight). */
    public function sizeKey(): ?string
    {
        if ($this->size) return $this->size;
        if ($this->weight_kg === null) return null;
        $kg = (float) $this->weight_kg;

        return $kg < 10 ? 'small' : ($kg <= 25 ? 'medium' : 'large');
    }

    public function sizeLabel(bool $withGuide = false): ?string
    {
        $key = $this->sizeKey();
        if (! $key) return null;

        return self::SIZES[$key][0].($withGuide ? ' ('.self::SIZES[$key][1].')' : '');
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function animalCategory(): BelongsTo { return $this->belongsTo(AnimalCategory::class, 'animal_category_id'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class, 'pet_id'); }
}
