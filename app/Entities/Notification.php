<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Log;
use App;
use App\Enums\LogType;

/**
 * Class Logs.
 *
 * @package namespace App\Entities;
 */
class Notification extends Model implements Transformable
{
    use TransformableTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     *
     *
     */
    protected $appends = ["message_en", "message_ar"];

    protected $fillable = [
        'campaign_id',
        'entity_id',
        'user_id',
        'role_id',
        'type'
    ];

    public function getMessageEnAttribute()
    {

        $data = [
            'campaign' => isset($this->campaign) ?$this->campaign->translate('en')->name: "",
            'entity' => isset($this->entity) ? $this->entity->translate('en')->name: "",
            'user' => isset($this->user) ? ($this->user->first_name . " " . $this->user->last_name) : "",
        ];

        return trans("notifications.messages." . $this->type, $data, "en");
    }

    public function getMessageArAttribute()
    {
        $data = [
            'campaign' => isset($this->campaign) ?$this->campaign->translate('ar')->name: "",
            'entity' => isset($this->entity) ? $this->entity->translate('ar')->name: "",
            'user' => isset($this->user) ? ($this->user->first_name . " " . $this->user->last_name) : "",
        ];

        return trans("notifications.messages.".$this->type, $data, "ar");
    }

    public function campaign(){
        return $this->belongsTo(Campaign::class);
    }

    public function entity(){
        return $this->belongsTo(Entity::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

}
