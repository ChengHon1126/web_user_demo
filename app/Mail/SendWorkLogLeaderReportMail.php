<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;

class SendWorkLogLeaderReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $date,
        public string $pdfPath
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "【主管日報】{$this->date}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.work-log-leader-report',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->pdfPath)
                ->as("主管日報_{$this->date}.xlsx")
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),// XLSX
        ];
    }
}
