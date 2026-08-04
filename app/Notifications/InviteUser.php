<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App;

class InviteUser extends Notification
{
    use Queueable;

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
	    App::setLocale('ar');

	    return (new MailMessage)
		    ->subject('تسجيل مستخدم جديد '.' | '.config('app.name'))
		    ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
		    ->line("السلام عليكم ورحمة الله وبركاته")
		    ->line('تم تسجيلكم كـ ( '.$notifiable->role->name.' ) في منصة " تقييم ممارسات إدارة الأداء  ".')
		    ->line('نأمل منكم الدخول على الرابط أدناه لتفعيل البريد الإلكتروني وإنشاء كلمة المرور')
		    ->action('تفعيل البريد الإلكتروني', config('app.reset_password_url').$this->token."?email=".$notifiable->email)
		    ->line( ($notifiable->notes) ? 'ملاحظات: <br>'.nl2br($notifiable->notes) : '' )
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
