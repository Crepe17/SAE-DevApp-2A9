<?php
declare(strict_types=1);

require_once 'connect.inc.php';
require_once 'includes/recherche.php';

$get = resoudre_liens_catalogue($conn, $_GET);

$c = criteres_depuis_get($get);

$ids_licences   = array_map('intval', $conn->query('SELECT id_licence FROM licence')->fetchAll(PDO::FETCH_COLUMN));
$ids_marques    = array_map('intval', $conn->query('SELECT id_marque FROM marque')->fetchAll(PDO::FETCH_COLUMN));
$ids_categories = array_map('intval', $conn->query('SELECT id_categorie FROM categorie')->fetchAll(PDO::FETCH_COLUMN));
$tailles_connues = $conn->query('SELECT libelle FROM taille')->fetchAll(PDO::FETCH_COLUMN);

$tris_autorises = ['pertinence', 'prix-asc', 'prix-desc', 'nouveautes', 'notes'];

$params = [];

if ($c['q'] !== '') {
    $params['q'] = $c['q'];
}

$licences = array_values(array_intersect($c['licences'], $ids_licences));
if ($licences !== []) {
    $params['licence'] = $licences;
}

$marques = array_values(array_intersect($c['marques'], $ids_marques));
if ($marques !== []) {
    $params['marque'] = $marques;
}

$categories = array_values(array_intersect($c['categories'], $ids_categories));
if ($categories !== []) {
    $params['type'] = $categories;
}

$tailles = array_values(array_intersect($c['tailles'], $tailles_connues));
if ($tailles !== []) {
    $params['taille'] = $tailles;
}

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

if ($c['note_min'] !== null) {
    $params['note_min'] = $c['note_min'];
}

if (isset($get['en_stock']) && is_scalar($get['en_stock']) && (string) $get['en_stock'] === '1') {
    $params['en_stock'] = 1;
}

$tri = is_string($get['tri'] ?? null) ? $get['tri'] : '';
if (in_array($tri, $tris_autorises, true)) {
    $params['tri'] = $tri;
}

$query = $params !== [] ? '?' . query_catalogue($params) : '';
header('Location: catalogue.php' . $query, true, 303);
exit;
