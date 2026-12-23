<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ActivityLog extends Model
{
    /**
     * Typen der Einträge. Die Werte stehen so in der Hash-Kette und werden
     * nie umgeschrieben (Standard 10) — darum bleiben sie deutsch; die
     * Anzeige übersetzt sie über labels().
     *
     * Entry types. The values are stored like this in the hash chain and are
     * never rewritten (standard 10) — so they stay German; the display
     * translates them via labels().
     */
    public const TYPE_CASE = 'vorgang';
    public const TYPE_FIELD = 'feld';
    public const TYPE_STEP = 'schritt';
    public const TYPE_MAIL = 'mail';
    public const TYPE_DELETION = 'löschung';
    public const TYPE_SETTINGS = 'einstellungen';
    public const TYPE_USER = 'benutzer';
    public const TYPE_SIGN_IN = 'anmeldung';
    public const TYPE_EXPORT = 'export';

    /**
     * Anzeigenamen der Typen (deutsche Übersetzungsschlüssel)
     *
     * Display names of the types (German translation keys)
     */
    public const LABELS = [
        self::TYPE_CASE     => 'Vorgänge',
        self::TYPE_FIELD    => 'Ausgefüllte Daten',
        self::TYPE_STEP     => 'Workflow-Schritte',
        self::TYPE_MAIL     => 'E-Mails',
        self::TYPE_DELETION => 'Löschungen',
        self::TYPE_SETTINGS => 'Einstellungen',
        self::TYPE_USER     => 'Benutzer',
        self::TYPE_SIGN_IN  => 'Anmeldungen',
        self::TYPE_EXPORT   => 'Exporte',
    ];

    protected $fillable = [
        'type', 'user', 'onboarding_id', 'case_number', 'onboarding_name', 'message', 'details', 'hash', 'salt', 'content_hash', 'redacted_at',
    ];

    public function onboarding()
    {
        return $this->belongsTo(\App\Models\Onboarding::class);
    }

    protected $casts = ['details' => 'array', 'redacted_at' => 'datetime'];

    /** Vorgänger des ersten Eintrags / Predecessor of the first entry */
    private const GENESIS = 'GENESIS';

    /**
     * Meldung des Eintrags, der eine Kürzung festhält (siehe CaseEraser); steht
     * in der Hash-Kette und bleibt darum unverändert
     *
     * Message of the entry that records a redaction (see CaseEraser); it is part
     * of the hash chain and therefore stays unchanged
     */
    public const REDACTION = 'Persönliche Angaben aus Protokoll und Mail-Log entfernt';

    /**
     * Protokolleintrag schreiben (append-only, mit Hash-Kette für
     * Revisionssicherheit). Vorgänger lesen und Eintrag schreiben geschieht in
     * einer Transaktion: Sonst bekämen zwei gleichzeitige Einträge denselben
     * Vorgänger, und die Kette hätte eine Gabelung. Fehler beim Loggen dürfen
     * den eigentlichen Vorgang nie abbrechen.
     *
     * $message nennt nur die Aktion, nie eine Person: Sie bleibt nach der
     * Löschung des Vorgangs stehen. Name und Einzelheiten ($details) gehen nur
     * über content_hash (mit zufälligem Salt) in die Kette ein und lassen sich
     * deshalb entfernen, ohne dass die Kette reißt.
     *
     * Write a log entry (append-only, with hash chain for audit-proofing).
     * Reading the predecessor and writing the entry happen in one transaction:
     * otherwise two simultaneous entries would get the same predecessor and the
     * chain would fork. Errors while logging must never abort the actual
     * operation.
     *
     * $message only names the action, never a person: it stays after the case is
     * deleted. Name and details ($details) enter the chain only via content_hash
     * (with a random salt) and can therefore be removed without breaking the chain.
     *
     * @param int|null $caseNumber Vorgangsnummer ohne Vorgang (nach der Löschung) / case number without a case (after deletion)
     */
    public static function write(
        string $type,
        string $message,
        ?string $user = null,
        ?Onboarding $onboarding = null,
        ?array $details = null,
        ?int $caseNumber = null,
    ): void {
        try {
            self::record($type, $message, $user, $onboarding, $details, $caseNumber);
        } catch (\Throwable $e) {
            Log::warning('Protokoll konnte nicht geschrieben werden: ' . $e->getMessage());
        }
    }

    /**
     * Wie write(), aber mit Ausnahme bei Fehlern: für Schritte, die ohne
     * Eintrag nicht passieren dürfen (Löschen und Kürzen)
     *
     * Like write() but with an exception on errors: for steps that must not
     * happen without an entry (deleting and redacting)
     */
    public static function record(
        string $type,
        string $message,
        ?string $user = null,
        ?Onboarding $onboarding = null,
        ?array $details = null,
        ?int $caseNumber = null,
    ): void {
        DB::transaction(function () use ($type, $message, $user, $onboarding, $details, $caseNumber) {
            $entry = new static([
                'type' => $type,
                'message' => $message,
                'user' => $user,
                'onboarding_id' => $onboarding?->id,
                'case_number' => $onboarding?->id ?? $caseNumber,
                'onboarding_name' => $onboarding?->fullName(),
                'details' => $details,
                'salt' => bin2hex(random_bytes(16)),
            ]);
            // Schon hier setzen: Die Zeit geht so in den Hash ein, wie sie gespeichert ist
            // Set it here already: the time enters the hash exactly as it is stored
            $entry->created_at = $entry->updated_at = now()->startOfSecond();
            $entry->content_hash = self::contentHash((object) $entry->getAttributes());
            $entry->hash = self::chainHash((object) $entry->getAttributes(), static::orderByDesc('id')->value('hash') ?? self::GENESIS);
            $entry->save();
        });
    }

    // ---- Hash-Kette / Hash chain ------------------------------------------

    /** Hash über Name und Einzelheiten / Hash over name and details */
    private static function contentHash(object $row): string
    {
        return hash('sha256', implode('|', [$row->salt, $row->onboarding_name, self::detailsText($row)]));
    }

    /** Hash eines Eintrags mit content_hash / Hash of an entry with content_hash */
    private static function chainHash(object $row, string $previous): string
    {
        return hash('sha256', implode('|', ['v2', $previous, $row->created_at, $row->type, $row->user, $row->case_number, $row->message, $row->content_hash]));
    }

    /**
     * Hash eines Eintrags aus Versionen bis 26112001: Name und Einzelheiten stehen direkt darin
     *
     * Hash of an entry from versions up to 26112001: name and details are directly in it
     */
    private static function legacyHash(object $row, string $previous, string $time, string $caseId): string
    {
        return hash('sha256', implode('|', [$previous, $time, $row->type, $row->user, $caseId, $row->onboarding_name, $row->message, self::detailsText($row)]));
    }

    private static function detailsText(object $row): string
    {
        $details = $row->details ?? null;

        return json_encode(is_string($details) ? json_decode($details, true) : $details, JSON_UNESCAPED_UNICODE) ?: '';
    }

    /**
     * Vorgangsnummer, mit der ein alter Eintrag zu einem der Vorgänger passt;
     * null = keine. Alte Versionen schrieben in UTC und setzten created_at erst
     * nach dem Lesen des Vorgängers: meist dieselbe Sekunde wie im Hash, bei
     * gleichzeitigen Zugriffen auch einige Sekunden später ($delay).
     *
     * Case number with which an old entry matches one of the predecessors;
     * null = none. Old versions wrote in UTC and set created_at only after
     * reading the predecessor: usually the same second as in the hash, with
     * simultaneous access also a few seconds later ($delay).
     *
     * @param string[] $previous
     * @param iterable<string> $caseIds
     */
    private static function legacyMatch(object $row, array $previous, iterable $caseIds, int $delay = 1): ?string
    {
        $time = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $row->created_at, new \DateTimeZone('UTC'));
        $times = $time ? array_map(fn ($s) => $time->modify("-{$s} seconds")->format(DATE_ATOM), range(0, $delay)) : [];
        foreach ($caseIds as $id) {
            foreach ($times as $time) {
                foreach ($previous as $hash) {
                    if (self::legacyHash($row, $hash, $time, (string) $id) === $row->hash) {
                        return (string) $id;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Prüfsumme über gekürzte Einträge: hält fest, was nach der Kürzung noch da
     * ist (Nummer, Hash, Zeit, Art, Benutzer, Vorgang, Aktion)
     *
     * Checksum over redacted entries: records what is still there after the
     * redaction (number, hash, time, type, user, case, action)
     */
    public static function redactionChecksum(iterable $rows): string
    {
        $lines = [];
        foreach ($rows as $row) {
            $lines[(int) $row->id] = self::redactedLine($row);
        }
        ksort($lines);

        return hash('sha256', implode('', $lines));
    }

    private static function redactedLine(object $row): string
    {
        return hash('sha256', implode('|', [$row->id, $row->hash, $row->created_at, $row->type, $row->user, $row->case_number, $row->message, $row->redacted_at]));
    }

    /**
     * Hash-Kette nachrechnen (Standard 06). Jeder Eintrag ist danach eines von
     * dreien: unverändert, gekürzt (persönliche Angaben nach der Löschung des
     * Vorgangs entfernt) oder verändert. Als gekürzt gilt ein Eintrag nur, wenn
     * ein eigener Eintrag „Persönliche Angaben … entfernt“ ihn mit Nummer und
     * Prüfsumme nennt; sonst zählt er als verändert. Alte Einträge ohne
     * content_hash prüfen gekürzt nur noch die Verkettung.
     *
     * Keine Manipulation sind zwei Eigenheiten älterer Versionen: Beim Löschen
     * fiel die Vorgangsnummer aus dem Eintrag (sie wird gesucht), und
     * gleichzeitige Einträge konnten denselben Vorgänger bekommen („parallel“).
     * Fehlen Einträge am Ende, verrät das der Zähler der Tabelle.
     *
     * Recompute the hash chain (standard 06). Each entry is then one of three:
     * unchanged, redacted (personal details removed after the case was deleted)
     * or changed. An entry only counts as redacted if a separate entry
     * "Persönliche Angaben … entfernt" names it with number and checksum;
     * otherwise it counts as changed. Old entries without content_hash only
     * check the linking once redacted.
     *
     * Two peculiarities of older versions are no manipulation: on deletion the
     * case number dropped out of the entry (it is searched for), and simultaneous
     * entries could get the same predecessor ("parallel"). If entries are missing
     * at the end, the counter of the table reveals it.
     *
     * @return array{entries: int, redacted: int, redacted_at: ?string, parallel: int, broken: int[], missing: int, orphans: array<int, ?int>}
     *         orphans = ungekürzte Einträge gelöschter Vorgänge => Vorgangsnummer
     *         / orphans = unredacted entries of deleted cases => case number
     */
    public static function verifyChain(): array
    {
        $sequence = fn (string $table) => (int) DB::table('sqlite_sequence')->where('name', $table)->value('seq');
        $lastCase = $sequence('onboardings');
        $entries = $parallel = $lastId = 0;
        $previous = self::GENESIS;
        $recent = [];      // Hashes der letzten Einträge / hashes of the latest entries
        $caseIds = [];     // Name => gefundene Vorgangsnummern / name => case numbers found
        $open = [];        // beim ersten Durchgang nicht erklärt / not explained in the first pass
        $broken = [];
        $orphans = [];
        $redacted = [];    // Nummer => Zeile für die Prüfsumme / number => line for the checksum
        $records = [];     // Einträge über Kürzungen / entries about redactions
        $redactedAt = null;

        foreach (DB::table('activity_logs')->orderBy('id')->lazyById(1000) as $row) {
            $entries++;
            $id = $lastId = (int) $row->id;
            if ($row->redacted_at !== null) {
                $redacted[$id] = self::redactedLine($row);
                $redactedAt = max($redactedAt, $row->redacted_at);
            }
            if ($row->hash === null) {      // aus der Zeit vor der Kette / from before the chain
                $previous = self::GENESIS;
                if ($row->onboarding_name !== null && $row->onboarding_id === null) {
                    $orphans[$id] = $row->case_number;
                }
                continue;
            }

            if ($row->content_hash !== null) {
                if ($row->onboarding_name !== null && $row->onboarding_id === null) {
                    $orphans[$id] = $row->case_number;
                }
                if (self::chainHash($row, $previous) !== $row->hash
                    || ($row->redacted_at === null && self::contentHash($row) !== $row->content_hash)) {
                    $broken[] = $id;
                } elseif ($row->message === self::REDACTION && $row->type === self::TYPE_DELETION) {
                    $records[$id] = json_decode((string) $row->details, true) ?: [];
                }
            } elseif ($row->redacted_at === null) {
                $name = (string) $row->onboarding_name;
                $known = $row->onboarding_id ?? $row->case_number;
                $orphan = $known === null && $name !== '';
                $ids = $orphan ? ($caseIds[$name] ?? []) : [(string) $known];
                $found = self::legacyMatch($row, [$previous], $ids);
                if ($found === null && $orphan) {
                    $found = self::legacyMatch($row, [$previous], range(1, max(1, $lastCase)));
                }
                if ($found === null) {
                    $open[] = [$row, $recent, $ids];
                } elseif ($orphan) {
                    $caseIds[$name] = array_unique([...($caseIds[$name] ?? []), $found]);
                }
                if ($row->onboarding_id === null && $name !== '') {
                    $orphans[$id] = $orphan ? ($found === null ? null : (int) $found) : (int) $known;
                }
            }
            $previous = $row->hash;
            $recent[] = $row->hash;
            if (count($recent) > 60) {
                array_shift($recent);
            }
        }

        // Zweiter Durchgang: gleichzeitig geschriebene Einträge hängen an einem früheren Vorgänger
        // Second pass: entries written simultaneously hang on an earlier predecessor
        foreach ($open as [$row, $candidates, $ids]) {
            $orphan = array_key_exists((int) $row->id, $orphans);
            $found = self::legacyMatch($row, [...array_reverse($candidates), self::GENESIS],
                $orphan ? ($caseIds[(string) $row->onboarding_name] ?? $ids) : $ids, delay: 60);
            if ($found === null) {
                $broken[] = (int) $row->id;
                continue;
            }
            $parallel++;
            if ($orphan) {
                $orphans[(int) $row->id] = (int) $found;
            }
        }

        // Kürzungen: Jeder gekürzte Eintrag muss in einem Eintrag über die Kürzung stehen
        // Redactions: every redacted entry must be listed in an entry about the redaction
        $covered = [];
        foreach ($records as $id => $record) {
            $ids = self::parseIds((string) ($record['Nummern'] ?? ''));
            $lines = array_intersect_key($redacted, array_flip($ids));
            ksort($lines);
            if (count($lines) !== count($ids) || hash('sha256', implode('', $lines)) !== ($record['Prüfsumme'] ?? '')) {
                $broken[] = $id;
                continue;
            }
            $covered += $lines;
            // Was schon vor der Kürzung nicht stimmte, bleibt auffällig
            // What was already wrong before the redaction stays conspicuous
            array_push($broken, ...self::parseIds((string) ($record['Schon vorher verändert'] ?? '')));
        }
        array_push($broken, ...array_keys(array_diff_key($redacted, $covered)));
        $broken = array_values(array_unique($broken));
        sort($broken);

        return ['entries' => $entries, 'redacted' => count($redacted), 'redacted_at' => $redactedAt, 'parallel' => $parallel,
            'broken' => $broken, 'missing' => max(0, $sequence('activity_logs') - $lastId), 'orphans' => $orphans];
    }

    /**
     * Ist ein einzelner Eintrag unverändert? (vor dem Kürzen)
     *
     * Is a single entry unchanged? (before redacting)
     */
    public static function isIntact(object $row): bool
    {
        if ($row->hash === null) {
            return true;   // aus der Zeit vor der Kette: nicht prüfbar / from before the chain: cannot be checked
        }
        $before = DB::table('activity_logs')->where('id', '<', $row->id)->orderByDesc('id')->limit(60)->pluck('hash')->filter()->all();
        $before = $before ?: [self::GENESIS];
        if ($row->content_hash === null) {
            return self::legacyMatch($row, $before, [(string) ($row->onboarding_id ?? $row->case_number)], delay: 60) !== null;
        }

        return self::chainHash($row, $before[0]) === $row->hash && self::contentHash($row) === $row->content_hash;
    }

    /** Nummern platzsparend: 4, 7–9 → „4,7-9“ / Numbers in short form: 4, 7–9 → "4,7-9" */
    public static function formatIds(array $ids): string
    {
        sort($ids);
        $ranges = [];
        foreach ($ids as $id) {
            $last = array_key_last($ranges);
            if ($last !== null && $ranges[$last][1] === $id - 1) {
                $ranges[$last][1] = $id;
            } else {
                $ranges[] = [$id, $id];
            }
        }

        return implode(',', array_map(fn ($r) => $r[0] === $r[1] ? (string) $r[0] : $r[0] . '-' . $r[1], $ranges));
    }

    /** @return int[] */
    private static function parseIds(string $text): array
    {
        $ids = [];
        foreach (array_filter(explode(',', $text)) as $part) {
            [$from, $to] = array_map('intval', explode('-', $part . '-' . $part));
            if ($to >= $from && $to - $from < 1000000) {
                array_push($ids, ...range($from, $to));
            }
        }

        return $ids;
    }

    /** Vorgang in Listen und Exporten: Name oder nach der Löschung die Nummer / Case in lists and exports: name or, after deletion, the number */
    public function caseLabel(): ?string
    {
        return $this->onboarding_name ?? ($this->case_number ? __('Vorgang Nr. :nr', ['nr' => $this->case_number]) : null);
    }
}
