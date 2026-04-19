<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeeklyPortfolioReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $summary,
        public array $health,
        public array $portfolioHealth,
        public array $topRiskProjects,
        public array $priorityActions,
        public string $executiveSummary,
        public string $pdfContent,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('Weekly Portfolio Report - %s', now()->format('d M Y')),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.weekly-portfolio-report',
            with: [
                'summary' => $this->summary,
                'health' => $this->health,
                'portfolioHealth' => $this->portfolioHealth,
                'topRiskProjects' => $this->topRiskProjects,
                'priorityActions' => $this->priorityActions,
                'executiveSummary' => $this->executiveSummary,
            ],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfContent, sprintf('portfolio-report-%s.pdf', now()->format('Y-m-d')))
                ->withMime('application/pdf'),
        ];
    }
}
