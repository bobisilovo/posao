<?php

return [
    'back' => 'Retour à l’accueil',

    'pages' => [
        'about' => [
            'title' => 'À propos de l’application',
            'lead' => 'L’application sert à enregistrer les arrivées des employés au travail et à consulter le temps de travail.',
            'sections' => [
                [
                    'heading' => 'À quoi elle sert',
                    'paragraphs' => [
                        'Les employés se connectent avec leur compte et enregistrent leur arrivée au travail avec leur localisation. Pendant la journée de travail, ils peuvent indiquer un départ en courses, une pause et la fin du travail.',
                        'Les personnes autorisées de l’entreprise consultent les arrivées, les valident ou les refusent avec un motif, et la présence des employés peut être consultée par mois.',
                    ],
                ],
                [
                    'heading' => 'À qui elle est destinée',
                    'paragraphs' => [
                        'L’application est destinée aux employés et aux personnes autorisées de l’entreprise. Pour le moment, elle est prévue pour les employés d’une seule entreprise, et une extension à d’autres entreprises est possible par la suite.',
                    ],
                ],
                [
                    'heading' => 'Comptes et accès',
                    'paragraphs' => [
                        'Les comptes ne sont pas créés par une inscription sur le site. Le compte d’un employé est créé par un administrateur, un directeur ou un super administrateur.',
                        'La connexion est possible uniquement avec un compte attribué, et un mot de passe oublié peut être réinitialisé via le lien de réinitialisation.',
                    ],
                ],
            ],
        ],

        'terms' => [
            'title' => 'Conditions d’utilisation',
            'lead' => 'En utilisant l’application, vous acceptez les conditions énoncées sur cette page.',
            'sections' => [
                [
                    'heading' => 'Compte et sécurité',
                    'paragraphs' => [
                        'Chaque utilisateur utilise son propre compte et est responsable de la protection de son mot de passe. Le mot de passe ne doit pas être partagé.',
                        'Tout accès non autorisé ou tout soupçon de compromission d’un compte doit être signalé à l’administrateur de l’entreprise.',
                    ],
                ],
                [
                    'heading' => 'Utilisation correcte',
                    'paragraphs' => [
                        'L’application est utilisée exclusivement pour enregistrer les arrivées au travail, le temps de travail et les activités pendant la journée de travail.',
                        'La saisie de données inexactes, la fausse déclaration d’arrivées, l’utilisation abusive du compte d’autrui et les tentatives d’accès non autorisé sont interdites.',
                    ],
                ],
                [
                    'heading' => 'Localisation et enregistrements',
                    'paragraphs' => [
                        'La localisation est enregistrée au moment de la déclaration d’arrivée, sur la base de la confirmation de l’utilisateur ou d’une adresse saisie manuellement. Les données d’arrivée et de localisation servent à vérifier l’arrivée.',
                        'Les personnes autorisées de l’entreprise peuvent valider ou refuser une arrivée et indiquer le motif du refus.',
                    ],
                ],
                [
                    'heading' => 'Disponibilité et modifications',
                    'paragraphs' => [
                        'L’application peut être temporairement indisponible pour cause de maintenance ou de raisons techniques.',
                        'L’application et ces conditions peuvent être modifiées. Continuer à utiliser l’application après une modification vaut acceptation des conditions modifiées.',
                    ],
                ],
                [
                    'heading' => 'Responsabilité',
                    'paragraphs' => [
                        'L’application est destinée à l’enregistrement interne des arrivées et du temps de travail. Les règles internes de l’entreprise s’appliquent également à l’utilisation de l’application et au traitement des données.',
                    ],
                ],
            ],
        ],

        'privacy' => [
            'title' => 'Politique de confidentialité',
            'lead' => 'Cette politique explique quelles données l’application collecte et comment elles sont utilisées.',
            'sections' => [
                [
                    'heading' => 'Données collectées',
                    'paragraphs' => [
                        'Données du compte : prénom, nom, e-mail, téléphone et adresse s’ils sont saisis, ainsi que le rôle dans l’application.',
                        'Données d’arrivée et de travail : heure d’arrivée et de fin, arrivée seul ou accompagné, statut de l’arrivée, activités pendant la journée (travail, pause, courses) et données de validation ou de refus.',
                        'Données de localisation : coordonnées et précision fournies par l’appareil au moment de la déclaration d’arrivée, ou rue et numéro saisis manuellement.',
                        'Données techniques nécessaires au fonctionnement et à la sécurité de l’application, comme les données de session et les journaux d’accès.',
                    ],
                ],
                [
                    'heading' => 'Finalité du traitement',
                    'paragraphs' => [
                        'Les données sont traitées pour enregistrer les arrivées et le temps de travail, vérifier la localisation de l’arrivée, gérer les comptes, assurer la sécurité de l’application et permettre le contrôle interne des présences.',
                    ],
                ],
                [
                    'heading' => 'Qui y a accès',
                    'paragraphs' => [
                        'Les données sont consultées par les personnes autorisées de l’entreprise dans le cadre de leurs droits (administrateur, directeur et super administrateur) et par l’employé pour ce qui concerne son compte et ses propres arrivées.',
                        'Les données ne sont pas utilisées à des fins publicitaires et ne sont pas vendues à des tiers.',
                    ],
                ],
                [
                    'heading' => 'Localisation',
                    'paragraphs' => [
                        'La localisation n’est pas suivie en continu. Elle est enregistrée uniquement lorsque l’employé lance la déclaration d’arrivée et confirme sa localisation, ou saisit manuellement une adresse.',
                    ],
                ],
                [
                    'heading' => 'Conservation des données',
                    'paragraphs' => [
                        'Les données sont conservées tant que le compte est actif et aussi longtemps que nécessaire pour tenir les registres d’arrivées et de temps de travail, ou selon les règles internes et la réglementation.',
                    ],
                ],
                [
                    'heading' => 'Vos droits',
                    'paragraphs' => [
                        'Vous pouvez consulter et modifier vos données personnelles sur la page de profil. Pour l’accès, la rectification ou la suppression d’autres données, ou pour toute question, contactez l’administrateur de l’entreprise.',
                    ],
                ],
                [
                    'heading' => 'Modifications de la politique',
                    'paragraphs' => [
                        'Cette politique peut être mise à jour. La version en vigueur est toujours publiée sur cette page.',
                    ],
                ],
            ],
        ],

        'cookies' => [
            'title' => 'Politique relative aux cookies',
            'lead' => 'L’application utilise uniquement les cookies nécessaires à la connexion et à la sécurité.',
            'sections' => [
                [
                    'heading' => 'Que sont les cookies',
                    'paragraphs' => [
                        'Les cookies sont de petites données qu’un site stocke dans votre navigateur pour reconnaître une session et conserver les paramètres.',
                    ],
                ],
                [
                    'heading' => 'Cookies utilisés',
                    'paragraphs' => [
                        'Cookie de session : permet la connexion et maintient la session active.',
                        'Cookie de protection des formulaires : conserve un jeton de sécurité qui protège la connexion et les formulaires contre les abus.',
                        'Cookie de langue : mémorise la langue d’affichage choisie.',
                        'Cookie « Se souvenir de moi », si vous le sélectionnez lors de la connexion, maintient la connexion plus longtemps sur l’appareil.',
                        'Nous n’utilisons pas de cookies pour l’analyse, la publicité ou le suivi du comportement des utilisateurs.',
                    ],
                ],
                [
                    'heading' => 'Gestion des cookies',
                    'paragraphs' => [
                        'Vous pouvez supprimer ou bloquer les cookies dans les paramètres de votre navigateur. Si vous bloquez les cookies nécessaires, la connexion et certaines fonctionnalités de l’application ne fonctionneront pas.',
                    ],
                ],
                [
                    'heading' => 'Modifications de la politique',
                    'paragraphs' => [
                        'Cette politique peut être mise à jour. La version en vigueur est toujours publiée sur cette page.',
                    ],
                ],
            ],
        ],
    ],
];
