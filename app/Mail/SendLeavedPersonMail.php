<?php
// filepath: c:\Users\LO_2342\Desktop\scm\app\Mail\SendLeavedPersonMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendLeavedPersonMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;
    public $body;
    public $files;

    /**
     * @param string $subject 郵件主旨
     * @param string $body 郵件內容
     * @param array $files 附件檔案路徑陣列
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
            ->view('mail.leaved-person-mail')
            ->with(['body' => $this->body]);

        // 加入多個附件
        foreach ($this->files as $file) {
            $mail->attach($file);
        }

        return $mail;
    }
}
