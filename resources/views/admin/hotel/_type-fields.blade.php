<div class="field"><label for="{{ $prefix }}-name">Name</label><input id="{{ $prefix }}-name" name="name" value="{{ $t->name ?? '' }}" required></div>
<div class="form-grid">
    <div class="field"><label for="{{ $prefix }}-price">Price / night (Ks)</label><input id="{{ $prefix }}-price" type="number" min="0" name="price_per_night" value="{{ isset($t) ? (int) $t->price_per_night : '' }}" required></div>
    <div class="field"><label for="{{ $prefix }}-max">Max pets</label><input id="{{ $prefix }}-max" type="number" min="1" name="max_pets" value="{{ $t->max_pets ?? 1 }}" required></div>
</div>
<div class="field"><label for="{{ $prefix }}-desc">Description</label><textarea id="{{ $prefix }}-desc" name="description">{{ $t->description ?? '' }}</textarea></div>
