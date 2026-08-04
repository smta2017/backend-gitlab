<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;

class ECSubmitAssessment extends Notification
{
    use Queueable;

    public $url = "";

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($url = "")
    {
        $this->url = $url;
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
            ->subject('التقرير الذاتي لمستوى نضج الأجهزة العامة في إدارة وقياس الأداء')
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ");

        if(empty($this->url)){
            $message->line(' يرجى العلم بأنه قد تم استكمال التقييم الذاتي بنجاح.');
        }else{
            $url = $this->filterUrlDependOnEnv($this->url);
            $message->line('نشكر لكم تعاونكم وحرصكم في إكمال التقييم الذاتي الخاص بجهتكم بنجاح ويمكنكم إصدار تقرير التقييم الذاتي الخاص بكم بالضغط على الرابط ادناه.')
                ->action("تحميل التقرير", $url);
        }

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


    public function filterUrlDependOnEnv($url){
        if (env('APP_ENV') == 'production') {
            // this is used to fix links in the email by replacing the ip with the domain
            //  $url = str_replace('10.110.128.17', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http', 'https', $url);
            $url = str_replace('ma.adaa.gov.sa', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://localhost:9090', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('127.0.0.1:9090', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('127.0.0.1', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('localhost', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', 'ma.adaa.gov.sa', $url);
            $url = str_replace('ma-be.adaa.gov.sa', 'ma.adaa.gov.sa', $url);

        }elseif (env('APP_ENV') == 'staging'){
            // this is used to fix links in the email by replacing the ip with the domain
            //  $url = str_replace('10.110.128.17', 'ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http', 'https', $url);
            $url = str_replace('10.110.119.42', 'ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://localhost:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('127.0.0.1:9090', 'ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('127.0.0.1', 'ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('localhost', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', '10.110.119.42', $url);
            $url = str_replace('10.110.119.42', '10.110.119.42', $url);

        }elseif (env('APP_ENV') == 'development'){
            // this is used to fix links in the email by replacing the ip with the domain
            //  $url = str_replace('10.110.128.17', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http', 'https', $url);
            $url = str_replace('10.110.87.19', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://localhost:9090', 'https://ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1', 'https://ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('127.0.0.1:9090', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('127.0.0.1', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('localhost', 'https://ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', '10.110.87.19', $url);
            $url = str_replace('10.110.119.42', '10.110.87.19', $url);

        }else{

        }

        return $url;
    }
}
