<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Onboarding;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class WorkflowService
{
    /**
     * Vorgang absenden (durch Vorgesetzten/HR nach der Datenpflege):
     * ALLE Workflow-Rollen werden gleichzeitig mit ihren Daten benachrichtigt
     * und müssen den Erhalt einzeln quittieren. Liefert die Rollen, die keine
     * E-Mail bekommen haben (Name => Grund), oder null, wenn der Vorgang schon
     * abgesendet war (Doppelklick, zweites Fenster).
     *
     * Submit a case (by supervisor/HR after maintaining the data):
     * ALL workflow roles are notified with their data at the same time
     * and must each acknowledge receipt individually. Returns the roles that
     * did not get an e-mail (name => reason), or null if the case had already
     * been submitted (double click, second window).
     */
    public function start(Onboarding $onboarding, ?string $by): ?array
    {
        if (! $this->move($onboarding, 'draft', ['status' => 'open', 'current_role_id' => null])) {
            return null;
        }
        $roles = $onboarding->workflowRoles();

        ActivityLog::write(
            ActivityLog::TYPE_CASE,
            'Vorgang abgesendet – Quittierung von ' . $roles->count() . ' Abteilung(en) ausstehend',
            $by,
            $onboarding,
        );

        $unreached = [];
        foreach ($roles as $role) {
            if ($problem = MailService::notifyRole($onboarding, $role)) {
                $unreached[$role->displayName()] = $problem;
            }
        }
        // Prozess ohne Abteilungen: gleich weiter zum HR-Abschluss
        // Process without departments: straight on to HR completion
        $this->settle($onboarding, $by);

        return $unreached;
    }

    /**
     * Eine Rolle quittiert den Erhalt ihrer Informationen. Haben alle
     * Workflow-Rollen quittiert, wartet der Vorgang auf den HR-Abschluss.
     *
     * A role acknowledges receipt of its information. Once all
     * workflow roles have acknowledged, the case waits for HR completion.
     */
    public function acknowledge(Onboarding $onboarding, Role $role, string $by): void
    {
        // Prüfen und Schreiben in einer Transaktion: Zwei Kollegen, die gleichzeitig
        // quittieren, ergeben nur eine Quittierung
        // Check and write in one transaction: two colleagues acknowledging at the
        // same time result in only one acknowledgement
        $new = DB::transaction(function () use ($onboarding, $role, $by) {
            if ($onboarding->steps()->where('role_id', $role->id)->exists()) {
                return false; // bereits quittiert / already acknowledged
            }
            $onboarding->steps()->create([
                'role_id'      => $role->id,
                'completed_by' => $by,
                'completed_at' => now(),
            ]);
            ActivityLog::write(ActivityLog::TYPE_STEP, 'Erhalt quittiert durch "' . $role->name . '"', $by, $onboarding);

            return true;
        });

        if ($new) {
            $this->settle($onboarding, $by);
        }
    }

    /**
     * Steht keine Quittierung mehr aus, wartet der Vorgang auf den HR-Abschluss
     *
     * If no acknowledgement is outstanding any more, the case waits for HR completion
     */
    public function settle(Onboarding $onboarding, ?string $by, string $message = 'Alle Abteilungen haben quittiert – wartet auf HR-Abschluss'): bool
    {
        $onboarding->load('steps');
        if ($onboarding->status !== 'open' || $onboarding->pendingRoles()->isNotEmpty()
            || ! $this->move($onboarding, 'open', ['status' => 'review'])) {
            return false;
        }
        ActivityLog::write(ActivityLog::TYPE_CASE, $message, $by, $onboarding);

        return true;
    }

    /**
     * Alle laufenden Vorgänge nachziehen, nachdem sich Rollen oder Prozesse
     * geändert haben. Sonst bliebe ein Vorgang für immer „in Bearbeitung“, wenn
     * genau die letzte ausstehende Rolle gelöscht oder aus dem Workflow genommen wird.
     *
     * Bring all running cases up to date after roles or processes have changed.
     * Otherwise a case would stay "in progress" forever if exactly the last
     * outstanding role is deleted or taken out of the workflow.
     */
    public function settleAll(?string $by): int
    {
        return Onboarding::where('status', 'open')->get()
            ->filter(fn (Onboarding $o) => $this->settle($o, $by, 'Keine Quittierung mehr ausstehend (Rollen oder Prozess geändert) – wartet auf HR-Abschluss'))
            ->count();
    }

    /**
     * Statuswechsel nur aus dem erwarteten Status, auch bei gleichzeitigen Anfragen
     *
     * Status change only from the expected status, even with simultaneous requests
     */
    public function move(Onboarding $onboarding, string $from, array $changes): bool
    {
        if (Onboarding::whereKey($onboarding->id)->where('status', $from)->update($changes) === 0) {
            return false;
        }
        $onboarding->refresh();

        return true;
    }
}
