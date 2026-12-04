<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AnimalCategory;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Screen 27 – Add / edit pet ("Add new pet? → Enter new pet info"). Cats and dogs only. */
class PetController extends Controller
{
    public function create(Request $request)
    {
        return view('account.pet-form', [
            'pet' => new Pet(['gender' => 'unknown']),
            'animals' => AnimalCategory::orderBy('name')->get(),
            'back' => $this->back($request),
        ]);
    }

    public function store(Request $request)
    {
        $request->user()->pets()->create($this->validated($request));

        return redirect($this->back($request))->with('success', 'Your pet was added.');
    }

    public function edit(Request $request, Pet $pet)
    {
        $this->authorizePet($request, $pet);

        return view('account.pet-form', [
            'pet' => $pet,
            'animals' => AnimalCategory::orderBy('name')->get(),
            'back' => $this->back($request),
        ]);
    }

    public function update(Request $request, Pet $pet)
    {
        $this->authorizePet($request, $pet);
        $pet->update($this->validated($request));

        return redirect($this->back($request))->with('success', $pet->name.' was updated.');
    }

    public function destroy(Request $request, Pet $pet)
    {
        $this->authorizePet($request, $pet);

        if ($pet->bookings()->exists()) {
            return back()->with('error', $pet->name.' has bookings and cannot be removed.');
        }

        $pet->delete();

        return redirect()->route('profile')->with('success', 'Pet removed.');
    }

    /**
     * v2.3: the age is typed as years + months (stored as an approximate date of birth so it keeps growing),
     * and the size is picked (Small / Medium / Large) instead of typing a weight.
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'animal_category_id' => ['required', 'exists:animal_categories,animal_category_id'],
            'breed_choice' => ['nullable', 'string', 'max:100'],
            'breed_other' => ['nullable', 'required_if:breed_choice,__other', 'string', 'max:100'],
            'breed' => ['nullable', 'string', 'max:100'],   // older forms / API
            'age_years' => ['nullable', 'integer', 'min:0', 'max:30'],
            'age_months' => ['nullable', 'integer', 'min:0', 'max:11'],
            'gender' => ['required', Rule::in(Pet::GENDERS)],
            'size' => ['required', Rule::in(array_keys(Pet::SIZES))],
            'medical_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'size.required' => 'Choose your pet\'s size: Small, Medium or Large.',
            'breed_other.required_if' => 'Type your pet\'s breed, or choose one from the list.',
            'age_years.max' => 'Years can be 0 to 30.',
            'age_months.max' => 'Months can be 0 to 11 (12 months = 1 year).',
        ], ['age_years' => 'years', 'age_months' => 'months']);

        // v3 breed: a popular breed from the dropdown, or the typed one when "Other" is chosen.
        $choice = trim((string) ($data['breed_choice'] ?? ''));
        $breed = $choice === '__other' ? trim((string) ($data['breed_other'] ?? '')) : $choice;
        $data['breed'] = $breed !== '' ? $breed : (trim((string) ($data['breed'] ?? '')) ?: null);
        unset($data['breed_choice'], $data['breed_other']);

        $years = $data['age_years'] ?? null;
        $months = $data['age_months'] ?? null;
        unset($data['age_years'], $data['age_months']);
        $data['date_of_birth'] = ($years === null && $months === null)
            ? null
            : today()->subYears((int) $years)->subMonths((int) $months)->toDateString();
        $data['weight_kg'] = null;   // the size replaces the old typed weight

        return $data;
    }

    /** Go back to where the user came from (spa / hotel booking or profile). */
    private function back(Request $request): string
    {
        $back = $request->input('back', $request->query('back'));

        return $back && str_starts_with($back, url('/')) ? $back : route('profile').'#pets';
    }

    private function authorizePet(Request $request, Pet $pet): void
    {
        abort_unless((int) $pet->user_id === (int) $request->user()->user_id, 403);
    }
}
