<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Services\LdapService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.roles', [
            'roles'       => $roles,
            // Was beim Löschen mit verschwindet, für die Rückfrage / what disappears on deletion, for the confirmation
            'usage'       => $roles->mapWithKeys(fn (Role $r) => [$r->id => $r->usage()])->all(),
            'directory'   => config('demo.enabled') || \App\Support\Directory::enabled(),
        ]);
    }

    /** AD-Gruppen einlesen und als Rollen anlegen / Read AD groups and create them as roles */
    public function sync(LdapService $ldap)
    {
        try {
            $count = $ldap->syncGroupsToRoles();
        } catch (\Throwable $e) {
            return back()->withErrors(['sync' => __('Gruppenabgleich fehlgeschlagen: :fehler', ['fehler' => $e->getMessage()])]);
        }

        return back()->with('ok', __(':n neue Rolle(n) aus den Gruppen des Verzeichnisses angelegt.', ['n' => $count]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $role = Role::create([...$data, 'in_workflow' => $request->boolean('in_workflow')]);
        ActivityLog::write(ActivityLog::TYPE_SETTINGS, 'Rolle "' . $role->name . '" angelegt', $this->user()['username'] ?? null, null, [
            'Gruppe' => $role->ad_group_dn ?? '–', 'Zentrale E-Mail' => $role->central_email ?? '–', 'Im Workflow' => $role->in_workflow ? 'ja' : 'nein',
        ]);

        return back()->with('ok', __('Rolle angelegt.'));
    }

    public function update(Request $request, Role $role, WorkflowService $workflow)
    {
        $data = $this->validated($request);
        $name = $role->name;

        $role->fill([
            ...$data,
            'visible_role_ids' => $data['visible_role_ids'] ?? [],
            'in_workflow' => $role->is_intake ? false : $request->boolean('in_workflow'),
        ]);
        $changes = $this->changes($role, [
            'name' => 'Name', 'name_en' => 'Name (EN)', 'ad_group_dn' => 'Gruppe', 'central_email' => 'Zentrale E-Mail',
            'sort_order' => 'Reihenfolge', 'in_workflow' => 'Im Workflow',
        ]);
        $names = Role::pluck('name', 'id');
        $list = fn ($ids) => collect($ids ?? [])->map(fn ($id) => $names[$id] ?? $id)->implode(', ') ?: '–';
        [$old, $new] = [$list($role->getOriginal('visible_role_ids')), $list($role->visible_role_ids)];
        if ($old !== $new) {
            $changes['Sieht Daten von'] = $old . ' → ' . $new;
        }
        $role->save();
        $this->logChange('Rolle "' . $name . '"', $changes);
        // Fällt die letzte offene Quittierung weg, geht der Vorgang weiter an HR
        // If the last open acknowledgement is dropped, the case moves on to HR
        $workflow->settleAll($this->user()['username'] ?? null);

        return back()->with('ok', __('Rolle gespeichert.'));
    }

    public function destroy(Role $role, WorkflowService $workflow)
    {
        abort_if($role->is_intake, 403, 'Die HR-Anlage-Rolle kann nicht gelöscht werden.');

        $by = $this->user()['username'] ?? null;
        ActivityLog::write(ActivityLog::TYPE_SETTINGS, 'Rolle "' . $role->name . '" gelöscht', $by, null, $role->usage());
        $role->delete();
        $workflow->settleAll($by);

        return back()->with('ok', __('Rolle gelöscht.'));
    }

    /**
     * Eingaben prüfen; die Gruppe im Verzeichnis wird zum DN aufgelöst
     * (Directory::resolveGroups), ein mehrdeutiger Name ist ein Fehler am Feld
     *
     * Validate the input; the directory group is resolved to its DN
     * (Directory::resolveGroups), an ambiguous name is an error on the field
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'ad_group_dn' => ['nullable', 'string', 'max:255'],
            'central_email' => ['nullable', 'email', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'visible_role_ids' => ['nullable', 'array'],
            'visible_role_ids.*' => ['integer', 'exists:roles,id'],
        ], [], [
            'name' => __('Name'),
            'name_en' => __('Name (EN, optional)'),
            'ad_group_dn' => __('Gruppe im Verzeichnis (DN oder Name)'),
            'central_email' => __('Zentrale E-Mail'),
            'sort_order' => __('Reihenfolge'),
        ]);

        $group = \App\Support\Directory::resolveGroups($data['ad_group_dn'] ?? null);
        if ($group['error']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['ad_group_dn' => $group['error']]);
        }
        $data['ad_group_dn'] = $group['value'] !== '' ? $group['value'] : null;
        $data['visible_role_ids'] = array_map('intval', $data['visible_role_ids'] ?? []);
        $data['name_en'] = filled($data['name_en'] ?? null) ? trim($data['name_en']) : null;

        return $data;
    }
}
