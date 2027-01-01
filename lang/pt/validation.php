<?php

return [
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute tem de ser um texto.',
    'email' => 'O campo :attribute tem de ser um endereço de e-mail válido.',
    'boolean' => 'O campo :attribute tem de ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação do campo :attribute não coincide.',
    'current_password' => 'A palavra-passe está incorreta.',
    'unique' => 'O valor do campo :attribute já está a ser utilizado.',
    'min' => [
        'string' => 'O campo :attribute tem de ter pelo menos :min caracteres.',
    ],
    'max' => [
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'attributes' => [
        'first_name' => 'nome',
        'last_name' => 'apelido',
        'email' => 'e-mail',
        'phone' => 'telefone',
        'address' => 'morada',
        'password' => 'palavra-passe',
        'current_password' => 'palavra-passe atual',
        'role' => 'função',
        'institution_id' => 'empresa',
        'name' => 'nome',
    ],
];
