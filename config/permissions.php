<?php

/*
|--------------------------------------------------------------------------
| Admin panel sections and the actions each one has
|--------------------------------------------------------------------------
|
| The role form shows one row per section and one tick box per action.
| A "-" in the form means that action does not exist for that section.
|
| A section is tied to code (a controller and its routes: ->middleware('admin.can:cities,view')),
| so a new section is added HERE when a new module is built.
|
| Actions:  view = see lists and pages     create = add new     update = edit     delete = remove
|
| The dashboard and "My profile" are open to every admin, so they are not listed.
| A Super Admin role can do everything and is not limited by this list.
|
*/

return [

    'actions' => [
        'view' => 'View',
        'create' => 'Create',
        'update' => 'Update',
        'delete' => 'Delete',
    ],

    'sections' => [
        'users' => [
            'label' => 'Users',
            'actions' => ['view', 'delete'],
            'hints' => ['delete' => 'Deletes the user with reviews and photos. Blocked while the user has active bookings.'],
        ],
        'cities' => [
            'label' => 'Cities',
            'actions' => ['view', 'create', 'update', 'delete'],
        ],
        'hotels' => [
            'label' => 'Hotels',
            'actions' => ['view', 'create', 'update', 'delete'],
            'hints' => [
                'update' => 'Also adds, edits and deletes the rooms of the hotel.',
                'delete' => 'Blocked while the hotel has bookings (hide it instead).',
            ],
        ],
        'reviews' => [
            'label' => 'Reviews',
            'actions' => ['view', 'delete'],
        ],
        'airports' => [
            'label' => 'Airports',
            'actions' => ['view', 'create', 'update', 'delete'],
            'hints' => ['delete' => 'Move to trash, restore and delete permanently.'],
        ],
        'flights' => [
            'label' => 'Flights',
            'actions' => ['view', 'create', 'update', 'delete'],
            'hints' => ['delete' => 'Move to trash, restore and delete permanently.'],
        ],
        'bookings' => [
            'label' => 'Bookings',
            'actions' => ['view', 'update', 'delete'],
            'hints' => [
                'update' => 'Cancel bookings (the customer gets a full refund).',
                'delete' => 'Move to trash, restore and delete permanently. Only cancelled bookings or bookings of flights that already left.',
            ],
        ],
        'hotel_bookings' => [
            'label' => 'Hotel bookings',
            'actions' => ['view', 'update', 'delete'],
            'hints' => [
                'update' => 'Cancel hotel bookings (the customer gets a full refund).',
                'delete' => 'Move to trash, restore and delete permanently. Only cancelled bookings or stays that are over.',
            ],
        ],
        'staff' => [
            'label' => 'Staff',
            'actions' => ['view', 'create', 'update', 'delete'],
        ],
        'roles' => [
            'label' => 'Roles',
            'actions' => ['view', 'create', 'update', 'delete'],
        ],
    ],

];
