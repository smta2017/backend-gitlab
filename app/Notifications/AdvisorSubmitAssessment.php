<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Enums\Role;

class AdvisorSubmitAssessment extends Notification
{
    use Queueable;

    private $campaign;
    private $entity;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(Campaign $campaign, Entity $entity)
    {
        $this->campaign = $campaign;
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
            ->subject('تسليم تقييم مستشار الجهاز'.' | '.config('app.name'))
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
            ->line(' يرجى العلم بأنه قد تم استكمال تقييم مستشار الجهاز بنجاح.')
            ->line('الحملة: '.$this->campaign->name)
            ->line('الجهاز: '.$this->entity->name)
            ->action('بدء التقييم',config('app.react_login'))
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
