<?php

namespace App\Notifications;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Enums\DurationUnit as DurationUnitEnum;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\App;

class CreateCampaign extends Notification
{
    use Queueable;

    private Campaign $campaign;
    private Entity $entity;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($campaign, $entity)
    {
        $this->campaign = $campaign;
        $this->entity = $entity;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param mixed $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        App::setLocale('ar');

        $campaignStartDate = Carbon::parse($this->campaign->start_date);
        $campaignDuration = $this->campaign->self_assessment_duration;
        if ($this->campaign->self_assessment_duration_unit === DurationUnitEnum::WEEKS) {
            $campaignDurationEndDate = $campaignStartDate->addWeeks($campaignDuration);
        } else {
            $campaignDurationEndDate = $campaignStartDate->addDays($campaignDuration);
        }

        $self_duration_end_date = $campaignDurationEndDate->subDay();

        return (new MailMessage)
            ->subject('إضافة تقييم جديد' . ' | ' . config('app.name'))
            ->greeting('سعادة ' . $notifiable->first_name . " " . $notifiable->last_name . " سلمه الله / سلمها الله ")
            ->line("السلام عليكم ورحمة الله وبركاته")
            ->line("تمت إضافتكم إلى دورة جديدة ضمن خدمة " . config('app.name'))
            ->line('ويمكنكم الآن البدء بعملية التقييم، كما نود التنويه بأن تاريخ بدء التقييم هو: ' . $this->campaign->start_date->format('Y-m-d') . ' وتاريخ انتهاء التقييم هو: ' . $self_duration_end_date->format('Y-m-d'))
            ->line('في حال وجود أي استفسارات نرجو التواصل مع')
            ->line(config('mail.from.address'))
            ->action('بدء التقييم', config('app.react_login') . 'campaign/' . $this->campaign->id . '/assessment/' . $this->campaign->assessment->id . '/entity/' . $this->entity->id)
            ->line('وتقبلوا خالص التحية والتقدير')
            ->line(config('app.name'))
            ->salutation(' --- ')
            ->bcc(config('mail.bcc'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
