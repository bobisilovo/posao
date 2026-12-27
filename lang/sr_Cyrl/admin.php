<?php

return [
    'navigation' => [
        'group' => 'Управљање',
    ],

    'roles' => [
        'super_admin' => 'Супер администратор',
        'admin' => 'Администратор',
        'director' => 'Директор',
        'employee' => 'Запослени',
        'user' => 'Корисник',
    ],

    'users' => [
        'singular' => 'Корисник',
        'plural' => 'Корисници',
        'sections' => [
            'account' => 'Лични подаци',
            'access' => 'Приступ и улога',
            'password' => 'Лозинка',
        ],
        'fields' => [
            'first_name' => 'Име',
            'last_name' => 'Презиме',
            'email' => 'Е-пошта',
            'phone' => 'Телефон',
            'address' => 'Адреса',
            'role' => 'Улога',
            'institution' => 'Фирма',
            'institution_placeholder' => 'Без фирме (није обавезно)',
            'password' => 'Лозинка',
            'password_confirmation' => 'Потврда лозинке',
            'password_hint' => 'Оставите празно ако не желите да промените лозинку.',
            'created_at' => 'Креиран',
        ],
        'helpers' => [
            'role_self' => 'Не можете да промените сопствену улогу.',
            'institution_auto' => 'Налог ће бити повезан са вашом фирмом.',
        ],
        'actions' => [
            'create' => 'Додај корисника',
        ],
        'pages' => [
            'create' => 'Додај корисника',
        ],
        'filters' => [
            'role' => 'Улога',
        ],
        'errors' => [
            'cannot_change_own_role' => 'Не можете да промените сопствену улогу.',
            'role_not_allowed' => 'Немате дозволу да доделите изабрану улогу.',
            'institution_not_found' => 'Изабрана фирма не постоји.',
            'actor_without_institution' => 'Ваш налог није повезан са фирмом.',
        ],
    ],

    'institutions' => [
        'singular' => 'Фирма',
        'plural' => 'Фирме',
        'sections' => [
            'details' => 'Подаци о фирми',
        ],
        'fields' => [
            'name' => 'Назив',
            'address' => 'Адреса',
            'phone' => 'Телефон',
            'email' => 'Е-пошта',
            'users_count' => 'Број корисника',
        ],
        'actions' => [
            'create' => 'Додај фирму',
        ],
        'pages' => [
            'create' => 'Додај фирму',
        ],
    ],

    'work_sessions' => [
        'singular' => 'Долазак',
        'plural' => 'Доласци',
        'sections' => [
            'employee' => 'Запослени',
            'arrival' => 'Долазак',
            'location' => 'Локација',
            'review' => 'Потврда',
        ],
        'fields' => [
            'employee' => 'Запослени',
            'institution' => 'Фирма',
            'approval_status' => 'Статус',
            'activity_status' => 'Активност',
            'arrived_at' => 'Време доласка',
            'finished_at' => 'Време завршетка',
            'arrived_with' => 'Са ким је дошао',
            'elapsed' => 'Протекло време',
            'detected_location' => 'Детектована локација',
            'location' => 'Евидентирана локација',
            'location_accuracy' => 'Тачност локације',
            'location_adjustment' => 'Корекција локације',
            'manual_address' => 'Ручно унета адреса',
            'manual_house_number' => 'Број',
            'approved_by' => 'Потврдио',
            'approved_at' => 'Време потврде',
            'rejected_by' => 'Одбио',
            'rejected_at' => 'Време одбијања',
            'rejection_reason' => 'Разлог одбијања',
        ],
        'statuses' => [
            'pending' => 'На чекању',
            'approved' => 'Потврђен',
            'rejected' => 'Одбијен',
        ],
        'cards' => [
            'all' => 'Сви доласци',
            'aria_label' => 'Филтрирај доласке по статусу',
        ],
        'activities' => [
            'working' => 'На послу',
            'on_break' => 'На паузи',
            'on_errand' => 'У набавци',
            'finished' => 'Завршио',
        ],
        'alone' => 'Сам',
        'location_adjusted_values' => 'Улица: :streets, број: :numbers',
        'location_exact' => 'Тачна локација',
        'manual_location' => 'Ручни унос локације',
        'filters' => [
            'approval_status' => 'Статус',
            'activity_status' => 'Активност',
            'institution' => 'Фирма',
        ],
        'actions' => [
            'approve' => 'Потврди',
            'approve_heading' => 'Потврди долазак',
            'approve_description' => 'Потврдом се долазак евидентира као прихваћен.',
            'reject' => 'Одбиј',
            'reject_heading' => 'Одбиј долазак',
            'reject_description' => 'Запослени ће видети разлог одбијања.',
        ],
        'notifications' => [
            'approved' => 'Долазак је потврђен.',
            'rejected' => 'Долазак је одбијен.',
        ],
        'errors' => [
            'not_pending' => 'Долазак више није могуће мењати.',
            'reason_required' => 'Унесите разлог одбијања.',
        ],
    ],

    'stats' => [
        'users' => 'Укупан број налога',
        'staff' => 'Запослени и администрација',
        'institutions' => 'Фирме',
        'pending_arrivals' => 'Доласци који чекају потврду',
    ],

    'user_menu' => [
        'profile' => 'Мој профил',
    ],
];
