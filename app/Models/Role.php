<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name', 'name_en', 'ad_group_dn', 'central_email', 'sort_order', 'in_workflow', 'is_intake', 'visible_role_ids',
    ];

    protected $casts = [
        'in_workflow' => 'boolean',
        'is_intake'   => 'boolean',
        'visible_role_ids' => 'array',
    ];

    /**
     * Name in der Sprache der Oberfläche (englisch nur, wenn gepflegt)
     *
     * Name in the interface language (English only if maintained)
     */
    public function displayName(): string
    {
        return app()->getLocale() === 'en' ? $this->englishName() : (string) $this->name;
    }

    /** Englischer Name mit Rückfall auf den deutschen / English name falling back to the German one */
    public function englishName(): string
    {
        return filled($this->name_en) ? (string) $this->name_en : (string) $this->name;
    }

    /**
     * Zweisprachig für Exporte und E-Mails: "Deutsch / English"
     *
     * Bilingual for exports and e-mails: "Deutsch / English"
     */
    public function bilingualName(): string
    {
        return filled($this->name_en) && $this->name_en !== $this->name
            ? $this->name . ' / ' . $this->name_en
            : (string) $this->name;
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CustomField::class)->orderBy('sort_order');
    }

    /**
     * Was beim Löschen mit verschwindet (für Rückfrage und Protokoll)
     *
     * What disappears on deletion (for the confirmation and the log)
     */
    public function usage(): array
    {
        return [
            'Felder'         => $this->fields()->count(),
            'Angaben'        => OnboardingValue::whereIn('custom_field_id', $this->fields()->pluck('id'))->count(),
            'Quittierungen'  => OnboardingStep::where('role_id', $this->id)->count(),
        ];
    }

    /**
     * Rollen in Workflow-Reihenfolge (ohne die HR-Anlage-Rolle)
     *
     * Roles in workflow order (without the HR intake role)
     */
    public static function workflow()
    {
        return static::where('in_workflow', true)
            ->where('is_intake', false)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Feste HR-Rolle, deren Felder beim Anlegen eines Vorgangs erscheinen
     *
     * Fixed HR role whose fields appear when a case is created
     */
    public static function intake(): ?Role
    {
        return static::where('is_intake', true)->first();
    }

    /** Nächste Rolle nach dieser (oder null am Ende) / Next role after this one (or null at the end) */
    public function next(): ?Role
    {
        return static::where('in_workflow', true)
            ->where('is_intake', false)
            ->where(function ($q) {
                $q->where('sort_order', '>', $this->sort_order)
                  ->orWhere(fn ($q2) => $q2->where('sort_order', $this->sort_order)->where('id', '>', $this->id));
            })
            ->orderBy('sort_order')->orderBy('id')
            ->first();
    }
}
