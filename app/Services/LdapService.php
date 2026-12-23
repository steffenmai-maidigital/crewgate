<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Directory;

/**
 * Benutzersuche, Gruppenabgleich und Auditoren-Adressen — aus den eigenen
 * Konten und, wenn eingeschaltet, aus dem Verzeichnis (App\Support\Directory).
 * Die Anmeldung selbst läuft im AuthController.
 *
 * User search, group sync and auditor addresses — from the own
 * accounts and, if switched on, from the directory (App\Support\Directory).
 * The sign-in itself runs in the AuthController.
 */
class LdapService
{
    /** Ist ein Verzeichnis eingerichtet und eingeschaltet? / Is a directory set up and switched on? */
    public function enabled(): bool
    {
        return Directory::enabled();
    }

    /**
     * Benutzer finden (z. B. Vorgesetzter): zuerst im Verzeichnis, sonst
     * unter den eigenen Konten. Liefert username, name, mail, department,
     * manager_dn oder null.
     *
     * Find a user (e.g. supervisor): first in the directory, otherwise
     * among the own accounts. Returns username, name, mail, department,
     * manager_dn or null.
     */
    public function findUser(string $usernameOrName): ?array
    {
        $text = trim($usernameOrName);
        if ($text === '') {
            return null;
        }

        if ($v = Directory::fromSettings()) {
            if ($e = $v->find($text)) {
                return [
                    'username'   => $e['username'],
                    'name'       => $e['name'],
                    'mail'       => $e['mail'],
                    'department' => $e['department'],
                    'manager_dn' => $e['manager_dn'],
                ];
            }
        }

        $user = User::where('active', true)
            ->where(fn ($q) => $q->where('username', mb_strtolower($text))
                ->orWhere('email', mb_strtolower($text))
                ->orWhere('name', 'like', '%' . $text . '%'))
            ->orderBy('name')
            ->first();

        return $user ? [
            'username'   => $user->username,
            'name'       => $user->name,
            'mail'       => $user->email,
            'department' => $user->department,
            'manager_dn' => null,
        ] : null;
    }

    /**
     * Genau die gemeinte Person: Benutzername, E-Mail bzw. UPN oder voller
     * Name, wenn er eindeutig ist. Anders als findUser() nie ein Teiltreffer,
     * denn diese Person bekommt E-Mails und Zugriff auf den Vorgang. Ist das
     * Verzeichnis nicht erreichbar, zählen noch die eigenen Konten.
     *
     * Exactly the person meant: user name, e-mail or UPN, or the full name if
     * it is unique. Unlike findUser() never a partial match, because this
     * person receives e-mails and access to the case. If the directory is
     * unreachable, the own accounts still count.
     */
    public function exactUser(string $text): ?array
    {
        $text = mb_strtolower(trim($text));
        // „FIRMA\name“ → „name“ / "FIRMA\name" → "name"
        $login = str_contains($text, '\\') ? substr($text, strrpos($text, '\\') + 1) : $text;
        if ($login === '') {
            return null;
        }
        $error = null;
        $named = [];
        try {
            if ($directory = Directory::fromSettings()) {
                $hit = $directory->find($login);
                if ($hit && (str_contains($login, '@') || $hit['username'] === $login)) {
                    return $hit;
                }
                foreach ($directory->search($login, 50) as $entry) {
                    if (mb_strtolower($entry['name']) === $text) {
                        $named[$entry['username']] = $entry;
                    }
                }
            }
        } catch (\Throwable $e) {
            $error = $e;
        }
        foreach (User::where('active', true)->get() as $user) {
            $entry = ['username' => $user->username, 'name' => $user->name, 'mail' => $user->email, 'department' => $user->department];
            if (in_array($login, [$user->username, mb_strtolower((string) $user->email)], true)) {
                return $entry;
            }
            if (mb_strtolower($user->name) === $text) {
                $named[$user->username] ??= $entry;
            }
        }
        if ($named === [] && $error) {
            throw $error;
        }

        return count($named) === 1 ? reset($named) : null;
    }

    /**
     * Angaben zum Vorgesetzten für einen neuen Vorgang. Der Vorgang entsteht
     * immer; der zweite Wert ist null oder ein Hinweis für HR, was nicht stimmt.
     *
     * Supervisor details for a new case. The case is always created; the second
     * value is null or a note for HR on what is wrong.
     *
     * @return array{0: array, 1: ?string}
     */
    public function supervisorFor(string $text): array
    {
        $details = ['supervisor_username' => trim($text), 'supervisor_name' => null, 'supervisor_email' => null, 'department' => null];
        try {
            $user = $this->exactUser($text);
        } catch (\Throwable $e) {
            report($e);

            return [$details, __('Das Verzeichnis war nicht erreichbar. Name, Abteilung und E-Mail-Adresse des Vorgesetzten fehlen, er bekommt keine E-Mail. Bitte informieren Sie ihn selbst.')];
        }
        if (! $user) {
            return [$details, __('Zu „:name“ gibt es kein eindeutiges Konto. Es ging keine E-Mail an den Vorgesetzten, und er sieht den Vorgang nicht. Sie können die Angaben selbst pflegen oder den Vorgang löschen und mit dem richtigen Benutzernamen neu anlegen.', ['name' => trim($text)])];
        }

        return [[
            'supervisor_username' => $user['username'],
            'supervisor_name'     => $user['name'],
            'supervisor_email'    => $user['mail'],
            'department'          => $user['department'],
        ], null];
    }

    /**
     * Gruppen aus dem Verzeichnis als Rollen anlegen. Vorhandene Rollen
     * behalten ihren Namen, auch wenn ein Admin sie anders nennt als die Gruppe.
     * Optional per Filter (Einstellung ldap_group_filter, z. B. "OB-").
     * Im Demo-Modus kommen die Rollen aus dem Demo-Verzeichnis.
     *
     * Create groups from the directory as roles. Existing roles keep their
     * name, even if an admin calls them differently from the group.
     * Optionally via filter (setting ldap_group_filter, e.g. "OB-").
     * In demo mode the roles come from the demo directory.
     */
    public function syncGroupsToRoles(): int
    {
        if (config('demo.enabled')) {
            return $this->syncDemoGroups();
        }
        $v = Directory::fromSettings();
        if (! $v) {
            throw new \RuntimeException(__('Es ist kein Verzeichnis eingerichtet (Einstellungen → Anmeldung).'));
        }

        $count = 0;
        $maxOrder = (int) Role::max('sort_order');
        $known = Role::whereNotNull('ad_group_dn')->pluck('ad_group_dn')->map(fn ($dn) => Directory::normaliseDn($dn))->flip();
        $names = [];

        foreach ($v->groups((string) Setting::get('ldap_group_filter', '')) as $g) {
            if ($known->has(Directory::normaliseDn($g['dn']))) {
                continue;
            }
            Role::create([
                'name' => $g['name'], 'ad_group_dn' => $g['dn'], 'sort_order' => ++$maxOrder,
                'in_workflow' => false,   // neue Rollen erst von Hand aktivieren / activate new roles manually
            ]);
            $names[] = $g['name'];
            $count++;
        }
        if ($names !== []) {
            ActivityLog::write(ActivityLog::TYPE_SETTINGS, $count . ' Rolle(n) aus Gruppen des Verzeichnisses angelegt', session('ldap_user.username') ?? 'System', null, ['Rollen' => implode(', ', $names)]);
        }

        return $count;
    }

    /**
     * E-Mail-Adressen der Auditoren: eigene Konten und Mitglieder der Gruppe
     *
     * E-mail addresses of the auditors: own accounts and members of the group
     */
    public function auditorEmails(): array
    {
        $mails = User::where('active', true)->where('is_auditor', true)->whereNotNull('email')->pluck('email')->all();

        $group = Setting::get('ad_group_auditor');
        if ($group && ($v = Directory::fromSettings())) {
            foreach ($v->members($group) as $e) {
                if (! empty($e['mail'])) {
                    $mails[] = $e['mail'];
                }
            }
        }

        return array_values(array_unique(array_map('mb_strtolower', $mails)));
    }

    /**
     * Demo-Modus: Rollen aus dem fest verdrahteten Demo-Verzeichnis anlegen
     *
     * Demo mode: create roles from the hard-wired demo directory
     */
    private function syncDemoGroups(): int
    {
        $count = 0;
        $maxOrder = (int) Role::max('sort_order');

        foreach (DemoDirectory::groups() as $dn => $name) {
            $role = Role::firstOrNew(['ad_group_dn' => $dn]);
            if (! $role->exists) {
                $role->name = $name;
                $role->sort_order = ++$maxOrder;
                $role->in_workflow = true;
                $count++;
            }
            $role->save();
        }

        return $count;
    }
}
