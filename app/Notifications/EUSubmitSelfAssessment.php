<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Entities\User;
use App\Entities\Campaign;
use Illuminate\Support\Facades\App;

class EUSubmitSelfAssessment extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(User $entityUser, Campaign $campaign)
    {
        $this->entityUser = $entityUser;
        $this->campaign = $campaign;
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
     * @return MailMessage
     */
    public function toMail($notifiable)
    {
	    $locale = App::getLocale();
	    App::setLocale('ar');

		$pillars = $this->entityUser->pillars($this->campaign->id)->get();

		if($pillars){
			$allpillars = [];
			foreach ($pillars as $pillar){
				$allpillars[] = $pillar->name;
			}

			$message = (new MailMessage)
				->subject('تسليم أحد المجالات من مستخدم الجهاز'.' | '.config('app.name'))
				->line("السلام عليكم ورحمة الله وبركاته")
				->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
				->line('نفيدكم بأن ('.$this->entityUser->first_name.' '.$this->entityUser->last_name.') قد استكمل تقييم ('.implode(' و ', $allpillars).') المخصص له.')
                ->line('وتقبلوا خالص التحية والتقدير')
                ->line( config('app.name') )
                ->salutation(' --- ')
                ->bcc(config('mail.bcc'));


            App::setLocale($locale);

			return $message;
		}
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
