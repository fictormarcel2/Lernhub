USE hsgg_schulwebsite;

-- 1) USER
INSERT INTO user (name, vorname, role, mail, pw) VALUES
                                                     ('Admin', 'Super', 1, 'admin@schule.de', 'hash_secret_123'),
                                                     ('Müller', 'Thomas', 2, 't.mueller@schule.de', 'hash_lehrer_456'),
                                                     ('Schmidt', 'Sarah', 2, 's.schmidt@schule.de', 'hash_lehrer_789'),
                                                     ('Klein', 'Kevin', 3, 'kevin.k@student.de', 'hash_student_001'),
                                                     ('Wagner', 'Lisa', 3, 'lisa.w@student.de', 'hash_student_002');

-- 2) FAECHER
INSERT INTO faecher (beschreibung, name, angelegt_von, bildpfad) VALUES
                                                                     ('Alles rund um Zahlen und Logik', 'Mathematik', 2, '/images/math-icon.png'),
                                                                     ('Deutsche Literatur und Grammatik', 'Deutsch', 2, '/images/deutsch.jpg'),
                                                                     ('Weltgeschichte und Politik', 'Geschichte', 1, '/images/asdasd.jpg'),
                                                                     ('Programmierung und Hardware', 'Informatik', 1, '/images/it.jpg');

-- 3) THEMEN (with quiz_zeit_limit for Mathe)
INSERT INTO themen (beschreibung, name, datei_pfad, schwierigkeitsgrad, bearbeitungsdatum, fach_id, angelegt_von, quiz_zeit_limit) VALUES
-- Mathe (5 minute timer)
('Grundlagen der Algebra', 'Lineare Gleichungen', '/pdf/bsp.pdf', 1, '2024-01-15', 1, 2, 5),
('Berechnung von Flächen und Körpern', 'Geometrie Basics', '/pdf/bsp2.pdf', 3, '2024-02-01', 1, 2, 10),

-- Deutsch (no timer)
('Die Epoche der Aufklärung', 'Faust I Analyse', '/pdf/bsp.pdf', 1, '2024-03-10', 2, 2, NULL),

-- Informatik (8 minute timer)
('Einführung in Datenbanken', 'SQL Grundlagen', '/pdf/bsp.pdf', 3, '2024-04-05', 4, 1, 8),
('Normalisierung von Tabellen', 'Datenbank Design', '/pdf/bsp.pdf', 2, '2024-04-20', 4, 1, NULL);

-- 4) VERWANDTE THEMEN
INSERT INTO verwandte_themen (themen_id_1, themen_id_2) VALUES
                                                            (4, 5),
                                                            (1, 2);

-- 5) QUIZ (with question types, points, and options)
INSERT INTO quiz_fragen (themen_id, frage_text, antwort_text, frage_typ, punkte, optionen) VALUES

-- Mathe: Lineare Gleichungen (mixed types)
(1, 'Was ist x in: 2x = 10?', '5#fünf', 'text', 1, NULL),
(1, 'Was ist x in: x + 5 = 20?', '15#fünfzehn', 'text', 1, NULL),
(1, 'Welche Zahl ergibt 3x = 27?', '9', 'multiple_choice', 2, '3#6#9#12'),
(1, 'Ist 2x + 3 = 7 eine lineare Gleichung?', 'wahr', 'true_false', 1, NULL),
(1, 'Wie nennt man den Buchstaben x in einer Gleichung?', 'variable#unbekannte', 'text', 2, NULL),
(1, 'Was ist das Ergebnis von 5x = 0?', '0#null', 'text', 1, NULL),
(1, 'Welche Operation löst x/4 = 8?', 'Multiplikation', 'multiple_choice', 2, 'Addition#Subtraktion#Multiplikation#Division'),
(1, 'x - 10 = -5. Was ist x?', '5#fünf', 'text', 1, NULL),

-- Mathe: Geometrie Basics (mixed types)
(2, 'Wie viele Seiten hat ein Dreieck?', '3#drei', 'text', 1, NULL),
(2, 'Die Formel für den Flächeninhalt eines Rechtecks ist Länge × Breite.', 'wahr', 'true_false', 1, NULL),
(2, 'Wie nennt man eine Linie von der Mitte eines Kreises zum Rand?', 'radius', 'text', 2, NULL),
(2, 'Was ist der Umfang eines Quadrats mit Seitenlänge 5?', '20#zwanzig', 'text', 2, NULL),
(2, 'Welche Form hat 4 gleiche Seiten und 4 rechte Winkel?', 'Quadrat', 'multiple_choice', 1, 'Rechteck#Quadrat#Dreieck#Kreis'),
(2, 'Ein Kreis hat Ecken.', 'falsch', 'true_false', 1, NULL),

-- SQL (mixed types)
(4, 'Welcher Befehl wählt Daten aus?', 'SELECT', 'multiple_choice', 1, 'SELECT#INSERT#UPDATE#DELETE'),
(4, 'Welcher Befehl löscht eine Tabelle komplett?', 'drop table', 'text', 2, NULL),
(4, 'Was bedeutet die Abkürzung PK?', 'primary key#primärschlüssel', 'text', 2, NULL),
(4, 'WHERE filtert Zeilen in einer Abfrage.', 'wahr', 'true_false', 1, NULL),
(4, 'Mit welchem Befehl fügt man neue Daten ein?', 'INSERT', 'multiple_choice', 1, 'SELECT#INSERT#UPDATE#CREATE'),
(4, 'SQL steht für Structured Query Language.', 'wahr', 'true_false', 1, NULL);