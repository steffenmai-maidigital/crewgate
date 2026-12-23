@extends('layout')
@section('title', __('Produkte'))
@section('content')
    <div class="page-head">
        <h1>{{ __('Produkte') }}</h1>
        <a class="btn secondary" href="#new"><x-icon name="plus" />{{ __('Neues Produkt') }}</a>
        <p>{{ __('Was sich in Feldern vom Typ „Produktauswahl“ ankreuzen lässt.') }}</p>
    </div>

    @if($productFields->isEmpty())
        <div class="panel">
            <p class="hint">{{ __('Für Ihre Rollen gibt es noch kein Feld vom Typ „Produktauswahl“. Legen Sie zuerst eines an – danach können Sie hier Produkte dafür pflegen.') }} <a href="{{ route('admin.fields') }}">{{ __('Zu den Feldern') }}</a></p>
        </div>
    @endif

    @if($isAdmin)
    <div class="panel">
        <h2>{{ __('Kategorien') }}</h2>
        <p class="hint">{{ __('Die Reihenfolge bestimmt die Sortierung in der Produktauswahl.') }}</p>
        <table class="manage cards compact">
            <tr><th class="narrow">{{ __('Reihenfolge') }}</th><th>{{ __('Name') }}</th><th class="narrow">{{ __('Farbe') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
            @forelse($categories as $c)
                <tr>
                    <form method="post" action="{{ route('admin.categories.update', $c) }}">
                        @csrf @method('PUT')
                        <td data-label="{{ __('Reihenfolge') }}"><input type="number" name="sort_order" value="{{ $c->sort_order }}" min="0" aria-label="{{ __('Reihenfolge') }}"></td>
                        <td data-label="{{ __('Name') }}">
                            <input type="text" name="name" value="{{ $c->name }}" required aria-label="{{ __('Name') }}">
                            <input type="text" name="name_en" value="{{ $c->name_en }}" placeholder="{{ __('Name (EN, optional)') }}" aria-label="{{ __('Name (EN, optional)') }}">
                        </td>
                        <td data-label="{{ __('Farbe') }}"><input type="color" name="color" value="{{ $c->color }}" aria-label="{{ __('Farbe') }}"></td>
                        <td class="actions">
                            <button class="secondary small">{{ __('Speichern') }}</button>
                    </form>
                    <form method="post" action="{{ route('admin.categories.destroy', $c) }}" class="inline-form" onsubmit="return confirm(@js(__('Kategorie „:name“ löschen? Produkte bleiben erhalten.', ['name' => $c->name])))">
                        @csrf @method('DELETE')
                        <button class="quiet danger small" title="{{ __('Löschen') }}"><x-icon name="trash" /><span class="sr-only">{{ __('Löschen') }}</span></button>
                    </form>
                        </td>
                </tr>
            @empty
                <tr><td colspan="4" class="hint">{{ __('Noch keine Kategorien.') }}</td></tr>
            @endforelse
        </table>
        <form method="post" action="{{ route('admin.categories.store') }}">
            @csrf
            <div class="row">
                <div class="short"><label for="category-new-order">{{ __('Reihenfolge') }}</label><input type="number" id="category-new-order" name="sort_order" value="{{ ($categories->max('sort_order') ?? 0) + 1 }}" min="0"></div>
                <div><label for="category-new-name">{{ __('Name') }}</label><input type="text" id="category-new-name" name="name" required placeholder="Möbel"></div>
                <div><label for="category-new-name-en">{{ __('Name (EN, optional)') }}</label><input type="text" id="category-new-name-en" name="name_en" placeholder="Furniture"></div>
                <div class="short"><label for="category-new-color">{{ __('Farbe') }}</label><input type="color" id="category-new-color" name="color" value="#23438c"></div>
                <div class="row-button"><button class="secondary">{{ __('Kategorie anlegen') }}</button></div>
            </div>
        </form>
    </div>
    @else
        <div class="panel">
            <h2>{{ __('Kategorien') }}</h2>
            <div class="actions-row">
                @forelse($categories as $c)
                    <span class="badge"><span class="cat-dot" style="background: {{ $c->color }}"></span>{{ $c->displayName() }}</span>
                @empty
                    <span class="hint">{{ __('Noch keine Kategorien.') }}</span>
                @endforelse
            </div>
            <p class="hint">{{ __('Kategorien (Name, Farbe, Reihenfolge) werden von Administratoren gepflegt.') }}</p>
        </div>
    @endif

    <div class="panel">
        <h2>{{ __('Produkte') }}</h2>
        <table class="manage cards products">
            <tr><th>{{ __('Bild') }}</th><th>{{ __('Name') }}</th><th>{{ __('Feld und Kategorie') }}</th><th>{{ __('Artikel- und Hersteller-Nr.') }}</th><th class="narrow">{{ __('Preis (€)') }}</th><th>{{ __('Aktiv') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
            @forelse($products as $p)
                <tr>
                    <form method="post" action="{{ route('admin.products.update', $p) }}" enctype="multipart/form-data">
                        @csrf @method('PUT')
                        <td data-label="{{ __('Bild') }}">
                            @if($p->image_path)
                                <img src="{{ asset($p->image_path) }}" alt="" class="product-thumb">
                                <label class="choice"><input type="checkbox" name="remove_image" value="1"> {{ __('Bild entfernen') }}</label>
                            @endif
                            <input type="file" name="image" accept=".png,.jpg,.jpeg,.webp" aria-label="{{ __('Produktbild') }}">
                        </td>
                        <td data-label="{{ __('Name') }}">
                            <input type="text" name="name" value="{{ $p->name }}" required aria-label="{{ __('Name') }}">
                            <input type="text" name="name_en" value="{{ $p->name_en }}" placeholder="{{ __('Name (EN, optional)') }}" aria-label="{{ __('Name (EN, optional)') }}">
                            @if(!$p->active && $p->deactivated_at)<span class="hint">{{ __('deaktiviert seit :datum', ['datum' => $p->deactivated_at->format('d.m.Y')]) }}</span>@endif
                        </td>
                        <td data-label="{{ __('Feld und Kategorie') }}">
                            <select name="custom_field_id" aria-label="{{ __('Feld (Rolle)') }}">
                                @if($isAdmin)<option value="">{{ __('– alle Felder –') }}</option>@endif
                                @foreach($productFields as $f)
                                    <option value="{{ $f->id }}" @selected($p->custom_field_id === $f->id)>{{ $f->label }} ({{ $f->role?->displayName() }})</option>
                                @endforeach
                            </select>
                            <select name="category_id" aria-label="{{ __('Kategorie') }}">
                                <option value="">{{ __('– keine –') }}</option>
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}" @selected($p->category_id === $c->id)>{{ $c->displayName() }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td data-label="{{ __('Artikel- und Hersteller-Nr.') }}">
                            <input type="text" name="article_no" value="{{ $p->article_no }}" aria-label="{{ __('Artikel-Nr.') }}" placeholder="{{ __('Artikel-Nr.') }}">
                            <input type="text" name="manufacturer_no" value="{{ $p->manufacturer_no }}" aria-label="{{ __('Hersteller-Nr.') }}" placeholder="{{ __('Hersteller-Nr.') }}">
                        </td>
                        <td class="narrow" data-label="{{ __('Preis (€)') }}"><input type="number" name="price" value="{{ $p->price }}" step="0.01" min="0" aria-label="{{ __('Preis (€)') }}"></td>
                        <td data-label="{{ __('Aktiv') }}"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($p->active) aria-label="{{ __('Aktiv') }}"></td>
                        <td class="actions">
                            <button class="secondary small">{{ __('Speichern') }}</button>
                    </form>
                    <form method="post" action="{{ route('admin.products.destroy', $p) }}" class="inline-form" onsubmit="return confirm(@js(__('Produkt „:name“ wirklich löschen?', ['name' => $p->name])))">
                        @csrf @method('DELETE')
                        <button class="quiet danger small" title="{{ __('Löschen') }}"><x-icon name="trash" /><span class="sr-only">{{ __('Löschen') }}</span></button>
                    </form>
                        </td>
                </tr>
            @empty
                <tr><td colspan="7" class="hint">{{ __('Noch keine Produkte angelegt.') }}</td></tr>
            @endforelse
        </table>
        <p class="hint">{{ __('Jedes Produkt ist einem Produktauswahl-Feld einer Rolle zugewiesen und wird von dieser Rolle gepflegt. Deaktivierte Produkte erscheinen nicht mehr in der Auswahl, bleiben aber in bereits ausgefüllten Vorgängen sichtbar.') }}</p>
        @if($isAdmin)
            <form method="post" action="{{ route('admin.products.purge') }}" class="actions-row" onsubmit="return confirm(@js(__(':n Produkte, die seit mindestens 6 Monaten deaktiviert sind, endgültig löschen?', ['n' => $purgeable])))">
                @csrf
                <button class="danger small" @disabled($purgeable === 0)>{{ __('Deaktivierte Produkte bereinigen') }} ({{ $purgeable }})</button>
                <span class="hint">{{ __('Löscht Produkte, die seit mindestens 6 Monaten deaktiviert sind. Die Bereinigung wird protokolliert.') }}</span>
            </form>
        @endif
    </div>

    <div class="panel" id="new">
        <h2>{{ __('Neues Produkt anlegen') }}</h2>
        @php($newAgain = old('row') === 'product-new')
        @php($new = fn (string $key) => $newAgain ? old($key) : null)
        <form method="post" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="row" value="product-new">
            <div class="row">
                <div><label for="product-new-name">{{ __('Name') }}</label><input type="text" id="product-new-name" name="name" value="{{ $new('name') }}" required placeholder="Höhenverstellbarer Schreibtisch"></div>
                <div><label for="product-new-name-en">{{ __('Name (EN, optional)') }}</label><input type="text" id="product-new-name-en" name="name_en" value="{{ $new('name_en') }}" placeholder="Height-adjustable desk"></div>
                <div>
                    <label for="product-new-field">{{ __('Feld (Rolle)') }}</label>
                    <select id="product-new-field" name="custom_field_id" @if(!$isAdmin) required @endif>
                        @if($isAdmin)<option value="">{{ __('– alle Felder –') }}</option>@endif
                        @foreach($productFields as $f)
                            <option value="{{ $f->id }}" @selected((string) $new('custom_field_id') === (string) $f->id)>{{ $f->label }} ({{ $f->role?->displayName() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="product-new-category">{{ __('Kategorie') }}</label>
                    <select id="product-new-category" name="category_id">
                        <option value="">{{ __('– keine –') }}</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" @selected((string) $new('category_id') === (string) $c->id)>{{ $c->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row">
                <div><label for="product-new-article">{{ __('Artikelnummer') }}</label><input type="text" id="product-new-article" name="article_no" value="{{ $new('article_no') }}" placeholder="A-10234"></div>
                <div><label for="product-new-manufacturer">{{ __('Herstellernummer') }}</label><input type="text" id="product-new-manufacturer" name="manufacturer_no" value="{{ $new('manufacturer_no') }}" placeholder="HM-88812"></div>
                <div class="short"><label for="product-new-price">{{ __('Preis (€)') }}</label><input type="number" id="product-new-price" name="price" value="{{ $new('price') }}" step="0.01" min="0" placeholder="499.00"></div>
            </div>
            <label for="new-product-image">{{ __('Produktbild (PNG, JPG oder WebP, max. 2 MB, optional)') }}</label>
            <input type="file" id="new-product-image" name="image" accept=".png,.jpg,.jpeg,.webp">
            <label class="choice"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(! $newAgain || old('active'))> {{ __('Aktiv') }}</label>
            <div class="form-actions"><button class="primary">{{ __('Produkt anlegen') }}</button></div>
        </form>
    </div>
@endsection
