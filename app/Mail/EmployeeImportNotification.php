<?php
// app/Mail/EmployeeImportNotification.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmployeeImportNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function build()
    {
        $subject = $this->data['type'] === 'success'
            ? "✅ 人事月報匯入成功 - {$this->data['year']}-{$this->data['month']}"
            : "❌ 人事月報匯入失敗 - {$this->data['year']}-{$this->data['month']}";

        return $this->subject($subject)
            ->view('mail.employee-import-notification')
            ->with('data', $this->data);
    }
}
