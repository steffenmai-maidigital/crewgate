{{-- Eingabeelement für ein konfigurierbares Feld (alle Feldarten).
     Optional: $prefill = [field_id => gespeicherter Wert] zur Vorbelegung;
     $idPrefix = Anfang der IDs, wenn ein Feld mehrmals auf der Seite steht;
     $useOld = false, wenn die letzten Eingaben zu einem anderen Formular gehören.

     Input element for a configurable field (all field types).
     Optional: $prefill = [field_id => stored value] for prefilling;
     $idPrefix = start of the IDs if a field appears several times on the page;
     $useOld = false if the last input belongs to another form. --}}
@php
    $stored = ($prefill ?? [])[$field->id] ?? null;
    $storedArray = in_array($field->type, ['multiselect', 'product']) ? (json_decode($stored ?? '[]', true) ?: []) : [];
    $fid = ($idPrefix ?? '') . 'f' . $field->id;
    $name = 'fields.' . $field->id;
    // Nach einem Eingabefehler gilt, was abgeschickt wurde – auch ein entfernter Haken
    // After an input error what was submitted applies – even a removed tick
    $submitted = ($useOld ?? true) && in_array((string) $field->id, array_map('strval', array_filter((array) old('shown', []), 'is_scalar')), true);
    $value = $submitted ? old($name) : $stored;
    $value = is_scalar($value) ? (string) $value : null;
    $values = $submitted ? array_filter((array) old($name, []), 'is_scalar') : $storedArray;
    $invalid = ($useOld ?? true) && ($errors->has($name) || $errors->has($name . '.*'));
@endphp
{{-- Sagt dem Server, dass dieses Feld im Formular stand: Nur dann heißt „nichts gesendet“ auch „geleert“
     Tells the server that this field was in the form: only then does "nothing sent" mean "cleared" --}}
<input type="hidden" name="shown[]" value="{{ $field->id }}">
{{-- Mehrfachauswahl und Produkte sind Gruppen: Beschriftung als Gruppenname, sonst label for=
     Multiple selection and products are groups: label as group name, otherwise label for= --}}
@if(in_array($field->type, ['multiselect', 'product'], true))
    <span class="group-label" id="{{ $fid }}-label">{{ $field->displayLabel() }}@if($field->required) *@endif</span>
@else
    <label for="{{ $fid }}" id="{{ $fid }}-label">{{ $field->displayLabel() }}@if($field->required) *@endif</label>
@endif

@if($field->type === 'select')
    <select id="{{ $fid }}" name="fields[{{ $field->id }}]" @if($invalid) aria-invalid="true" aria-describedby="{{ $fid }}-error" @endif @if($field->required) required @endif>
        <option value="">{{ __('– bitte wählen –') }}</option>
        @foreach($field->options ?? [] as $opt)
            <option value="{{ $opt }}" @selected($value === (string) $opt)>{{ $opt }}</option>
        @endforeach
    </select>

@elseif($field->type === 'multiselect')
    {{-- Gruppe mit der Beschriftung oben als Namen / group named by the label above --}}
    <div class="choice-list" id="{{ $fid }}" role="group" aria-labelledby="{{ $fid }}-label">
        @foreach($field->options ?? [] as $opt)
            <label class="choice">
                <input type="checkbox" name="fields[{{ $field->id }}][]" value="{{ $opt }}"
                       @checked(in_array($opt, $values))>
                {{ $opt }}
            </label>
        @endforeach
    </div>

@elseif($field->type === 'checkbox')
    <label class="choice">
        <input type="checkbox" id="{{ $fid }}" name="fields[{{ $field->id }}]" value="1"
               @checked($submitted ? (bool) $value : $stored === \App\Models\CustomField::CHECKBOX_YES) @if($field->required) required @endif>
        {{ __('Ja') }}
    </label>

@elseif($field->type === 'date')
    <input type="date" id="{{ $fid }}" name="fields[{{ $field->id }}]" @if($invalid) aria-invalid="true" aria-describedby="{{ $fid }}-error" @endif
           value="{{ $value }}" @if($field->required) required @endif>

@elseif($field->type === 'product')
    @php
        // Produkte dieses Feldes (plus feldunabhängige), sortiert nach
        // Kategorie-Reihenfolge und innerhalb der Kategorie nach Name. Schon gewählte
        // bleiben dabei, auch wenn sie inzwischen deaktiviert sind: sonst ginge die Wahl
        // beim nächsten Speichern verloren
        // Products of this field (plus field-independent ones), sorted by
        // category order and, within a category, by name. Those already chosen stay in the
        // list even if they have been deactivated since: otherwise the choice would be lost
        // with the next save
        $chosen = array_map('intval', $values);
        $products = \App\Models\Product::with('category')
            ->where(fn ($q) => $q->where('active', true)->orWhereIn('id', $chosen))
            ->where(fn ($q) => $q->where('custom_field_id', $field->id)->orWhereNull('custom_field_id'))
            ->get()
            ->sortBy(fn ($p) => [$p->category?->sort_order ?? 9999, $p->name]);
        $grouped = $products->groupBy(fn ($p) => $p->category?->id ?? 0);
    @endphp
    @if($products->isEmpty())
        <p class="hint" id="{{ $fid }}">{{ __('Für dieses Feld sind noch keine Produkte gepflegt (Menü „Produkte“).') }}</p>
    @else
        <div id="{{ $fid }}" role="group" aria-labelledby="{{ $fid }}-label">
        @foreach($grouped as $group)
            @php($cat = $group->first()->category)
            <div class="cat-head">
                @if($cat)<span class="cat-dot" style="background: {{ $cat->color }}"></span>{{ $cat->displayName() }}@else {{ __('Ohne Kategorie') }} @endif
            </div>
            <div class="product-grid">
                @foreach($group as $p)
                    <label class="product-card">
                        <input type="checkbox" name="fields[{{ $field->id }}][]" value="{{ $p->id }}"
                               @checked(in_array($p->id, $chosen, true))>
                        @if($p->image_path)
                            <img src="{{ asset($p->image_path) }}" alt="">
                        @endif
                        <span class="p-text">
                            <span class="p-name">{{ $p->displayName() }}</span>
                            <span class="p-meta">
                                @if($p->price !== null)<strong>{{ $p->priceFormatted() }}</strong>@endif
                                @if($p->article_no)<span>{{ __('Art.-Nr.:') }} {{ $p->article_no }}</span>@endif
                                @if($p->manufacturer_no)<span>{{ __('Herst.-Nr.:') }} {{ $p->manufacturer_no }}</span>@endif
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endforeach
        </div>
    @endif

@else {{-- Freitext / Free text --}}
    <input type="text" id="{{ $fid }}" name="fields[{{ $field->id }}]" @if($invalid) aria-invalid="true" aria-describedby="{{ $fid }}-error" @endif
           value="{{ $value }}"
           @if($field->regex) pattern="{{ $field->regex }}" @endif
           @if($field->required) required @endif>
    @if($field->regex_hint)<p class="hint">{{ $field->regex_hint }}</p>@endif
@endif
@if($invalid)<p class="field-error" id="{{ $fid }}-error">{{ $errors->first($name) ?: $errors->first($name . '.*') }}</p>@endif
