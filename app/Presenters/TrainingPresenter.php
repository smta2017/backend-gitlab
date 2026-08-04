<?php

namespace App\Presenters;

use App\Transformers\TrainingTransformer;
use Prettus\Repository\Presenter\FractalPresenter;

/**
 * Class TrainingPresenter.
 *
 * @package namespace App\Presenters;
 */
class TrainingPresenter extends FractalPresenter
{
    /**
     * Transformer
     *
     * @return \League\Fractal\TransformerAbstract
     */
    public function getTransformer()
    {
        return new TrainingTransformer();
    }
}
