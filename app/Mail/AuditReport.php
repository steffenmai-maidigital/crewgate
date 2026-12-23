<?php

namespace App\Mail;

use App\Services\MailService;
use App\Support\MailHtml;
use Illuminate\Mail\Mailable;

class AuditReport extends Mailable
{
    private const TEXT_DE = "Guten Tag,\n\nanbei der automatische monatliche Audit-Bericht des CrewGate-Portals als PDF: alle Protokolleinträge (append-only, SHA-256-Hash-Kette), dokumentierte Löschungen und die Vorgänge der zuletzt eingestellten Mitarbeiter – jeweils mit Export-Zeitstempel.\n\nDiese Nachricht wurde automatisch an die Auditoren versendet (konfiguriert in den CrewGate-Einstellungen).";

    private const TEXT_EN = "Hello,\n\nattached is the automatic monthly audit report of the CrewGate portal as a PDF: all log entries (append-only, SHA-256 hash chain), documented deletions and the cases of recently hired employees – each with an export timestamp.\n\nThis message was sent automatically to the auditors (configured in the CrewGate settings).";

    public function __construct(
        private string $pdf,
        private string $filename,
        private string $company,
    ) {}

    public function build(): self
    {
        $text = MailService::bilingualBody(self::TEXT_DE, self::TEXT_EN);

        return $this
            ->subject('Monatlicher Audit-Bericht – ' . $this->company . ' (' . now()->format('m/Y') . ')')
            ->html((string) MailHtml::render($text, 'Monatlicher Audit-Bericht ' . now()->format('m/Y'), 'Monthly audit report'))
            ->text('mail.text', ['text' => $text])
            ->attachData($this->pdf, $this->filename, ['mime' => 'application/pdf']);
    }
}
