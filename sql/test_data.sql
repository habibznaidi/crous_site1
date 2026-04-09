-- ── Utilisation de la base de données ───────────────────
USE crous_site;

-- ── FAQ (Questions Fréquentes) ──────────────────────────
INSERT INTO faq (question, reponse, ordre) VALUES
('Quels sont les horaires d\'ouverture du restaurant ?', 'Le restaurant est ouvert du lundi au vendredi, de 11h30 à 14h00 pour le déjeuner, et de 18h30 à 20h30 pour le dîner.', 1),
('Comment recharger mon compte Izly ?', 'Vous pouvez recharger votre compte Izly via l\'application mobile Izly ou sur le site officiel izly.fr par carte bancaire ou virement.', 2),
('Je suis boursier, quel est le tarif de mon repas ?', 'Pour les étudiants boursiers (ou précaires identifiés), le repas complet est au tarif social de 1€. Pour les autres, il est de 3,30€.', 3),
('Puis-je annuler une commande déjà validée ?', 'Une commande peut être annulée tant qu\'elle n\'est pas passée en statut "En cours de préparation". Une fois préparée, l\'annulation n\'est plus possible.', 4),
('Quels sont les allergènes présents dans les plats ?', 'La liste des allergènes est affichée sur chaque fiche plat lors de votre sélection et également disponible à l\'entrée du restaurant.', 5)
ON DUPLICATE KEY UPDATE reponse=VALUES(reponse);

-- ── Réclamations (Suggestions et Problèmes) ───────────
INSERT INTO reclamations (nom, type, message, statut) VALUES
('Alice Dupont', 'suggestion', 'Serait-il possible d\'ajouter plus d\'options végétaliennes au menu du mercredi ?', 'nouvelle'),
('Bob Martin', 'probleme', 'Ma commande #123 a été débitée deux fois sur mon compte Izly.', 'en_cours'),
('Jean Durand', 'probleme', 'Le distributeur de pain était vide aujourd\'hui à 13h15.', 'traitee');

-- ── Avis (Reviews) ──────────────────────────────────────
-- On suppose que les utilisateurs 1 (Alice) et 2 (Bob) existent
INSERT INTO avis (user_id, titre, description, note) VALUES
(1, 'Excellent repas !', 'Le poulet rôti était parfaitement cuit et le gratin dauphinois délicieux. Je recommande !', 5),
(2, 'Correct pour le prix', 'C\'est un bon rapport qualité/prix, même si l\'attente était un peu longue aujourd\'hui.', 3),
(1, 'Super service', 'Le personnel est toujours très accueillant et souriant.', 4),
(2, 'Déception sur le dessert', 'La tarte aux pommes était un peu trop sèche à mon goût.', 2);

-- ── Forum (Commentaires et Discussions) ───────────────
-- Commentaires racines
INSERT INTO forum_comments (user_id, contenu, anonyme) VALUES
(1, 'Est-ce que quelqu\'un sait si le menu de demain contient du poisson ?', 0),
(2, 'Le nouveau curry de légumes est vraiment top, allez-y les yeux fermés !', 0),
(NULL, 'J\'aime beaucoup l\'ambiance calme du soir au restaurant.', 1);

-- Réponses (Threads)
SET @id_comm_1 = (SELECT id FROM forum_comments WHERE contenu LIKE 'Est-ce que quelqu%' LIMIT 1);
INSERT INTO forum_comments (user_id, parent_id, contenu, anonyme) VALUES
(3, @id_comm_1, 'Oui, c\'est du saumon grillé demain !', 0),
(1, @id_comm_1, 'Super, merci pour l\'info !', 0);

-- Réactions (Likes/Dislikes)
SET @id_comm_2 = (SELECT id FROM forum_comments WHERE contenu LIKE 'Le nouveau curry%' LIMIT 1);
INSERT IGNORE INTO forum_reactions (comment_id, user_id, type) VALUES
(@id_comm_2, 1, 'like'),
(@id_comm_2, 3, 'like'),
(@id_comm_1, 2, 'like');

-- ── Commandes avec tous les états ────────────────────
-- On récupère un ID de menu actif (aujourd'hui par exemple), sinon le premier disponible
SET @menu_id = COALESCE(
    (SELECT id FROM menus WHERE jour = CURDATE() LIMIT 1),
    (SELECT id FROM menus LIMIT 1)
);

-- 1. Commande EN ATTENTE (Alice)
INSERT INTO commandes (user_id, menu_id, total_pts, total_prix, creneau, statut) VALUES
(1, @menu_id, 6, 1.00, '12h00', 'en_attente');
SET @cmd_id_1 = LAST_INSERT_ID();

-- 2. Commande VALIDÉE (Bob)
INSERT INTO commandes (user_id, menu_id, total_pts, total_prix, creneau, statut) VALUES
(2, @menu_id, 6, 3.30, '12h15', 'validee');
SET @cmd_id_2 = LAST_INSERT_ID();

-- 3. Commande PRÊTE (Alice)
INSERT INTO commandes (user_id, menu_id, total_pts, total_prix, creneau, statut) VALUES
(1, @menu_id, 6, 1.00, '12h30', 'prete');
SET @cmd_id_3 = LAST_INSERT_ID();

-- 4. Commande RÉCUPÉRÉE (Bob)
INSERT INTO commandes (user_id, menu_id, total_pts, total_prix, creneau, statut) VALUES
(2, @menu_id, 6, 3.30, '12h45', 'recuperee');
SET @cmd_id_4 = LAST_INSERT_ID();

-- 5. Commande ANNULÉE (Alice)
INSERT INTO commandes (user_id, menu_id, total_pts, total_prix, creneau, statut) VALUES
(1, @menu_id, 6, 0.00, '13h00', 'annulee');
SET @cmd_id_5 = LAST_INSERT_ID();

-- ── Plats associés aux commandes ──────────────────────
-- On associe quelques plats (on prend des IDs existant pour ce menu)
SET @plat_entree = (SELECT id FROM plats WHERE menu_id = @menu_id AND categorie = 'Entrée' LIMIT 1);
SET @plat_principal = (SELECT id FROM plats WHERE menu_id = @menu_id AND categorie = 'Plat principal' LIMIT 1);
SET @plat_dessert = (SELECT id FROM plats WHERE menu_id = @menu_id AND categorie = 'Dessert' LIMIT 1);

INSERT INTO commande_plats (commande_id, plat_id) VALUES
(@cmd_id_1, @plat_entree), (@cmd_id_1, @plat_principal), (@cmd_id_1, @plat_dessert),
(@cmd_id_2, @plat_entree), (@cmd_id_2, @plat_principal), (@cmd_id_2, @plat_dessert),
(@cmd_id_3, @plat_entree), (@cmd_id_3, @plat_principal), (@cmd_id_3, @plat_dessert),
(@cmd_id_4, @plat_entree), (@cmd_id_4, @plat_principal), (@cmd_id_4, @plat_dessert),
(@cmd_id_5, @plat_entree), (@cmd_id_5, @plat_principal), (@cmd_id_5, @plat_dessert);
