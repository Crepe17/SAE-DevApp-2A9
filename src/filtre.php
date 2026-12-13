<?php
declare(strict_types=1);

/**
 * Endpoint de validation des filtres du catalogue.
 * Nettoie les paramètres GET, vérifie leur existence en base,
 * puis redirige (303) vers catalogue.php avec uniquement les filtres valides.
 */

require_once 'connect.inc.php';
require_once 'includes/recherche.php';

// Liens historiques (licence=zelda, categorie=vetements…) ramenés aux ids canoniques
$get = resoudre_liens_catalogue($conn, $_GET);

// Normalisation de base : types, bornes de prix, texte tronqué, tri par défaut
$c = criteres_depuis_get($get);

// Listes de référence du catalogue (site limité aux produits dérivés de jeux vidéo)
$ids_licences   = array_map('intval', $conn->query('SELECT id_licence FROM licence')->fetchAll(PDO::FETCH_COLUMN));
$ids_categories = array_map('intval', $conn->query('SELECT id_categorie FROM categorie')->fetchAll(PDO::FETCH_COLUMN));
$tailles_connues = $conn->query('SELECT libelle FROM taille')->fetchAll(PDO::FETCH_COLUMN);

// Les 5 tris autorisés
$tris_autorises = ['pertinence', 'prix-asc', 'prix-desc', 'nouveautes', 'notes'];

$params = [];

// Texte de recherche : déjà nettoyé et tronqué à 100 caractères par criteres_depuis_get
if ($c['q'] !== '') {
    $params['q'] = $c['q'];
}

// Licences : uniquement celles qui existent en base
$licences = array_values(array_intersect($c['licences'], $ids_licences));
if ($licences !== []) {
    $params['licence'] = $licences;
}

// Catégories : uniquement celles qui existent en base
$categories = array_values(array_intersect($c['categories'], $ids_categories));
if ($categories !== []) {
    $params['type'] = $categories;
}

// Tailles : uniquement les libellés existant en base
$tailles = array_values(array_intersect($c['tailles'], $tailles_connues));
if ($tailles !== []) {
    $params['taille'] = $tailles;
}

// Prix : nombres positifs ; bornes inversées si min > max
$prix_min = $c['prix_min'];
$prix_max = $c['prix_max'];
if ($prix_min !== null && $prix_max !== null && $prix_min > $prix_max) {
    [$prix_min, $prix_max] = [$prix_max, $prix_min];
}
if ($prix_min !== null) {
    $params['prix_min'] = $prix_min;
}
if ($prix_max !== null) {
    $params['prix_max'] = $prix_max;
}

// Note des acheteurs : entier 1 à 5 uniquement (déjà validé par criteres_depuis_get)
if ($c['note_min'] !== null) {
    $params['note_min'] = $c['note_min'];
}

// Disponibilité : ne garder que la valeur « 1 »
if (isset($get['en_stock']) && is_scalar($get['en_stock']) && (string) $get['en_stock'] === '1') {
    $params['en_stock'] = 1;
}

// Tri : uniquement une des valeurs autorisées, sinon ignoré
$tri = is_string($get['tri'] ?? null) ? $get['tri'] : '';
if (in_array($tri, $tris_autorises, true)) {
    $params['tri'] = $tri;
}

// Redirection Post/Redirect/Get ; aucun filtre valide → catalogue sans query string
$query = $params !== [] ? '?' . query_catalogue($params) : '';
header('Location: catalogue.php' . $query, true, 303);
exit;
