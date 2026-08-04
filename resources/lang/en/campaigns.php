<?php

return [
	'listing' => [
		'success' => 'List of campaigns',
		'failed' => 'Error occurred listing campaigns'
	],
	'creation' => [
		'success' => 'Campaign added successfully',
		'failed' => 'Error occurred creating campaign',
		'duplications_ar' => 'Arabic campaign name is added before',
		'duplications_en' => 'English campaign name is added before'
	],
	'view' => [
		'success' => 'Campaign details',
		'failed' => 'Error occurred getting campaign details'
	],
	'delete' => [
		'success' => 'Deleted Successfully',
		'failed' => 'Error while deleting campaign'
	],
	'entities'=> [
		'success' => 'List of entities assigned to campaign',
		'failed' => 'Error occurred getting entities assigned to this campaign'
	],
	'assignentities'=> [
		'success' => 'entities assigned to campaign',
		'failed' => 'Error occurred assigning entities to this campaign'
	],
	'assignassessors'=> [
		'success' => 'assessors assigned to campaign',
		'failed' => 'Error occurred assigning assessors to this campaign'
	],
	'deassignentities'=> [
		'success' => 'Entity removed from campaign',
		'failed' => 'Error occurred removing entities from this campaign'
	],
	'extendduration'=> [
		'success' => 'Self assessment duration extended successfully',
		'failed' => 'Error occurred extending self assessment duration for entity in campaign'
	],
	'pillars' => [
		'success' => 'List of campaign pillars',
		'failed' => 'Error occurred listing campaign pillars'
	],
	'entityusers' => [
		'success' => 'List of campaign entity users',
		'failed' => 'Error occurred listing campaign entity users',
		'attach' => [
			'success' => 'campaign entity users assigned to pillars successfully!',
			'failed' => 'Error occurred while assigning entity users to pillars'
		],
		'deattach' => [
			'success' => 'campaign entity users deassigned from pillars successfully!',
			'failed' => 'Error occurred while deassigning entity users from pillars'
		],
		'reminder' => [
			'success' => 'Reminder sent successfully.'
		]
	],

    'skipadvisor' => [
        'failed' =>[
            'stage' => 'This entity must be in stage of Advisor to be skipped!'
        ]
    ],
    'extendselfduration' => [
        'exceedcampaignenddate' => 'You exceeded campaign end date.',
        'notbeforetoday' => 'You must choose date after today.',
        'selfsubmitted' => 'Self assessment submitted before'
    ]
];