<?php
declare(strict_types=1);

const MOTS_VIDES = ['le', 'la', 'les', 'l', 'de', 'du', 'des', 'd', 'un', 'une', 'et', 'pour', 'en', 'au', 'aux'];
const MOTS_MAX   = 6;

final class Liaison
{
    public array $valeurs = [];

    public function __construct(private string $prefixe)
    {
    }

    public function lier(mixed $valeur): string
    {
        $nom = ':' . $this->prefixe . count($this->valeurs);
        $this->valeurs[$nom] = $valeur;
        return $nom;
    }

    public function liste(array $valeurs): string
    {
        return implode(',', array_map(fn($v) => $this->lier($v), $valeurs));
    }
}

function mots_de_recherche(string $saisie): array
{
    $texte = mb_strtolower(trim($saisie), 'UTF-8');
    $texte = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $texte) ?? '';
    $mots  = array_values(array_unique(array_filter(explode(' ', $texte), fn($m) => $m !== '')));
    $utiles = array_values(array_diff($mots, MOTS_VIDES));
    return array_slice($utiles !== [] ? $utiles : $mots, 0, MOTS_MAX);
}

function query_catalogue(array $params): string
{
    $query = http_build_query($params);
    return preg_replace('/(^|&)([^&=]+)%5B\d+%5D=/', '$1$2%5B%5D=', $query) ?? $query;
}

function slug_catalogue(string $texte): string
{
    $texte = mb_strtolower(trim($texte), 'UTF-8');
    $texte = strtr($texte, [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
        'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
        'œ' => 'oe', 'æ' => 'ae',
    ]);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $texte) ?? '', '-');
}

function resoudre_liens_catalogue(PDO $pdo, array $get): array
{
    $slugs_licences = [];
    foreach ($pdo->query('SELECT id_licence, nom FROM licence') as $l) {
        $slugs_licences[slug_catalogue($l['nom'])] = (int) $l['id_licence'];
    }
    $slugs_categories = [];
    foreach ($pdo->query('SELECT id_categorie, nom FROM categorie') as $c) {
        $slugs_categories[slug_catalogue($c['nom'])] = (int) $c['id_categorie'];
    }

    $alias_licences   = ['zelda' => 'the-legend-of-zelda', 'sonic' => 'sonic-the-hedgehog'];
    $alias_categories = [
        'figurines'   => 'figurines-statues',
        'accessoires' => 'mode-accessoires',
        'peluches'    => 'peluches-animaux',
    ];

    $resoudre = static function (mixed $valeur, array $slugs, array $alias): ?int {
        if (!is_scalar($valeur)) {
            return null;
        }
        $valeur = trim((string) $valeur);
        if ($valeur === '') {
            return null;
        }
        if (preg_match('/^\d+$/', $valeur) === 1) {
            $id = (int) $valeur;
            return in_array($id, $slugs, true) ? $id : null;
        }
        $slug = slug_catalogue($valeur);
        return $slugs[$alias[$slug] ?? $slug] ?? null;
    };

    $ids = static function (array $valeurs, array $slugs, array $alias) use ($resoudre): array {
        $trouves = [];
        foreach ($valeurs as $valeur) {
            $id = $resoudre($valeur, $slugs, $alias);
            if ($id !== null) {
                $trouves[] = $id;
            }
        }
        return array_values(array_unique($trouves));
    };

    if (array_key_exists('licence', $get)) {
        $licences = $ids((array) $get['licence'], $slugs_licences, $alias_licences);
        if ($licences !== []) {
            $get['licence'] = $licences;
        } else {
            unset($get['licence']);
        }
    }

    $types = array_key_exists('type', $get)
        ? $ids((array) $get['type'], $slugs_categories, $alias_categories)
        : [];
    if (array_key_exists('categorie', $get)) {
        $types = array_values(array_unique(array_merge(
            $types, $ids((array) $get['categorie'], $slugs_categories, $alias_categories))));
        unset($get['categorie']);
    }
    if ($types !== []) {
        $get['type'] = $types;
    } else {
        unset($get['type']);
    }

    return $get;
}

function criteres_depuis_get(array $get): array
{
    $ids = fn($v) => array_values(array_unique(array_filter(
        array_map(fn($i) => is_scalar($i) ? (int) $i : 0, (array) $v), fn($i) => $i > 0)));
    $textes = fn($v) => array_values(array_unique(array_filter(
        array_map(fn($s) => is_scalar($s) ? mb_substr(trim((string) $s), 0, 50) : '', (array) $v),
        fn($s) => $s !== '')));
    $texte = fn($v, string $defaut = ''): string => is_string($v) ? $v : $defaut;
    $nombre = fn($v) => (is_numeric($v) && (float) $v >= 0) ? (float) $v : null;

    $note = is_numeric($get['note_min'] ?? null) ? (int) $get['note_min'] : 0;

    return [
        'q'             => mb_substr(trim($texte($get['q'] ?? '')), 0, 100),
        'categories'    => $ids($get['type'] ?? []),
        'licences'      => $ids($get['licence'] ?? []),
        'marques'       => $ids($get['marque'] ?? []),
        'regroupements' => $ids($get['regroupement'] ?? []),
        'tailles'       => $textes($get['taille'] ?? []),
        'coloris'       => $textes($get['coloris'] ?? []),
        'prix_min'      => $nombre($get['prix_min'] ?? null),
        'prix_max'      => $nombre($get['prix_max'] ?? null),
        'en_stock'      => isset($get['en_stock']),
        'note_min'      => ($note >= 1 && $note <= 5) ? $note : null,
        'tri'           => $texte($get['tri'] ?? 'pertinence', 'pertinence'),
    ];
}

function construire_requete(array $c, string $mode, ?string $exclure = null): array
{
    $w = new Liaison('w');
    $s = new Liaison('s');

    $where = ['p.actif = 1'];
    $score = '0';
    $cte   = '';
    $prix  = 'COALESCE(p.prix_solde, p.prix_ttc)';

    $mots = mots_de_recherche((string) ($c['q'] ?? ''));
    if ($mots !== []) {
        $blocs  = [];
        $points = [];
        foreach ($mots as $mot) {
            $contient = '%' . $mot . '%';
            $debut    = $mot . '%';

            $champs = [];
            foreach (['p.nom', 'p.description_courte', 'p.reference', 'm.nom', 'cat.nom'] as $champ) {
                $champs[] = $champ . ' LIKE ' . $w->lier($contient);
            }
            $champs[] = 'EXISTS (SELECT 1 FROM produit_licence pl JOIN licence l ON l.id_licence = pl.id_licence'
                      . ' WHERE pl.id_produit = p.id_produit AND l.nom LIKE ' . $w->lier($contient) . ')';
            $blocs[] = '(' . implode(' OR ', $champs) . ')';

            $points[] = '(CASE WHEN p.nom LIKE ' . $s->lier($contient) . ' THEN 5 ELSE 0 END)';
            $points[] = '(CASE WHEN p.nom LIKE ' . $s->lier($debut) . ' THEN 2 ELSE 0 END)';
            $points[] = '(CASE WHEN m.nom LIKE ' . $s->lier($contient) . ' THEN 3 ELSE 0 END)';
            $points[] = '(CASE WHEN EXISTS (SELECT 1 FROM produit_licence pl2 JOIN licence l2 ON l2.id_licence = pl2.id_licence'
                      . ' WHERE pl2.id_produit = p.id_produit AND l2.nom LIKE ' . $s->lier($contient) . ') THEN 3 ELSE 0 END)';
            $points[] = '(CASE WHEN cat.nom LIKE ' . $s->lier($contient) . ' THEN 2 ELSE 0 END)';
            $points[] = '(CASE WHEN p.description_courte LIKE ' . $s->lier($contient) . ' THEN 1 ELSE 0 END)';
        }
        if (count($mots) > 1) {
            $points[] = '(CASE WHEN p.nom LIKE ' . $s->lier('%' . implode(' ', $mots) . '%') . ' THEN 6 ELSE 0 END)';
        }
        $where[] = '(' . implode($mode === 'OU' ? ' OR ' : ' AND ', $blocs) . ')';
        $score   = implode(' + ', $points);
    }

    if ($exclure !== 'categories' && !empty($c['categories'])) {
        $cte = 'WITH RECURSIVE arbre (id_categorie) AS ('
             . 'SELECT id_categorie FROM categorie WHERE id_categorie IN (' . $w->liste($c['categories']) . ') '
             . 'UNION ALL '
             . 'SELECT f.id_categorie FROM categorie f JOIN arbre a ON f.id_categorie_parent = a.id_categorie) ';
        $where[] = 'p.id_categorie IN (SELECT id_categorie FROM arbre)';
    }
    if ($exclure !== 'licences' && !empty($c['licences'])) {
        $where[] = 'EXISTS (SELECT 1 FROM produit_licence fl WHERE fl.id_produit = p.id_produit'
                 . ' AND fl.id_licence IN (' . $w->liste($c['licences']) . '))';
    }
    if (!empty($c['marques'])) {
        $where[] = 'p.id_marque IN (' . $w->liste($c['marques']) . ')';
    }
    if (!empty($c['regroupements'])) {
        $where[] = 'EXISTS (SELECT 1 FROM produit_regroupement fr WHERE fr.id_produit = p.id_produit'
                 . ' AND fr.id_regroupement IN (' . $w->liste($c['regroupements']) . '))';
    }
    if ($exclure !== 'prix' && ($c['prix_min'] ?? null) !== null) {
        $where[] = $prix . ' >= ' . $w->lier($c['prix_min']);
    }
    if ($exclure !== 'prix' && ($c['prix_max'] ?? null) !== null) {
        $where[] = $prix . ' <= ' . $w->lier($c['prix_max']);
    }

    $variante = [];
    if ($exclure !== 'tailles' && !empty($c['tailles'])) {
        $variante[] = 't.libelle IN (' . $w->liste($c['tailles']) . ')';
    }
    if (!empty($c['coloris'])) {
        $variante[] = 'c.libelle IN (' . $w->liste($c['coloris']) . ')';
    }
    if (!empty($c['en_stock'])) {
        $variante[] = 's.quantite_actuelle > 0';
    }
    if ($variante !== []) {
        $where[] = 'EXISTS (SELECT 1 FROM variante_produit v'
                 . ' JOIN taille t ON t.id_taille = v.id_taille'
                 . ' JOIN coloris c ON c.id_coloris = v.id_coloris'
                 . ' JOIN stock s ON s.id_variante = v.id_variante'
                 . ' WHERE v.id_produit = p.id_produit AND ' . implode(' AND ', $variante) . ')';
    }
    if ($exclure !== 'note' && ($c['note_min'] ?? null) !== null) {
        $where[] = '(SELECT AVG(a.note) FROM avis a WHERE a.id_produit = p.id_produit) >= ' . $w->lier($c['note_min']);
    }

    $tris = [
        'pertinence' => $mots !== [] ? 'score DESC, note_moyenne DESC, p.nom' : 'p.date_creation DESC, p.nom',
        'prix-asc'   => 'prix_affiche ASC, p.nom',
        'prix-desc'  => 'prix_affiche DESC, p.nom',
        'nouveautes' => 'p.date_creation DESC, p.nom',
        'notes'      => 'note_moyenne DESC, p.nom',
    ];
    $tris['selection'] = $tris['pertinence'];
    $cle_tri = $c['tri'] ?? 'pertinence';
    $tri = $tris[$cle_tri] ?? $tris['pertinence'];

    return [
        'cte'          => $cte,
        'from'         => ' FROM produit p'
                        . ' JOIN marque m ON m.id_marque = p.id_marque'
                        . ' JOIN categorie cat ON cat.id_categorie = p.id_categorie'
                        . ' WHERE ' . implode(' AND ', $where),
        'prix'         => $prix,
        'score'        => $score,
        'tri'          => $tri,
        'params_where' => $w->valeurs,
        'params_score' => $s->valeurs,
        'mots'         => $mots,
    ];
}

function executer_recherche(PDO $pdo, array $criteres, string $mode, int $page, int $par_page): array
{
    $r = construire_requete($criteres, $mode);

    $st = $pdo->prepare($r['cte'] . 'SELECT COUNT(*)' . $r['from']);
    $st->execute($r['params_where']);
    $total = (int) $st->fetchColumn();

    $nb_pages = max(1, (int) ceil($total / $par_page));
    $page     = min(max(1, $page), $nb_pages);

    $sql = $r['cte']
         . 'SELECT p.id_produit, p.reference, p.nom, p.prix_ttc, p.prix_solde,'
         . ' ' . $r['prix'] . ' AS prix_affiche,'
         . ' m.nom AS marque, cat.nom AS categorie,'
         . ' (SELECT GROUP_CONCAT(l3.nom ORDER BY l3.nom SEPARATOR \', \')'
         . '    FROM produit_licence pl3 JOIN licence l3 ON l3.id_licence = pl3.id_licence'
         . '   WHERE pl3.id_produit = p.id_produit) AS licences,'
         . ' (SELECT COALESCE(SUM(s2.quantite_actuelle), 0) FROM variante_produit v2'
         . '   JOIN stock s2 ON s2.id_variante = v2.id_variante'
         . '   WHERE v2.id_produit = p.id_produit) AS stock_total,'
         . ' (SELECT ROUND(AVG(a2.note), 1) FROM avis a2 WHERE a2.id_produit = p.id_produit) AS note_moyenne,'
         . ' (SELECT i.url FROM image_produit i WHERE i.id_produit = p.id_produit ORDER BY i.ordre LIMIT 1) AS image,'
         . ' (CASE WHEN p.prix_solde IS NOT NULL THEN \'Soldes\''
         . '   ELSE (SELECT r.libelle FROM produit_regroupement prr'
         . '          JOIN regroupement r ON r.id_regroupement = prr.id_regroupement'
         . '          WHERE prr.id_produit = p.id_produit'
         . '          ORDER BY FIELD(r.libelle, \'Coups de cœur\', \'Nouveautés\', \'Meilleures ventes\','
         . '                         \'Exclusivités\', \'Précommandes\', \'Made in France\', \'Soldes\')'
         . '          LIMIT 1) END) AS badge,'
         . ' (' . $r['score'] . ') AS score'
         . $r['from']
         . ' ORDER BY ' . $r['tri']
         . ' LIMIT :limite OFFSET :decalage';

    $st = $pdo->prepare($sql);
    foreach (array_merge($r['params_where'], $r['params_score']) as $nom => $valeur) {
        $st->bindValue($nom, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->bindValue(':limite', $par_page, PDO::PARAM_INT);
    $st->bindValue(':decalage', ($page - 1) * $par_page, PDO::PARAM_INT);
    $st->execute();

    return [
        'produits' => $st->fetchAll(PDO::FETCH_ASSOC),
        'total'    => $total,
        'page'     => $page,
        'nb_pages' => $nb_pages,
        'mots'     => $r['mots'],
        'elargie'  => false,
    ];
}

/**
 * Point d'entrée : recherche stricte (tous les mots), puis élargie
 * (au moins un mot) si rien n'est trouvé.
 *
 * @return array{produits: array, total: int, page: int, nb_pages: int, mots: array, elargie: bool}
 */
function rechercher_produits(PDO $pdo, array $criteres, int $page = 1, int $par_page = 12): array
{
    $resultat = executer_recherche($pdo, $criteres, 'ET', $page, $par_page);

    if ($resultat['total'] === 0 && count($resultat['mots']) > 1) {
        $large = executer_recherche($pdo, $criteres, 'OU', $page, $par_page);
        if ($large['total'] > 0) {
            $large['elargie'] = true;
            return $large;
        }
    }
    return $resultat;
}

function ids_produits(PDO $pdo, array $criteres, string $mode = 'ET'): array
{
    $r = construire_requete($criteres, $mode);
    $st = $pdo->prepare($r['cte'] . 'SELECT p.id_produit' . $r['from']);
    $st->execute($r['params_where']);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function compter_facettes(PDO $pdo, array $criteres): array
{
    $sans = static function (string $cle) use ($criteres): array {
        $copie = $criteres;
        unset($copie[$cle]);
        return $copie;
    };

    $liste = static function (array $valeurs): string {
        return $valeurs === [] ? 'NULL' : implode(',', $valeurs);
    };

    $ids_licences   = ids_produits($pdo, $sans('licences'));
    $ids_categories = ids_produits($pdo, $sans('categories'));
    $ids_tailles    = ids_produits($pdo, $sans('tailles'));
    $ids_notes      = ids_produits($pdo, $sans('note_min'));
    $ids_marques    = ids_produits($pdo, $sans('marques'));

    $marques = [];
    if ($ids_marques !== []) {
        $st = $pdo->query('SELECT id_marque, COUNT(*) AS nb FROM produit'
                          . ' WHERE id_produit IN (' . $liste($ids_marques) . ') GROUP BY id_marque');
        foreach ($st as $ligne) {
            $marques[(int) $ligne['id_marque']] = (int) $ligne['nb'];
        }
    }

    $licences = [];
    if ($ids_licences !== []) {
        $st = $pdo->query('SELECT id_licence, COUNT(*) AS nb FROM produit_licence'
                        . ' WHERE id_produit IN (' . $liste($ids_licences) . ') GROUP BY id_licence');
        foreach ($st as $ligne) {
            $licences[(int) $ligne['id_licence']] = (int) $ligne['nb'];
        }
    }

    $tailles = [];
    if ($ids_tailles !== []) {
        $sql = 'SELECT t.libelle, COUNT(DISTINCT v.id_produit) AS nb'
             . ' FROM variante_produit v'
             . ' JOIN taille t ON t.id_taille = v.id_taille'
             . ' JOIN stock s ON s.id_variante = v.id_variante'
             . ' WHERE v.id_produit IN (' . $liste($ids_tailles) . ')';
        if (!empty($criteres['en_stock'])) {
            $sql .= ' AND s.quantite_actuelle > 0';
        }
        $sql .= ' GROUP BY t.libelle';
        foreach ($pdo->query($sql) as $ligne) {
            $tailles[(string) $ligne['libelle']] = (int) $ligne['nb'];
        }
    }

    $parents = [];
    $racines = [];
    foreach ($pdo->query('SELECT id_categorie, id_categorie_parent, niveau FROM categorie') as $categorie) {
        $id = (int) $categorie['id_categorie'];
        $parents[$id] = $categorie['id_categorie_parent'] !== null ? (int) $categorie['id_categorie_parent'] : null;
        if ((int) $categorie['niveau'] === 1) {
            $racines[$id] = true;
        }
    }
    $categories = array_fill_keys(array_keys($racines), 0);
    if ($ids_categories !== []) {
        $st = $pdo->query('SELECT id_produit, id_categorie FROM produit'
                        . ' WHERE id_produit IN (' . $liste($ids_categories) . ')');
        foreach ($st as $ligne) {
            $id = (int) $ligne['id_categorie'];
            while (!isset($racines[$id]) && ($parents[$id] ?? null) !== null) {
                $id = $parents[$id];
            }
            if (isset($racines[$id])) {
                $categories[$id]++;
            }
        }
    }

    $notes = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    if ($ids_notes !== []) {
        $st = $pdo->query('SELECT id_produit, AVG(note) AS moyenne FROM avis'
                        . ' WHERE id_produit IN (' . $liste($ids_notes) . ') GROUP BY id_produit');
        foreach ($st as $ligne) {
            $moyenne = (float) $ligne['moyenne'];
            foreach ([1, 2, 3, 4] as $seuil) {
                if ($moyenne >= $seuil) {
                    $notes[$seuil]++;
                }
            }
        }
    }

    $prix = $pdo->query('SELECT MAX(COALESCE(prix_solde, prix_ttc)) AS maximum'
                      . ' FROM produit WHERE actif = 1')->fetch();
    $plafond = max(10, (int) (ceil(((float) $prix['maximum']) / 10) * 10));

    return [
        'licences'   => $licences,
        'marques'    => $marques,
        'categories' => $categories,
        'tailles'    => $tailles,
        'notes'      => $notes,
        'prix_max'   => $plafond,
    ];
}
