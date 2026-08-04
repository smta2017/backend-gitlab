<?php

namespace App;

use App\Entities\Campaign;
use App\Entities\Entity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignEntity extends Model
{
    use HasFactory;

    const OLD_CAMPAIGN = '2025-03-20';

    protected $table = 'campaign_entity';
    // public $timestamps = false;

    public function campaign()
    {
        return $this->belongsTo(Campaign::class, 'campaign_id', 'id');
    }
    public function entity()
    {
        return $this->belongsTo(Entity::class, 'entity_id', 'id');
    }

}
