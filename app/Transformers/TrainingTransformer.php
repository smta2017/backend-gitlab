<?php

namespace App\Transformers;

use League\Fractal\TransformerAbstract;
use App\Entities\Training;

/**
 * Class TrainingTransformer.
 *
 * @package namespace App\Transformers;
 */
class TrainingTransformer extends TransformerAbstract
{
    /**
     * Transform the Training entity.
     *
     * @param \App\Entities\Training $model
     *
     * @return array
     */
    public function transform(Training $model)
    {
        return [
            'id'         => (int) $model->id,

            /* place your other model properties here */

            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at
        ];
    }
}
