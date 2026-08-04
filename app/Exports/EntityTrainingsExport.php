<?php
namespace App\Exports;


use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;


class EntityTrainingsExport implements FromView
{
    use Exportable;

    protected $trainingService, $entity_id;

    public function __construct($trainingService, $entity_id)
    {
        $this->trainingService = $trainingService;
        $this->entity_id = $entity_id;
    }

    /**
     * @return array
     */
    public function view():View
    {
        $trainings = $this->trainingService->getEntitytrainings($this->entity_id, ['paginate' => false]);

        return view('exports.entity_trainings', compact('trainings'));
    }
}