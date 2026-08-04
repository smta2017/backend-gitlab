<?php
namespace App\Factories;

use App\Entities\Entity;
use Illuminate\Database\Eloquent\Model;

/**
 * Interface FactoryInterface
 * @package namespace App\Factories;
 */
interface FactoryInterface
{

    /**
     * Create new Entity
     *
     * @param array $attributes
     *
     * @return Model
     */
    public function create(array $attributes = []): Model;
}
