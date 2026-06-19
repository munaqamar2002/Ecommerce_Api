<?php

namespace HMsoft\Cms\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public $code;

    public function __construct(string $code)
    {
        $this->code = $code;
    }

    public function build()
    {
        // إضافة cms:: لضمان البحث داخل المكتبة
        return $this->subject(__('cms::auth.password_reset_code_subject'))
            ->view('cms::emails.reset_code')
            ->with(['code' => $this->code]);
    }
}
