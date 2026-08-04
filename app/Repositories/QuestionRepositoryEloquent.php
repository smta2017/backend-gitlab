<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\QuestionRepository;
use App\Entities\Question;

/**
 * Class QuestionRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class QuestionRepositoryEloquent extends BaseRepository implements QuestionRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Question::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    public function getUserProgress(int $user_id, int $campaign_id, int $entity_id){
        $stats = DB::table('questions')
            ->join('sections', 'questions.section_id', '=', 'sections.id')
            ->join('campaign_user', 'sections.pillar_id', '=', 'campaign_user.pillar_id')
            ->leftJoin('ratings', function ($join) {
                $join->on('questions.id', '=', 'ratings.question_id')
                    ->on('ratings.campaign_id', '=', 'campaign_user.campaign_id')
                    ->on('ratings.entity_id', '=', 'campaign_user.entity_id');
            })
            ->where('campaign_user.user_id', $user_id)
            ->where('campaign_user.campaign_id', $campaign_id)
            ->where('campaign_user.entity_id', $entity_id)
            ->selectRaw('COUNT(questions.id) as questions_total')
            ->selectRaw('COUNT(CASE WHEN ratings.score != 0 THEN ratings.id END) as ratings_total')
            ->first();

        if (!$stats || $stats->questions_total == 0) {
            return 0;
        }

        return ($stats->ratings_total / $stats->questions_total) * 100;
    }
    
}
