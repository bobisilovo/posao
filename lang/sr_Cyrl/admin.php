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
            'institution' => 'Институција',
            'institution_placeholder' => 'Без институције (није обавезно)',
            'password' => 'Лозинка',
            'password_confirmation' => 'Потврда лозинке',
            'password_hint' => 'Оставите празно ако не желите да промените лозинку.',
            'created_at' => 'Креиран',
        ],
        'helpers' => [
            'role_self' => 'Не можете да промените сопствену улогу.',
            'institution_auto' => 'Налог ће бити повезан са вашом институцијом.',
        ],
        'filters' => [
            'role' => 'Улога',
        ],
        'errors' => [
            'cannot_change_own_role' => 'Не можете да промените сопствену улогу.',
            'role_not_allowed' => 'Немате дозволу да доделите изабрану улогу.',
            'institution_not_found' => 'Изабрана институција не постоји.',
            'actor_without_institution' => 'Ваш налог није повезан са институцијом.',
        ],
    ],

    'institutions' => [
        'singular' => 'Институција',
        'plural' => 'Институције',
        'sections' => [
            'details' => 'Подаци о институцији',
        ],
        'fields' => [
            'name' => 'Назив',
            'address' => 'Адреса',
            'phone' => 'Телефон',
            'email' => 'Е-пошта',
            'users_count' => 'Број корисника',
        ],
    ],

    'stats' => [
        'users' => 'Укупан број налога',
        'staff' => 'Запослени и администрација',
        'institutions' => 'Институције',
    ],

    'user_menu' => [
        'profile' => 'Мој профил',
    ],
];
