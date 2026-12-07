-- Nettoyage des gares mal rattachées à Abidjan
-- Ce script corrige les gares qui ont été associées à la ville d'Abidjan alors qu'elles appartiennent à d'autres villes.
-- Cas visés ici : Gare DP Centre (Bouaké) et Gare Corridor Sud (Yamoussoukro)

USE `transport-ci`;

-- 1) Vérification des lignes concernées
SELECT id, company_id, name, city, id_ville
FROM stations
WHERE id_ville = (SELECT id FROM villes WHERE nom = 'Abidjan' LIMIT 1)
  AND (
        name LIKE '%DP Centre%'
     OR name LIKE '%Centre%'
     OR name LIKE '%Corridor Sud%'
     OR name LIKE '%Corridor%'
  )
ORDER BY id;

-- 2) Correction des rattachements
UPDATE stations s
SET
    s.city = CASE
        WHEN s.name LIKE '%DP Centre%' THEN 'Bouaké'
        WHEN s.name LIKE '%Corridor Sud%' THEN 'Yamoussoukro'
        ELSE s.city
    END,
    s.id_ville = CASE
        WHEN s.name LIKE '%DP Centre%' THEN (SELECT id FROM villes WHERE nom = 'Bouaké' LIMIT 1)
        WHEN s.name LIKE '%Corridor Sud%' THEN (SELECT id FROM villes WHERE nom = 'Yamoussoukro' LIMIT 1)
        ELSE s.id_ville
    END
WHERE s.id_ville = (SELECT id FROM villes WHERE nom = 'Abidjan' LIMIT 1)
  AND (
        s.name LIKE '%DP Centre%'
     OR s.name LIKE '%Corridor Sud%'
  );

-- 3) Vérification finale
SELECT s.id, s.name, s.city, s.id_ville, v.nom AS ville_attachee
FROM stations s
LEFT JOIN villes v ON v.id = s.id_ville
WHERE s.name LIKE '%DP Centre%'
   OR s.name LIKE '%Corridor Sud%'
ORDER BY s.id;
