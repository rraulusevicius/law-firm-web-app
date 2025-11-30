-- Step 2: Insert Base Data (Service Groups, Law Firms, FAQ)
-- USE THIS SECOND
-- Updated: Singular table names

USE advokatu_tinklas;

-- Service groups (6 groups)
INSERT INTO paslaugu_grupe (pavadinimas, aprasymas) VALUES
('Civilinė teisė', 'Sutartys, nuosavybė, paveldėjimas'),
('Baudžiamoji teisė', 'Gynimas baudžiamosiose bylose'),
('Šeimos teisė', 'Skyrybos, globos klausimai'),
('Darbo teisė', 'Darbo sutartys, atleidimas iš darbo'),
('Verslo teisė', 'Įmonių steigimas, verslo sutartys'),
('Nekilnojamasis turtas', 'Sandoriai su NT, nuoma');

-- Law firms (3 firms)
INSERT INTO adv_kontora (pavadinimas, adresas, miestas, tel_numeris, el_pastas, aprasymas, darbo_laikas) VALUES
('Teisingumo advokatai', 'Laisvės al. 15', 'Kaunas', '+370 600 11111', 'info@teisingumo.lt', 'Profesionali pagalba civilinėje ir šeimos teisėje', 'I-V: 8:00-18:00'),
('Verslo teisininkų biuras', 'Gedimino pr. 25', 'Vilnius', '+370 600 22222', 'kontaktai@verslo.lt', 'Specializuojamės verslo ir darbo teisėje', 'I-V: 9:00-17:00'),
('Šeimos teisės centras', 'Vilniaus g. 10', 'Kaunas', '+370 600 33333', 'seima@centras.lt', 'Šeimos ginčų sprendimas', 'I-V: 9:00-18:00');

-- FAQ entries (4 entries)
INSERT INTO duk (klausimas, atsakymas) VALUES
('Kaip užsiregistruoti konsultacijai?', 'Prisijunkite prie sistemos, pasirinkite paslaugų tipą, tada pasirodys tinkamos advokatų kontoros. Pasirinkite norimą advokatą ir laisvą laiką.'),
('Kiek kainuoja konsultacija?', 'Konsultacijos kaina priklauso nuo advokato ir paslaugos tipo. Su kaina galite susipažinti susisiekę su pasirinkta kontora.'),
('Ar galiu atšaukti registraciją?', 'Taip, galite atšaukti registraciją prisijungę prie savo paskyros ir pasirinkę "Mano registracijos" skiltį.'),
('Kaip ilgai trunka konsultacija?', 'Standartinė konsultacija trunka 30 minučių. Jei reikia ilgesnės konsultacijos, galite registruotis į kelis laiko intervalus.');

-- Verify inserts
SELECT 'Base data inserted successfully!' as Status;
SELECT 'Service Groups:' as Info, COUNT(*) as Count FROM paslaugu_grupe
UNION ALL
SELECT 'Law Firms:' as Info, COUNT(*) as Count FROM adv_kontora
UNION ALL
SELECT 'FAQ Entries:' as Info, COUNT(*) as Count FROM duk;