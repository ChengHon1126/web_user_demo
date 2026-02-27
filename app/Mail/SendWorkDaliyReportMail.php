<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SendWorkDaliyReportMail extends Mailable
{
    use Queueable, SerializesModels;
    public $subject;
    public $body;
    public $files;
    /**
     * Create a new message instance.
     */
    public function __construct($subject, $body, $files = [])
    {
        $this->subject = $subject;
        $this->body = $body;
        $this->files = $files;
    }

    public function build()
    {
        $mail = $this->subject($this->subject)
            ->view('mail.work-daily-report-mail')
            ->with(['body' => $this->body]);

        // 加入多個附件
        foreach ($this->files as $file) {
            $mail->attach($file);
        }

        return $mail;
    }
}
