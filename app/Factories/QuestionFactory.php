<?php

namespace App\Factories;

use App\Entities\Question;
use App\Helpers\DataHelper;
use App\Repositories\QuestionRepository;

/**
 * Class QuestionFactory.
 *
 * @package namespace App\Factories;
 */
class QuestionFactory implements QuestionFactoryInterface
{
	public function __construct(QuestionRepository $questions)
	{
		$this->questions = $questions;
	}

	public function create(array $attributes = []) : Question
	{
		$allowedKeys = [
            "title:en",
            "title:ar",
            "question_text:en",
            "question_text:ar",
            "description:en",
            "description:ar",
            "current2:en",
            "current2:ar",
            "current3:en",
            "current3:ar",
            "current4:en",
            "current4:ar",
            "current5:en",
            "current5:ar",
            "future3:en",
            "future3:ar",
            "future4:en",
            "future4:ar",
            "future5:en",
            "future5:ar",
            "future6:en",
            "future6:ar",
			"weight",
			"code",
			'added_by',
			'section_id'
		];
        if(array_key_exists('question:ar', $attributes)){
            $attributes['question_text:ar'] = $attributes['question:ar'];
        }
        if(array_key_exists('question:en', $attributes)){
            $attributes['question_text:en'] = $attributes['question:en'];
        }
		$args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
		return $this->questions->create( $args );
	}
}
