<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;

class SAassignEA extends Notification
{
    use Queueable;
    private $entity;
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($entity)
    {
        //
        $this->entity = $entity;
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
            ->subject('تعيين مستشار للجهاز' .' | '.config('app.name'))
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
            ->line('تم تعيينك مستشار للجهاز '.$this->entity->translate('ar')->name)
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
