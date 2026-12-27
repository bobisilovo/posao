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
            'institution' => 'Company',
            'institution_placeholder' => 'No company (optional)',
            'password' => 'Password',
            'password_confirmation' => 'Confirm password',
            'password_hint' => 'Leave blank to keep the current password.',
            'created_at' => 'Created',
        ],
        'helpers' => [
            'role_self' => 'You cannot change your own role.',
            'institution_auto' => 'The account will be linked to your company.',
        ],
        'actions' => [
            'create' => 'Add user',
        ],
        'pages' => [
            'create' => 'Add user',
        ],
        'filters' => [
            'role' => 'Role',
        ],
        'errors' => [
            'cannot_change_own_role' => 'You cannot change your own role.',
            'role_not_allowed' => 'You are not allowed to assign the selected role.',
            'institution_not_found' => 'The selected company does not exist.',
            'actor_without_institution' => 'Your account is not linked to a company.',
        ],
    ],

    'institutions' => [
        'singular' => 'Company',
        'plural' => 'Companies',
        'sections' => [
            'details' => 'Company details',
        ],
        'fields' => [
            'name' => 'Name',
            'address' => 'Address',
            'phone' => 'Phone',
            'email' => 'Email',
            'users_count' => 'Users count',
        ],
        'actions' => [
            'create' => 'Add company',
        ],
        'pages' => [
            'create' => 'Add company',
        ],
    ],

    'work_sessions' => [
        'singular' => 'Arrival',
        'plural' => 'Arrivals',
        'sections' => [
            'employee' => 'Employee',
            'arrival' => 'Arrival',
            'location' => 'Location',
            'review' => 'Approval',
        ],
        'fields' => [
            'employee' => 'Employee',
            'institution' => 'Company',
            'approval_status' => 'Status',
            'activity_status' => 'Activity',
            'arrived_at' => 'Arrival time',
            'finished_at' => 'Finish time',
            'arrived_with' => 'Arrived with',
            'elapsed' => 'Elapsed time',
            'detected_location' => 'Detected location',
            'location' => 'Recorded location',
            'location_accuracy' => 'Location accuracy',
            'location_adjustment' => 'Location adjustment',
            'manual_address' => 'Manually entered address',
            'manual_house_number' => 'House number',
            'approved_by' => 'Approved by',
            'approved_at' => 'Approved at',
            'rejected_by' => 'Rejected by',
            'rejected_at' => 'Rejected at',
            'rejection_reason' => 'Reason for rejection',
        ],
        'statuses' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ],
        'cards' => [
            'all' => 'All arrivals',
            'aria_label' => 'Filter arrivals by status',
        ],
        'activities' => [
            'working' => 'Working',
            'on_break' => 'On break',
            'on_errand' => 'On errand',
            'finished' => 'Finished',
        ],
        'alone' => 'Alone',
        'location_adjusted_values' => 'Street: :streets, number: :numbers',
        'location_exact' => 'Exact location',
        'manual_location' => 'Manual location entry',
        'filters' => [
            'approval_status' => 'Status',
            'activity_status' => 'Activity',
            'institution' => 'Company',
        ],
        'actions' => [
            'approve' => 'Approve',
            'approve_heading' => 'Approve arrival',
            'approve_description' => 'The arrival will be recorded as approved.',
            'reject' => 'Reject',
            'reject_heading' => 'Reject arrival',
            'reject_description' => 'The employee will see the reason for rejection.',
        ],
        'notifications' => [
            'approved' => 'Arrival approved.',
            'rejected' => 'Arrival rejected.',
        ],
        'errors' => [
            'not_pending' => 'This arrival can no longer be changed.',
            'reason_required' => 'Enter a reason for rejection.',
        ],
    ],

    'stats' => [
        'users' => 'Total accounts',
        'staff' => 'Staff and administration',
        'institutions' => 'Companies',
        'pending_arrivals' => 'Arrivals pending approval',
    ],

    'user_menu' => [
        'profile' => 'My profile',
    ],
];
