<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordFromAdmin extends Notification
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
            ->subject('إعادة تعيين كلمة المرور '.' | '.config('app.name'))
            ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->line('لإعادة تعيين كلمة المرور الخاصة بكم الرجاء الضغط على إعادة تعيين كلمة المرور.')
            ->action('إعادة تعيين كلمة المرور', config('app.reset_password_url').$this->token."?email=".$notifiable->email)
            ->line('في حال لم يتم طلب إعادة تعيين كلمة المرور، الرجاء تجاهل هذا البريد الإلكتروني.')
            ->line('وتقبلوا خالص التحية والتقدير')
            ->line( config('app.name') )
            /*->line('تنويه: نظام التقييم لا يعمل على محركات البحث : (Internet Explorer & Microsoft Edge)')*/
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
