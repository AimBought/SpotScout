-- Bezpieczne dane demonstracyjne SpotScout.
--
-- Wszystkie dane są fikcyjne: konta mają adresy w zarezerwowanej domenie .example (RFC 2606),
-- a hasła są hashami jawnego hasła demo. Plik nie zawiera danych osobowych ani sekretów.
-- Ilustracje leżą w public/images/demo/ (grafiki wektorowe przygotowane dla projektu).
--
-- Konta demo (hasło dla wszystkich: Demo1234!):
--   admin@spotscout.example      administrator
--   moderator@spotscout.example  moderator
--   ola@spotscout.example        użytkownik
--   marek@spotscout.example      użytkownik
--
-- Docker ładuje ten plik przy pierwszym starcie, po migracjach. Ten sam plik jest częścią
-- database-export.sql (zgodność sprawdza bin/check-database-export.sh). Daty są stałe,
-- więc każdy import daje identyczne dane.

INSERT INTO categories (name)
VALUES
    ('Architecture'), ('Industrial'), ('Urban'), ('Nature'), ('Drone'), ('Night'),
    ('Abandoned'), ('Ruins'), ('Underground'), ('Water'), ('Forest'), ('Mountains'),
    ('Interior'), ('Street'), ('Rural')
ON CONFLICT (name) DO NOTHING;

INSERT INTO users (name, email, password_hash, role, bio, created_at)
VALUES
    ('admin', 'admin@spotscout.example', '$2y$10$fM17zFo/OM4b.cCHiBq56.q9Q4lDw34Pp4OkhXYFv16Nmcs0LLU.6', 'admin',
        'Konto administratora w danych demonstracyjnych.', '2026-10-01 09:00:00+02'),
    ('moderator', 'moderator@spotscout.example', '$2y$10$DhyMD5ZyeWtGKHo4zGa07.Uyz5d0W8xqtWKjOSsQp0GSvEYXQYBVS', 'moderator',
        'Konto moderatora w danych demonstracyjnych.', '2026-10-01 09:05:00+02'),
    ('ola', 'ola@spotscout.example', '$2y$10$DEAbJLgj9CL5XBJNsLUhP.IpBpU.hIq2qBA39Rim7GokFZDI62QEq', 'user',
        'Fotografuję krajobrazy, najczęściej w Tatrach i na Jurze. Szukam miejsc na zdjęcia o świcie.', '2026-10-02 18:30:00+02'),
    ('marek', 'marek@spotscout.example', '$2y$10$YNSNHPg2Zgeykd1a/AhbTO1mVavYUAkxNK8RclLPaJYe2NuLxNjJS', 'user',
        'Nagrywam teledyski i reklamy. Interesują mnie industrialne wnętrza i miasto nocą.', '2026-10-03 21:10:00+02');

-- 15 spotów: 12 zatwierdzonych (Explore pokazuje paginację od 11 spotów), 2 oczekujące na
-- moderację i 1 odrzucony z powodem. Kolejność wstawiania wyznacza identyfikatory 1–15.
INSERT INTO spots (title, description, status, rejection_reason, latitude, longitude, image_path, user_id, created_at, updated_at)
SELECT s.title, s.description, s.status, s.rejection_reason, s.latitude, s.longitude, s.image_path, u.id, s.created_at, s.created_at
FROM (VALUES
    ('Zalany kamieniołom Zakrzówek',
        'Turkusowa woda otoczona wapiennymi ścianami. Najlepsze światło jest rano, gdy słońce oświetla zachodnie klify. Przy wodzie obowiązują wyznaczone ścieżki.',
        'approved', NULL, 50.03890, 19.91360, '/images/demo/quarry-lake.svg', 'ola@spotscout.example', TIMESTAMPTZ '2026-10-04 08:15:00+02'),
    ('Przędzalnia przy Księżym Młynie',
        'Ceglana fasada XIX-wiecznej przędzalni ciągnie się przez kilkaset metrów. Rytm łukowych okien dobrze wygląda w ujęciach z gimbala wzdłuż ulicy.',
        'approved', NULL, 51.75350, 19.48100, '/images/demo/old-factory.svg', 'marek@spotscout.example', '2026-10-06 17:40:00+02'),
    ('Wiadukt kolejowy nad Bobrem',
        'Kamienny wiadukt z kilkudziesięcioma łukami. Pociągi przejeżdżają kilka razy na godzinę, więc warto sprawdzić rozkład i ustawić się na łące po drugiej stronie rzeki.',
        'approved', NULL, 51.27060, 15.57070, '/images/demo/railway-viaduct.svg', 'marek@spotscout.example', '2026-10-09 12:00:00+02'),
    ('Morskie Oko o świcie',
        'Szczyty odbijają się w tafli jeziora tylko przy bezwietrznej pogodzie, najczęściej tuż po wschodzie słońca. Z parkingu to około dwóch godzin marszu.',
        'approved', NULL, 49.20100, 20.07120, '/images/demo/mountain-lake.svg', 'ola@spotscout.example', '2026-10-11 06:20:00+02'),
    ('Ruiny zamku Ogrodzieniec',
        'Ruiny zamku na wapiennych skałach Jury Krakowsko-Częstochowskiej. Teren zamku jest biletowany, ale skały wokół murów są dostępne bez ograniczeń.',
        'approved', NULL, 50.45320, 19.55260, '/images/demo/castle-ruins.svg', 'ola@spotscout.example', '2026-10-14 15:30:00+02'),
    ('Bulwary Wiślane nocą',
        'Oświetlone bulwary i panorama drugiego brzegu. Dobre miejsce na długie naświetlanie ze statywu; w weekendowe wieczory jest tu tłoczno.',
        'approved', NULL, 52.23970, 21.03060, '/images/demo/river-night.svg', 'marek@spotscout.example', '2026-10-16 22:05:00+02'),
    ('Aleja grabowa w Lesie Kabackim',
        'Prosta aleja przez stary las, która jesienią robi się złota. Mgła pojawia się tu najczęściej o świcie w październiku.',
        'approved', NULL, 52.11800, 21.05900, '/images/demo/forest-path.svg', 'ola@spotscout.example', '2026-10-19 07:45:00+02'),
    ('Sztolnia dawnej kopalni Guido',
        'Chodniki dawnej kopalni węgla udostępnione do zwiedzania. Fotografowanie i nagrywanie wymaga zgody muzeum, a statyw trzeba zgłosić przy kasie.',
        'approved', NULL, 50.29850, 18.77900, '/images/demo/mine-tunnel.svg', 'marek@spotscout.example', '2026-10-22 11:10:00+02'),
    ('Opuszczony dworzec na Dolnym Śląsku',
        'Dawny budynek dworca przy nieczynnej linii kolejowej. Budynek jest zamknięty, więc zdjęcia robimy tylko z peronu i z zewnątrz.',
        'approved', NULL, 50.43000, 16.65000, '/images/demo/abandoned-station.svg', 'marek@spotscout.example', '2026-10-25 14:25:00+01'),
    ('Drewniany kościół w Dębnie',
        'Gotycki kościół z modrzewiowego drewna. Najładniej wygląda z łąki po południowej stronie, przy dobrej przejrzystości z górami w tle.',
        'approved', NULL, 49.46450, 20.21350, '/images/demo/wooden-church.svg', 'ola@spotscout.example', '2026-10-28 16:50:00+01'),
    ('Ruchome wydmy w Łebie',
        'Wysokie wydmy między morzem a jeziorem. Rano piasek ma najładniejszy rysunek, zanim zadepczą go turyści.',
        'approved', NULL, 54.75900, 17.43800, '/images/demo/dunes.svg', 'ola@spotscout.example', '2026-10-31 09:35:00+01'),
    ('Neony na warszawskiej Pradze',
        'Kolekcja odnowionych neonów w dawnej hali fabrycznej. Najlepiej fotografować bez lampy, przy dłuższym czasie naświetlania.',
        'approved', NULL, 52.24700, 21.07000, '/images/demo/neon-signs.svg', 'marek@spotscout.example', '2026-11-03 19:15:00+01'),
    ('Połonina Wetlińska jesienią',
        'Rozległa połonina w Bieszczadach, w październiku pokryta rudymi trawami. Najlepsze widoki są z grzbietu w okolicy schroniska.',
        'pending', NULL, 49.15500, 22.54700, '/images/demo/mountain-meadow.svg', 'ola@spotscout.example', '2026-11-06 10:00:00+01'),
    ('Elektrownia Szombierki',
        'Ceglana elektrownia z wieżą zegarową. Teren jest prywatny, na zdjęcia trzeba umówić się z zarządcą.',
        'pending', NULL, 50.35700, 18.88000, '/images/demo/power-plant.svg', 'marek@spotscout.example', '2026-11-07 13:20:00+01'),
    ('Podwórko kamienicy przy Ząbkowskiej',
        'Klimatyczne podwórko starej kamienicy z drewnianymi galeriami.',
        'rejected', 'Podwórko jest zamknięte i dostępne tylko dla mieszkańców. Dodaj spot w miejscu publicznym.',
        52.25100, 21.04700, '/images/demo/tenement-yard.svg', 'ola@spotscout.example', '2026-11-02 12:40:00+01')
) AS s(title, description, status, rejection_reason, latitude, longitude, image_path, author_email, created_at)
JOIN users u ON u.email = s.author_email
ORDER BY s.created_at;

INSERT INTO spot_categories (spot_id, category_id)
SELECT s.id, c.id
FROM (VALUES
    ('Zalany kamieniołom Zakrzówek', 'Water'), ('Zalany kamieniołom Zakrzówek', 'Nature'),
    ('Przędzalnia przy Księżym Młynie', 'Industrial'), ('Przędzalnia przy Księżym Młynie', 'Architecture'),
    ('Wiadukt kolejowy nad Bobrem', 'Architecture'), ('Wiadukt kolejowy nad Bobrem', 'Industrial'),
    ('Morskie Oko o świcie', 'Mountains'), ('Morskie Oko o świcie', 'Water'), ('Morskie Oko o świcie', 'Nature'),
    ('Ruiny zamku Ogrodzieniec', 'Ruins'), ('Ruiny zamku Ogrodzieniec', 'Architecture'),
    ('Bulwary Wiślane nocą', 'Urban'), ('Bulwary Wiślane nocą', 'Night'),
    ('Aleja grabowa w Lesie Kabackim', 'Forest'), ('Aleja grabowa w Lesie Kabackim', 'Nature'),
    ('Sztolnia dawnej kopalni Guido', 'Underground'), ('Sztolnia dawnej kopalni Guido', 'Industrial'),
    ('Opuszczony dworzec na Dolnym Śląsku', 'Abandoned'), ('Opuszczony dworzec na Dolnym Śląsku', 'Rural'),
    ('Drewniany kościół w Dębnie', 'Architecture'), ('Drewniany kościół w Dębnie', 'Rural'),
    ('Ruchome wydmy w Łebie', 'Nature'), ('Ruchome wydmy w Łebie', 'Drone'),
    ('Neony na warszawskiej Pradze', 'Night'), ('Neony na warszawskiej Pradze', 'Interior'), ('Neony na warszawskiej Pradze', 'Street'),
    ('Połonina Wetlińska jesienią', 'Mountains'), ('Połonina Wetlińska jesienią', 'Nature'),
    ('Elektrownia Szombierki', 'Industrial'), ('Elektrownia Szombierki', 'Abandoned'),
    ('Podwórko kamienicy przy Ząbkowskiej', 'Street'), ('Podwórko kamienicy przy Ząbkowskiej', 'Urban')
) AS sc(title, category)
JOIN spots s ON s.title = sc.title
JOIN categories c ON c.name = sc.category;

-- Galeria: dwa zatwierdzone zdjęcia społeczności i jedno czekające na moderację.
INSERT INTO spot_images (spot_id, image_path, contributor_user_id, status, created_at)
SELECT s.id, i.image_path, u.id, i.status, i.created_at
FROM (VALUES
    ('Zalany kamieniołom Zakrzówek', '/images/demo/quarry-lake-sunset.svg', 'marek@spotscout.example', 'approved', TIMESTAMPTZ '2026-10-08 19:30:00+02'),
    ('Morskie Oko o świcie', '/images/demo/mountain-lake-evening.svg', 'marek@spotscout.example', 'approved', '2026-10-20 20:10:00+02'),
    ('Ruiny zamku Ogrodzieniec', '/images/demo/castle-ruins-gate.svg', 'marek@spotscout.example', 'pending', '2026-11-05 15:00:00+01')
) AS i(title, image_path, contributor_email, status, created_at)
JOIN spots s ON s.title = i.title
JOIN users u ON u.email = i.contributor_email
ORDER BY i.created_at;

-- Głosy: najwięcej ma Morskie Oko, więc to ono pojawia się w panelu wyróżnionego spotu.
INSERT INTO spot_upvotes (user_id, spot_id, created_at)
SELECT u.id, s.id, v.created_at
FROM (VALUES
    ('admin@spotscout.example', 'Morskie Oko o świcie', TIMESTAMPTZ '2026-10-12 08:00:00+02'),
    ('moderator@spotscout.example', 'Morskie Oko o świcie', '2026-10-12 09:00:00+02'),
    ('marek@spotscout.example', 'Morskie Oko o świcie', '2026-10-13 21:00:00+02'),
    ('moderator@spotscout.example', 'Zalany kamieniołom Zakrzówek', '2026-10-05 10:00:00+02'),
    ('marek@spotscout.example', 'Zalany kamieniołom Zakrzówek', '2026-10-08 19:35:00+02'),
    ('ola@spotscout.example', 'Przędzalnia przy Księżym Młynie', '2026-10-07 07:30:00+02'),
    ('admin@spotscout.example', 'Przędzalnia przy Księżym Młynie', '2026-10-07 12:00:00+02'),
    ('ola@spotscout.example', 'Wiadukt kolejowy nad Bobrem', '2026-10-10 18:00:00+02'),
    ('ola@spotscout.example', 'Bulwary Wiślane nocą', '2026-10-17 08:45:00+02')
) AS v(email, title, created_at)
JOIN users u ON u.email = v.email
JOIN spots s ON s.title = v.title;

INSERT INTO spot_bookmarks (user_id, spot_id, created_at)
SELECT u.id, s.id, b.created_at
FROM (VALUES
    ('ola@spotscout.example', 'Przędzalnia przy Księżym Młynie', TIMESTAMPTZ '2026-10-07 07:31:00+02'),
    ('ola@spotscout.example', 'Sztolnia dawnej kopalni Guido', '2026-10-23 20:00:00+02'),
    ('marek@spotscout.example', 'Morskie Oko o świcie', '2026-10-13 21:01:00+02')
) AS b(email, title, created_at)
JOIN users u ON u.email = b.email
JOIN spots s ON s.title = b.title;

-- Trzy otwarte zgłoszenia: zmiana kategorii, poprawka lokalizacji (z proponowaną pinezką)
-- i zdjęcie do usunięcia (wskazane w report_photos).
INSERT INTO reports (spot_id, reporter_id, report_type, description, proposed_latitude, proposed_longitude, created_at)
SELECT s.id, u.id, r.report_type, r.description, r.proposed_latitude, r.proposed_longitude, r.created_at
FROM (VALUES
    ('Ruiny zamku Ogrodzieniec', 'marek@spotscout.example', 'category',
        'Wokół ruin są skałki i łąki, przydałaby się też kategoria Nature.', NULL::NUMERIC, NULL::NUMERIC, TIMESTAMPTZ '2026-11-04 18:00:00+01'),
    ('Bulwary Wiślane nocą', 'ola@spotscout.example', 'location',
        'Pinezka stoi na jezdni, a punkt widokowy jest kilkaset metrów dalej, przy schodach nad rzeką.', 52.24120, 21.03500, '2026-11-05 09:30:00+01'),
    ('Drewniany kościół w Dębnie', 'marek@spotscout.example', 'photo',
        'Na zdjęciu głównym widać tablicę rejestracyjną zaparkowanego samochodu. Warto je wymienić.', NULL, NULL, '2026-11-06 17:45:00+01')
) AS r(title, reporter_email, report_type, description, proposed_latitude, proposed_longitude, created_at)
JOIN spots s ON s.title = r.title
JOIN users u ON u.email = r.reporter_email
ORDER BY r.created_at;

-- Zgłoszenie zdjęcia wskazuje zdjęcie główne spotu (spot_image_id = NULL).
INSERT INTO report_photos (report_id, spot_image_id)
SELECT r.id, NULL
FROM reports r
JOIN spots s ON s.id = r.spot_id
WHERE r.report_type = 'photo' AND s.title = 'Drewniany kościół w Dębnie';

-- Powiadomienia w tych samych formatach, które tworzy aplikacja: klucz tekstu z katalogu tłumaczeń
-- i parametry (migracja 26), więc każdy widzi je w języku swojego interfejsu.
INSERT INTO notifications (user_id, message_key, message_params, is_read, created_at)
SELECT u.id, n.message_key, n.message_params, n.is_read, n.created_at
FROM (VALUES
    ('ola@spotscout.example', 'notification.spot_approved', jsonb_build_object('title', 'Morskie Oko o świcie'), TRUE, TIMESTAMPTZ '2026-10-11 10:00:00+02'),
    ('marek@spotscout.example', 'notification.photo_approved', jsonb_build_object('title', 'Zalany kamieniołom Zakrzówek'), TRUE, '2026-10-09 08:00:00+02'),
    ('marek@spotscout.example', 'notification.photo_approved', jsonb_build_object('title', 'Morskie Oko o świcie'), FALSE, '2026-10-21 08:00:00+02'),
    ('ola@spotscout.example', 'notification.spot_rejected', jsonb_build_object('title', 'Podwórko kamienicy przy Ząbkowskiej', 'reason', 'Podwórko jest zamknięte i dostępne tylko dla mieszkańców. Dodaj spot w miejscu publicznym.'), FALSE, '2026-11-03 09:00:00+01')
) AS n(email, message_key, message_params, is_read, created_at)
JOIN users u ON u.email = n.email
ORDER BY n.created_at;

-- Powiadomienia moderacji o oczekujących spotach, zdjęciu i zgłoszeniach (jak w NotificationRepository).
INSERT INTO notifications (user_id, message_key, message_params, created_at)
SELECT u.id, 'notification.pending_spot', jsonb_build_object('title', s.title, 'id', s.id), s.created_at
FROM spots s
JOIN users u ON u.role IN ('moderator', 'admin') AND u.id <> s.user_id
WHERE s.status = 'pending'
ORDER BY s.created_at, u.id;

INSERT INTO notifications (user_id, message_key, message_params, created_at)
SELECT u.id, 'notification.pending_photo', jsonb_build_object('title', s.title, 'id', si.id), si.created_at
FROM spot_images si
JOIN spots s ON s.id = si.spot_id
JOIN users u ON u.role IN ('moderator', 'admin') AND u.id <> si.contributor_user_id
WHERE si.status = 'pending'
ORDER BY si.created_at, u.id;

INSERT INTO notifications (user_id, message_key, message_params, created_at)
SELECT u.id, 'notification.pending_report', jsonb_build_object('title', s.title, 'id', r.id), r.created_at
FROM reports r
JOIN spots s ON s.id = r.spot_id
JOIN users u ON u.role IN ('moderator', 'admin') AND u.id <> r.reporter_id
WHERE r.status = 'pending'
ORDER BY r.created_at, u.id;
