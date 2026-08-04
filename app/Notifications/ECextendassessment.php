<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;


class ECextendassessment extends Notification
{
    use Queueable;
   
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($date)
    {
        //
        $this->date = $date;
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

        $locale = App::getLocale();
        App::setLocale('ar');

        $message = (new MailMessage)
            ->subject('تمديد فترة التقييم'.' | '.config('app.name'))
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
            ->line('نفيدكم بأنه تم تمديد موعد تسليم التقييم الذاتي ليكون بـ  ('. $this->date . ') وذلك بناءً على طلبكم.')
            ->line('في حالة وجود أي استفسارات نرجو التواصل مع')
            ->line(config('mail.from.address'))
            ->line('وتقبلوا خالص التحية والتقدير')
            ->line( config('app.name') )
            ->salutation(' --- ')->bcc(config('mail.bcc'));

        App::setLocale($locale);

        return $message;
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
