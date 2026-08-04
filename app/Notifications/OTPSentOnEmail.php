<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OTPSentOnEmail extends Notification
{
    use Queueable;

	private $token;

	/**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($token)
    {
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {

	    return (new MailMessage)
		    ->subject(' كود التحقق لتسجيل الدخول  '.' | '.config('app.name'))
		    ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
		    ->line("السلام عليكم ورحمة الله وبركاته")
		    ->line('لتسجيل الدخول الرجاء استخدام كود التحقق التالي:')
		    ->line($notifiable->otp_code)		   
		    ->salutation(' --- ')
            ->bcc(config('mail.bcc'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
