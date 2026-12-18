<?php

return [
    'navigation' => [
        'group' => 'Management',
    ],

    'roles' => [
        'super_admin' => 'Super admin',
        'admin' => 'Administrator',
        'director' => 'Director',
        'employee' => 'Employee',
        'user' => 'User',
    ],

    'users' => [
        'singular' => 'User',
        'plural' => 'Users',
        'sections' => [
            'account' => 'Personal information',
            'access' => 'Access and role',
            'password' => 'Password',
        ],
        'fields' => [
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'email' => 'Email',
            'phone' => 'Phone',
            'address' => 'Address',
            'role' => 'Role',
            'institution' => 'Institution',
            'institution_placeholder' => 'No institution (optional)',
            'password' => 'Password',
            'password_confirmation' => 'Confirm password',
            'password_hint' => 'Leave blank to keep the current password.',
            'created_at' => 'Created',
        ],
        'helpers' => [
            'role_self' => 'You cannot change your own role.',
            'institution_auto' => 'The account will be linked to your institution.',
        ],
        'filters' => [
            'role' => 'Role',
        ],
        'errors' => [
            'cannot_change_own_role' => 'You cannot change your own role.',
            'role_not_allowed' => 'You are not allowed to assign the selected role.',
            'institution_not_found' => 'The selected institution does not exist.',
            'actor_without_institution' => 'Your account is not linked to an institution.',
        ],
    ],

    'institutions' => [
        'singular' => 'Institution',
        'plural' => 'Institutions',
        'sections' => [
            'details' => 'Institution details',
        ],
        'fields' => [
            'name' => 'Name',
            'address' => 'Address',
            'phone' => 'Phone',
            'email' => 'Email',
            'users_count' => 'Users count',
        ],
    ],

    'stats' => [
        'users' => 'Total accounts',
        'staff' => 'Staff and administration',
        'institutions' => 'Institutions',
    ],

    'user_menu' => [
        'profile' => 'My profile',
    ],
];
