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
            'institution' => 'Institucija',
            'institution_placeholder' => 'Bez institucije (nije obavezno)',
            'password' => 'Lozinka',
            'password_confirmation' => 'Potvrda lozinke',
            'password_hint' => 'Ostavite prazno ako ne želite da promenite lozinku.',
            'created_at' => 'Kreiran',
        ],
        'helpers' => [
            'role_self' => 'Ne možete da promenite sopstvenu ulogu.',
            'institution_auto' => 'Nalog će biti povezan sa vašom institucijom.',
        ],
        'filters' => [
            'role' => 'Uloga',
        ],
        'errors' => [
            'cannot_change_own_role' => 'Ne možete da promenite sopstvenu ulogu.',
            'role_not_allowed' => 'Nemate dozvolu da dodelite izabranu ulogu.',
            'institution_not_found' => 'Izabrana institucija ne postoji.',
            'actor_without_institution' => 'Vaš nalog nije povezan sa institucijom.',
        ],
    ],

    'institutions' => [
        'singular' => 'Institucija',
        'plural' => 'Institucije',
        'sections' => [
            'details' => 'Podaci o instituciji',
        ],
        'fields' => [
            'name' => 'Naziv',
            'address' => 'Adresa',
            'phone' => 'Telefon',
            'email' => 'E-pošta',
            'users_count' => 'Broj korisnika',
        ],
    ],

    'stats' => [
        'users' => 'Ukupan broj naloga',
        'staff' => 'Zaposleni i administracija',
        'institutions' => 'Institucije',
    ],

    'user_menu' => [
        'profile' => 'Moj profil',
    ],
];
