<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SimpleMailAttach extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The subject of the email.
     */
    public $subject;

    /**
     * The result (body content) of the email.
     */
    public $result;

    /**
     * The filename for the attachment.
     */
    public $filename;

    /**
     * The download name for the attachment.
     */
    public $download_name;

    /**
     * Create a new message instance.
     */
    public function __construct($subject, $result, $filename ,$download_name)
    {
        $this->subject = $subject;
        $this->result = $result;
        $this->filename = $filename;
        $this->download_name = $download_name;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.plain', // 設定郵件的視圖
            with: ['result' => $this->result] // 傳遞內容到視圖
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [
            \Illuminate\Mail\Mailables\Attachment::fromPath($this->filename)
                ->as($this->download_name)  // 設定附件名稱
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') // 設定 MIME 類型
        ];
    }

}
