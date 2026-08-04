<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;

class SurveyEmail extends Notification
{
    use Queueable;

    public $campaignId ;
    public $entityId ;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($campaignId , $entityId)
    {
        $this->campaignId = $campaignId ;
        $this->entityId = $entityId ;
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
            ->subject('استبيان مستوى خدمة التقييم الذاتي لممارسات إدارة الأداء للأجهزة العامة')
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ");

            $message->line('نشكر لكم تعاونكم وحرصكم في إكمال التقييم الذاتي الخاص بجهتكم بنجاح و ندعوكم كرماً بالضغط على الرابط ادناه لتقييم الخدمة بما تتضمن من عناصر معنية بمحتوى التقييم. إجراءات التعريف، اجراء التقييم، مخرجات التقييم ومستوى الرضا العام لتقييم الممارسات وذلك بهدف حصرها ودراستها بما يتناسب مع نموذج العمل وطبيعة عمل الأجهزة الحكومية.
')
                ->action("بدء الاستبيان", env('FRONT_URL') .'campaigns/' . $this->campaignId . '/entity/' . $this->entityId . '/survey') ;


        $message->line('في حالة وجود أي استفسارات نرجو التواصل مع')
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
