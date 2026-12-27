<?php

return [
    'navigation' => [
        'group' => 'Gestion',
    ],

    'roles' => [
        'super_admin' => 'Super administrateur',
        'admin' => 'Administrateur',
        'director' => 'Directeur',
        'employee' => 'Employé',
        'user' => 'Utilisateur',
    ],

    'users' => [
        'singular' => 'Utilisateur',
        'plural' => 'Utilisateurs',
        'sections' => [
            'account' => 'Informations personnelles',
            'access' => 'Accès et rôle',
            'password' => 'Mot de passe',
        ],
        'fields' => [
            'first_name' => 'Prénom',
            'last_name' => 'Nom',
            'email' => 'E-mail',
            'phone' => 'Téléphone',
            'address' => 'Adresse',
            'role' => 'Rôle',
            'institution' => 'Entreprise',
            'institution_placeholder' => 'Sans entreprise (facultatif)',
            'password' => 'Mot de passe',
            'password_confirmation' => 'Confirmation du mot de passe',
            'password_hint' => 'Laissez vide pour conserver le mot de passe actuel.',
            'created_at' => 'Créé le',
        ],
        'helpers' => [
            'role_self' => 'Vous ne pouvez pas modifier votre propre rôle.',
            'institution_auto' => 'Le compte sera lié à votre entreprise.',
        ],
        'actions' => [
            'create' => 'Ajouter un utilisateur',
        ],
        'pages' => [
            'create' => 'Ajouter un utilisateur',
        ],
        'filters' => [
            'role' => 'Rôle',
        ],
        'errors' => [
            'cannot_change_own_role' => 'Vous ne pouvez pas modifier votre propre rôle.',
            'role_not_allowed' => 'Vous n’êtes pas autorisé(e) à attribuer le rôle sélectionné.',
            'institution_not_found' => 'L’entreprise sélectionnée n’existe pas.',
            'actor_without_institution' => 'Votre compte n’est lié à aucune entreprise.',
        ],
    ],

    'institutions' => [
        'singular' => 'Entreprise',
        'plural' => 'Entreprises',
        'sections' => [
            'details' => 'Informations sur l’entreprise',
        ],
        'fields' => [
            'name' => 'Nom',
            'address' => 'Adresse',
            'phone' => 'Téléphone',
            'email' => 'E-mail',
            'users_count' => 'Nombre d’utilisateurs',
        ],
        'actions' => [
            'create' => 'Ajouter une entreprise',
        ],
        'pages' => [
            'create' => 'Ajouter une entreprise',
        ],
    ],

    'work_sessions' => [
        'singular' => 'Arrivée',
        'plural' => 'Arrivées',
        'sections' => [
            'employee' => 'Employé',
            'arrival' => 'Arrivée',
            'location' => 'Localisation',
            'review' => 'Validation',
        ],
        'fields' => [
            'employee' => 'Employé',
            'institution' => 'Entreprise',
            'approval_status' => 'Statut',
            'activity_status' => 'Activité',
            'arrived_at' => 'Heure d’arrivée',
            'finished_at' => 'Heure de fin',
            'arrived_with' => 'Arrivé avec',
            'elapsed' => 'Temps écoulé',
            'detected_location' => 'Localisation détectée',
            'location' => 'Localisation enregistrée',
            'location_accuracy' => 'Précision de la localisation',
            'location_adjustment' => 'Ajustement de la localisation',
            'manual_address' => 'Adresse saisie manuellement',
            'manual_house_number' => 'Numéro',
            'approved_by' => 'Validé par',
            'approved_at' => 'Heure de validation',
            'rejected_by' => 'Refusé par',
            'rejected_at' => 'Heure de refus',
            'rejection_reason' => 'Motif du refus',
        ],
        'statuses' => [
            'pending' => 'En attente',
            'approved' => 'Validé',
            'rejected' => 'Refusé',
        ],
        'cards' => [
            'all' => 'Toutes les arrivées',
            'aria_label' => 'Filtrer les arrivées par statut',
        ],
        'activities' => [
            'working' => 'Au travail',
            'on_break' => 'En pause',
            'on_errand' => 'En course',
            'finished' => 'Terminé',
        ],
        'alone' => 'Seul',
        'location_adjusted_values' => 'Rue : :streets, numéro : :numbers',
        'location_exact' => 'Localisation exacte',
        'manual_location' => 'Saisie manuelle de la localisation',
        'filters' => [
            'approval_status' => 'Statut',
            'activity_status' => 'Activité',
            'institution' => 'Entreprise',
        ],
        'actions' => [
            'approve' => 'Valider',
            'approve_heading' => 'Valider l’arrivée',
            'approve_description' => 'L’arrivée sera enregistrée comme validée.',
            'reject' => 'Refuser',
            'reject_heading' => 'Refuser l’arrivée',
            'reject_description' => 'L’employé verra le motif du refus.',
        ],
        'notifications' => [
            'approved' => 'Arrivée validée.',
            'rejected' => 'Arrivée refusée.',
        ],
        'errors' => [
            'not_pending' => 'Cette arrivée ne peut plus être modifiée.',
            'reason_required' => 'Veuillez saisir un motif de refus.',
        ],
    ],

    'stats' => [
        'users' => 'Nombre total de comptes',
        'staff' => 'Employés et administration',
        'institutions' => 'Entreprises',
        'pending_arrivals' => 'Arrivées en attente de validation',
    ],

    'user_menu' => [
        'profile' => 'Mon profil',
    ],
];
