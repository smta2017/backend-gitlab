<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class EvidenceEntryFile.
 *
 * @package namespace App\Entities;
 */
class EvidenceEntryFile extends Model implements Transformable
{
	use TransformableTrait;

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ['file_uploaded', 'evidence_entry_id', 'added_by', 'rate_type'];

	/**
	 * The attributes that should be hidden for arrays.
	 *
	 * @var array
	 */
	protected $hidden = [];

	protected $appends = [
		'file_url'
	];

	public function getFileUrlAttribute()
	{
		$appUrl = env("APP_URL"); // Get APP_URL from .env, default to http://localhost
		$filePath = route('getEvidenceFile', $this->file_uploaded);
		$fileUrl = str_replace(url('/'), $appUrl, $filePath);

		return $fileUrl;
	}

	/**
	 * Get the evidenceEntry that owns the evidencefile.
	 */
	public function evidenceEntry()
	{
		return $this->belongsTo(EvidenceEntry::class);
	}
}
