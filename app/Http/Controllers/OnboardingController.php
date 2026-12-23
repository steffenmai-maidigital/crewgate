<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CustomField;
use App\Models\Onboarding;
use App\Models\Process;
use App\Models\Role;
use App\Services\CaseEraser;
use App\Services\LdapService;
use App\Services\MailService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    /** Formular: neuen Vorgang anlegen (HR) / Form: create a new case (HR) */
    public function create()
    {
        return view('onboarding.create', [
            'intakeFields' => $this->allIntakeFields(),
            'processes' => Process::activeOrdered(),
        ]);
    }

    /** Anlage-Felder aller Prozesse; das Formular blendet je Prozess ein / Intake fields of all processes; the form shows them per process */
    private function allIntakeFields()
    {
        return Role::intake()?->fields()->where('active', true)
            ->where('fill_stage', CustomField::STAGE_INTAKE)->get() ?? collect();
    }

    /**
     * AD-Suche für Vorgesetzten (liefert dessen Abteilung)
     *
     * AD search for the supervisor (returns their department)
     */
    public function lookupSupervisor(Request $request, LdapService $ldap)
    {
        $request->validate(['q' => ['required', 'string', 'min:2']]);

        try {
            $result = $ldap->findUser($request->string('q'));
        } catch (\Throwable $e) {
            // Einzelheiten nur ins Protokoll, nicht in die Antwort
            // Details only into the log, not into the response
            report($e);

            return response()->json(['error' => __('Das Verzeichnis ist gerade nicht erreichbar. Bitte später erneut versuchen oder den Administrator informieren.')], 502);
        }

        if (! $result) {
            return response()->json(['error' => __('Kein Benutzer gefunden.')], 404);
        }

        return response()->json($result);
    }

    /**
     * Vorgang anlegen: Vorbereitung durch den Vorgesetzten beginnt
     *
     * Create a case: preparation by the supervisor begins
     */
    public function store(Request $request, LdapService $ldap)
    {
        [$onboarding, $problem] = $this->createCase($request, $ldap, 'Vorgang angelegt (:prozess – Vorbereitung durch den Vorgesetzten)');

        return redirect()->route('onboardings.show', $onboarding)
            ->with('ok', $problem ? __('Vorgang angelegt.')
                : __('Vorgang angelegt. Der Vorgesetzte wurde per E-Mail informiert und kann die Daten jetzt pflegen.'))
            ->with('warning', $problem);
    }

    /**
     * Eingaben prüfen und den Vorgang anlegen (Formular und CSV-Assistent):
     * Vorgesetzten auflösen, Anlage-Felder speichern, protokollieren, E-Mail.
     *
     * Validate the input and create the case (form and CSV wizard): resolve the
     * supervisor, store the intake fields, log, e-mail.
     *
     * @return array{0: Onboarding, 1: ?string} Vorgang und ggf. Hinweis für HR / case and, if any, a note for HR
     */
    private function createCase(Request $request, LdapService $ldap, string $logMessage): array
    {
        $process = $request->input('process', Process::ONBOARDING);
        $intakeFields = Role::intake()?->fields()->where('active', true)->where('fill_stage', CustomField::STAGE_INTAKE)
            ->forProcess(is_string($process) ? $process : '')->get() ?? collect();
        [$rules, $messages, $attributes] = $this->fieldRules($intakeFields);

        $validated = $request->validate($rules + [
            'process' => ['required', 'string', \Illuminate\Validation\Rule::exists('processes', 'key')->where('active', true)],
            'supervisor_due_date' => ['nullable', 'date'],
            'roles_due_date' => array_merge(
                ['nullable', 'date'],
                $request->filled('supervisor_due_date') ? ['after_or_equal:supervisor_due_date'] : []
            ),
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'supervisor_username' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], $messages, $attributes);

        // Konto des Vorgesetzten auflösen: An seinem Benutzernamen hängt, wer die
        // Vorbereitung pflegt; seine Abteilung ist die des neuen Mitarbeiters
        // Resolve the supervisor's account: their user name decides who maintains
        // the preparation; their department is the one of the new employee
        [$supervisor, $problem] = $ldap->supervisorFor($validated['supervisor_username']);
        $by = $this->user()['username'] ?? null;

        $onboarding = Onboarding::create([
            ...collect($validated)->except('fields')->all(),
            ...$supervisor,
            'created_by' => $by ?? 'unbekannt',
            'status'     => 'draft',
        ]);

        $filled = [];
        foreach ($intakeFields as $field) {
            $value = $field->prepareValue($validated['fields'][$field->id] ?? null);
            $onboarding->values()->create(['custom_field_id' => $field->id, 'value' => $value, 'filled_by' => $by]);
            $filled[$field->label] = $field->displayValue($value) ?? '–';
        }
        if ($filled !== []) {
            ActivityLog::write(ActivityLog::TYPE_FIELD, 'Daten bei der Anlage (HR) ausgefüllt', $by, $onboarding, $filled);
        }
        ActivityLog::write(ActivityLog::TYPE_CASE, str_replace(':prozess', $onboarding->processLabel(), $logMessage), $by, $onboarding);

        $mailProblem = MailService::notifySupervisor($onboarding);

        return [$onboarding, $problem ?? $mailProblem];
    }

    /**
     * Regeln, Meldungen und Bezeichnungen für konfigurierbare Felder samt den
     * Bezeichnungen der festen Felder eines Vorgangs
     *
     * Rules, messages and names for configurable fields including the names of
     * the fixed fields of a case
     *
     * @return array{0: array, 1: array, 2: array}
     */
    private function fieldRules(iterable $fields, bool $forceOptional = false, bool $withRole = false): array
    {
        $rules = [];
        $messages = [];
        $attributes = [
            'process' => __('Prozess'),
            'first_name' => __('Vorname'),
            'last_name' => __('Nachname'),
            'start_date' => __('Datum'),
            'supervisor_username' => __('Vorgesetzter'),
            'supervisor_due_date' => __('Erledigen bis: Vorgesetzter (optional)'),
            'roles_due_date' => __('Erledigen bis: Abteilungen (optional)'),
            'notes' => __('Notizen'),
        ];
        foreach ($fields as $field) {
            $key = 'fields.' . $field->id;
            $rules = array_merge($rules, $field->rulesFor($key, $forceOptional));
            $attributes[$key] = $attributes[$key . '.*'] = ($withRole && $field->role ? $field->role->displayName() . ' – ' : '') . $field->displayLabel();
            if ($field->regex_hint) {
                $messages[$key . '.regex'] = $field->displayLabel() . ': ' . $field->regex_hint;
            }
        }

        return [$rules, $messages, $attributes];
    }

    /**
     * Import-Assistent (Schritt 1–3): Vorlage, Upload, Zeilen abarbeiten
     *
     * Import wizard (steps 1–3): template, upload, work through the rows
     */
    public function importWizard()
    {
        return view('onboarding.import', [
            'rows' => session('import_rows', []),
            'total' => (int) session('import_total', 0),
            'created' => (int) session('import_created', 0),
            'processes' => Process::activeOrdered(),
            'intakeFields' => $this->allIntakeFields(),
        ]);
    }

    /**
     * Schritt 2: CSV hochladen und einlesen (es wird noch NICHTS angelegt)
     *
     * Step 2: upload and read the CSV (NOTHING is created yet)
     */
    public function importParse(Request $request)
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [], ['csv' => __('CSV-Datei')]);

        $lines = $this->readCsv((string) file_get_contents($request->file('csv')->getRealPath()));
        if (count($lines) < 2) {
            return back()->withErrors(['csv' => __('Die Datei enthält keine Datenzeilen. Bitte die Vorlage verwenden.')]);
        }

        $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), array_shift($lines));
        $col = function (string ...$names) use ($header) {
            foreach ($names as $n) {
                $i = array_search($n, $header, true);
                if ($i !== false) {
                    return $i;
                }
            }

            return null;
        };
        // Spaltennamen der Vorlage sind deutsch (Datenformat für die Anwender);
        // die englischen Namen werden ebenso angenommen
        // Column names of the template are German (data format for the users);
        // the English names are accepted as well
        $cFirst = $col('vorname', 'first_name'); $cLast = $col('nachname', 'name', 'last_name');
        $cProcess = $col('prozess', 'prozessart', 'process'); $cDate = $col('eintrittsdatum', 'datum', 'eintritt', 'start_date');
        $cSupervisor = $col('vorgesetzter', 'vorgesetzte:r', 'vorgesetzte', 'supervisor', 'supervisor_username');
        $cDueSup = $col('frist_vorgesetzter', 'supervisor_due_date');
        $cDueRoles = $col('frist_abteilungen', 'roles_due_date'); $cNotes = $col('notizen', 'notiz', 'notes');

        if ($cFirst === null || $cLast === null) {
            return back()->withErrors(['csv' => __('Kopfzeile unvollständig – mindestens die Spalten vorname und nachname werden benötigt. Bitte die aktuelle Vorlage verwenden (Schritt 1).')]);
        }

        $normDate = function (?string $val): array {
            if ($val === null || trim($val) === '') {
                return [null, null];
            }
            $val = trim($val);
            // TT.MM.JJJJ, TT.MM.JJ oder JJJJ-MM-TT; einen Tag wie den 31.02. nicht still in den März schieben
            // DD.MM.YYYY, DD.MM.YY or YYYY-MM-DD; do not silently move a day like 31.02. into March
            $parts = null;
            if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4}|\d{2})$/', $val, $m)) {
                $parts = [(int) (strlen($m[3]) === 2 ? '20' . $m[3] : $m[3]), (int) $m[2], (int) $m[1]];
            } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $val, $m)) {
                $parts = [(int) $m[1], (int) $m[2], (int) $m[3]];
            }
            if ($parts && checkdate($parts[1], $parts[2], $parts[0])) {
                return [sprintf('%04d-%02d-%02d', ...$parts), null];
            }

            return [null, $val]; // nicht lesbar -> Original als Hinweis zurück / unreadable -> original as hint
        };

        $rows = [];
        foreach ($lines as $i => $row) {
            $get = fn ($c) => $c === null ? '' : trim((string) ($row[$c] ?? ''));
            $hints = [];

            // Prozess: Schlüssel oder Name (DE/EN); unbekannt -> Hinweis, Auswahl in Schritt 3
            // Process: key or name (DE/EN); unknown -> hint, selection in step 3
            $procInput = $get($cProcess);
            $process = $procInput === '' ? Process::findByKey(Process::ONBOARDING)
                : Process::where('key', Process::currentKey($procInput))->orWhere('name', $procInput)->orWhere('name_en', $procInput)->first();
            if ($procInput !== '' && (! $process || ! $process->active)) {
                $hints[] = __('Prozess ":p" unbekannt oder inaktiv – bitte unten auswählen.', ['p' => $procInput]);
                $process = null;
            }

            [$startDate, $badStart] = $normDate($get($cDate));
            [$dueSup, $badSup] = $normDate($get($cDueSup));
            [$dueRoles, $badRoles] = $normDate($get($cDueRoles));
            foreach ([[$badStart, 'eintrittsdatum'], [$badSup, 'frist_vorgesetzter'], [$badRoles, 'frist_abteilungen']] as [$bad, $label]) {
                if ($bad !== null) {
                    $hints[] = __('Datum ":d" (:f) nicht lesbar – bitte unten korrigieren.', ['d' => $bad, 'f' => $label]);
                }
            }

            if ($get($cFirst) === '' || $get($cLast) === '') {
                $hints[] = __('Vor- oder Nachname fehlt.');
            }
            if ($get($cSupervisor) === '') {
                $hints[] = __('Vorgesetzter fehlt – bitte unten über „Suchen“ wählen.');
            }

            $rows[] = [
                'line' => $i + 2,
                'first_name' => $get($cFirst),
                'last_name' => $get($cLast),
                'process' => $process?->key,
                'start_date' => $startDate,
                'supervisor_username' => $get($cSupervisor),
                'supervisor_due_date' => $dueSup,
                'roles_due_date' => $dueRoles,
                'notes' => $get($cNotes),
                'hints' => $hints,
            ];
        }

        session([
            'import_rows' => $rows,
            'import_total' => count($rows),
            'import_created' => 0,
        ]);

        return redirect()->route('onboardings.import')
            ->with('ok', __(':n Zeilen eingelesen. Bitte prüfen Sie jede Zeile, bestätigen Sie den Vorgesetzten und legen Sie die Vorgänge einzeln an.', ['n' => count($rows)]));
    }

    /**
     * CSV-Inhalt in Zeilen und Spalten zerlegen. Excel speichert deutsche CSV
     * meist in Windows-1252 statt UTF-8; Umlaute werden dann umgewandelt.
     * Zeilenumbrüche in Anführungszeichen (mehrzeilige Notizen) bleiben erhalten.
     *
     * Split the CSV content into rows and columns. Excel usually saves German
     * CSV in Windows-1252 instead of UTF-8; umlauts are converted then. Line
     * breaks inside quotes (multi-line notes) are kept.
     *
     * @return array<int, array<int, ?string>>
     */
    private function readCsv(string $raw): array
    {
        $raw = (string) preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));
        // Trennzeichen aus der Kopfzeile, nicht aus Notizen / delimiter from the header line, not from notes
        $first = strtok($raw, "\n") ?: '';
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $raw);
        rewind($handle);
        $lines = [];
        while (($line = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if (implode('', array_map('strval', $line)) !== '') {
                $lines[] = $line;
            }
        }
        fclose($handle);

        return $lines;
    }

    /**
     * Schritt 3: eine geprüfte Zeile als Vorgang anlegen — mit denselben
     * Regeln und Anlage-Feldern wie das Formular
     *
     * Step 3: create one checked row as a case — with the same rules and
     * intake fields as the form
     */
    public function importCreateRow(Request $request, LdapService $ldap)
    {
        $request->validate(['row_key' => ['required', 'integer']]);
        $key = (int) $request->input('row_key');
        if (! array_key_exists($key, session('import_rows', []))) {
            // Doppelklick oder „Zurück“ im Browser: keinen zweiten Vorgang anlegen
            // Double click or "back" in the browser: do not create a second case
            return redirect()->route('onboardings.import')->with('warning', __('Diese Zeile ist schon bearbeitet.'));
        }

        [$onboarding, $problem] = $this->createCase($request, $ldap, 'Vorgang angelegt per CSV-Import-Assistent (:prozess)');
        $this->forgetImportRow($key, created: true);

        return redirect()->route('onboardings.import')
            ->with('ok', $problem ? __('Vorgang für :name angelegt.', ['name' => $onboarding->fullName()])
                : __('Vorgang für :name angelegt – Vorgesetzter wurde benachrichtigt.', ['name' => $onboarding->fullName()]))
            ->with('warning', $problem);
    }

    /** Schritt 3: eine Zeile verwerfen / Step 3: discard a row */
    public function importDiscardRow(Request $request)
    {
        $request->validate(['row_key' => ['required', 'integer']]);
        $this->forgetImportRow((int) $request->input('row_key'), created: false);

        return redirect()->route('onboardings.import')->with('ok', __('Zeile verworfen.'));
    }

    /** Assistent zurücksetzen (neue Datei beginnen) / Reset the wizard (start a new file) */
    public function importReset()
    {
        session()->forget(['import_rows', 'import_total', 'import_created']);

        return redirect()->route('onboardings.import');
    }

    private function forgetImportRow(int $key, bool $created): void
    {
        $rows = session('import_rows', []);
        unset($rows[$key]);
        session(['import_rows' => $rows]);
        if ($created) {
            session(['import_created' => (int) session('import_created', 0) + 1]);
        }
    }

    /** Beispiel-CSV für den Massenimport / Sample CSV for the bulk import */
    public function importTemplate()
    {
        // Beispielzeilen mit den tatsächlich verfügbaren Prozessarten
        // Sample rows with the process types actually available
        $keys = Process::activeOrdered()->pluck('key');
        $start = now()->addMonths(2)->startOfMonth();
        $csv = "vorname;nachname;prozess;eintrittsdatum;vorgesetzter;frist_vorgesetzter;frist_abteilungen;notizen\n"
            . 'Max;Mustermann;' . ($keys->first() ?? Process::ONBOARDING) . ';' . $start->format('d.m.Y') . ';m.chef;'
            . $start->copy()->subDays(17)->format('d.m.Y') . ';' . $start->copy()->subDays(7)->format('d.m.Y') . ";Neuer Kollege Vertrieb\n"
            . 'Erika;Beispiel;' . ($keys->skip(1)->first() ?? Process::JOB_CHANGE) . ';' . $start->copy()->addMonth()->format('d.m.Y')
            . ";;;;Vorgesetzter wird im Assistenten gewählt\n";

        // BOM, damit Excel die Umlaute der Vorlage richtig liest / BOM so that Excel reads the umlauts of the template correctly
        return response("\xEF\xBB\xBF" . $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="crewgate-import-template.csv"',
        ]);
    }

    /**
     * Ist der angemeldete Benutzer der eingetragene Vorgesetzte des Vorgangs?
     * Maßgeblich ist der Benutzername, nicht die gleiche Abteilung – sonst
     * sähen alle Kollegen der Abteilung die Daten (auch Austritte).
     *
     * Is the signed-in user the supervisor entered for the case? The user name
     * counts, not the same department – otherwise every colleague of the
     * department would see the data (exits included).
     */
    private function isSupervisor(Onboarding $onboarding): bool
    {
        $username = mb_strtolower((string) ($this->user()['username'] ?? ''));

        return $username !== '' && mb_strtolower(trim((string) $onboarding->supervisor_username)) === $username;
    }

    /**
     * Berechtigung: darf die Vorbereitung pflegen (Vorgesetzter, HR, Ersteller)
     *
     * Permission: may maintain the preparation (supervisor, HR, creator)
     */
    private function mayPrepare(Onboarding $onboarding): bool
    {
        $user = $this->user();

        return ($user['is_hr'] ?? false)
            || $onboarding->created_by === ($user['username'] ?? null)
            || $this->isSupervisor($onboarding);
    }

    /**
     * Vorbereitung: Daten aller Workflow-Rollen zwischenspeichern
     *
     * Preparation: temporarily save the data of all workflow roles
     */
    public function saveDraft(Request $request, Onboarding $onboarding)
    {
        abort_unless($onboarding->status === 'draft', 404, 'Der Vorgang ist bereits abgesendet.');
        abort_unless($this->mayPrepare($onboarding), 403, 'Nur Vorgesetzter, HR oder Ersteller dürfen die Vorbereitung pflegen.');

        $this->saveDraftValues($request, $onboarding, forceOptional: true);

        return redirect()->route('onboardings.show', $onboarding)
            ->with('ok', __('Zwischengespeichert. Sie können die Daten weiter pflegen und zum Schluss absenden.'));
    }

    /**
     * Vorbereitung abschließen: Pflichtfelder prüfen, alle Abteilungen benachrichtigen
     *
     * Finish preparation: check mandatory fields, notify all departments
     */
    public function submit(Request $request, Onboarding $onboarding, WorkflowService $workflow)
    {
        abort_unless($onboarding->status === 'draft', 404, 'Der Vorgang ist bereits abgesendet.');
        abort_unless($this->mayPrepare($onboarding), 403, 'Nur Vorgesetzter, HR oder Ersteller dürfen absenden.');

        // Beim Absenden gelten die Pflichtfelder – bei Lücken erscheint
        // eine Fehlermeldung und der Vorgang wird NICHT gestartet.
        // On submit the mandatory fields apply – if anything is missing an
        // error message appears and the case is NOT started.
        $this->saveDraftValues($request, $onboarding, forceOptional: false);

        $unreached = $workflow->start($onboarding, $this->user()['username'] ?? null);
        abort_if($unreached === null, 404, 'Der Vorgang ist bereits abgesendet.');

        return redirect()->route('onboardings.show', $onboarding)
            ->with('ok', $unreached ? __('Vorgang abgesendet.')
                : __('Vorgang abgesendet – alle Abteilungen wurden per E-Mail benachrichtigt und quittieren jetzt den Erhalt.'))
            ->with('warning', $unreached ? __('Ohne E-Mail blieben: :liste. Bitte informieren Sie diese Abteilungen selbst.', [
                'liste' => collect($unreached)->map(fn ($reason, $role) => $role . ' (' . $reason . ')')->implode(', '),
            ]) : null);
    }

    /**
     * Gemeinsames Speichern der Vorbereitungs-Daten (alle Workflow-Rollen)
     *
     * Shared saving of the preparation data (all workflow roles)
     */
    private function saveDraftValues(Request $request, Onboarding $onboarding, bool $forceOptional): void
    {
        $intakeId = Role::intake()?->id;
        $fields = CustomField::with('role')
            ->where('active', true)
            ->forProcess($onboarding->process ?? Process::ONBOARDING)
            ->where(function ($q) use ($intakeId, $onboarding) {
                $q->whereIn('role_id', $onboarding->workflowRoles()->pluck('id'));
                if ($intakeId) {
                    $q->orWhere(fn ($w) => $w->where('role_id', $intakeId)->where('fill_stage', CustomField::STAGE_PREPARATION));
                }
            })
            ->get();

        [$rules, $messages, $attributes] = $this->fieldRules($fields, $forceOptional, withRole: true);
        $validated = $request->validate($rules, $messages, $attributes);

        $filled = [];
        // Felder, die das Formular gezeigt hat: Nur bei ihnen heißt „nichts gesendet“ auch „geleert“
        // Fields the form has shown: only for them does "nothing sent" mean "cleared"
        $shown = array_map('intval', array_filter((array) $request->input('shown', []), 'is_scalar'));
        $stored = $onboarding->values()->pluck('value', 'custom_field_id');
        foreach ($fields as $field) {
            $raw = $validated['fields'][$field->id] ?? null;
            if ($raw === null || $raw === '' || $raw === []) {
                if (blank($stored[$field->id] ?? null) || ! in_array($field->id, $shown, true)) {
                    continue; // war schon leer oder stand nicht im Formular / was empty already or not in the form
                }
                if ($field->type !== CustomField::TYPE_CHECKBOX) {
                    $onboarding->values()->where('custom_field_id', $field->id)->delete();
                    $filled[$field->role?->name . ' – ' . $field->label] = '– (geleert)';
                    continue;
                }
            }

            $value = $field->prepareValue($raw);
            $onboarding->values()->updateOrCreate(
                ['custom_field_id' => $field->id],
                ['value' => $value, 'filled_by' => $this->user()['username'] ?? null],
            );
            $filled[$field->role?->name . ' – ' . $field->label] = $field->displayValue($value) ?? '–';
        }

        if ($filled !== []) {
            ActivityLog::write(ActivityLog::TYPE_FIELD, 'Vorbereitungs-Daten gepflegt', $this->user()['username'] ?? null, $onboarding, $filled);
        }
    }

    /**
     * Darf der Benutzer den Vorgang öffnen? HR, Administratoren, Auditoren und
     * Mitglieder einer Abteilung im Workflow sehen alle Vorgänge (Abteilungen nur
     * eingeschränkt), der eingetragene Vorgesetzte und der Ersteller ihre.
     * Kollegen derselben Abteilung sehen nur die Kopfdaten (siehe show()).
     * Alle anderen bekommen 403 – auch mit erratener Nummer.
     *
     * May the user open the case? HR, administrators, auditors and members of
     * a department in the workflow see all cases (departments restricted), the
     * supervisor entered and the creator see theirs. Colleagues of the same
     * department only see the header data (see show()). Everyone else gets
     * 403 – even with a guessed number.
     */
    private function mayView(Onboarding $onboarding): bool
    {
        $user = $this->user();

        return ($user['is_hr'] ?? false)
            || ($user['is_admin'] ?? false)
            || ($user['is_auditor'] ?? false)
            || ! empty($user['role_ids'])
            || $onboarding->created_by === ($user['username'] ?? null)
            || $this->isSupervisor($onboarding)
            || (! empty($user['department']) && $user['department'] === $onboarding->department);
    }

    /** Detailansicht / Detail view */
    public function show(Onboarding $onboarding)
    {
        abort_unless($this->mayView($onboarding), 403, 'Dieser Vorgang gehört nicht zu Ihrer Abteilung.');
        $user = $this->user();
        $onboarding->load(['values.field.role', 'steps.role']);

        // Der eingetragene Vorgesetzte pflegt die Vorbereitung und sieht alles
        // The supervisor entered maintains the preparation and sees everything
        $isSupervisor = $this->isSupervisor($onboarding);

        // Sichtbarkeit der erfassten Daten: HR, Admin, Auditor, Vorgesetzte
        // und der anlegende Benutzer sehen alles. Abteilungs-Benutzer sehen
        // die Felder ihrer Rollen plus die freigegebenen Rollen.
        // Visibility of the captured data: HR, admin, auditor, supervisors
        // and the creating user see everything. Department users see
        // the fields of their roles plus the shared roles.
        $seesAll = ($user['is_hr'] ?? false)
            || ($user['is_admin'] ?? false)
            || ($user['is_auditor'] ?? false)
            || $isSupervisor
            || $onboarding->created_by === ($user['username'] ?? null);

        // Nur über die gleiche Abteilung hier: Kopfdaten ohne Notizen und Feldwerte
        // Here only via the same department: header data without notes and field values
        $headerOnly = ! $seesAll && empty($user['role_ids']);

        $visibleValues = $onboarding->values;
        if ($headerOnly) {
            $visibleValues = collect();
        } elseif (! $seesAll) {
            $own = $user['role_ids'] ?? [];
            $shared = Role::whereIn('id', $own)->get()
                ->flatMap(fn ($r) => $r->visible_role_ids ?? [])
                ->map(fn ($id) => (int) $id)
                ->all();
            $allowed = array_unique([...$own, ...$shared]);

            $visibleValues = $onboarding->values
                ->filter(fn ($v) => ($v->field?->visible_to_all ?? false)
                    || in_array((int) $v->field?->role_id, $allowed, true))
                ->values();
        }

        // Vorbelegung: bereits gespeicherte Werte je Feld
        // Pre-fill: values already saved per field
        $prefill = $onboarding->values->pluck('value', 'custom_field_id')->all();

        // Vorbereitung: alle Workflow-Rollen mit ihren Feldern
        // Preparation: all workflow roles with their fields
        $draftRoles = collect();
        if ($onboarding->status === 'draft' && $this->mayPrepare($onboarding)) {
            $process = $onboarding->process ?? Process::ONBOARDING;
            $draftRoles = $onboarding->workflowRoles()->load(['fields' => fn ($q) => $q->where('active', true)->forProcess($process)]);

            // Felder, die der Vorgesetzte für HR ausfüllen soll
            // Fields the supervisor should fill in for HR
            if (($intake = Role::intake()) !== null) {
                $intakeDraftFields = $intake->fields()->where('active', true)
                    ->where('fill_stage', CustomField::STAGE_PREPARATION)->forProcess($process)->get();
                if ($intakeDraftFields->isNotEmpty()) {
                    $intake->setRelation('fields', $intakeDraftFields);
                    $draftRoles = collect([$intake])->concat($draftRoles);
                }
            }
        }

        // Ausstehende Rollen, für die der Benutzer quittieren darf
        // Pending roles the user may acknowledge for
        $actionRoles = collect();
        if ($onboarding->status === 'open') {
            $actionRoles = $onboarding->pendingRoles()
                ->filter(fn ($r) => in_array($r->id, $user['role_ids'] ?? [], true) || ($user['is_admin'] ?? false))
                ->values();
            $actionRoles->each->load(['fields' => fn ($q) => $q->where('active', true)->forProcess($onboarding->process ?? Process::ONBOARDING)]);
        }

        return view('onboarding.show', [
            'onboarding'    => $onboarding,
            'user'          => $user,
            'visibleValues' => $visibleValues,
            'prefill'       => $prefill,
            'draftRoles'    => $draftRoles,
            'actionRoles'   => $actionRoles,
            'headerOnly'    => $headerOnly,
            'isSupervisor'  => $isSupervisor,
        ]);
    }

    /**
     * Daten der eigenen Rolle speichern und den Erhalt quittieren
     *
     * Save the data of one's own role and acknowledge receipt
     */
    public function completeStep(Request $request, Onboarding $onboarding, Role $role, WorkflowService $workflow)
    {
        $user = $this->user();

        abort_unless($onboarding->status === 'open', 404, 'Der Vorgang ist nicht in Bearbeitung.');
        abort_unless($onboarding->pendingRoles()->contains('id', $role->id), 404, 'Diese Rolle hat bereits quittiert.');

        // Quittieren dürfen nur die AD-Mitglieder der Rolle selbst
        // (Fachabteilung) – Admins als Ausnahme.
        // Only the AD members of the role itself may acknowledge
        // (specialist department) – admins as the exception.
        $allowed = in_array($role->id, $user['role_ids'] ?? [], true)
            || ($user['is_admin'] ?? false);
        abort_unless($allowed, 403, 'Nur die Abteilung selbst darf ihren Erhalt quittieren.');

        $fields = $role->fields()->where('active', true)
            ->forProcess($onboarding->process ?? Process::ONBOARDING)->get();
        [$rules, $messages, $attributes] = $this->fieldRules($fields);
        $validated = $request->validate($rules, $messages, $attributes);

        $filled = [];
        foreach ($fields as $field) {
            $value = $field->prepareValue($validated['fields'][$field->id] ?? null);

            $onboarding->values()->updateOrCreate(
                ['custom_field_id' => $field->id],
                ['value' => $value, 'filled_by' => $user['username'] ?? null],
            );

            $filled[$field->label] = $field->displayValue($value) ?? '–';
        }

        if ($filled !== []) {
            ActivityLog::write(ActivityLog::TYPE_FIELD, 'Daten für "' . $role->name . '" gespeichert', $user['username'] ?? null, $onboarding, $filled);
        }

        $workflow->acknowledge($onboarding, $role, $user['username'] ?? 'unbekannt');

        return redirect()->route('onboardings.show', $onboarding)
            ->with('ok', __('Erhalt quittiert – vielen Dank.'));
    }

    /**
     * Erhalt quittieren (aus der Übersicht, mit den vorliegenden Daten)
     *
     * Acknowledge receipt (from the overview, with the data provided)
     */
    public function acknowledge(Onboarding $onboarding, Role $role, WorkflowService $workflow)
    {
        $user = $this->user();

        abort_unless($onboarding->status === 'open', 404, 'Der Vorgang ist nicht in Bearbeitung.');
        abort_unless($onboarding->pendingRoles()->contains('id', $role->id), 404, 'Diese Rolle hat bereits quittiert.');

        $allowed = in_array($role->id, $user['role_ids'] ?? [], true)
            || ($user['is_admin'] ?? false);
        abort_unless($allowed, 403, 'Nur die Abteilung selbst darf ihren Erhalt quittieren.');

        $stored = $onboarding->values->pluck('value', 'custom_field_id');
        $missing = $role->fields()->where('active', true)->where('required', true)
            ->forProcess($onboarding->process ?? Process::ONBOARDING)->get()
            ->filter(fn ($f) => blank($stored[$f->id] ?? null))
            ->map->displayLabel();

        if ($missing->isNotEmpty()) {
            return redirect()->route('onboardings.show', $onboarding)
                ->withErrors(['ack' => __('Quittieren nicht möglich – Pflichtfelder fehlen:') . ' ' . $missing->implode(', ')]);
        }

        $workflow->acknowledge($onboarding, $role, $user['username'] ?? 'unbekannt');

        return back()->with('ok', __('Erhalt quittiert – vielen Dank.'));
    }

    /** HR quittiert abschließend: Vorgang schließen / HR gives the final acknowledgement: close the case */
    public function close(Onboarding $onboarding, WorkflowService $workflow)
    {
        abort_unless($this->user()['is_hr'] ?? false, 403, 'Nur HR darf Vorgänge abschließen.');
        abort_unless($onboarding->status === 'review', 404, 'Der Vorgang wartet nicht auf den HR-Abschluss.');

        abort_unless($workflow->move($onboarding, 'review', ['status' => 'done', 'completed_at' => now()]), 404, 'Der Vorgang wartet nicht auf den HR-Abschluss.');

        ActivityLog::write(ActivityLog::TYPE_CASE, 'Vorgang durch HR abschließend quittiert', $this->user()['username'] ?? null, $onboarding);

        return back()->with('ok', __('Vorgang abgeschlossen.'));
    }

    /**
     * HR bricht einen Vorgang ab (bleibt sichtbar, kein weiterer Workflow)
     *
     * HR cancels a case (stays visible, no further workflow)
     */
    public function cancel(Onboarding $onboarding, WorkflowService $workflow)
    {
        abort_unless($this->user()['is_hr'] ?? false, 403, 'Nur HR darf Vorgänge abbrechen.');
        abort_if($onboarding->status === 'done', 404, 'Abgeschlossene Vorgänge können nicht abgebrochen werden.');
        // schon abgebrochen: nicht noch einmal protokollieren und keine zweite Mail
        // already cancelled: do not log again and send no second mail
        abort_if($onboarding->status === 'cancelled', 404, 'Der Vorgang ist bereits abgebrochen.');

        // completed_at = Ende des Vorgangs: Ab hier läuft auch bei Abbruch die Löschfrist
        // completed_at = end of the case: the retention period starts here for cancellations too
        abort_unless($workflow->move($onboarding, $onboarding->status, ['status' => 'cancelled', 'completed_at' => now(), 'current_role_id' => null]), 404, 'Der Vorgang ist bereits abgebrochen.');

        ActivityLog::write(ActivityLog::TYPE_CASE, 'Vorgang durch HR abgebrochen', $this->user()['username'] ?? null, $onboarding);
        MailService::notifyCancelled($onboarding);

        return back()->with('ok', __('Vorgang abgebrochen.'));
    }

    /**
     * HR löscht einen Vorgang endgültig; auch Protokoll und Mail-Log verlieren
     * seine persönlichen Angaben (siehe CaseEraser)
     *
     * HR deletes a case permanently; the log and the mail log lose its
     * personal details as well (see CaseEraser)
     */
    public function destroy(Onboarding $onboarding, CaseEraser $eraser)
    {
        abort_unless($this->user()['is_hr'] ?? false, 403, 'Nur HR darf Vorgänge löschen.');

        $eraser->erase($onboarding, 'Vorgang manuell durch HR gelöscht', $this->user()['username'] ?? null);

        return redirect()->route('dashboard')->with('ok', __('Vorgang gelöscht.'));
    }
}
