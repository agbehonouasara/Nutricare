-- ============================================================
-- Indices glycémiques pour la table ALIMENT (CIQUAL 2025)
-- Sources : Atkinson et al. 2008 AJCN, Foster-Powell et al. 2002 AJCN,
--           Université de Sydney — valeurs moyennes publiées.
-- Méthode : correspondance par catégorie puis par mots-clés dans le nom.
-- IG = 0 pour aliments sans glucides (viandes, poissons, matières grasses).
-- ============================================================

-- 1. Catégories à IG 0 (pas d'impact glycémique)
UPDATE ALIMENT SET indice_glycemique = 0
WHERE categorie IN ('viandes, oeufs, poissons', 'matières grasses');

-- 2. IG 0 par mots-clés (viandes/poissons hors catégorie attendue)
UPDATE ALIMENT SET indice_glycemique = 0
WHERE indice_glycemique IS NULL AND (
    nom LIKE '%poulet%' OR nom LIKE '%dinde%' OR nom LIKE '%bœuf%' OR nom LIKE '%boeuf%'
    OR nom LIKE '%veau%' OR nom LIKE '%porc%' OR nom LIKE '%agneau%' OR nom LIKE '%lapin%'
    OR nom LIKE '%saumon%' OR nom LIKE '%thon%' OR nom LIKE '%cabillaud%' OR nom LIKE '%merlan%'
    OR nom LIKE '%sardine%' OR nom LIKE '%maquereau%' OR nom LIKE '%truite%' OR nom LIKE '%bar%'
    OR nom LIKE '%dorade%' OR nom LIKE '%crevette%' OR nom LIKE '%moule%' OR nom LIKE '%huître%'
    OR nom LIKE '%calmar%' OR nom LIKE '%seiche%' OR nom LIKE '%langouste%' OR nom LIKE '%homard%'
    OR nom LIKE '%jambon%' OR nom LIKE '%saucisse%' OR nom LIKE '%saucisson%' OR nom LIKE '%bacon%'
    OR nom LIKE '%lardons%' OR nom LIKE '%foie%' OR nom LIKE '%rognon%' OR nom LIKE '%boudin%'
    OR nom LIKE '%œuf%' OR nom LIKE '%oeuf%'
    OR nom LIKE '%beurre%' OR nom LIKE '%huile%' OR nom LIKE '%margarine%' OR nom LIKE '%crème fraîche%'
);

-- 3. Légumes crus / peu glucidiques → IG bas
UPDATE ALIMENT SET indice_glycemique = 15
WHERE indice_glycemique IS NULL AND categorie LIKE '%fruits, légumes%'
AND glucides_100g < 5;

-- 4. Légumes spécifiques (valeurs précises)
UPDATE ALIMENT SET indice_glycemique = 32 WHERE nom LIKE '%carotte%' AND nom NOT LIKE '%jus%';
UPDATE ALIMENT SET indice_glycemique = 64 WHERE nom LIKE '%betterave%';
UPDATE ALIMENT SET indice_glycemique = 78 WHERE nom LIKE '%pomme de terre%' AND (nom LIKE '%bouillie%' OR nom LIKE '%vapeur%' OR nom LIKE '%cuite%' OR nom LIKE '%purée%');
UPDATE ALIMENT SET indice_glycemique = 63 WHERE nom LIKE '%frite%';
UPDATE ALIMENT SET indice_glycemique = 52 WHERE nom LIKE '%maïs%' AND nom NOT LIKE '%farine%';
UPDATE ALIMENT SET indice_glycemique = 48 WHERE nom LIKE '%petits pois%';
UPDATE ALIMENT SET indice_glycemique = 35 WHERE nom LIKE '%potiron%' OR nom LIKE '%courge%';
UPDATE ALIMENT SET indice_glycemique = 20 WHERE nom LIKE '%artichaut%';
UPDATE ALIMENT SET indice_glycemique = 15 WHERE nom LIKE '%brocoli%' OR nom LIKE '%chou-fleur%' OR nom LIKE '%épinard%' OR nom LIKE '%courgette%' OR nom LIKE '%haricot vert%' OR nom LIKE '%tomate%' OR nom LIKE '%concombre%' OR nom LIKE '%poivron%' OR nom LIKE '%aubergine%' OR nom LIKE '%champignon%' OR nom LIKE '%salade%';

-- 5. Fruits (valeurs précises)
UPDATE ALIMENT SET indice_glycemique = 36 WHERE nom LIKE '%pomme%' AND nom NOT LIKE '%jus%' AND nom NOT LIKE '%compote%' AND nom NOT LIKE '%tarte%' AND nom NOT LIKE '%pomme de terre%';
UPDATE ALIMENT SET indice_glycemique = 38 WHERE nom LIKE '%poire%' AND nom NOT LIKE '%jus%' AND nom NOT LIKE '%tarte%';
UPDATE ALIMENT SET indice_glycemique = 43 WHERE nom LIKE '%orange%' AND nom NOT LIKE '%jus%';
UPDATE ALIMENT SET indice_glycemique = 50 WHERE nom LIKE '%jus d''orange%' OR (nom LIKE '%jus%' AND nom LIKE '%orange%');
UPDATE ALIMENT SET indice_glycemique = 52 WHERE nom LIKE '%banane%';
UPDATE ALIMENT SET indice_glycemique = 52 WHERE nom LIKE '%kiwi%';
UPDATE ALIMENT SET indice_glycemique = 41 WHERE nom LIKE '%fraise%';
UPDATE ALIMENT SET indice_glycemique = 25 WHERE nom LIKE '%cerise%';
UPDATE ALIMENT SET indice_glycemique = 40 WHERE nom LIKE '%abricot%' AND nom NOT LIKE '%confiture%';
UPDATE ALIMENT SET indice_glycemique = 59 WHERE nom LIKE '%raisin%' AND nom NOT LIKE '%jus%';
UPDATE ALIMENT SET indice_glycemique = 66 WHERE nom LIKE '%ananas%' AND nom NOT LIKE '%jus%';
UPDATE ALIMENT SET indice_glycemique = 60 WHERE nom LIKE '%mangue%';
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%melon%';
UPDATE ALIMENT SET indice_glycemique = 76 WHERE nom LIKE '%pastèque%';
UPDATE ALIMENT SET indice_glycemique = 38 WHERE nom LIKE '%pêche%' AND nom NOT LIKE '%confiture%';
UPDATE ALIMENT SET indice_glycemique = 35 WHERE nom LIKE '%prune%' AND nom NOT LIKE '%pruneau%' AND nom NOT LIKE '%confiture%';
UPDATE ALIMENT SET indice_glycemique = 29 WHERE nom LIKE '%pamplemousse%';
UPDATE ALIMENT SET indice_glycemique = 45 WHERE nom LIKE '%figue%' AND nom NOT LIKE '%sèche%';
UPDATE ALIMENT SET indice_glycemique = 61 WHERE nom LIKE '%figue sèche%' OR nom LIKE '%figue séchée%';
UPDATE ALIMENT SET indice_glycemique = 62 WHERE nom LIKE '%abricot sec%' OR nom LIKE '%abricot séché%';
UPDATE ALIMENT SET indice_glycemique = 64 WHERE nom LIKE '%raisin sec%';

-- 6. Jus de fruits
UPDATE ALIMENT SET indice_glycemique = 50 WHERE nom LIKE '%jus%' AND nom LIKE '%fruit%';
UPDATE ALIMENT SET indice_glycemique = 43 WHERE nom LIKE '%jus%' AND nom LIKE '%pomme%';
UPDATE ALIMENT SET indice_glycemique = 39 WHERE nom LIKE '%jus%' AND nom LIKE '%tomate%';

-- 7. Légumineuses
UPDATE ALIMENT SET indice_glycemique = 32 WHERE nom LIKE '%lentille%';
UPDATE ALIMENT SET indice_glycemique = 28 WHERE nom LIKE '%pois chiche%';
UPDATE ALIMENT SET indice_glycemique = 35 WHERE nom LIKE '%haricot blanc%';
UPDATE ALIMENT SET indice_glycemique = 28 WHERE nom LIKE '%haricot rouge%';
UPDATE ALIMENT SET indice_glycemique = 16 WHERE nom LIKE '%soja%' AND nom NOT LIKE '%sauce%';
UPDATE ALIMENT SET indice_glycemique = 39 WHERE nom LIKE '%pois cassé%';
UPDATE ALIMENT SET indice_glycemique = 25 WHERE nom LIKE '%flageolet%';
UPDATE ALIMENT SET indice_glycemique = 43 WHERE nom LIKE '%fève%' AND nom NOT LIKE '%cacao%';

-- 8. Céréales / petit-déjeuner
UPDATE ALIMENT SET indice_glycemique = 81 WHERE nom LIKE '%corn flakes%' OR nom LIKE '%corn-flakes%';
UPDATE ALIMENT SET indice_glycemique = 83 WHERE nom LIKE '%riz soufflé%' OR nom LIKE '%riz crispy%';
UPDATE ALIMENT SET indice_glycemique = 57 WHERE nom LIKE '%muesli%';
UPDATE ALIMENT SET indice_glycemique = 55 WHERE nom LIKE '%flocon%avoine%' OR nom LIKE '%flocon d''avoine%' OR nom LIKE '%porridge%';
UPDATE ALIMENT SET indice_glycemique = 70 WHERE nom LIKE '%biscottes%';
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%céréales%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 74 WHERE nom LIKE '%galette de riz%';

-- 9. Pain
UPDATE ALIMENT SET indice_glycemique = 75 WHERE nom LIKE '%pain blanc%' OR nom LIKE '%baguette%' OR (nom LIKE '%pain%' AND nom NOT LIKE '%pain complet%' AND nom NOT LIKE '%pain seigle%' AND nom NOT LIKE '%pain intégral%' AND nom NOT LIKE '%pain de mie%' AND nom NOT LIKE '%pain grillé%' AND glucides_100g > 40);
UPDATE ALIMENT SET indice_glycemique = 53 WHERE nom LIKE '%pain complet%' OR nom LIKE '%pain intégral%';
UPDATE ALIMENT SET indice_glycemique = 41 WHERE nom LIKE '%pain seigle%' OR nom LIKE '%pain de seigle%';
UPDATE ALIMENT SET indice_glycemique = 70 WHERE nom LIKE '%pain de mie%' OR nom LIKE '%pain grillé%';
UPDATE ALIMENT SET indice_glycemique = 68 WHERE nom LIKE '%pain%' AND indice_glycemique IS NULL AND glucides_100g > 40;

-- 10. Riz
UPDATE ALIMENT SET indice_glycemique = 73 WHERE nom LIKE '%riz blanc%' OR (nom LIKE '%riz%' AND nom LIKE '%cuit%' AND nom NOT LIKE '%brun%' AND nom NOT LIKE '%complet%' AND nom NOT LIKE '%basmati%' AND nom NOT LIKE '%sauvage%');
UPDATE ALIMENT SET indice_glycemique = 68 WHERE nom LIKE '%riz brun%' OR nom LIKE '%riz complet%';
UPDATE ALIMENT SET indice_glycemique = 63 WHERE nom LIKE '%riz basmati%';
UPDATE ALIMENT SET indice_glycemique = 57 WHERE nom LIKE '%riz sauvage%';
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%riz%' AND indice_glycemique IS NULL AND glucides_100g > 20;

-- 11. Pâtes
UPDATE ALIMENT SET indice_glycemique = 49 WHERE (nom LIKE '%pâtes%' OR nom LIKE '%spaghetti%' OR nom LIKE '%macaroni%' OR nom LIKE '%tagliatelle%' OR nom LIKE '%linguine%' OR nom LIKE '%fusilli%' OR nom LIKE '%penne%') AND nom LIKE '%al dente%';
UPDATE ALIMENT SET indice_glycemique = 58 WHERE (nom LIKE '%pâtes%' OR nom LIKE '%spaghetti%' OR nom LIKE '%macaroni%' OR nom LIKE '%tagliatelle%' OR nom LIKE '%fusilli%' OR nom LIKE '%penne%') AND nom NOT LIKE '%al dente%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 55 WHERE nom LIKE '%pâtes complètes%' OR nom LIKE '%pâtes intégrales%';
UPDATE ALIMENT SET indice_glycemique = 50 WHERE nom LIKE '%nouilles%' OR nom LIKE '%vermicelles%';

-- 12. Autres céréales / féculents
UPDATE ALIMENT SET indice_glycemique = 46 WHERE nom LIKE '%boulgour%' OR nom LIKE '%bulgur%';
UPDATE ALIMENT SET indice_glycemique = 53 WHERE nom LIKE '%quinoa%';
UPDATE ALIMENT SET indice_glycemique = 69 WHERE nom LIKE '%couscous%';
UPDATE ALIMENT SET indice_glycemique = 50 WHERE nom LIKE '%orge%' AND nom NOT LIKE '%bière%';
UPDATE ALIMENT SET indice_glycemique = 55 WHERE nom LIKE '%avoine%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 70 WHERE nom LIKE '%polenta%' OR nom LIKE '%farine de maïs%';
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%semoule%';

-- 13. Pommes de terre / tubercules
UPDATE ALIMENT SET indice_glycemique = 78 WHERE nom LIKE '%pomme de terre%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%patate douce%';
UPDATE ALIMENT SET indice_glycemique = 54 WHERE nom LIKE '%igname%';
UPDATE ALIMENT SET indice_glycemique = 51 WHERE nom LIKE '%taro%';

-- 14. Produits laitiers
UPDATE ALIMENT SET indice_glycemique = 39 WHERE nom LIKE '%lait%' AND nom NOT LIKE '%chocolat%' AND nom NOT LIKE '%dessert%' AND glucides_100g < 10;
UPDATE ALIMENT SET indice_glycemique = 41 WHERE nom LIKE '%yaourt nature%' OR nom LIKE '%yogourt nature%';
UPDATE ALIMENT SET indice_glycemique = 52 WHERE (nom LIKE '%yaourt%' OR nom LIKE '%yogourt%') AND (nom LIKE '%fruit%' OR nom LIKE '%sucré%');
UPDATE ALIMENT SET indice_glycemique = 51 WHERE nom LIKE '%glace%' AND glucides_100g > 15;
UPDATE ALIMENT SET indice_glycemique = 43 WHERE nom LIKE '%crème glacée%';
UPDATE ALIMENT SET indice_glycemique = 0 WHERE (nom LIKE '%fromage%' OR nom LIKE '%camembert%' OR nom LIKE '%brie%' OR nom LIKE '%emmental%' OR nom LIKE '%gruyère%' OR nom LIKE '%comté%' OR nom LIKE '%roquefort%' OR nom LIKE '%chèvre%') AND glucides_100g < 5;
UPDATE ALIMENT SET indice_glycemique = 35 WHERE categorie LIKE '%produits laitiers%' AND indice_glycemique IS NULL AND glucides_100g BETWEEN 5 AND 15;

-- 15. Produits sucrés / confiseries
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%sucre%' AND (nom LIKE '%blanc%' OR nom LIKE '%semoule%' OR nom LIKE '%cristal%');
UPDATE ALIMENT SET indice_glycemique = 55 WHERE nom LIKE '%sucre complet%' OR nom LIKE '%sucre roux%' OR nom LIKE '%sucre brun%';
UPDATE ALIMENT SET indice_glycemique = 61 WHERE nom LIKE '%miel%';
UPDATE ALIMENT SET indice_glycemique = 19 WHERE nom LIKE '%fructose%';
UPDATE ALIMENT SET indice_glycemique = 100 WHERE nom LIKE '%glucose%' AND glucides_100g > 90;
UPDATE ALIMENT SET indice_glycemique = 40 WHERE nom LIKE '%chocolat noir%';
UPDATE ALIMENT SET indice_glycemique = 49 WHERE nom LIKE '%chocolat au lait%';
UPDATE ALIMENT SET indice_glycemique = 35 WHERE nom LIKE '%chocolat%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 62 WHERE nom LIKE '%biscuit%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 63 WHERE nom LIKE '%gâteau%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 57 WHERE nom LIKE '%confiture%';
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%sirop%' AND indice_glycemique IS NULL;
UPDATE ALIMENT SET indice_glycemique = 32 WHERE nom LIKE '%sirop d''agave%';

-- 16. Boissons
UPDATE ALIMENT SET indice_glycemique = 63 WHERE nom LIKE '%cola%' OR nom LIKE '%coca%' OR nom LIKE '%pepsi%';
UPDATE ALIMENT SET indice_glycemique = 68 WHERE nom LIKE '%limonade%' OR nom LIKE '%soda%' OR nom LIKE '%boisson sucrée%';
UPDATE ALIMENT SET indice_glycemique = 0 WHERE nom LIKE '%eau%' OR nom LIKE '%thé%' OR nom LIKE '%café%' OR nom LIKE '%tisane%';
UPDATE ALIMENT SET indice_glycemique = 35 WHERE nom LIKE '%bière%';

-- 17. Viennoiseries / pâtisseries
UPDATE ALIMENT SET indice_glycemique = 67 WHERE nom LIKE '%croissant%';
UPDATE ALIMENT SET indice_glycemique = 65 WHERE nom LIKE '%brioche%';
UPDATE ALIMENT SET indice_glycemique = 76 WHERE nom LIKE '%donut%' OR nom LIKE '%beignet%';
UPDATE ALIMENT SET indice_glycemique = 72 WHERE nom LIKE '%crêpe%' OR nom LIKE '%gaufre%';
UPDATE ALIMENT SET indice_glycemique = 55 WHERE nom LIKE '%muffin%';
UPDATE ALIMENT SET indice_glycemique = 60 WHERE nom LIKE '%tarte%' AND indice_glycemique IS NULL;

-- 18. Sauces / condiments / aides culinaires
UPDATE ALIMENT SET indice_glycemique = 0 WHERE categorie LIKE '%aides culinaires%' AND glucides_100g < 5;
UPDATE ALIMENT SET indice_glycemique = 45 WHERE categorie LIKE '%aides culinaires%' AND indice_glycemique IS NULL;

-- 19. Plats composés / entrées : approximation par glucides
UPDATE ALIMENT SET indice_glycemique =
    CASE
        WHEN glucides_100g < 5  THEN 15
        WHEN glucides_100g < 15 THEN 45
        WHEN glucides_100g < 30 THEN 55
        ELSE 65
    END
WHERE categorie LIKE '%entrées et plats composés%' AND indice_glycemique IS NULL;

-- 20. Aliments infantiles
UPDATE ALIMENT SET indice_glycemique = 65 WHERE categorie LIKE '%aliments infantiles%' AND indice_glycemique IS NULL;

-- 21. Défaut pour tout ce qui reste non classé
UPDATE ALIMENT SET indice_glycemique =
    CASE
        WHEN glucides_100g IS NULL OR glucides_100g < 2  THEN 0
        WHEN glucides_100g < 10 THEN 20
        WHEN glucides_100g < 20 THEN 40
        WHEN glucides_100g < 40 THEN 55
        ELSE 65
    END
WHERE indice_glycemique IS NULL;

-- Vérification finale
SELECT
    SUM(indice_glycemique IS NULL)  AS encore_null,
    SUM(indice_glycemique = 0)      AS ig_0,
    SUM(indice_glycemique BETWEEN 1 AND 55)  AS ig_bas,
    SUM(indice_glycemique BETWEEN 56 AND 69) AS ig_moyen,
    SUM(indice_glycemique >= 70)    AS ig_eleve
FROM ALIMENT;
