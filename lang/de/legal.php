<?php

return [
    'back' => 'Zurück zur Startseite',

    'pages' => [
        'about' => [
            'title' => 'Über die App',
            'lead' => 'Die App dient der Erfassung der Ankunft von Mitarbeitern bei der Arbeit und der Auswertung der Arbeitszeit.',
            'sections' => [
                [
                    'heading' => 'Wofür sie verwendet wird',
                    'paragraphs' => [
                        'Mitarbeiter melden sich mit ihrem Konto an und erfassen ihre Ankunft bei der Arbeit zusammen mit ihrem Standort. Während des Arbeitstages können sie einen Botengang, eine Pause und das Ende der Arbeit markieren.',
                        'Berechtigte Mitarbeiter des Unternehmens prüfen die Ankünfte, genehmigen sie oder lehnen sie mit Begründung ab, und die Anwesenheit der Mitarbeiter kann nach Monaten ausgewertet werden.',
                    ],
                ],
                [
                    'heading' => 'Für wen sie bestimmt ist',
                    'paragraphs' => [
                        'Die App ist für Mitarbeiter und berechtigte Mitarbeiter eines Unternehmens bestimmt. Derzeit ist sie für die Mitarbeiter eines Unternehmens vorgesehen und kann später auf weitere Unternehmen ausgeweitet werden.',
                    ],
                ],
                [
                    'heading' => 'Konten und Zugriff',
                    'paragraphs' => [
                        'Konten werden nicht durch eine Registrierung auf der Website erstellt. Ein Konto für einen Mitarbeiter wird von einem Administrator, Direktor oder Superadministrator angelegt.',
                        'Die Anmeldung ist nur mit einem zugewiesenen Konto möglich, und ein vergessenes Passwort kann über den Link zum Zurücksetzen des Passworts zurückgesetzt werden.',
                    ],
                ],
            ],
        ],

        'terms' => [
            'title' => 'Nutzungsbedingungen',
            'lead' => 'Durch die Nutzung der App akzeptieren Sie die auf dieser Seite aufgeführten Bedingungen.',
            'sections' => [
                [
                    'heading' => 'Konto und Sicherheit',
                    'paragraphs' => [
                        'Jeder Benutzer verwendet sein eigenes Konto und ist für die sichere Aufbewahrung seines Passworts verantwortlich. Passwörter sollten nicht an andere weitergegeben werden.',
                        'Jeder unbefugte Zugriff oder Verdacht auf Kompromittierung eines Kontos ist dem Administrator des Unternehmens zu melden.',
                    ],
                ],
                [
                    'heading' => 'Ordnungsgemäße Verwendung',
                    'paragraphs' => [
                        'Die App wird ausschließlich zur Erfassung von Ankünften bei der Arbeit, der Arbeitszeit und der Aktivitäten während des Arbeitstages verwendet.',
                        'Die Eingabe ungenauer Daten, die falsche Erfassung von Ankünften, der Missbrauch eines fremden Kontos und Versuche unbefugten Zugriffs sind untersagt.',
                    ],
                ],
                [
                    'heading' => 'Standort und Einträge',
                    'paragraphs' => [
                        'Der Standort wird im Moment der Ankunftserfassung auf Grundlage der Bestätigung des Benutzers oder einer manuell eingegebenen Adresse erfasst. Die Ankunfts- und Standortdaten dienen der Überprüfung der Ankunft.',
                        'Berechtigte Mitarbeiter des Unternehmens können eine Ankunft genehmigen oder ablehnen und den Grund für die Ablehnung angeben.',
                    ],
                ],
                [
                    'heading' => 'Verfügbarkeit und Änderungen',
                    'paragraphs' => [
                        'Die App kann aufgrund von Wartungsarbeiten oder technischen Gründen vorübergehend nicht verfügbar sein.',
                        'Die App und diese Bedingungen können geändert werden. Die weitere Nutzung der App nach einer Änderung bedeutet die Zustimmung zu den geänderten Bedingungen.',
                    ],
                ],
                [
                    'heading' => 'Verantwortung',
                    'paragraphs' => [
                        'Die App dient der internen Erfassung von Ankünften und Arbeitszeiten. Die internen Regeln des Unternehmens gelten auch für die Nutzung der App und die Verarbeitung der Daten.',
                    ],
                ],
            ],
        ],

        'privacy' => [
            'title' => 'Datenschutzerklärung',
            'lead' => 'Diese Erklärung beschreibt, welche Daten die App erfasst und wie sie verwendet werden.',
            'sections' => [
                [
                    'heading' => 'Welche Daten wir erfassen',
                    'paragraphs' => [
                        'Kontodaten: Vorname, Nachname, E-Mail-Adresse, Telefon und gegebenenfalls Adresse sowie die Rolle in der App.',
                        'Ankunfts- und Arbeitsdaten: Ankunfts- und Endzeit, ob der Mitarbeiter allein oder mit jemandem angekommen ist, Ankunftsstatus, Aktivitäten während des Arbeitstages (Arbeit, Pause, Botengang) sowie Daten zur Genehmigung oder Ablehnung.',
                        'Standortdaten: Koordinaten und Standortgenauigkeit, die das Gerät im Moment der Ankunftserfassung liefert, oder eine manuell eingegebene Straße und Hausnummer.',
                        'Technische Daten, die für den Betrieb und die Sicherheit der App erforderlich sind, wie Sitzungsdaten und Zugriffsprotokolle.',
                    ],
                ],
                [
                    'heading' => 'Zweck der Verarbeitung',
                    'paragraphs' => [
                        'Daten werden verarbeitet, um Ankünfte und Arbeitszeiten zu erfassen, den Ankunftsstandort zu überprüfen, Konten zu verwalten, die Sicherheit der App zu gewährleisten und die interne Anwesenheit auszuwerten.',
                    ],
                ],
                [
                    'heading' => 'Wer Zugriff hat',
                    'paragraphs' => [
                        'Auf die Daten greifen berechtigte Mitarbeiter des Unternehmens im Rahmen ihrer Berechtigungen (Administrator, Direktor und Superadministrator) sowie Mitarbeiter bezüglich ihres eigenen Kontos und ihrer eigenen Ankünfte zu.',
                        'Die Daten werden nicht für Werbung verwendet und nicht an Dritte verkauft.',
                    ],
                ],
                [
                    'heading' => 'Standort',
                    'paragraphs' => [
                        'Der Standort wird nicht kontinuierlich verfolgt. Er wird nur dann erfasst, wenn ein Mitarbeiter die Ankunftserfassung startet und den Standort bestätigt oder manuell eine Adresse eingibt.',
                    ],
                ],
                [
                    'heading' => 'Speicherdauer',
                    'paragraphs' => [
                        'Daten werden gespeichert, solange das Konto aktiv ist und solange es für die Führung von Ankunfts- und Arbeitszeitnachweisen erforderlich ist, oder soweit interne Regeln und Vorschriften dies vorschreiben.',
                    ],
                ],
                [
                    'heading' => 'Ihre Rechte',
                    'paragraphs' => [
                        'Sie können Ihre persönlichen Daten auf der Profilseite einsehen und ändern. Für Zugriff, Berichtigung oder Löschung anderer Daten oder bei sonstigen Fragen wenden Sie sich an den Administrator des Unternehmens.',
                    ],
                ],
                [
                    'heading' => 'Änderungen der Erklärung',
                    'paragraphs' => [
                        'Diese Erklärung kann aktualisiert werden. Die aktuelle Fassung ist stets auf dieser Seite veröffentlicht.',
                    ],
                ],
            ],
        ],

        'cookies' => [
            'title' => 'Cookie-Richtlinie',
            'lead' => 'Die App verwendet nur notwendige Cookies, die für Anmeldung und Sicherheit erforderlich sind.',
            'sections' => [
                [
                    'heading' => 'Was Cookies sind',
                    'paragraphs' => [
                        'Cookies sind kleine Datenmengen, die eine Website in Ihrem Browser speichert, um eine Sitzung zu erkennen und Einstellungen zu erhalten.',
                    ],
                ],
                [
                    'heading' => 'Welche Cookies wir verwenden',
                    'paragraphs' => [
                        'Sitzungs-Cookie: ermöglicht die Anmeldung und hält die Sitzung aktiv.',
                        'Formularschutz-Cookie: speichert ein Sicherheitstoken, das Anmeldung und Formulare vor Missbrauch schützt.',
                        'Spracheinstellungs-Cookie: speichert die gewählte Anzeigesprache.',
                        'Das „Angemeldet bleiben“-Cookie hält Sie, wenn Sie es bei der Anmeldung auswählen, länger auf dem Gerät angemeldet.',
                        'Wir verwenden keine Cookies für Analysen, Werbung oder die Verfolgung des Nutzerverhaltens.',
                    ],
                ],
                [
                    'heading' => 'Verwaltung von Cookies',
                    'paragraphs' => [
                        'Sie können Cookies in den Einstellungen Ihres Browsers löschen oder blockieren. Wenn Sie notwendige Cookies blockieren, funktionieren die Anmeldung und einige Funktionen der App nicht.',
                    ],
                ],
                [
                    'heading' => 'Änderungen der Richtlinie',
                    'paragraphs' => [
                        'Diese Richtlinie kann aktualisiert werden. Die aktuelle Fassung ist stets auf dieser Seite veröffentlicht.',
                    ],
                ],
            ],
        ],
    ],
];
