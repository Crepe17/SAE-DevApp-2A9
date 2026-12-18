<?php
session_start();
require_once 'connect.inc.php';

if (!isset($_SESSION['id_client'])) {
    // Session créée avant le correctif d'inscription : on rattrape l'id_client
    // depuis le nom en session s'il existe.
    if (isset($_SESSION['SImaginaire'])) {
        $stmt = $conn->prepare('SELECT id_client FROM client WHERE nom = ? AND actif = 1');
        $stmt->execute([$_SESSION['SImaginaire']]);
        $id = $stmt->fetchColumn();
        if ($id) {
            $_SESSION['id_client'] = (int) $id;
        }
    }
}

if (!isset($_SESSION['id_client'])) {
    header('Location: connexion.php?msgErreur=' . urlencode('Connectez-vous pour accéder à votre compte'));
    exit();
}

$id_client = (int) $_SESSION['id_client'];

function prix_compte(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' €';
}

function libelle_statut_commande(string $statut): string
{
    return match ($statut) {
        'VALIDEE' => 'Validée',
        'ANNULEE' => 'Annulée',
        default => 'En attente de paiement',
    };
}

function libelle_statut_livraison(?string $statut): string
{
    return match ($statut) {
        'EXPEDIEE' => 'Expédiée',
        'LIVREE' => 'Livrée',
        'ECHEC_LIVRAISON' => 'Échec de livraison',
        'EN_PREPARATION' => 'En préparation',
        default => 'Non définie',
    };
}

function libelle_type_adresse(string $type): string
{
    return $type === 'FACTURATION' ? 'Facturation' : 'Livraison';
}

/**
 * @param array<string, mixed> $post
 * @return array{ok: bool, message?: string, adresse?: array<string, mixed>}
 */
function lire_donnees_adresse(array $post): array
{
    $texte = static function (string $cle) use ($post): string {
        return isset($post[$cle]) && is_scalar($post[$cle]) ? trim((string) $post[$cle]) : '';
    };

    $type = $texte('type_adresse');
    if (!in_array($type, ['LIVRAISON', 'FACTURATION'], true)) {
        return ['ok' => false, 'message' => 'Type d\'adresse invalide.'];
    }

    $destinataire = $texte('destinataire');
    $ligne1 = $texte('ligne1');
    $ligne2 = $texte('ligne2');
    $code_postal = $texte('code_postal');
    $ville = $texte('ville');
    $pays = $texte('pays') !== '' ? $texte('pays') : 'France';

    if ($destinataire === '') {
        return ['ok' => false, 'message' => 'Le destinataire est obligatoire.'];
    }
    if ($ligne1 === '') {
        return ['ok' => false, 'message' => 'La ligne d\'adresse est obligatoire.'];
    }
    if ($code_postal === '') {
        return ['ok' => false, 'message' => 'Le code postal est obligatoire.'];
    }
    if (mb_strtolower($pays) === 'france' && !preg_match('/^\d{5}$/', $code_postal)) {
        return ['ok' => false, 'message' => 'Le code postal doit contenir 5 chiffres pour la France.'];
    }
    if ($ville === '') {
        return ['ok' => false, 'message' => 'La ville est obligatoire.'];
    }

    $limites = [
        'destinataire' => ['Destinataire', 100],
        'ligne1' => ['Ligne d\'adresse', 150],
        'ligne2' => ['Complément d\'adresse', 150],
        'code_postal' => ['Code postal', 10],
        'ville' => ['Ville', 80],
        'pays' => ['Pays', 60],
    ];
    $valeurs = [
        'destinataire' => $destinataire,
        'ligne1' => $ligne1,
        'ligne2' => $ligne2,
        'code_postal' => $code_postal,
        'ville' => $ville,
        'pays' => $pays,
    ];
    foreach ($limites as $cle => [$libelle, $max]) {
        if (mb_strlen($valeurs[$cle]) > $max) {
            return ['ok' => false, 'message' => $libelle . ' ne doit pas dépasser ' . $max . ' caractères.'];
        }
    }

    return [
        'ok' => true,
        'adresse' => [
            'type_adresse' => $type,
            'destinataire' => $destinataire,
            'ligne1' => $ligne1,
            'ligne2' => $ligne2 !== '' ? $ligne2 : null,
            'code_postal' => $code_postal,
            'ville' => $ville,
            'pays' => $pays,
            'par_defaut' => !empty($post['par_defaut']),
        ],
    ];
}

function garantir_adresse_defaut(PDO $conn, int $id_client, string $type): void
{
    $stmt = $conn->prepare('SELECT COUNT(*) FROM adresse WHERE id_client = ? AND type_adresse = ? AND par_defaut = 1');
    $stmt->execute([$id_client, $type]);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }
    $stmt = $conn->prepare('SELECT id_adresse FROM adresse
                             WHERE id_client = ? AND type_adresse = ?
                             ORDER BY id_adresse LIMIT 1');
    $stmt->execute([$id_client, $type]);
    $id = $stmt->fetchColumn();
    if ($id !== false) {
        $conn->prepare('UPDATE adresse SET par_defaut = 1 WHERE id_adresse = ? AND id_client = ?')
             ->execute([(int) $id, $id_client]);
    }
}

function recuperer_adresse_client(PDO $conn, int $id_client, int $id_adresse): array|false
{
    $stmt = $conn->prepare('SELECT id_adresse, type_adresse, destinataire, ligne1, ligne2, code_postal, ville, pays, par_defaut
                               FROM adresse WHERE id_adresse = ? AND id_client = ?');
    $stmt->execute([$id_adresse, $id_client]);
    return $stmt->fetch();
}

$stmt = $conn->prepare('SELECT nom, prenom, email, telephone, date_inscription, points_fidelite
                           FROM client WHERE id_client = ?');
$stmt->execute([$id_client]);
$client = $stmt->fetch();

$messages_adresse = [
    'adresse_ajoutee' => 'Adresse ajoutée.',
    'adresse_modifiee' => 'Adresse modifiée.',
    'adresse_supprimee' => 'Adresse supprimée.',
    'adresse_defaut' => 'Adresse définie par défaut.',
];
$message_adresse = (isset($_GET['msg']) && is_string($_GET['msg'])) ? ($messages_adresse[$_GET['msg']] ?? '') : '';
$erreur_adresse = '';

$adresse_form = [
    'id_adresse' => null,
    'type_adresse' => 'LIVRAISON',
    'destinataire' => $client ? trim($client['prenom'] . ' ' . $client['nom']) : '',
    'ligne1' => '',
    'ligne2' => '',
    'code_postal' => '',
    'ville' => '',
    'pays' => 'France',
    'par_defaut' => false,
];
$mode_edition = false;

if (isset($_GET['modifier']) && is_scalar($_GET['modifier'])) {
    $adresse = recuperer_adresse_client($conn, $id_client, (int) $_GET['modifier']);
    if ($adresse) {
        $adresse_form = array_merge($adresse_form, $adresse, [
            'id_adresse' => (int) $adresse['id_adresse'],
            'par_defaut' => (bool) $adresse['par_defaut'],
        ]);
        $mode_edition = true;
    } else {
        $erreur_adresse = 'Adresse introuvable.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && is_scalar($_POST['action']) ? (string) $_POST['action'] : '';

    if ($action === 'ajouter_adresse' || $action === 'modifier_adresse') {
        $mode_edition = $action === 'modifier_adresse';
        $post = $_POST;
        $texte = static function (string $cle) use ($post): string {
            return isset($post[$cle]) && is_scalar($post[$cle]) ? trim((string) $post[$cle]) : '';
        };
        $adresse_form = [
            'id_adresse' => $mode_edition ? (int) ($_POST['id_adresse'] ?? 0) : null,
            'type_adresse' => $texte('type_adresse'),
            'destinataire' => $texte('destinataire'),
            'ligne1' => $texte('ligne1'),
            'ligne2' => $texte('ligne2'),
            'code_postal' => $texte('code_postal'),
            'ville' => $texte('ville'),
            'pays' => $texte('pays'),
            'par_defaut' => !empty($_POST['par_defaut']),
        ];

        $lecture = lire_donnees_adresse($_POST);
        if (!$lecture['ok']) {
            $erreur_adresse = (string) $lecture['message'];
        } else {
            $donnees = $lecture['adresse'];

            if ($mode_edition) {
                $ancienne = recuperer_adresse_client($conn, $id_client, (int) $adresse_form['id_adresse']);
                if (!$ancienne) {
                    $erreur_adresse = 'Adresse introuvable.';
                }
            }

            if ($erreur_adresse === '') {
                $conn->beginTransaction();
                try {
                    if ($mode_edition) {
                        if ($donnees['par_defaut']) {
                            $conn->prepare('UPDATE adresse SET par_defaut = 0
                                             WHERE id_client = ? AND type_adresse = ? AND id_adresse <> ?')
                                 ->execute([$id_client, $donnees['type_adresse'], (int) $adresse_form['id_adresse']]);
                        }
                        $conn->prepare(
                            'UPDATE adresse
                                SET type_adresse = ?, destinataire = ?, ligne1 = ?, ligne2 = ?,
                                    code_postal = ?, ville = ?, pays = ?, par_defaut = ?
                              WHERE id_adresse = ? AND id_client = ?'
                        )->execute([
                            $donnees['type_adresse'], $donnees['destinataire'], $donnees['ligne1'], $donnees['ligne2'],
                            $donnees['code_postal'], $donnees['ville'], $donnees['pays'],
                            $donnees['par_defaut'] ? 1 : 0,
                            (int) $adresse_form['id_adresse'], $id_client,
                        ]);

                        if ((int) $ancienne['par_defaut'] === 1
                            && ($ancienne['type_adresse'] !== $donnees['type_adresse'] || !$donnees['par_defaut'])) {
                            garantir_adresse_defaut($conn, $id_client, (string) $ancienne['type_adresse']);
                        }
                        garantir_adresse_defaut($conn, $id_client, $donnees['type_adresse']);
                        $conn->commit();
                        header('Location: compte.php?msg=adresse_modifiee#adresses');
                        exit();
                    }

                    $stmt = $conn->prepare('SELECT COUNT(*) FROM adresse WHERE id_client = ? AND type_adresse = ?');
                    $stmt->execute([$id_client, $donnees['type_adresse']]);
                    $par_defaut = $donnees['par_defaut'] || (int) $stmt->fetchColumn() === 0;

                    if ($par_defaut) {
                        $conn->prepare('UPDATE adresse SET par_defaut = 0 WHERE id_client = ? AND type_adresse = ?')
                             ->execute([$id_client, $donnees['type_adresse']]);
                    }

                    $conn->prepare(
                        'INSERT INTO adresse (id_client, type_adresse, destinataire, ligne1, ligne2,
                                              code_postal, ville, pays, par_defaut)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([
                        $id_client, $donnees['type_adresse'], $donnees['destinataire'], $donnees['ligne1'], $donnees['ligne2'],
                        $donnees['code_postal'], $donnees['ville'], $donnees['pays'], $par_defaut ? 1 : 0,
                    ]);
                    $conn->commit();
                    header('Location: compte.php?msg=adresse_ajoutee#adresses');
                    exit();
                } catch (Throwable $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    $erreur_adresse = 'Impossible d\'enregistrer l\'adresse.';
                }
            }
        }
    } elseif ($action === 'supprimer_adresse' || $action === 'defaut_adresse') {
        $id_adresse = isset($_POST['id_adresse']) && is_scalar($_POST['id_adresse']) ? (int) $_POST['id_adresse'] : 0;
        $adresse = recuperer_adresse_client($conn, $id_client, $id_adresse);
        if (!$adresse) {
            $erreur_adresse = 'Adresse introuvable.';
        } elseif ($action === 'supprimer_adresse') {
            $stmt = $conn->prepare('SELECT COUNT(*) FROM commande WHERE id_adresse_livraison = ? OR id_adresse_facturation = ?');
            $stmt->execute([$id_adresse, $id_adresse]);
            if ((int) $stmt->fetchColumn() > 0) {
                $erreur_adresse = 'Cette adresse est utilisée par une commande et ne peut pas être supprimée.';
            } else {
                $conn->beginTransaction();
                try {
                    $conn->prepare('DELETE FROM adresse WHERE id_adresse = ? AND id_client = ?')
                         ->execute([$id_adresse, $id_client]);
                    if ((int) $adresse['par_defaut'] === 1) {
                        garantir_adresse_defaut($conn, $id_client, (string) $adresse['type_adresse']);
                    }
                    $conn->commit();
                    header('Location: compte.php?msg=adresse_supprimee#adresses');
                    exit();
                } catch (Throwable $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    $erreur_adresse = 'Impossible de supprimer l\'adresse.';
                }
            }
        } else {
            $conn->beginTransaction();
            try {
                $conn->prepare('UPDATE adresse SET par_defaut = 0 WHERE id_client = ? AND type_adresse = ?')
                     ->execute([$id_client, $adresse['type_adresse']]);
                $conn->prepare('UPDATE adresse SET par_defaut = 1 WHERE id_adresse = ? AND id_client = ?')
                     ->execute([$id_adresse, $id_client]);
                $conn->commit();
                header('Location: compte.php?msg=adresse_defaut#adresses');
                exit();
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $erreur_adresse = 'Impossible de modifier l\'adresse par défaut.';
            }
        }
    }
}

$stmt = $conn->prepare(
    'SELECT id_adresse, type_adresse, destinataire, ligne1, ligne2, code_postal, ville, pays, par_defaut
       FROM adresse
      WHERE id_client = ?
      ORDER BY type_adresse = \'FACTURATION\', par_defaut DESC, id_adresse'
);
$stmt->execute([$id_client]);
$adresses = $stmt->fetchAll();

$stmt = $conn->prepare(
    'SELECT c.id_commande, c.date_commande, c.statut, c.total_ttc,
            ml.libelle AS livraison,
            mp.libelle AS paiement, pa.statut AS statut_paiement,
            li.statut AS statut_livraison, li.date_livraison_estimee,
            (SELECT COALESCE(SUM(lc.quantite), 0) FROM ligne_commande lc WHERE lc.id_commande = c.id_commande) AS nb_articles
       FROM commande c
       LEFT JOIN mode_livraison ml ON ml.id_mode_livraison = c.id_mode_livraison
       LEFT JOIN paiement pa ON pa.id_commande = c.id_commande
       LEFT JOIN mode_paiement mp ON mp.id_mode_paiement = pa.id_mode_paiement
       LEFT JOIN livraison li ON li.id_commande = c.id_commande
      WHERE c.id_client = ?
      ORDER BY c.date_commande DESC'
);
$stmt->execute([$id_client]);
$commandes = $stmt->fetchAll();

include('includes/header.php');
?>
<link rel="stylesheet" href="css/compte.css">

<main class="wrap compte">
    <div class="page-head">
        <div>
            <span class="label">Espace membre</span>
            <h1>Mon compte</h1>
        </div>
        <a class="compte-lien" href="souhaits.php">Ma liste de souhaits</a>
    </div>

    <?php if ($client) { ?>
        <section class="compte-infos">
            <h2>Informations</h2>
            <p><strong><?= htmlspecialchars(trim($client['prenom'] . ' ' . $client['nom'])) ?></strong></p>
            <p class="muted small"><?= htmlspecialchars($client['email']) ?></p>
            <?php if (!empty($client['telephone'])) { ?>
                <p class="muted small"><?= htmlspecialchars($client['telephone']) ?></p>
            <?php } ?>
            <p class="muted small">
                Membre depuis le <?= date('d/m/Y', strtotime($client['date_inscription'])) ?>
                — <?= (int) $client['points_fidelite'] ?> point(s) de fidélité
            </p>
        </section>
    <?php } ?>

    <section class="compte-adresses" id="adresses">
        <div class="compte-titre">
            <h2>Mes adresses</h2>
            <p class="label"><?= count($adresses) ?> adresse(s)</p>
        </div>

        <?php if ($message_adresse !== '') { ?>
            <p class="compte-alerte compte-alerte-ok" role="status"><?= htmlspecialchars($message_adresse) ?></p>
        <?php } ?>
        <?php if ($erreur_adresse !== '') { ?>
            <p class="compte-alerte compte-alerte-erreur" role="alert"><?= htmlspecialchars($erreur_adresse) ?></p>
        <?php } ?>

        <?php if ($adresses === []) { ?>
            <p class="muted">Aucune adresse enregistrée pour le moment.</p>
        <?php } ?>

        <div class="compte-adresses-liste">
            <?php foreach ($adresses as $a) { ?>
                <article class="compte-adresse">
                    <div class="compte-adresse-entete">
                        <strong><?= htmlspecialchars($a['destinataire']) ?></strong>
                        <span class="compte-badge compte-badge-<?= strtolower($a['type_adresse']) ?>">
                            <?= libelle_type_adresse($a['type_adresse']) ?>
                        </span>
                        <?php if ((int) $a['par_defaut'] === 1) { ?>
                            <span class="compte-badge compte-badge-defaut">Par défaut</span>
                        <?php } ?>
                    </div>
                    <p class="muted small">
                        <?= htmlspecialchars($a['ligne1']) ?><br>
                        <?php if (!empty($a['ligne2'])) { ?>
                            <?= htmlspecialchars($a['ligne2']) ?><br>
                        <?php } ?>
                        <?= htmlspecialchars($a['code_postal']) ?> <?= htmlspecialchars($a['ville']) ?><br>
                        <?= htmlspecialchars($a['pays']) ?>
                    </p>
                    <div class="compte-adresse-actions">
                        <a class="compte-action" href="compte.php?modifier=<?= (int) $a['id_adresse'] ?>#adresses">Modifier</a>
                        <?php if ((int) $a['par_defaut'] !== 1) { ?>
                            <form method="post" action="compte.php#adresses">
                                <input type="hidden" name="action" value="defaut_adresse">
                                <input type="hidden" name="id_adresse" value="<?= (int) $a['id_adresse'] ?>">
                                <button type="submit" class="compte-action">Par défaut</button>
                            </form>
                        <?php } ?>
                        <form method="post" action="compte.php#adresses"
                              onsubmit="return confirm('Supprimer cette adresse ?');">
                            <input type="hidden" name="action" value="supprimer_adresse">
                            <input type="hidden" name="id_adresse" value="<?= (int) $a['id_adresse'] ?>">
                            <button type="submit" class="compte-action compte-action-danger">Supprimer</button>
                        </form>
                    </div>
                </article>
            <?php } ?>
        </div>

        <form method="post" action="compte.php#adresses" class="compte-adresse-form" id="adresse-form">
            <div class="compte-adresse-form-entete">
                <h3><?= $mode_edition ? 'Modifier l’adresse' : 'Ajouter une adresse' ?></h3>
                <?php if ($mode_edition) { ?>
                    <a class="compte-lien" href="compte.php#adresses">Annuler</a>
                <?php } ?>
            </div>
            <input type="hidden" name="action" value="<?= $mode_edition ? 'modifier_adresse' : 'ajouter_adresse' ?>">
            <?php if ($mode_edition) { ?>
                <input type="hidden" name="id_adresse" value="<?= (int) $adresse_form['id_adresse'] ?>">
            <?php } ?>

            <div class="compte-formulaire">
                <div class="compte-champ">
                    <label for="adresse-type">Type d’adresse</label>
                    <select id="adresse-type" name="type_adresse">
                        <option value="LIVRAISON" <?= $adresse_form['type_adresse'] === 'LIVRAISON' ? 'selected' : '' ?>>Livraison</option>
                        <option value="FACTURATION" <?= $adresse_form['type_adresse'] === 'FACTURATION' ? 'selected' : '' ?>>Facturation</option>
                    </select>
                </div>
                <div class="compte-champ">
                    <label for="adresse-destinataire">Destinataire</label>
                    <input id="adresse-destinataire" type="text" name="destinataire" maxlength="100"
                           value="<?= htmlspecialchars((string) $adresse_form['destinataire']) ?>"
                           autocomplete="name" required>
                </div>
                <div class="compte-champ compte-champ-large">
                    <label for="adresse-ligne1">Adresse</label>
                    <input id="adresse-ligne1" type="text" name="ligne1" maxlength="150"
                           value="<?= htmlspecialchars((string) $adresse_form['ligne1']) ?>"
                           placeholder="Numéro et rue" autocomplete="address-line1" required>
                </div>
                <div class="compte-champ compte-champ-large">
                    <label for="adresse-ligne2">Complément d’adresse <span class="muted">(facultatif)</span></label>
                    <input id="adresse-ligne2" type="text" name="ligne2" maxlength="150"
                           value="<?= htmlspecialchars((string) ($adresse_form['ligne2'] ?? '')) ?>"
                           autocomplete="address-line2">
                </div>
                <div class="compte-champ">
                    <label for="adresse-code-postal">Code postal</label>
                    <input id="adresse-code-postal" type="text" name="code_postal" maxlength="10"
                           value="<?= htmlspecialchars((string) $adresse_form['code_postal']) ?>"
                           autocomplete="postal-code" required>
                </div>
                <div class="compte-champ">
                    <label for="adresse-ville">Ville</label>
                    <input id="adresse-ville" type="text" name="ville" maxlength="80"
                           value="<?= htmlspecialchars((string) $adresse_form['ville']) ?>"
                           autocomplete="address-level2" required>
                </div>
                <div class="compte-champ compte-champ-large">
                    <label for="adresse-pays">Pays</label>
                    <input id="adresse-pays" type="text" name="pays" maxlength="60"
                           value="<?= htmlspecialchars((string) $adresse_form['pays']) ?>"
                           autocomplete="country-name" required>
                </div>
                <label class="compte-check compte-champ-large">
                    <input type="checkbox" name="par_defaut" value="1" <?= !empty($adresse_form['par_defaut']) ? 'checked' : '' ?>>
                    <span>Adresse par défaut pour ce type</span>
                </label>
            </div>

            <button type="submit" class="btn compte-submit">
                <?= $mode_edition ? 'Enregistrer les modifications' : 'Ajouter l’adresse' ?>
            </button>
        </form>
    </section>

    <section class="compte-commandes">
        <div class="compte-titre">
            <h2>Mes commandes</h2>
            <p class="label"><?= count($commandes) ?> commande(s)</p>
        </div>

        <?php if (count($commandes) == 0) { ?>
            <p class="muted">Vous n'avez pas encore passé de commande. <a href="catalogue.php">Voir le catalogue</a></p>
        <?php } ?>

        <?php foreach ($commandes as $c) { ?>
            <article class="compte-commande">
                <div class="compte-commande-entete">
                    <strong>Commande n° <?= (int) $c['id_commande'] ?></strong>
                    <span class="compte-statut compte-statut-<?= strtolower($c['statut']) ?>">
                        <?= libelle_statut_commande($c['statut']) ?>
                    </span>
                </div>
                <div class="compte-commande-details">
                    <span class="muted small">Passée le <?= date('d/m/Y', strtotime($c['date_commande'])) ?></span>
                    <span class="muted small"><?= (int) $c['nb_articles'] ?> article(s)</span>
                    <?php if ($c['livraison']) { ?>
                        <span class="muted small"><?= htmlspecialchars($c['livraison']) ?></span>
                    <?php } ?>
                    <?php if ($c['paiement']) { ?>
                        <span class="muted small"><?= htmlspecialchars($c['paiement']) ?></span>
                    <?php } ?>
                    <span class="muted small">Livraison : <?= libelle_statut_livraison($c['statut_livraison']) ?></span>
                    <?php if ($c['date_livraison_estimee'] && $c['statut'] !== 'ANNULEE') { ?>
                        <span class="muted small">Estimée le <?= date('d/m/Y', strtotime($c['date_livraison_estimee'])) ?></span>
                    <?php } ?>
                </div>
                <div class="compte-commande-pied">
                    <strong><?= prix_compte((float) $c['total_ttc']) ?></strong>
                    <a class="compte-lien" href="paiement.php?cmd=<?= (int) $c['id_commande'] ?>">Voir le détail</a>
                </div>
            </article>
        <?php } ?>
    </section>
</main>
<?php
include('includes/footer.php');
?>
