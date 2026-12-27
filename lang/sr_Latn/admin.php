<?php

return [
    'navigation' => [
        'group' => 'Upravljanje',
    ],

    'roles' => [
        'super_admin' => 'Super administrator',
        'admin' => 'Administrator',
        'director' => 'Direktor',
        'employee' => 'Zaposleni',
        'user' => 'Korisnik',
    ],

    'users' => [
        'singular' => 'Korisnik',
        'plural' => 'Korisnici',
        'sections' => [
            'account' => 'Lični podaci',
            'access' => 'Pristup i uloga',
            'password' => 'Lozinka',
        ],
        'fields' => [
            'first_name' => 'Ime',
            'last_name' => 'Prezime',
            'email' => 'E-pošta',
            'phone' => 'Telefon',
            'address' => 'Adresa',
            'role' => 'Uloga',
            'institution' => 'Firma',
            'institution_placeholder' => 'Bez firme (nije obavezno)',
            'password' => 'Lozinka',
            'password_confirmation' => 'Potvrda lozinke',
            'password_hint' => 'Ostavite prazno ako ne želite da promenite lozinku.',
            'created_at' => 'Kreiran',
        ],
        'helpers' => [
            'role_self' => 'Ne možete da promenite sopstvenu ulogu.',
            'institution_auto' => 'Nalog će biti povezan sa vašom firmom.',
        ],
        'actions' => [
            'create' => 'Dodaj korisnika',
        ],
        'pages' => [
            'create' => 'Dodaj korisnika',
        ],
        'filters' => [
            'role' => 'Uloga',
        ],
        'errors' => [
            'cannot_change_own_role' => 'Ne možete da promenite sopstvenu ulogu.',
            'role_not_allowed' => 'Nemate dozvolu da dodelite izabranu ulogu.',
            'institution_not_found' => 'Izabrana firma ne postoji.',
            'actor_without_institution' => 'Vaš nalog nije povezan sa firmom.',
        ],
    ],

    'institutions' => [
        'singular' => 'Firma',
        'plural' => 'Firme',
        'sections' => [
            'details' => 'Podaci o firmi',
        ],
        'fields' => [
            'name' => 'Naziv',
            'address' => 'Adresa',
            'phone' => 'Telefon',
            'email' => 'E-pošta',
            'users_count' => 'Broj korisnika',
        ],
        'actions' => [
            'create' => 'Dodaj firmu',
        ],
        'pages' => [
            'create' => 'Dodaj firmu',
        ],
    ],

    'work_sessions' => [
        'singular' => 'Dolazak',
        'plural' => 'Dolasci',
        'sections' => [
            'employee' => 'Zaposleni',
            'arrival' => 'Dolazak',
            'location' => 'Lokacija',
            'review' => 'Potvrda',
        ],
        'fields' => [
            'employee' => 'Zaposleni',
            'institution' => 'Firma',
            'approval_status' => 'Status',
            'activity_status' => 'Aktivnost',
            'arrived_at' => 'Vreme dolaska',
            'finished_at' => 'Vreme završetka',
            'arrived_with' => 'Sa kim je došao',
            'elapsed' => 'Proteklo vreme',
            'detected_location' => 'Detektovana lokacija',
            'location' => 'Evidentirana lokacija',
            'location_accuracy' => 'Tačnost lokacije',
            'location_adjustment' => 'Korekcija lokacije',
            'manual_address' => 'Ručno uneta adresa',
            'manual_house_number' => 'Broj',
            'approved_by' => 'Potvrdio',
            'approved_at' => 'Vreme potvrde',
            'rejected_by' => 'Odbio',
            'rejected_at' => 'Vreme odbijanja',
            'rejection_reason' => 'Razlog odbijanja',
        ],
        'statuses' => [
            'pending' => 'Na čekanju',
            'approved' => 'Potvrđen',
            'rejected' => 'Odbijen',
        ],
        'cards' => [
            'all' => 'Svi dolasci',
            'aria_label' => 'Filtriraj dolaske po statusu',
        ],
        'activities' => [
            'working' => 'Na poslu',
            'on_break' => 'Na pauzi',
            'on_errand' => 'U nabavci',
            'finished' => 'Završio',
        ],
        'alone' => 'Sam',
        'location_adjusted_values' => 'Ulica: :streets, broj: :numbers',
        'location_exact' => 'Tačna lokacija',
        'manual_location' => 'Ručni unos lokacije',
        'filters' => [
            'approval_status' => 'Status',
            'activity_status' => 'Aktivnost',
            'institution' => 'Firma',
        ],
        'actions' => [
            'approve' => 'Potvrdi',
            'approve_heading' => 'Potvrdi dolazak',
            'approve_description' => 'Potvrdom se dolazak evidentira kao prihvaćen.',
            'reject' => 'Odbi',
            'reject_heading' => 'Odbi dolazak',
            'reject_description' => 'Zaposleni će videti razlog odbijanja.',
        ],
        'notifications' => [
            'approved' => 'Dolazak je potvrđen.',
            'rejected' => 'Dolazak je odbijen.',
        ],
        'errors' => [
            'not_pending' => 'Dolazak više nije moguće menjati.',
            'reason_required' => 'Unesite razlog odbijanja.',
        ],
    ],

    'stats' => [
        'users' => 'Ukupan broj naloga',
        'staff' => 'Zaposleni i administracija',
        'institutions' => 'Firme',
        'pending_arrivals' => 'Dolasci koji čekaju potvrdu',
    ],

    'user_menu' => [
        'profile' => 'Moj profil',
    ],
];
