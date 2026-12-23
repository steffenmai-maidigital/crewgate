<?php

namespace App\Http\Controllers;

use App\Models\Onboarding;
use App\Models\Role;

class DashboardController extends Controller
{
    public function index()
    {
        $user = $this->user();
        $roleIds = $user['role_ids'] ?? [];

        // Offene Vorgänge, bei denen mindestens eine Rolle des Benutzers den
        // Erhalt noch nicht quittiert hat – inkl. Kennzeichen je Rolle, ob die
        // Pflichtdaten (z. B. vom Vorgesetzten) schon ausgefüllt sind.
        // Open cases where at least one of the user's roles has not yet
        // acknowledged receipt – incl. a flag per role whether the
        // mandatory data (e.g. from the supervisor) has already been filled in.
        $myTasks = collect();
        if ($roleIds !== []) {
            $userRoles = Role::workflow()->whereIn('id', $roleIds)->values();
            $userRoles->each->load(['fields' => fn ($q) => $q->where('active', true)]);

            $myTasks = Onboarding::with(['steps', 'values'])
                ->where('status', 'open')
                ->orderBy('created_at')
                ->get()
                ->map(function ($o) use ($userRoles) {
                    $done = $o->steps->pluck('role_id')->all();
                    $stored = $o->values->pluck('value', 'custom_field_id');

                    $procIds = $o->workflowRoles()->pluck('id')->all();
                    $o->my_pending = $userRoles
                        ->filter(fn ($r) => in_array($r->id, $procIds, true))
                        ->reject(fn ($r) => in_array($r->id, $done, true))
                        ->map(fn ($r) => [
                            'role' => $r,
                            'data_ready' => $r->fields->where('required', true)
                                ->filter(fn ($f) => $f->appliesTo($o->process ?? 'onboarding'))
                                ->every(fn ($f) => filled($stored[$f->id] ?? null)),
                        ])->values();

                    return $o;
                })
                ->filter(fn ($o) => $o->my_pending->isNotEmpty())
                ->values();
        }

        // Eigene Vorgänge: als Vorgesetzter eingetragen oder selbst angelegt, unabhängig
        // von der Abteilung (HR hat dafür die vollen Listen unten)
        // Own cases: entered as supervisor or created by the user, regardless of the
        // department (HR has the full lists below for that)
        $ownCases = Onboarding::with('steps.role')->where(fn ($q) => $this->own($q, $user))
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        // Übrige Vorgänge in der Abteilung des Benutzers (nur Kopfdaten, siehe OnboardingController)
        // Other cases in the user's department (header data only, see OnboardingController)
        $departmentOnboardings = collect();
        if (! empty($user['department'])) {
            $departmentOnboardings = Onboarding::with('steps.role')
                ->where('department', $user['department'])
                ->whereNotIn('id', $ownCases->pluck('id'))
                ->orderByDesc('created_at')->orderByDesc('id')
                ->get();
        }

        // HR: alle Vorgänge
        // HR: all cases
        $hrCases = ($user['is_hr'] ?? false) ? Onboarding::with('steps.role')->get() : collect();

        // Workflow-Beteiligte können alle Vorgänge öffnen (eingeschränkte Sicht)
        // Workflow participants can open all cases (restricted view)
        $participating = collect();
        if (! ($user['is_hr'] ?? false) && $roleIds !== []) {
            $participating = Onboarding::with('steps.role')
                ->orderByDesc('created_at')
                ->limit(100)
                ->get();
        }

        // Kennzahlen: sichtbarer Bestand des Benutzers
        // Key figures: the user's visible cases
        $scope = Onboarding::query();
        if (! (($user['is_hr'] ?? false) || ($user['is_admin'] ?? false) || ($user['is_auditor'] ?? false) || $roleIds !== [])) {
            $scope->where(function ($q) use ($user) {
                $this->own($q, $user);
                if (! empty($user['department'])) {
                    $q->orWhere('department', $user['department']);
                }
            });
        }
        $counts = $scope->get()->countBy('status');
        $stats = [
            'draft'  => (int) ($counts['draft'] ?? 0),
            'active' => (int) ($counts['open'] ?? 0) + (int) ($counts['review'] ?? 0),
            'done'   => (int) ($counts['done'] ?? 0),
        ];

        // „Zu erledigen“: was genau diese Person jetzt tun kann, je Zeile eine Aufgabe
        // "To do": what exactly this person can do now, one task per row
        $username = mb_strtolower((string) ($user['username'] ?? ''));
        $todo = $myTasks->flatMap(fn ($o) => $o->my_pending->map(fn ($p) => ['case' => $o, 'kind' => 'acknowledge'] + $p))
            ->concat($ownCases->where('status', 'draft')
                ->filter(fn ($o) => mb_strtolower(trim((string) $o->supervisor_username)) === $username)
                ->map(fn ($o) => ['case' => $o, 'kind' => 'prepare']))
            ->concat($hrCases->where('status', 'review')->map(fn ($o) => ['case' => $o, 'kind' => 'close']))
            ->sortBy(fn ($t) => $t['case']->urgency())->values();

        // Darunter die übrigen Vorgänge, jeder nur einmal: offene nach Dringlichkeit,
        // beendete (abgeschlossen, abgebrochen) getrennt
        // Below that the other cases, each only once: open ones by urgency, finished
        // ones (completed, cancelled) separately
        $seen = $todo->pluck('case.id')->flip();
        $lists = [];
        $finished = collect();
        foreach ([
            'hr' => $hrCases,
            'own' => ($user['is_hr'] ?? false) ? collect() : $ownCases,
            'department' => $departmentOnboardings,
            'participating' => $participating,
        ] as $key => $cases) {
            $cases = $cases->reject(fn ($o) => $seen->has($o->id));
            $seen = $seen->union($cases->pluck('id')->flip());
            [$ended, $running] = $cases->partition(fn ($o) => in_array($o->status, ['done', 'cancelled'], true));
            $lists[$key] = $running->sortBy(fn ($o) => $o->urgency())->values();
            $finished = $finished->concat($ended);
        }

        return view('dashboard', [
            'user' => $user,
            'todo' => $todo,
            'lists' => $lists,
            'finished' => $finished->sortByDesc(fn ($o) => $o->completed_at ?? $o->updated_at)->values(),
            'stats' => $stats,
            'workflow' => Role::workflow(),
        ]);
    }

    /** Als Vorgesetzter eingetragen oder (außer HR) selbst angelegt / Entered as supervisor or (except HR) created by the user */
    private function own($query, array $user): void
    {
        $username = (string) ($user['username'] ?? '');
        $query->whereRaw('lower(trim(supervisor_username)) = ?', [mb_strtolower($username)]);
        if (! ($user['is_hr'] ?? false)) {
            $query->orWhere('created_by', $username);
        }
    }
}
