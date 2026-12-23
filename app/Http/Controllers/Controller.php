<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function user(): array
    {
        return session('ldap_user', []);
    }

    /**
     * Geänderte Werte eines Modells fürs Protokoll: „alt → neu“ je Bezeichnung.
     * Nach fill() und vor save() aufrufen.
     *
     * Changed values of a model for the log: "old → new" per label.
     * Call after fill() and before save().
     *
     * @param array<string, string> $labels Spalte => Bezeichnung / column => label
     */
    protected function changes(\Illuminate\Database\Eloquent\Model $model, array $labels): array
    {
        $text = fn ($value) => match (true) {
            is_bool($value) => $value ? 'ja' : 'nein',
            is_array($value) => $value === [] ? '–' : implode(', ', $value),
            $value === null, $value === '' => '–',
            default => (string) $value,
        };
        $details = [];
        foreach ($labels as $column => $label) {
            [$old, $new] = [$text($model->getOriginal($column)), $text($model->getAttribute($column))];
            if ($old !== $new) {
                $details[$label] = $old . ' → ' . $new;
            }
        }

        return $details;
    }

    /** Eintrag „… geändert“, nur wenn sich etwas geändert hat / Entry "… geändert" only if something has changed */
    protected function logChange(string $what, array $details, string $type = \App\Models\ActivityLog::TYPE_SETTINGS): void
    {
        if ($details !== []) {
            \App\Models\ActivityLog::write($type, $what . ' geändert', $this->user()['username'] ?? null, null, $details);
        }
    }

    /**
     * Rollen, deren Felder und Produkte der angemeldete Benutzer pflegen darf:
     * Admins alle, Abteilungs-Benutzer ihre eigenen Rollen, HR zusätzlich die
     * HR-Anlage-Rolle.
     *
     * Roles whose fields and products the signed-in user may maintain:
     * admins all, department users their own roles, HR additionally the
     * HR intake role.
     */
    protected function manageableRoleIds(): array
    {
        $user = $this->user();

        if ($user['is_admin'] ?? false) {
            return \App\Models\Role::pluck('id')->all();
        }

        $ids = $user['role_ids'] ?? [];

        if (($user['is_hr'] ?? false) && ($intake = \App\Models\Role::intake())) {
            $ids[] = $intake->id;
        }

        return array_values(array_unique($ids));
    }
}
