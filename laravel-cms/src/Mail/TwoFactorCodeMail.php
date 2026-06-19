<?php

namespace HMsoft\Cms\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TwoFactorCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * كود التحقق الذي سيتم إرساله.
     *
     * @var string
     */
    public $code;

    /**
     * إنشاء نسخة جديدة من الرسالة.
     *
     * @param string $code
     */
    public function __construct(string $code)
    {
        $this->code = $code;
    }

    /**
     * بناء الرسالة.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject(__('cms::auth.two_factor_subject'))
            ->view('cms::emails.two_factor_code')
            ->with([
                'code' => $this->code,
            ]);
    }
}
