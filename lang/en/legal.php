<?php

return [
    'back' => 'Back to home',

    'pages' => [
        'about' => [
            'title' => 'About the app',
            'lead' => 'The app is used to record employee arrivals at work and review working time.',
            'sections' => [
                [
                    'heading' => 'What it is for',
                    'paragraphs' => [
                        'Employees sign in with their account and record their arrival at work together with their location. During the working day they can mark going on an errand, taking a break and finishing work.',
                        'Authorised company staff review arrivals, approve them or reject them with a reason, and employee attendance can be reviewed by month.',
                    ],
                ],
                [
                    'heading' => 'Who it is for',
                    'paragraphs' => [
                        'The app is intended for employees and authorised staff of a company. For now it is intended for the employees of one company, and later it may be expanded to other companies.',
                    ],
                ],
                [
                    'heading' => 'Accounts and access',
                    'paragraphs' => [
                        'Accounts are not created by registering on the website. An account for an employee is created by an administrator, director or super administrator.',
                        'Sign-in is possible only with an assigned account, and a forgotten password can be reset via the password reset link.',
                    ],
                ],
            ],
        ],

        'terms' => [
            'title' => 'Terms of use',
            'lead' => 'By using the app you accept the terms stated on this page.',
            'sections' => [
                [
                    'heading' => 'Account and security',
                    'paragraphs' => [
                        'Each user uses their own account and is responsible for keeping their password safe. Passwords should not be shared with others.',
                        'Any unauthorised access or suspicion that an account has been compromised should be reported to the company administrator.',
                    ],
                ],
                [
                    'heading' => 'Proper use',
                    'paragraphs' => [
                        'The app is used exclusively to record arrivals at work, working time and activities during the working day.',
                        'Entering inaccurate data, falsely recording arrivals, misusing another person’s account and attempts at unauthorised access are prohibited.',
                    ],
                ],
                [
                    'heading' => 'Location and records',
                    'paragraphs' => [
                        'Location is recorded at the moment of registering an arrival, based on the user’s confirmation or a manually entered address. Arrival and location data are used to verify the arrival.',
                        'Authorised company staff may approve or reject an arrival and state the reason for rejection.',
                    ],
                ],
                [
                    'heading' => 'Availability and changes',
                    'paragraphs' => [
                        'The app may be temporarily unavailable due to maintenance or technical reasons.',
                        'The app and these terms may be changed. Continuing to use the app after a change means accepting the changed terms.',
                    ],
                ],
                [
                    'heading' => 'Responsibility',
                    'paragraphs' => [
                        'The app is intended for internal records of arrivals and working time. The company’s internal rules also apply to the way the app is used and data is processed.',
                    ],
                ],
            ],
        ],

        'privacy' => [
            'title' => 'Privacy policy',
            'lead' => 'This policy explains what data the app collects and how it is used.',
            'sections' => [
                [
                    'heading' => 'Data we collect',
                    'paragraphs' => [
                        'Account data: first name, last name, email, phone and address if entered, and the role in the app.',
                        'Arrival and work data: arrival and finish times, whether the employee arrived alone or with someone, arrival status, activities during the working day (work, break, errand) and approval or rejection data.',
                        'Location data: coordinates and location accuracy provided by the device at the moment of registering an arrival, or a manually entered street and house number.',
                        'Technical data necessary for the operation and security of the app, such as session data and access records.',
                    ],
                ],
                [
                    'heading' => 'Purpose of processing',
                    'paragraphs' => [
                        'Data is processed for recording arrivals and working time, verifying arrival location, managing accounts, maintaining app security and internal attendance review.',
                    ],
                ],
                [
                    'heading' => 'Who has access',
                    'paragraphs' => [
                        'Data is accessed by authorised company staff within their permissions (administrator, director and super administrator) and by employees regarding their own account and their own arrivals.',
                        'Data is not used for advertising and is not sold to third parties.',
                    ],
                ],
                [
                    'heading' => 'Location',
                    'paragraphs' => [
                        'Location is not tracked continuously. It is recorded only when an employee starts registering an arrival and confirms the location, or manually enters an address.',
                    ],
                ],
                [
                    'heading' => 'Data retention',
                    'paragraphs' => [
                        'Data is kept while the account is active and for as long as needed to maintain arrival and working time records, or as required by internal rules and regulations.',
                    ],
                ],
                [
                    'heading' => 'Your rights',
                    'paragraphs' => [
                        'You can review and change your personal data on the profile page. For access, correction or deletion of other data, or for any other questions, contact the company administrator.',
                    ],
                ],
                [
                    'heading' => 'Policy changes',
                    'paragraphs' => [
                        'This policy may be updated. The current version is always published on this page.',
                    ],
                ],
            ],
        ],

        'cookies' => [
            'title' => 'Cookie policy',
            'lead' => 'The app uses only necessary cookies required for sign-in and security.',
            'sections' => [
                [
                    'heading' => 'What cookies are',
                    'paragraphs' => [
                        'Cookies are small pieces of data that a website stores in your browser to recognise a session and preserve settings.',
                    ],
                ],
                [
                    'heading' => 'Cookies we use',
                    'paragraphs' => [
                        'Session cookie: enables sign-in and keeps the session active.',
                        'Form protection cookie: stores a security token that protects sign-in and forms from misuse.',
                        'Language preference cookie: remembers the selected display language.',
                        '“Remember me” cookie, if you select it when signing in, keeps you signed in longer on the device.',
                        'We do not use cookies for analytics, advertising or tracking user behaviour.',
                    ],
                ],
                [
                    'heading' => 'Managing cookies',
                    'paragraphs' => [
                        'You can delete or block cookies in your browser settings. If you block necessary cookies, sign-in and some app features will not work.',
                    ],
                ],
                [
                    'heading' => 'Policy changes',
                    'paragraphs' => [
                        'This policy may be updated. The current version is always published on this page.',
                    ],
                ],
            ],
        ],
    ],
];
