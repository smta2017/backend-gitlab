<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use App;
use App\Enums\LogType;

/**
 * Class Logs.
 *
 * @package namespace App\Entities;
 */
class Logs extends Model implements Transformable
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
        'user_id',
        'actor_name',
        'actor_email',
        'action_name',
    ];

    protected $casts = [
        'deleted_at' => 'datetime'
    ];

    protected $hidden = [
        'deleted_at',
    ];

    public $finished;

    public function parameters()
    {
        return $this->hasMany(LogsParameters::class, 'log_id', 'id');
    }


    public function getMessageEnAttribute()
    {
        $parameters = $this->parameters;
        $all = [];
        if (($parameters)->isNotEmpty()) {
            foreach ($parameters as $parameter) {
                $all[$parameter->parameter_name] = $parameter->parameter_value;
            }
        }

        $action_name = $this->action_name;

        if (isset($all[LogType::campaign_at_last])) {
            $action_name .= "_finished";
        }

        return trans("logs.actions." . $action_name . ".message", $all, "en");
    }

    public function getMessageArAttribute()
    {
        $parameters = $this->parameters;
        $all = [];
        if (($parameters)->isNotEmpty()) {
            foreach ($parameters as $parameter) {
                $all[$parameter->parameter_name] = $parameter->parameter_value;
            }
        }

        $action_name = $this->action_name;

        if (isset($all[LogType::campaign_at_last])) {
            $action_name .= "_finished";
        }

        return trans("logs.actions." . $action_name . ".message", $all, "ar");
    }

}
