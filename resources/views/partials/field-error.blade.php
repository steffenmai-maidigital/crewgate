{{-- Fehler direkt am Feld (Standard 03); $name = Feldname, $id = ID des Feldes
     Das Feld selbst bekommt aria-invalid und aria-describedby="{$id}-error"

     Error directly at the field (standard 03); $name = field name, $id = ID of the field.
     The field itself gets aria-invalid and aria-describedby="{$id}-error" --}}
@error($name)<p class="field-error" id="{{ $id }}-error">{{ $message }}</p>@enderror
