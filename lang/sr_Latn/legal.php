<?php

return [
    'back' => 'Nazad na početnu',

    'pages' => [
        'about' => [
            'title' => 'O aplikaciji',
            'lead' => 'Aplikacija služi za evidenciju dolazaka zaposlenih na posao i pregled radnog vremena.',
            'sections' => [
                [
                    'heading' => 'Čemu služi',
                    'paragraphs' => [
                        'Zaposleni se prijavljuju svojim nalogom i evidentiraju dolazak na posao zajedno sa lokacijom. Tokom radnog dana mogu da označe odlazak u nabavku, pauzu i završetak posla.',
                        'Ovlašćena lica firme pregledaju dolaske, potvrđuju ih ili odbijaju uz razlog, a prisustvo zaposlenih može da se pregleda po mesecima.',
                    ],
                ],
                [
                    'heading' => 'Kome je namenjena',
                    'paragraphs' => [
                        'Aplikacija je namenjena zaposlenima i ovlašćenim licima firme. Za sada je predviđena za zaposlene jedne firme, a kasnije je moguće proširenje i na druge firme.',
                    ],
                ],
                [
                    'heading' => 'Nalozi i pristup',
                    'paragraphs' => [
                        'Nalozi se ne otvaraju registrovanjem na sajtu. Nalog zaposlenom kreira administrator, direktor ili super administrator.',
                        'Prijava je moguća isključivo sa dodeljenim nalogom, a zaboravljena lozinka može da se zameni preko linka za promenu lozinke.',
                    ],
                ],
            ],
        ],

        'terms' => [
            'title' => 'Uslovi korišćenja',
            'lead' => 'Korišćenjem aplikacije prihvatate uslove navedene na ovoj stranici.',
            'sections' => [
                [
                    'heading' => 'Nalog i bezbednost',
                    'paragraphs' => [
                        'Svaki korisnik koristi svoj nalog i odgovoran je za čuvanje lozinke. Lozinku ne treba deliti sa drugima.',
                        'O svakom neovlašćenom pristupu ili sumnji da je nalog kompromitovan treba obavestiti administratora firme.',
                    ],
                ],
                [
                    'heading' => 'Pravilno korišćenje',
                    'paragraphs' => [
                        'Aplikacija se koristi isključivo za evidenciju dolazaka na posao, radnog vremena i aktivnosti tokom radnog dana.',
                        'Zabranjeno je unošenje netačnih podataka, lažno evidentiranje dolazaka, zloupotreba tuđeg naloga i pokušaji neovlašćenog pristupa.',
                    ],
                ],
                [
                    'heading' => 'Lokacija i evidencija',
                    'paragraphs' => [
                        'Lokacija se beleži u trenutku prijave dolaska, na osnovu potvrde korisnika ili ručno unete adrese. Podaci o dolasku i lokaciji koriste se za proveru dolaska.',
                        'Ovlašćena lica firme mogu da potvrde ili odbiju dolazak i da navedu razlog odbijanja.',
                    ],
                ],
                [
                    'heading' => 'Dostupnost i izmene',
                    'paragraphs' => [
                        'Aplikacija može biti povremeno nedostupna zbog održavanja ili tehničkih razloga.',
                        'Aplikacija i ovi uslovi mogu biti izmenjeni. Nastavak korišćenja nakon izmene znači prihvatanje izmenjenih uslova.',
                    ],
                ],
                [
                    'heading' => 'Odgovornost',
                    'paragraphs' => [
                        'Aplikacija je namenjena internoj evidenciji dolazaka i radnog vremena. Za način korišćenja i obradu podataka u firmi primenjuju se i interna pravila firme.',
                    ],
                ],
            ],
        ],

        'privacy' => [
            'title' => 'Politika privatnosti',
            'lead' => 'Ova politika objašnjava koje podatke aplikacija prikuplja i kako se koriste.',
            'sections' => [
                [
                    'heading' => 'Podaci koje prikupljamo',
                    'paragraphs' => [
                        'Podaci naloga: ime, prezime, e-pošta, telefon i adresa ako su uneti, kao i uloga u aplikaciji.',
                        'Podaci o dolascima i radu: vreme dolaska i završetka, podaci o tome da li je zaposleni došao sam ili sa kim, status dolaska, aktivnosti tokom radnog dana (rad, pauza, nabavka) i podaci o potvrdi ili odbijanju.',
                        'Podaci o lokaciji: koordinate i tačnost lokacije koje uređaj pruži u trenutku prijave dolaska ili ručno uneta ulica i broj.',
                        'Tehnički podaci neophodni za rad i bezbednost aplikacije, kao što su podaci sesije i evidencija pristupa.',
                    ],
                ],
                [
                    'heading' => 'Svrha obrade',
                    'paragraphs' => [
                        'Podaci se obrađuju radi evidencije dolazaka i radnog vremena, provere lokacije dolaska, upravljanja nalozima, bezbednosti aplikacije i internog pregleda prisustva.',
                    ],
                ],
                [
                    'heading' => 'Ko ima pristup',
                    'paragraphs' => [
                        'Podacima pristupaju ovlašćena lica firme u okviru svojih ovlašćenja (administrator, direktor i super administrator) i zaposleni u delu koji se odnosi na njegov nalog i sopstvene dolaske.',
                        'Podaci se ne koriste za oglašavanje niti se prodaju trećim licima.',
                    ],
                ],
                [
                    'heading' => 'Lokacija',
                    'paragraphs' => [
                        'Lokacija se ne prati neprekidno. Beleži se samo kada zaposleni pokrene prijavu dolaska i potvrdi lokaciju, odnosno kada ručno unese adresu.',
                    ],
                ],
                [
                    'heading' => 'Čuvanje podataka',
                    'paragraphs' => [
                        'Podaci se čuvaju dok je nalog aktivan i onoliko koliko je potrebno za vođenje evidencije dolazaka i radnog vremena, odnosno dok to zahtevaju interna pravila i propisi.',
                    ],
                ],
                [
                    'heading' => 'Vaša prava',
                    'paragraphs' => [
                        'Svoje lične podatke možete pregledati i izmeniti na stranici profila. Za pristup, ispravku ili brisanje drugih podataka kao i za druga pitanja obratite se administratoru firme.',
                    ],
                ],
                [
                    'heading' => 'Izmene politike',
                    'paragraphs' => [
                        'Ova politika može biti ažurirana. Važeća verzija je uvek objavljena na ovoj stranici.',
                    ],
                ],
            ],
        ],

        'cookies' => [
            'title' => 'Politika kolačića',
            'lead' => 'Aplikacija koristi samo neophodne kolačiće potrebne za prijavu i bezbednost.',
            'sections' => [
                [
                    'heading' => 'Šta su kolačići',
                    'paragraphs' => [
                        'Kolačići su mali podaci koje sajt čuva u vašem pregledaču radi prepoznavanja sesije i očuvanja podešavanja.',
                    ],
                ],
                [
                    'heading' => 'Koje kolačiće koristimo',
                    'paragraphs' => [
                        'Kolačić sesije: omogućava prijavu i održava aktivnu sesiju.',
                        'Kolačić za zaštitu formi: čuva bezbednosni token koji štiti prijavu i obrasce od zloupotrebe.',
                        'Kolačić za izbor jezika: pamti izabrani jezik prikaza.',
                        'Kolačić „zapamti me“ ako ga izaberete pri prijavi, radi duže prijave na uređaju.',
                        'Ne koristimo kolačiće za analitiku, oglašavanje niti praćenje ponašanja korisnika.',
                    ],
                ],
                [
                    'heading' => 'Upravljanje kolačićima',
                    'paragraphs' => [
                        'Kolačiće možete obrisati ili blokirati u podešavanjima pregledača. Ako blokirate neophodne kolačiće, prijava i pojedine funkcije aplikacije neće raditi.',
                    ],
                ],
                [
                    'heading' => 'Izmene politike',
                    'paragraphs' => [
                        'Ova politika može biti ažurirana. Važeća verzija je uvek objavljena na ovoj stranici.',
                    ],
                ],
            ],
        ],
    ],
];
