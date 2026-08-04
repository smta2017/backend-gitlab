<?php

namespace App\Notifications;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Enums\DurationUnit as DurationUnitEnum;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\App;

/**
 * @property Campaign $campaign
 * @property Entity $entity
 */
class EUAssignedPillars extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($campaign, $entity, $pillars)
    {
    	$this->campaign = $campaign;
        $this->pillars = $pillars;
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
     * @return MailMessage
     */
    public function toMail(mixed $notifiable): MailMessage
    {
    	$locale = App::getLocale();
	    App::setLocale('ar');

	    if(!empty($this->pillars)){
	    	$pillars = [];
	    	foreach ($this->pillars as $pillar){
			    $pillars[] = $pillar->name;
		    }

	    	$entity = $this->entity;

            /** @var Campaign|null $campaignEntity */
            $campaignEntity = $this->campaign->entities()->where('entity_id', $entity->id)->first();
            //set default to campaign values.
            $campaignDuration = $this->campaign->self_assessment_duration;
            $campaignStartDate = Carbon::parse($this->campaign->start_date);

            if ($this->campaign->self_assessment_duration_unit === DurationUnitEnum::WEEKS) {
                $campaignDurationEndDate = $campaignStartDate->addWeeks($campaignDuration);
            } else {
                $campaignDurationEndDate = $campaignStartDate->addDays($campaignDuration);
            }

            //Get campaign entity value if available.
            if($campaignEntity->self_assessment_duration) {
                $campaignDuration = $campaignEntity->self_assessment_duration;
                $campaignStartDate = Carbon::parse($campaignEntity->start_date);

                if ($campaignEntity->self_assessment_duration_unit === DurationUnitEnum::WEEKS) {
                    $campaignDurationEndDate = $campaignStartDate->addWeeks($campaignDuration);
                } else {
                    $campaignDurationEndDate = $campaignStartDate->addDays($campaignDuration);
                }
            }

            $self_duration_end_date = $campaignDurationEndDate->subDay();

		    $message = (new MailMessage)
			    ->subject('تخصيص مجالات التقييم'.' | '.config('app.name'))
			    ->line("السلام عليكم ورحمة الله وبركاته")
			    ->greeting('سعادة '.$notifiable->first_name." ". $notifiable->last_name ." سلمه الله / سلمها الله ")
                ->line('تم اختياركم من قبل منسق الجهاز ('.$entity->entityCoordinator->first_name.' '.$entity->entityCoordinator->last_name.') للقيام بعملية تقييم المجالات التالية "'.implode(' و ', $pillars).'" .')
                ->line('ويمكنكم الآن البدء بعملية التقييم من خلال الضغط على الرابط أدناه،')
                ->line('للتنويه: كما نود التنويه ان تاريخ بدء التقييم هو: '.$this->campaign->start_date->format('Y-m-d').' وتاريخ انتهاء التقييم هو: '.$self_duration_end_date->format('Y-m-d'))
			    ->action('بدء التقييم',config('app.react_login'))
                ->line('وتقبلوا خالص التحية والتقدير')
                ->line( config('app.name') )
			    ->salutation(' --- ');
	    }

	    App::setLocale($locale);

	    return $message;
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable): array
    {
        return [
            //
        ];
    }
}
