<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntitiesLookup extends Model
{
    use HasFactory;

	protected $table = "AIP_ENT";

    protected $connection = 'mysql_lookup';

}
