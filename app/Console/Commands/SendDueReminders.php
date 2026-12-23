<?php

namespace App\Console\Commands;

use App\Models\CustomField;
use App\Models\Onboarding;
use App\Models\Role;
use App\Models\Setting;
use App\Services\MailService;
use Illuminate\Console\Command;

/**
 * Fristen prüfen und Erinnerungen versenden (einmalig je Vorgang):
 * - Vorgesetzten-Frist erreicht + Vorgang noch in Vorbereitung
 *   -> Zusammenfassung der offenen Aufgaben an den Vorgesetzten
 * - Abteilungs-Frist erreicht + Quittierungen offen
 *   -> Erinnerung an die ausstehenden Rollen (nur wenn in den
 *      Einstellungen aktiviert: reminder_roles_enabled)
 *
 * Check deadlines and send reminders (once per case):
 * - supervisor deadline reached + case still in preparation
 *   -> summary of the open tasks to the supervisor
 * - department deadline reached + acknowledgements outstanding
 *   -> reminder to the pending roles (only if enabled in the
 *      settings: reminder_roles_enabled)
 */
class SendDueReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Fristen prüfen und Erinnerungs-E-Mails versenden';

    public function handle(): int
    {
        $today = now()->startOfDay();

        // 1) Vorgesetzten-Erinnerung: Vorbereitung nicht abgesendet
        // 1) Supervisor reminder: preparation not submitted
        $due = Onboarding::where('status', 'draft')
            ->whereNotNull('supervisor_due_date')
            ->whereDate('supervisor_due_date', '<=', $today)
            ->whereNull('supervisor_reminder_sent_at')
            ->get();

        foreach ($due as $o) {
            if (! $o->supervisor_email) {
                $o->update(['supervisor_reminder_sent_at' => now()]);
                continue;
            }

            // Offene Aufgaben zusammenfassen: fehlende Pflichtangaben je Abteilung
            // Summarise open tasks: missing mandatory details per department
            $stored = $o->values->pluck('value', 'custom_field_id');
            $lines = [];
            // auch die Felder, die der Vorgesetzte für HR ausfüllt / including the fields the supervisor fills in for HR
            foreach (collect([Role::intake()])->filter()->concat($o->workflowRoles()) as $role) {
                $missing = $role->fields()->where('active', true)->where('required', true)
                    ->when($role->is_intake, fn ($q) => $q->where('fill_stage', CustomField::STAGE_PREPARATION))
                    ->forProcess($o->process ?? \App\Models\Process::ONBOARDING)->get()
                    ->filter(fn ($f) => blank($stored[$f->id] ?? null))
                    ->map(fn ($f) => $f->bilingualLabel());
                if ($missing->isNotEmpty()) {
                    $lines[] = $role->bilingualName() . ': ' . $missing->implode(', ');
                }
            }
            $openText = $lines === []
                ? 'Alle Pflichtangaben sind erfasst – es fehlt nur noch das Absenden. / All required details are filled in – only submission is missing.'
                : implode("\n", array_map(fn ($l) => '  - ' . $l, $lines));

            $subject = 'Erinnerung / Reminder: ' . MailService::processForSubject($o) . ' – ' . $o->fullName() . ' wartet auf Ihre Angaben / is waiting for your input';
            $extra = ['due_date' => $o->supervisor_due_date->format('d.m.Y'), 'tasks' => $openText];
            $body = MailService::bilingualBody(
                MailService::renderTemplate('mail_tpl_reminder_supervisor_de', MailService::REMINDER_SUPERVISOR_TEMPLATE_DE, $extra + MailService::caseVars($o)),
                MailService::renderTemplate('mail_tpl_reminder_supervisor_en', MailService::REMINDER_SUPERVISOR_TEMPLATE_EN, $extra + MailService::caseVars($o, english: true)),
            );

            // Nur eine versendete Erinnerung zählt; ist der Mailserver weg, folgt morgen ein neuer Versuch
            // Only a sent reminder counts; if the mail server is down, a new attempt follows tomorrow
            if (MailService::sendText($o->supervisor_email, $subject, $body, $o)) {
                $o->update(['supervisor_reminder_sent_at' => now()]);
                $this->info('Vorgesetzten-Erinnerung: ' . $o->fullName());
            }
        }

        // 2) Abteilungs-Erinnerung (nur wenn eingeschaltet)
        // 2) Department reminder (only if switched on)
        if (Setting::get('reminder_roles_enabled') === '1') {
            $due = Onboarding::where('status', 'open')
                ->whereNotNull('roles_due_date')
                ->whereDate('roles_due_date', '<=', $today)
                ->whereNull('roles_reminder_sent_at')
                ->get();

            foreach ($due as $o) {
                $sent = $failed = 0;
                foreach ($o->pendingRoles() as $role) {
                    if (! $role->central_email) {
                        continue;
                    }

                    $subject = 'Erinnerung / Reminder: ' . MailService::processForSubject($o) . ' – ' . $o->fullName() . ' – Quittierung ausstehend für / acknowledgement pending for ' . $role->bilingualName();
                    $extra = ['due_date' => $o->roles_due_date->format('d.m.Y'), 'data' => MailService::dataTextForRole($o, $role)];
                    // englischer Teil mit dem englischen Rollennamen / English part with the English role name
                    $body = MailService::bilingualBody(
                        MailService::renderTemplate('mail_tpl_reminder_role_de', MailService::REMINDER_ROLE_TEMPLATE_DE, ['role' => $role->name] + $extra + MailService::caseVars($o)),
                        MailService::renderTemplate('mail_tpl_reminder_role_en', MailService::REMINDER_ROLE_TEMPLATE_EN, ['role' => $role->englishName()] + $extra + MailService::caseVars($o, english: true)),
                    );

                    MailService::sendText($role->central_email, $subject, $body, $o) ? $sent++ : $failed++;
                }
                // Ging keine einzige Mail raus, morgen erneut versuchen
                // If not a single mail went out, try again tomorrow
                if ($sent > 0 || $failed === 0) {
                    $o->update(['roles_reminder_sent_at' => now()]);
                    $this->info('Abteilungs-Erinnerung: ' . $o->fullName());
                }
            }
        }

        return self::SUCCESS;
    }
}
