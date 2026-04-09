CREATE DATABASE IF NOT EXISTS crous_site CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crous_site;

-- ── Utilisateurs ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    email    VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role     ENUM('etudiant','admin') NOT NULL DEFAULT 'etudiant',
    nom      VARCHAR(100),
    prenom   VARCHAR(100),
    boursier TINYINT(1) DEFAULT 0,
    izly_balance DECIMAL(6,2) DEFAULT 30.00
);

INSERT INTO users (email, password, role, nom, prenom, boursier) VALUES
('ab@cd.com', '1234',  'etudiant', 'Dupont',  'Alice', 1),
('non@boursier.com', '1234', 'etudiant', 'Martin', 'Bob', 0),
('AA@BB.com', '12345', 'admin',    'Admin',   'CROUS', 0)
ON DUPLICATE KEY UPDATE boursier=VALUES(boursier);

-- ── Menus (un par jour) ───────────────────────────────────
CREATE TABLE IF NOT EXISTS menus (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    jour        DATE NOT NULL UNIQUE,
    label       VARCHAR(100) DEFAULT NULL,
    actif       TINYINT(1) DEFAULT 1
);

-- ── Plats ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS plats (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    menu_id     INT NOT NULL,
    categorie   ENUM('Entrée','Plat principal','Dessert','Supplément') NOT NULL,
    nom         VARCHAR(150) NOT NULL,
    description TEXT,
    points      INT NOT NULL DEFAULT 0,
    prix_supp   DECIMAL(5,2) DEFAULT NULL,   -- NULL = inclus dans les 6pts ; 1.00 = supplément payant
    stock       INT NOT NULL DEFAULT 50,
    vegetarien  TINYINT(1) DEFAULT 0,
    halal       TINYINT(1) DEFAULT 0,
    sans_porc   TINYINT(1) DEFAULT 0,
    sans_gluten TINYINT(1) DEFAULT 0,
    calories    INT DEFAULT NULL,
    allergenes  VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE
);

-- ── Commandes ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    menu_id INT NOT NULL,
    total_pts INT NOT NULL,
    total_prix DECIMAL(6,2) NOT NULL,
    creneau VARCHAR(10) NOT NULL,
    statut ENUM('en_attente', 'validee', 'prete', 'recuperee', 'annulee') DEFAULT 'en_attente',
    alert_student TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (menu_id) REFERENCES menus(id)
);

CREATE TABLE IF NOT EXISTS commande_plats (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    plat_id     INT NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (plat_id)     REFERENCES plats(id)
);

-- ══════════════════════════════════════════════════════════
-- DONNÉES DE DÉMONSTRATION — 5 jours (lundi→vendredi)
-- On insère pour la semaine EN COURS dynamiquement via PHP
-- mais on ajoute aussi des dates fixes pour les tests.
-- ══════════════════════════════════════════════════════════

-- Lundi
INSERT INTO menus (jour, label) VALUES (CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY, 'Menu Lundi')
ON DUPLICATE KEY UPDATE label=label;

SET @lundi_id = LAST_INSERT_ID();
-- Si déjà existant, récupère l'id
SET @lundi_id = (SELECT id FROM menus WHERE jour = CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY);

INSERT INTO plats (menu_id,categorie,nom,description,points,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@lundi_id,'Entrée','Salade César','Salade fraîche, poulet grillé, parmesan, croûtons.',2,40,0,0,1,180,'Gluten, Lactose'),
(@lundi_id,'Entrée','Soupe de légumes','Soupe maison aux légumes de saison.',1,60,1,1,1,90,NULL),
(@lundi_id,'Plat principal','Poulet rôti','Filet rôti, pommes de terre, haricots verts.',3,35,0,1,1,420,'Aucun'),
(@lundi_id,'Plat principal','Gratin dauphinois','Gratin crémeux, salade verte.',3,20,1,1,1,380,'Lactose'),
(@lundi_id,'Plat principal','Pâtes bolognaise','Pâtes fraîches, sauce maison.',3,10,0,0,0,450,'Gluten'),
(@lundi_id,'Dessert','Yaourt nature','Yaourt 125g.',1,80,1,1,1,60,'Lactose'),
(@lundi_id,'Dessert','Tarte aux pommes','Part de tarte maison.',2,25,1,1,1,280,'Gluten, Oeufs'),
(@lundi_id,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(@lundi_id,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten');

-- Mardi
INSERT INTO menus (jour, label) VALUES (CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 1 DAY, 'Menu Mardi')
ON DUPLICATE KEY UPDATE label=label;
SET @mardi_id = (SELECT id FROM menus WHERE jour = CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 1 DAY);

INSERT INTO plats (menu_id,categorie,nom,description,points,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@mardi_id,'Entrée','Crudités maison','Carottes, concombre, tomates, vinaigrette.',1,50,1,1,1,70,NULL),
(@mardi_id,'Entrée','Velouté de potiron','Velouté onctueux à la crème.',2,45,1,1,1,120,'Lactose'),
(@mardi_id,'Plat principal','Saumon grillé','Filet de saumon, riz basmati, brocolis.',3,30,0,1,1,390,'Poisson'),
(@mardi_id,'Plat principal','Lasagnes végétariennes','Lasagnes aux légumes grillés.',3,25,1,1,1,400,'Gluten, Lactose'),
(@mardi_id,'Plat principal','Steak haché','Steak haché, frites, salade.',3,28,0,0,1,520,'Aucun'),
(@mardi_id,'Dessert','Mousse au chocolat','Mousse maison 100g.',2,35,1,1,1,210,'Oeufs, Lactose'),
(@mardi_id,'Dessert','Fruit de saison','Pomme ou banane.',1,70,1,1,1,80,NULL),
(@mardi_id,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(@mardi_id,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten');

-- Mercredi
INSERT INTO menus (jour, label) VALUES (CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 2 DAY, 'Menu Mercredi')
ON DUPLICATE KEY UPDATE label=label;
SET @mercredi_id = (SELECT id FROM menus WHERE jour = CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 2 DAY);

INSERT INTO plats (menu_id,categorie,nom,description,points,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@mercredi_id,'Entrée','Taboulé','Semoule, légumes frais, herbes.',2,40,1,1,1,160,'Gluten'),
(@mercredi_id,'Entrée','Melon',  'Demi melon frais.',1,55,1,1,1,50,NULL),
(@mercredi_id,'Plat principal','Tajine de poulet','Tajine au citron et olives, semoule.',3,32,0,1,1,440,'Gluten'),
(@mercredi_id,'Plat principal','Quiche lorraine','Part de quiche, salade.',3,22,1,0,0,460,'Gluten, Lactose, Oeufs'),
(@mercredi_id,'Plat principal','Curry de légumes','Légumes au curry, riz.',3,30,1,1,1,350,'Aucun'),
(@mercredi_id,'Dessert','Crème brûlée','Crème brûlée maison.',2,20,1,1,1,230,'Lactose, Oeufs'),
(@mercredi_id,'Dessert','Compote de pommes','Compote sans sucre ajouté.',1,60,1,1,1,70,NULL),
(@mercredi_id,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(@mercredi_id,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten');

-- Jeudi
INSERT INTO menus (jour, label) VALUES (CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 3 DAY, 'Menu Jeudi')
ON DUPLICATE KEY UPDATE label=label;
SET @jeudi_id = (SELECT id FROM menus WHERE jour = CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 3 DAY);

INSERT INTO plats (menu_id,categorie,nom,description,points,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@jeudi_id,'Entrée','Salade niçoise','Thon, tomates, olives, oeufs.',2,35,0,1,1,200,'Poisson, Oeufs'),
(@jeudi_id,'Entrée','Potage Saint-Germain','Velouté aux petits pois.',1,50,1,1,1,100,NULL),
(@jeudi_id,'Plat principal','Boeuf bourguignon','Boeuf mijoté, carottes, pommes de terre.',3,28,0,0,0,480,'Aucun'),
(@jeudi_id,'Plat principal','Poêlée de légumes','Légumes sautés, riz complet.',2,40,1,1,1,290,'Aucun'),
(@jeudi_id,'Plat principal','Merlu sauce persil','Filet de merlu, purée maison.',3,25,0,1,1,360,'Poisson, Lactose'),
(@jeudi_id,'Dessert','Île flottante','Oeufs en neige, caramel.',2,18,1,1,1,190,'Lactose, Oeufs'),
(@jeudi_id,'Dessert','Yaourt aux fruits','Yaourt 125g.',1,65,1,1,1,90,'Lactose'),
(@jeudi_id,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(@jeudi_id,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten');

-- Vendredi
INSERT INTO menus (jour, label) VALUES (CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 4 DAY, 'Menu Vendredi')
ON DUPLICATE KEY UPDATE label=label;
SET @vendredi_id = (SELECT id FROM menus WHERE jour = CURDATE() - INTERVAL WEEKDAY(CURDATE()) DAY + INTERVAL 4 DAY);

INSERT INTO plats (menu_id,categorie,nom,description,points,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@vendredi_id,'Entrée','Betteraves vinaigrette','Betteraves rouges, persil.',1,45,1,1,1,80,NULL),
(@vendredi_id,'Entrée','Velouté de champignons','Champignons crémeux.',2,40,1,1,1,130,'Lactose'),
(@vendredi_id,'Plat principal','Hachis parmentier','Boeuf haché, purée dorée.',3,30,0,0,0,450,'Lactose'),
(@vendredi_id,'Plat principal','Omelette aux fines herbes','Omelette moelleuse, salade.',2,35,1,1,1,280,'Oeufs, Lactose'),
(@vendredi_id,'Plat principal','Couscous royal','Semoule, légumes, merguez.',3,20,0,1,0,520,'Gluten'),
(@vendredi_id,'Dessert','Fondant chocolat','Fondant coulant maison.',2,15,1,1,1,310,'Gluten, Oeufs, Lactose'),
(@vendredi_id,'Dessert','Salade de fruits','Salade de fruits frais.',1,55,1,1,1,75,NULL),
(@vendredi_id,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(@vendredi_id,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten');

-- ── Suppléments PAYANTS (1€, hors 6pts) ─────────────────
-- Ces suppléments s'ajoutent APRÈS les 6 pts, au prix de 1€
-- On les insère dans le menu du lundi pour l'exemple
INSERT INTO plats (menu_id,categorie,nom,description,points,prix_supp,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@lundi_id,'Supplément','Fromage','Portion de fromage.',0,1.00,100,1,1,1,120,'Lactose'),
(@lundi_id,'Supplément','Boisson sucrée','Canette 33cl.',0,1.00,80,1,1,1,140,NULL),
(@lundi_id,'Supplément','Dessert extra','Deuxième dessert.',0,1.00,40,1,1,1,200,NULL);

INSERT INTO plats (menu_id,categorie,nom,description,points,prix_supp,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@mardi_id,'Supplément','Fromage','Portion de fromage.',0,1.00,100,1,1,1,120,'Lactose'),
(@mardi_id,'Supplément','Boisson sucrée','Canette 33cl.',0,1.00,80,1,1,1,140,NULL),
(@mardi_id,'Supplément','Dessert extra','Deuxième dessert.',0,1.00,40,1,1,1,200,NULL);

INSERT INTO plats (menu_id,categorie,nom,description,points,prix_supp,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@mercredi_id,'Supplément','Fromage','Portion de fromage.',0,1.00,100,1,1,1,120,'Lactose'),
(@mercredi_id,'Supplément','Boisson sucrée','Canette 33cl.',0,1.00,80,1,1,1,140,NULL),
(@mercredi_id,'Supplément','Dessert extra','Deuxième dessert.',0,1.00,40,1,1,1,200,NULL);

INSERT INTO plats (menu_id,categorie,nom,description,points,prix_supp,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@jeudi_id,'Supplément','Fromage','Portion de fromage.',0,1.00,100,1,1,1,120,'Lactose'),
(@jeudi_id,'Supplément','Boisson sucrée','Canette 33cl.',0,1.00,80,1,1,1,140,NULL),
(@jeudi_id,'Supplément','Dessert extra','Deuxième dessert.',0,1.00,40,1,1,1,200,NULL);

INSERT INTO plats (menu_id,categorie,nom,description,points,prix_supp,stock,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(@vendredi_id,'Supplément','Fromage','Portion de fromage.',0,1.00,100,1,1,1,120,'Lactose'),
(@vendredi_id,'Supplément','Boisson sucrée','Canette 33cl.',0,1.00,80,1,1,1,140,NULL),
(@vendredi_id,'Supplément','Dessert extra','Deuxième dessert.',0,1.00,40,1,1,1,200,NULL);

-- ══════════════════════════════════════════════════════════
-- TABLE MENU_TEMPLATES — Plats prédéfinis par jour de semaine
-- jour_semaine : 1=Lundi, 2=Mardi, 3=Mercredi, 4=Jeudi, 5=Vendredi
-- ══════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS menu_templates (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    jour_semaine TINYINT NOT NULL COMMENT '1=Lun, 2=Mar, 3=Mer, 4=Jeu, 5=Ven',
    categorie    ENUM('Entrée','Plat principal','Dessert','Supplément') NOT NULL,
    nom          VARCHAR(150) NOT NULL,
    description  TEXT,
    points       INT NOT NULL DEFAULT 0,
    prix_supp    DECIMAL(5,2) DEFAULT NULL,
    stock_defaut INT NOT NULL DEFAULT 50,
    vegetarien   TINYINT(1) DEFAULT 0,
    halal        TINYINT(1) DEFAULT 0,
    sans_porc    TINYINT(1) DEFAULT 0,
    sans_gluten  TINYINT(1) DEFAULT 0,
    calories     INT DEFAULT NULL,
    allergenes   VARCHAR(255) DEFAULT NULL
);

-- ── LUNDI ─────────────────────────────────────────────────
INSERT INTO menu_templates (jour_semaine,categorie,nom,description,points,stock_defaut,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(1,'Entrée','Salade César','Salade fraîche, poulet grillé, parmesan, croûtons.',2,40,0,0,1,180,'Gluten, Lactose'),
(1,'Entrée','Soupe de légumes','Soupe maison aux légumes de saison.',1,60,1,1,1,90,NULL),
(1,'Plat principal','Poulet rôti','Filet rôti, pommes de terre, haricots verts.',3,35,0,1,1,420,NULL),
(1,'Plat principal','Gratin dauphinois','Gratin crémeux, salade verte.',3,20,1,1,1,380,'Lactose'),
(1,'Plat principal','Pâtes bolognaise','Pâtes fraîches, sauce maison.',3,10,0,0,0,450,'Gluten'),
(1,'Dessert','Yaourt nature','Yaourt 125g.',1,80,1,1,1,60,'Lactose'),
(1,'Dessert','Tarte aux pommes','Part de tarte maison.',2,25,1,1,1,280,'Gluten, Oeufs'),
(1,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(1,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten'),
(1,'Supplément','Fromage','Portion de fromage.',0,100,1,1,1,120,'Lactose'),
(1,'Supplément','Boisson sucrée','Canette 33cl.',0,80,1,1,1,140,NULL),
(1,'Supplément','Dessert extra','Deuxième dessert.',0,40,1,1,1,200,NULL);
UPDATE menu_templates SET prix_supp=1.00 WHERE jour_semaine=1 AND nom IN ('Fromage','Boisson sucrée','Dessert extra');

-- ── MARDI ─────────────────────────────────────────────────
INSERT INTO menu_templates (jour_semaine,categorie,nom,description,points,stock_defaut,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(2,'Entrée','Crudités maison','Carottes, concombre, tomates, vinaigrette.',1,50,1,1,1,70,NULL),
(2,'Entrée','Velouté de potiron','Velouté onctueux à la crème.',2,45,1,1,1,120,'Lactose'),
(2,'Plat principal','Saumon grillé','Filet de saumon, riz basmati, brocolis.',3,30,0,1,1,390,'Poisson'),
(2,'Plat principal','Lasagnes végétariennes','Lasagnes aux légumes grillés.',3,25,1,1,1,400,'Gluten, Lactose'),
(2,'Plat principal','Steak haché','Steak haché, frites, salade.',3,28,0,0,1,520,NULL),
(2,'Dessert','Mousse au chocolat','Mousse maison 100g.',2,35,1,1,1,210,'Oeufs, Lactose'),
(2,'Dessert','Fruit de saison','Pomme ou banane.',1,70,1,1,1,80,NULL),
(2,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(2,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten'),
(2,'Supplément','Fromage','Portion de fromage.',0,100,1,1,1,120,'Lactose'),
(2,'Supplément','Boisson sucrée','Canette 33cl.',0,80,1,1,1,140,NULL),
(2,'Supplément','Dessert extra','Deuxième dessert.',0,40,1,1,1,200,NULL);
UPDATE menu_templates SET prix_supp=1.00 WHERE jour_semaine=2 AND nom IN ('Fromage','Boisson sucrée','Dessert extra');

-- ── MERCREDI ──────────────────────────────────────────────
INSERT INTO menu_templates (jour_semaine,categorie,nom,description,points,stock_defaut,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(3,'Entrée','Taboulé','Semoule, légumes frais, herbes.',2,40,1,1,1,160,'Gluten'),
(3,'Entrée','Melon','Demi melon frais.',1,55,1,1,1,50,NULL),
(3,'Plat principal','Tajine de poulet','Tajine au citron et olives, semoule.',3,32,0,1,1,440,'Gluten'),
(3,'Plat principal','Quiche lorraine','Part de quiche, salade.',3,22,1,0,0,460,'Gluten, Lactose, Oeufs'),
(3,'Plat principal','Curry de légumes','Légumes au curry, riz.',3,30,1,1,1,350,NULL),
(3,'Dessert','Crème brûlée','Crème brûlée maison.',2,20,1,1,1,230,'Lactose, Oeufs'),
(3,'Dessert','Compote de pommes','Compote sans sucre ajouté.',1,60,1,1,1,70,NULL),
(3,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(3,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten'),
(3,'Supplément','Fromage','Portion de fromage.',0,100,1,1,1,120,'Lactose'),
(3,'Supplément','Boisson sucrée','Canette 33cl.',0,80,1,1,1,140,NULL),
(3,'Supplément','Dessert extra','Deuxième dessert.',0,40,1,1,1,200,NULL);
UPDATE menu_templates SET prix_supp=1.00 WHERE jour_semaine=3 AND nom IN ('Fromage','Boisson sucrée','Dessert extra');

-- ── JEUDI ─────────────────────────────────────────────────
INSERT INTO menu_templates (jour_semaine,categorie,nom,description,points,stock_defaut,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(4,'Entrée','Salade niçoise','Thon, tomates, olives, oeufs.',2,35,0,1,1,200,'Poisson, Oeufs'),
(4,'Entrée','Potage Saint-Germain','Velouté aux petits pois.',1,50,1,1,1,100,NULL),
(4,'Plat principal','Boeuf bourguignon','Boeuf mijoté, carottes, pommes de terre.',3,28,0,0,0,480,NULL),
(4,'Plat principal','Poêlée de légumes','Légumes sautés, riz complet.',2,40,1,1,1,290,NULL),
(4,'Plat principal','Merlu sauce persil','Filet de merlu, purée maison.',3,25,0,1,1,360,'Poisson, Lactose'),
(4,'Dessert','Île flottante','Oeufs en neige, caramel.',2,18,1,1,1,190,'Lactose, Oeufs'),
(4,'Dessert','Yaourt aux fruits','Yaourt 125g.',1,65,1,1,1,90,'Lactose'),
(4,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(4,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten'),
(4,'Supplément','Fromage','Portion de fromage.',0,100,1,1,1,120,'Lactose'),
(4,'Supplément','Boisson sucrée','Canette 33cl.',0,80,1,1,1,140,NULL),
(4,'Supplément','Dessert extra','Deuxième dessert.',0,40,1,1,1,200,NULL);
UPDATE menu_templates SET prix_supp=1.00 WHERE jour_semaine=4 AND nom IN ('Fromage','Boisson sucrée','Dessert extra');

-- ── VENDREDI ──────────────────────────────────────────────
INSERT INTO menu_templates (jour_semaine,categorie,nom,description,points,stock_defaut,vegetarien,halal,sans_porc,calories,allergenes) VALUES
(5,'Entrée','Betteraves vinaigrette','Betteraves rouges, persil.',1,45,1,1,1,80,NULL),
(5,'Entrée','Velouté de champignons','Champignons crémeux.',2,40,1,1,1,130,'Lactose'),
(5,'Plat principal','Hachis parmentier','Boeuf haché, purée dorée.',3,30,0,0,0,450,'Lactose'),
(5,'Plat principal','Omelette aux fines herbes','Omelette moelleuse, salade.',2,35,1,1,1,280,'Oeufs, Lactose'),
(5,'Plat principal','Couscous royal','Semoule, légumes, merguez.',3,20,0,1,0,520,'Gluten'),
(5,'Dessert','Fondant chocolat','Fondant coulant maison.',2,15,1,1,1,310,'Gluten, Oeufs, Lactose'),
(5,'Dessert','Salade de fruits','Salade de fruits frais.',1,55,1,1,1,75,NULL),
(5,'Supplément','Eau minérale','Bouteille 50cl.',0,200,1,1,1,0,NULL),
(5,'Supplément','Pain','Portion de pain.',0,150,1,1,1,80,'Gluten'),
(5,'Supplément','Fromage','Portion de fromage.',0,100,1,1,1,120,'Lactose'),
(5,'Supplément','Boisson sucrée','Canette 33cl.',0,80,1,1,1,140,NULL),
(5,'Supplément','Dessert extra','Deuxième dessert.',0,40,1,1,1,200,NULL);
UPDATE menu_templates SET prix_supp=1.00 WHERE jour_semaine=5 AND nom IN ('Fromage','Boisson sucrée','Dessert extra');

-- ── Nouvelles colonnes pour l'authentification avancée ──────────
-- (À exécuter si la table users existe déjà)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS email_token    VARCHAR(128) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS email_confirmed TINYINT(1)  DEFAULT 1,
    ADD COLUMN IF NOT EXISTS reset_token    VARCHAR(128) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS reset_expires  DATETIME    DEFAULT NULL;

-- Les comptes existants (de démonstration) sont déjà confirmés
UPDATE users SET email_confirmed = 1 WHERE email_confirmed IS NULL OR email_confirmed = 0;
-- ── Forum Commentaires ─────────────────────────────────
CREATE TABLE IF NOT EXISTS forum_comments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT DEFAULT NULL,             -- NULL si anonyme
    parent_id   INT DEFAULT NULL,             -- NULL si commentaire racine
    contenu     TEXT NOT NULL,
    anonyme     TINYINT(1) DEFAULT 0,
    signale     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (parent_id) REFERENCES forum_comments(id) ON DELETE CASCADE
);

-- ── Forum Réactions (likes/dislikes) ──────────────────
CREATE TABLE IF NOT EXISTS forum_reactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    comment_id  INT NOT NULL,
    user_id     INT NOT NULL,
    type        ENUM('like','dislike') NOT NULL,
    UNIQUE KEY uniq_reaction (comment_id, user_id),
    FOREIGN KEY (comment_id) REFERENCES forum_comments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE
);

-- ── FAQ ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS faq (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    question    VARCHAR(500) NOT NULL,
    reponse     TEXT NOT NULL,
    ordre       INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── Réclamations ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reclamations (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    type       ENUM('suggestion','probleme') NOT NULL,
    message    TEXT NOT NULL,
    statut     ENUM('nouvelle','en_cours','traitee') DEFAULT 'nouvelle',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── Avis ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS avis (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    titre      VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    note       TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
