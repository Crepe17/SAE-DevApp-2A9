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

$stmt = $conn->prepare('SELECT nom, prenom, email, telephone, date_inscription, points_fidelite
                           FROM client WHERE id_client = ?');
$stmt->execute([$id_client]);
$client = $stmt->fetch();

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
