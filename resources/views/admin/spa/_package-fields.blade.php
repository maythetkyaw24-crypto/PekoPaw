<div class="field"><label for="{{ $prefix }}-name">Name</label><input id="{{ $prefix }}-name" name="name" value="{{ $p->name ?? '' }}" maxlength="{{ ($kind ?? 'package') === 'package' ? 100 : 150 }}" required></div>
<div class="form-grid">
    <div class="field"><label for="{{ $prefix }}-price">Price (Ks)</label><input id="{{ $prefix }}-price" type="number" min="0" step="500" name="price" value="{{ isset($p) ? (int) $p->price : '' }}" required></div>
    <div class="field"><label for="{{ $prefix }}-min">Minutes</label><input id="{{ $prefix }}-min" type="number" min="{{ ($kind ?? 'package') === 'package' ? 15 : 5 }}" max="{{ ($kind ?? 'package') === 'package' ? 480 : 240 }}" step="5" name="duration_minutes" value="{{ $p->duration_minutes ?? (($kind ?? 'package') === 'package' ? 60 : 20) }}" required></div>
</div>
<div class="field"><label for="{{ $prefix }}-desc">{{ ($kind ?? 'package') === 'package' ? 'What is included (one item per line)' : 'Description' }}</label><textarea id="{{ $prefix }}-desc" name="description" rows="3">{{ $p->description ?? '' }}</textarea></div>
