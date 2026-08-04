<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\EvidenceEntryRepository;
use App\Entities\EvidenceEntry;
use App\Validators\EvidenceEntryValidator;

/**
 * Class EvidenceEntryRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EvidenceEntryRepositoryEloquent extends BaseRepository implements EvidenceEntryRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return EvidenceEntry::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
