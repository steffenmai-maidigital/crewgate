<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CustomField;
use App\Models\OnboardingValue;
use App\Models\Role;
use Illuminate\Http\Request;

class FieldController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::whereIn('id', $this->manageableRoleIds())->orderBy('sort_order')->get();
        $role = $roles->firstWhere('id', $request->integer('role')) ?? $roles->first();

        return view('admin.fields', [
            'roles'  => $roles,
            'role'   => $role,
            'fields' => $role?->fields()->withCount('values')->get() ?? collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        abort_unless(in_array((int) $data['role_id'], $this->manageableRoleIds(), true), 403, 'Felder dieser Rolle dürfen Sie nicht pflegen.');

        $field = CustomField::create($data);
        ActivityLog::write(ActivityLog::TYPE_SETTINGS, 'Feld "' . $field->label . '" angelegt', $this->user()['username'] ?? null, null, [
            'Rolle' => $field->role?->name, 'Typ' => CustomField::TYPES[$field->type], 'Pflicht' => $field->required ? 'ja' : 'nein',
        ]);

        return back()->with('ok', __('Feld angelegt.'));
    }

    public function update(Request $request, CustomField $field)
    {
        abort_unless(in_array($field->role_id, $this->manageableRoleIds(), true), 403, 'Felder dieser Rolle dürfen Sie nicht pflegen.');
        $data = $this->validated($request);
        // Auch das Ziel prüfen: ein Feld nicht in eine fremde Rolle verschieben
        // Check the target too: do not move a field into a foreign role
        abort_unless(in_array((int) $data['role_id'], $this->manageableRoleIds(), true), 403, 'Felder dieser Rolle dürfen Sie nicht pflegen.');

        $label = $field->label;
        $field->fill($data);
        $changes = $this->changes($field, [
            'label' => 'Bezeichnung', 'label_en' => 'Bezeichnung (EN)', 'type' => 'Typ', 'options' => 'Optionen', 'regex' => 'Regulärer Ausdruck',
            'regex_hint' => 'Hinweistext', 'required' => 'Pflicht', 'active' => 'Aktiv', 'sort_order' => 'Reihenfolge',
            'fill_stage' => 'Ausfüllen bei', 'visible_to_all' => 'Für alle Abteilungen sichtbar', 'processes' => 'Prozesse',
        ]);
        $field->save();
        $this->logChange('Feld "' . $label . '" (' . $field->role?->name . ')', $changes);

        return back()->with('ok', __('Feld gespeichert.'));
    }

    public function destroy(CustomField $field)
    {
        abort_unless(in_array($field->role_id, $this->manageableRoleIds(), true), 403, 'Felder dieser Rolle dürfen Sie nicht pflegen.');

        ActivityLog::write(ActivityLog::TYPE_SETTINGS, 'Feld "' . $field->label . '" gelöscht', $this->user()['username'] ?? null, null, [
            'Rolle' => $field->role?->name, 'Gelöschte Angaben in Vorgängen' => OnboardingValue::where('custom_field_id', $field->id)->count(),
        ]);
        $field->delete();

        return back()->with('ok', __('Feld gelöscht.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'label' => ['required', 'string', 'max:150'],
            'label_en' => ['nullable', 'string', 'max:150'],
            'type' => ['required', 'in:select,multiselect,checkbox,date,product,text'],
            'options_raw' => ['nullable', 'string', 'required_if:type,select', 'required_if:type,multiselect'],
            'regex' => ['nullable', 'string', 'max:500'],
            'regex_hint' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'fill_stage' => ['nullable', 'in:' . CustomField::STAGE_INTAKE . ',' . CustomField::STAGE_PREPARATION],
            'processes' => ['required', 'array', 'min:1'],
            'processes.*' => ['exists:processes,key'],
        ]);

        // Regex validieren, bevor sie gespeichert wird
        // Validate the regex before it is saved
        if (! empty($data['regex']) && @preg_match('~' . str_replace('~', '\~', $data['regex']) . '~u', '') === false) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'regex' => __('Der reguläre Ausdruck ist ungültig.'),
            ]);
        }

        $options = null;
        if (in_array($data['type'], ['select', 'multiselect'], true)) {
            $options = collect(preg_split('/\r?\n/', $data['options_raw'] ?? ''))
                ->map(fn ($o) => trim($o))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        return [
            'role_id' => $data['role_id'],
            'label' => $data['label'],
            'label_en' => $data['label_en'] ?? null,
            'type' => $data['type'],
            'options' => $options,
            'regex' => $data['type'] === 'text' ? (($data['regex'] ?? null) ?: null) : null,
            'regex_hint' => $data['regex_hint'] ?? null,
            'sort_order' => $data['sort_order'],
            'required' => $request->boolean('required'),
            'active' => $request->boolean('active', true),
            'fill_stage' => $data['fill_stage'] ?? CustomField::STAGE_INTAKE,
            'visible_to_all' => $request->boolean('visible_to_all'),
            'processes' => array_values($data['processes']),
        ];
    }
}
