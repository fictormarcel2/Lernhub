-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 16, 2025 at 05:25 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12
DROP DATABASE IF EXISTS hsgg_schulwebsite;
CREATE DATABASE hsgg_schulwebsite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hsgg_schulwebsite;

CREATE TABLE user (
                      id int8 AUTO_INCREMENT PRIMARY KEY,
                      name varchar(100) NOT NULL,
                      vorname varchar(100) NOT NULL,
                      role int8 NOT NULL,
                      mail varchar(255) NOT NULL UNIQUE,
                      pw varchar(255) NOT NULL
);

CREATE TABLE faecher (
                         id int8 AUTO_INCREMENT PRIMARY KEY,
                         beschreibung varchar(255) NOT NULL,
                         name varchar(100) NOT NULL,
                         angelegt_von int8 NOT NULL,
                         bildpfad varchar(255) NOT NULL,

                         CONSTRAINT fk_faecher_user FOREIGN KEY (angelegt_von) REFERENCES user(id)  ON DELETE CASCADE
);

create table themen (
                        id int8 AUTO_INCREMENT primary key ,
                        beschreibung varchar(255)not null ,
                        name varchar(100) not null ,
                        datei_pfad varchar(255) not null ,
                        schwierigkeitsgrad int8 not null ,
                        bearbeitungsdatum date not null ,
                        fach_id int8 not null ,
                        angelegt_von int8 NOT NULL,
                        quiz_zeit_limit INT NULL,

                        constraint fk_themen_faecher foreign key (fach_id) references faecher(id)  ON DELETE CASCADE,
                        constraint fk_themen_user foreign key (angelegt_von) references user(id)  ON DELETE CASCADE
);

create table quiz_fragen(
                            id int8 AUTO_INCREMENT primary key ,
                            themen_id int8 not null ,
                            frage_text varchar(255) not null ,
                            antwort_text varchar(255) not null ,
                            frage_typ ENUM('text', 'multiple_choice', 'true_false') NOT NULL DEFAULT 'text',
                            punkte INT NOT NULL DEFAULT 1,
                            optionen TEXT NULL,

                            constraint fk_quiz_themen foreign key (themen_id) references themen(id)  ON DELETE CASCADE
);

create table quiz_geloest(
                             quiz_id int8 not null ,
                             user_id int8 not null ,
                             PRIMARY KEY (quiz_id, user_id),

                             constraint fk_user_geloest foreign key (user_id) references user(id)  ON DELETE CASCADE,
                             constraint fk_quiz_geloest foreign key (quiz_id) references quiz_fragen(id)  ON DELETE CASCADE
);

create table themen_geloest(
                               themen_id int8 not null ,
                               user_id int8 not null ,
                               PRIMARY KEY (themen_id, user_id),

                               constraint fk_user_themen_geloest foreign key (user_id) references user(id)  ON DELETE CASCADE,
                               constraint fk_aufgabe_geloest foreign key (themen_id) references themen(id)  ON DELETE CASCADE
);

create table verwandte_themen(
                                 themen_id_1 int8 not null ,
                                 themen_id_2 int8 not null ,
                                 PRIMARY KEY (themen_id_1, themen_id_2),

                                 constraint fk_verwandte_themen_1 foreign key (themen_id_2) references themen(id)  ON DELETE CASCADE,
                                 constraint fk_verwandte_themen_2 foreign key (themen_id_1) references themen(id)  ON DELETE CASCADE
);

create table favorisierte_faecher(
                                     user_id int8 not null ,
                                     fach_id int8 not null,
                                     PRIMARY KEY (user_id, fach_id),

                                     constraint fk_fav_user foreign key (user_id) references user(id) on delete cascade ,
                                     constraint fk_fav_fach foreign key (fach_id) references faecher(id) on delete cascade
);

CREATE TABLE fach_besuche (
                              id INT AUTO_INCREMENT PRIMARY KEY,
                              user_id int8 NOT NULL,
                              fach_id int8 NOT NULL,
                              besucht_am DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                              constraint fk_besuch_user FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
                              constraint fk_besuch_fach FOREIGN KEY (fach_id) REFERENCES faecher(id) ON DELETE CASCADE
);

CREATE TABLE erfolge (
                         id INT AUTO_INCREMENT PRIMARY KEY,
                         titel VARCHAR(100) NOT NULL,
                         beschreibung VARCHAR(255) NOT NULL,
                         icon VARCHAR(50) NOT NULL DEFAULT '🏆',
                         bedingung_typ VARCHAR(50) NOT NULL,
                         bedingung_wert INT NOT NULL,
                         fach_id INT8 NULL,
                         CONSTRAINT fk_erfolge_fach FOREIGN KEY (fach_id) REFERENCES faecher(id) ON DELETE CASCADE
);

CREATE TABLE user_erfolge (
                              user_id INT8 NOT NULL,
                              erfolg_id INT NOT NULL,
                              erhalten_am DATETIME DEFAULT CURRENT_TIMESTAMP,
                              PRIMARY KEY (user_id, erfolg_id),
                              FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
                              FOREIGN KEY (erfolg_id) REFERENCES erfolge(id) ON DELETE CASCADE
);