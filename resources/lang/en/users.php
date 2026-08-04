<?php
return [
	'listing' => [
		'success' => 'List of users',
		'failed' => 'Error occurred listing users'
	],
	'creation' => [
		'success' => 'User added successfully',
		'failed' => 'Error occurred creating user',
		'noentity' => 'No entity is assigned to your account.'
	],
	'edit' => [
		'success' => 'user edited successfully',
		'failed' => 'Error occurred while editing user'
	],
	'delete' => [
		'success' => 'Deleted Successfully',
		'failed' => 'Error while deleting user'
	],
	'view' => [
		'success' => 'user details!',
		'failed' => 'Error while getting user details'
	],
	'campaigns' => [
		'success' => 'List of user campaigns',
		'failed' => 'Error occurred listing user campaigns'
	],
	'revoke' => [
		'success' => 'User Revoked Successfully',
		'failed' => 'Error while revoking user',
        'errors' => [
			'assigned' => "You can't revoke this user as he is assigned on active campaign.",
			'current' => "You can't revoke yourself",
			'SA' => "You can't revoke System Admin",
			'EC' => "you can't revoke Entity Coordinator"
        ]
	],
	'activated' =>[
		'success' => 'User Activated Successfully',
		'failed' => 'Error while activating user',
	],
	'assignAdvisor'=> [
		'notAdvisor' => "Can't assign this user as he is not entity advisor"
	]
];