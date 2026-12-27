<?php

return [
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'current_password' => 'Le mot de passe est incorrect.',
    'unique' => 'La valeur du champ :attribute est déjà utilisée.',
    'min' => [
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'max' => [
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'attributes' => [
        'first_name' => 'prénom',
        'last_name' => 'nom',
        'email' => 'e-mail',
        'phone' => 'téléphone',
        'address' => 'adresse',
        'password' => 'mot de passe',
        'current_password' => 'mot de passe actuel',
        'role' => 'rôle',
        'institution_id' => 'entreprise',
        'name' => 'nom',
    ],
];
