<?php

namespace App\Support;

use App\Models\Onboarding;
use Illuminate\Support\Collection;

/**
 * Stationen eines Vorgangs, wie sie auf dem Laufzettel stehen:
 * Anlage (HR) → Vorgesetzter → Abteilungen (gleichzeitig) → Abschluss (HR).
 * Vorgangsseite, Übersicht und Erklärung zeigen dieselbe Liste.
 *
 * Stations of a case as shown on the routing slip:
 * creation (HR) → supervisor → departments (at the same time) → completion (HR).
 * Case page, overview and explanation show the same list.
 *
 * Station: label, note (was dort geschieht / what happens there), done, current,
 * overdue, who, when
 */
class Stations
{
    /** @return array<int, array{label: string, note: string, done: bool, current: bool, overdue: bool, who: ?string, when: ?string}> */
    public static function of(Onboarding $case): array
    {
        $status = $case->status;
        $overdue = ($case->daysLeft() ?? 0) < 0;
        $prepared = in_array($status, ['open', 'review', 'done'], true);
        $steps = $case->steps->keyBy('role_id');

        $stations = [self::station(
            __('Anlage (HR)'),
            __('angelegt'),
            done: true,
            who: $case->created_by ?? 'HR',
            when: $case->created_at?->format('d.m.Y H:i'),
        ), self::station(
            __('Vorgesetzter'),
            $prepared ? __('Vorbereitung abgeschlossen') : ($status === 'draft' ? __('Vorbereitung läuft') : __('Vorbereitung')),
            done: $prepared,
            current: $status === 'draft',
            overdue: $overdue,
            who: $case->supervisor_name ?? $case->supervisor_username,
        )];

        foreach ($case->workflowRoles() as $role) {
            $step = $steps->get($role->id);
            $stations[] = self::station(
                $role->displayName(),
                $step ? __('quittiert') : __('Quittierung ausstehend'),
                done: (bool) $step,
                current: $status === 'open' && ! $step,
                overdue: $overdue,
                who: $step?->completed_by,
                when: $step?->completed_at?->format('d.m.Y H:i'),
            );
        }

        $stations[] = self::station(
            __('Abschluss (HR)'),
            match ($status) {
                'done' => __('abgeschlossen'),
                'review' => __('wartet auf HR-Abschluss'),
                default => __('HR schließt den Vorgang ab'),
            },
            done: $status === 'done',
            current: $status === 'review',
            when: $status === 'done' ? $case->completed_at?->format('d.m.Y H:i') : null,
        );

        return $stations;
    }

    /** Ablauf ohne bestimmten Vorgang, zum Erklären / Process without a specific case, for explaining */
    public static function general(Collection $roles): array
    {
        return [
            self::station(__('Anlage (HR)'), __('HR legt den Vorgang an')),
            self::station(__('Vorgesetzter'), __('Vorgesetzter pflegt die Angaben')),
            ...$roles->map(fn ($r) => self::station($r->displayName(), __('Abteilung quittiert den Erhalt')))->all(),
            self::station(__('Abschluss (HR)'), __('HR schließt den Vorgang ab')),
        ];
    }

    private static function station(string $label, string $note, bool $done = false, bool $current = false, bool $overdue = false, ?string $who = null, ?string $when = null): array
    {
        return compact('label', 'note', 'done', 'current', 'who', 'when') + ['overdue' => $current && $overdue];
    }
}
