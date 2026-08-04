<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;

class ECUnassignEU extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($campaign, $pillars)
    {
        $this->campaign = $campaign;
        $this->pillars = $pillars;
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

        if(!empty($this->pillars)){
            $pillars = [];
            foreach ($this->pillars as $pillar){
                $pillars[] = $pillar->name;
            }

            $message =  (new MailMessage)
                ->subject('إلغاء تعيين مجال'.' | '.config('app.name'))
                ->line("السلام عليكم ورحمة الله وبركاته")
                ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
                ->line('للإحاطة: بناءً على  طلب منسق الجهاز، لقد تم إلغاء تحديد مجال "'.implode(' و ', $pillars).'"المعين لكم مسبقًا.ً')
                ->line('وتقبلوا خالص التحية والتقدير')
                ->line( config('app.name') )
                ->salutation(' --- ')
                ->bcc(config('mail.bcc'));

        }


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
