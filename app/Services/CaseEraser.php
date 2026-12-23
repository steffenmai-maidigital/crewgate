<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Onboarding;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Vorgänge endgültig löschen, samt der persönlichen Angaben in Protokoll und
 * Mail-Log. Dort bleiben Zeitpunkt, handelnder Benutzer, Art der Aktion und
 * Vorgangsnummer; Name, Feldwerte, Empfänger, Betreff und Text verschwinden.
 * Jede Kürzung hinterlässt einen eigenen Eintrag mit den Nummern der gekürzten
 * Einträge und einer Prüfsumme, damit ActivityLog::verifyChain() sie von einer
 * Manipulation unterscheiden kann.
 *
 * Delete cases permanently, including the personal details in the log and the
 * mail log. Time, acting user, type of action and case number stay there; name,
 * field values, recipients, subject and text disappear. Every redaction leaves
 * its own entry with the numbers of the redacted entries and a checksum so that
 * ActivityLog::verifyChain() can tell it from a manipulation.
 */
class CaseEraser
{
    /** Platzhalter in Pflichtspalten des Mail-Logs / Placeholder in mandatory columns of the mail log */
    public const REMOVED = '–';

    /** Vorgang löschen; $message nennt den Anlass / Delete a case; $message names the reason */
    public function erase(Onboarding $onboarding, string $message, ?string $by, array $details = []): void
    {
        DB::transaction(function () use ($onboarding, $message, $by, $details) {
            $case = (int) $onboarding->id;
            // Eckdaten ohne Namen: Dieser Eintrag bleibt / key data without a name: this entry stays
            ActivityLog::record(ActivityLog::TYPE_DELETION, $message, $by, null, [
                'Vorgang'             => $case,
                'Prozess'             => $onboarding->processLabel(),
                'Status'              => $onboarding->statusLabel(),
                'Angelegt am'         => $onboarding->created_at->format('d.m.Y H:i'),
                ...$details,
                'Gelöschte Feldwerte' => $onboarding->values()->count(),
                'Quittierungen'       => $onboarding->steps()->count(),
            ], $case);

            $rows = DB::table('activity_logs')->where('case_number', $case)->whereNull('redacted_at')
                ->whereNotNull('onboarding_name')->orderBy('id')->get();
            $changed = $rows->reject(fn ($row) => ActivityLog::isIntact($row))->pluck('id')->all();

            $onboarding->delete(); // Werte & Schritte fallen per ON DELETE CASCADE mit / cascades to values & steps
            $this->redact($case, $rows, $changed, DB::table('mail_logs')->where('case_number', $case), $by);
        });
    }

    /**
     * Einträge zu Vorgängen kürzen, die eine ältere Version schon gelöscht hat.
     * Liefert die Zahl der gekürzten Einträge.
     *
     * Redact entries of cases that an older version has already deleted.
     * Returns the number of redacted entries.
     */
    public function redactDeletedCases(?string $by): int
    {
        $orphanMails = fn () => DB::table('mail_logs')->whereNull('onboarding_id')->whereNull('redacted_at')->whereNotNull('onboarding_name');
        if (! DB::table('activity_logs')->whereNull('onboarding_id')->whereNull('redacted_at')->whereNotNull('onboarding_name')->exists()
            && ! $orphanMails()->exists()) {
            return 0;
        }

        return DB::transaction(function () use ($orphanMails, $by) {
            // Prüfen, solange die Angaben noch da sind; dabei fallen die Vorgangsnummern an
            // Check while the details are still there; this also yields the case numbers
            $check = ActivityLog::verifyChain();
            $broken = array_flip($check['broken']);
            $count = 0;
            foreach (collect($check['orphans'])->map(fn ($case) => $case ?? 0)->groupBy(fn ($case) => $case, preserveKeys: true) as $case => $ids) {
                $rows = $ids->keys()->chunk(500)->flatMap(fn ($part) => DB::table('activity_logs')->whereIn('id', $part)->orderBy('id')->get());
                $mails = $case ? $orphanMails()->where(fn ($q) => $q->where('case_number', $case)
                    ->orWhere(fn ($w) => $w->whereNull('case_number')->whereIn('onboarding_name', $rows->pluck('onboarding_name')->unique()))) : null;
                $this->redact($case ?: null, $rows, array_keys(array_intersect_key($broken, $ids->all())), $mails, $by);
                $count += $rows->count();
            }
            // Mails ohne zugehörigen Protokolleintrag / mails without a matching log entry
            if ($orphanMails()->exists()) {
                $this->redact(null, collect(), [], $orphanMails(), $by);
            }

            return $count;
        });
    }

    /** @param int[] $changed Einträge, die schon vorher nicht zur Kette passten / entries that did not match the chain before */
    private function redact(?int $case, Collection $rows, array $changed, $mails, ?string $by): void
    {
        $now = now()->startOfSecond()->toDateTimeString();
        foreach ($rows as $row) {
            DB::table('activity_logs')->where('id', $row->id)->update([
                'onboarding_name' => null,
                'details'         => null,
                'salt'            => null,
                'case_number'     => $case,
                // Ältere Versionen nannten den Empfänger in der Meldung / older versions named the recipient in the message
                'message'         => preg_replace('/^(E-Mail versendet|E-Mail-Versand FEHLGESCHLAGEN) an .*$/su', '$1', $row->message),
                'redacted_at'     => $now,
            ]);
        }
        $mailCount = $mails ? $mails->update([
            'recipient' => self::REMOVED, 'subject' => self::REMOVED, 'body' => '', 'error' => null,
            'onboarding_name' => null, 'case_number' => $case, 'redacted_at' => $now,
        ]) : 0;
        if ($rows->isEmpty() && $mailCount === 0) {
            return;
        }

        $ids = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $after = collect($ids)->chunk(500)->flatMap(fn ($part) => DB::table('activity_logs')->whereIn('id', $part)->get());
        ActivityLog::record(ActivityLog::TYPE_DELETION, ActivityLog::REDACTION, $by, null, [
            'Vorgang'   => $case ?? 'nicht mehr feststellbar',
            'Einträge'  => count($ids),
            'E-Mails'   => $mailCount,
            'Nummern'   => ActivityLog::formatIds($ids),
            'Prüfsumme' => ActivityLog::redactionChecksum($after),
        ] + ($changed ? ['Schon vorher verändert' => ActivityLog::formatIds($changed)] : []), $case);
    }
}
