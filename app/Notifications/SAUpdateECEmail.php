<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;

class SAUpdateECEmail extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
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
            ->subject('استبدال حساب منسق الجهاز'.' | '.config('app.name'))
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
            ->line('للإحاطة: لقد تم استبدال حسابكم كمنسق للجهاز بحسابٍ آخر وذلك بناءً على الطلب المقدم من الجهاز.')
            ->line('تقييم نضج الأجهزة العامة في إدارة الاستراتيجية والأداء')
            ->line('وتقبلوا خالص التحية والتقدير')
            ->line( config('app.name') )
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
