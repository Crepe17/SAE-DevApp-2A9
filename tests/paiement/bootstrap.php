<?php
declare(strict_types=1);

final class AssertionFailed extends RuntimeException
{
}

final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var array<int, array{name: string, message: string}> */
    private array $failures = [];

    public function test(string $name, callable $test): void
    {
        try {
            $test();
            $this->passed++;
            echo "  OK   $name\n";
        } catch (Throwable $e) {
            $this->failed++;
            $message = $e instanceof AssertionFailed ? $e->getMessage() : get_class($e) . ': ' . $e->getMessage();
            $this->failures[] = ['name' => $name, 'message' => $message];
            echo "  FAIL $name\n       $message\n";
        }
    }

    public function summary(): int
    {
        echo "\n" . str_repeat('-', 60) . "\n";
        echo "Tests réussis : {$this->passed}\n";
        echo "Tests échoués : {$this->failed}\n";
        foreach ($this->failures as $failure) {
            echo " - {$failure['name']} : {$failure['message']}\n";
        }
        return $this->failed === 0 ? 0 : 1;
    }
}

function assert_true(bool $condition, string $message = 'Condition attendue vraie'): void
{
    if (!$condition) {
        throw new AssertionFailed($message);
    }
}

function assert_same(mixed $expected, mixed $actual, string $message = 'Valeurs différentes'): void
{
    if ($expected !== $actual) {
        throw new AssertionFailed(
            $message . ' (attendu : ' . var_export($expected, true) . ', obtenu : ' . var_export($actual, true) . ')'
        );
    }
}

function assert_contains(string $needle, string $haystack, string $message = 'Texte attendu absent'): void
{
    if (!str_contains($haystack, $needle)) {
        throw new AssertionFailed($message . ' : "' . $needle . '"');
    }
}

function assert_not_contains(string $needle, string $haystack, string $message = 'Texte inattendu présent'): void
{
    if (str_contains($haystack, $needle)) {
        throw new AssertionFailed($message . ' : "' . $needle . '"');
    }
}

function assert_matches(string $pattern, string $value, string $message = 'Format inattendu'): void
{
    if (!preg_match($pattern, $value)) {
        throw new AssertionFailed($message . ' : ' . $value);
    }
}

final class TestContext
{
    public PDO $db;
    public string $baseUrl;
    public string $sessionPath;
    public string $srcDir;

    public int $varianteId;
    public string $prixUnitaire;
    public int $stockInitial;
    public int $retraitId;
    public int $autreLivraisonId;
    public int $cbId;
    public int $paypalId;
    public int $virementId;

    public function __construct(PDO $db, string $baseUrl, string $sessionPath, string $srcDir)
    {
        $this->db = $db;
        $this->baseUrl = $baseUrl;
        $this->sessionPath = $sessionPath;
        $this->srcDir = $srcDir;

        $stmt = $db->query(
            "SELECT v.id_variante, COALESCE(s.quantite_actuelle, 0) AS stock,
                    COALESCE(p.prix_solde, p.prix_ttc) AS prix
               FROM variante_produit v
               JOIN produit p ON p.id_produit = v.id_produit
               JOIN stock s ON s.id_variante = v.id_variante
              WHERE p.actif = 1 AND s.quantite_actuelle >= 5
              ORDER BY v.id_variante
              LIMIT 1"
        );
        $variante = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$variante) {
            throw new RuntimeException('Aucune variante active avec assez de stock pour les tests.');
        }
        $this->varianteId = (int) $variante['id_variante'];
        $this->stockInitial = (int) $variante['stock'];
        $this->prixUnitaire = (string) $variante['prix'];

        $this->retraitId = $this->idParLibelle('mode_livraison', 'id_mode_livraison', 'Retrait en magasin');
        $this->autreLivraisonId = $this->premierAutre('mode_livraison', 'id_mode_livraison', 'libelle', 'Retrait en magasin');
        $this->cbId = $this->idParLibelle('mode_paiement', 'id_mode_paiement', 'CB');
        $this->paypalId = $this->idParLibelle('mode_paiement', 'id_mode_paiement', 'PAYPAL');
        $this->virementId = $this->idParLibelle('mode_paiement', 'id_mode_paiement', 'VIREMENT');
    }

    private function idParLibelle(string $table, string $idColumn, string $libelle): int
    {
        $stmt = $this->db->prepare("SELECT `$idColumn` FROM `$table` WHERE libelle = ? LIMIT 1");
        $stmt->execute([$libelle]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Donnée manquante : $table.libelle = $libelle");
        }
        return (int) $id;
    }

    private function premierAutre(string $table, string $idColumn, string $libelleColumn, string $libelle): int
    {
        $stmt = $this->db->prepare("SELECT `$idColumn` FROM `$table` WHERE `$libelleColumn` <> ? ORDER BY `$idColumn` LIMIT 1");
        $stmt->execute([$libelle]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Aucune autre donnée dans $table");
        }
        return (int) $id;
    }

    public function nouveauClient(bool $avecAdresse = true, bool $avecFacturation = true): int
    {
        $suffixe = bin2hex(random_bytes(6));
        $stmt = $this->db->prepare(
            'INSERT INTO client (nom, prenom, email, mot_de_passe_hash)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            'Test' . $suffixe,
            'Paiement',
            'test-paiement-' . $suffixe . '@example.test',
            password_hash('motdepasse', PASSWORD_DEFAULT),
        ]);
        $idClient = (int) $this->db->lastInsertId();

        if ($avecAdresse) {
            $stmt = $this->db->prepare(
                "INSERT INTO adresse (id_client, type_adresse, destinataire, ligne1, code_postal, ville, pays, par_defaut)
                 VALUES (?, 'LIVRAISON', ?, '1 rue du Test', '75001', 'Paris', 'France', 1)"
            );
            $stmt->execute([$idClient, 'Client ' . $suffixe]);
        }
        if ($avecFacturation) {
            $stmt = $this->db->prepare(
                "INSERT INTO adresse (id_client, type_adresse, destinataire, ligne1, code_postal, ville, pays, par_defaut)
                 VALUES (?, 'FACTURATION', ?, '1 rue du Test', '75001', 'Paris', 'France', 0)"
            );
            $stmt->execute([$idClient, 'Client ' . $suffixe]);
        }

        return $idClient;
    }

    /** @return array<int, int> */
    public function idsAdresses(int $idClient): array
    {
        $stmt = $this->db->prepare("SELECT id_adresse FROM adresse WHERE id_client = ? AND type_adresse = 'LIVRAISON' ORDER BY id_adresse");
        $stmt->execute([$idClient]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function adresseParDefaut(int $idClient): int
    {
        $stmt = $this->db->prepare(
            "SELECT id_adresse FROM adresse
              WHERE id_client = ? AND type_adresse = 'LIVRAISON'
              ORDER BY par_defaut DESC, id_adresse LIMIT 1"
        );
        $stmt->execute([$idClient]);
        $id = $stmt->fetchColumn();
        return $id === false ? 0 : (int) $id;
    }

    /** @param array<int, int>|null $panier */
    public function creerSession(int $idClient, ?array $panier = null): string
    {
        $stmt = $this->db->prepare('SELECT nom FROM client WHERE id_client = ?');
        $stmt->execute([$idClient]);
        $nom = (string) $stmt->fetchColumn();

        if ($panier === null) {
            $panier = [$this->varianteId => 1];
        }

        $sid = 'testpaiement' . bin2hex(random_bytes(8));
        $donneesSession = [
            'SImaginaire' => $nom,
            'id_client' => $idClient,
            'panier' => $panier,
        ];
        $contenu = '';
        foreach ($donneesSession as $cle => $valeur) {
            $contenu .= $cle . '|' . serialize($valeur);
        }
        if (file_put_contents($this->sessionPath . '/sess_' . $sid, $contenu) === false) {
            throw new RuntimeException('Impossible d\'écrire la session de test');
        }
        return $sid;
    }

    /**
     * @param array<string, mixed> $override
     * @return array{status: int, location: string, body: string, headers: string}
     */
    public function requete(string $method, string $path, array $data = [], ?string $sid = null): array
    {
        $ch = curl_init($this->baseUrl . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 10,
        ]);
        if ($sid !== null) {
            curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . $sid);
        }
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        $brut = curl_exec($ch);
        if ($brut === false) {
            throw new RuntimeException('Erreur cURL : ' . curl_error($ch));
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $tailleEntetes = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($brut, 0, $tailleEntetes);
        $body = substr($brut, $tailleEntetes);
        $location = '';
        if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
            $location = trim($m[1]);
        }
        return ['status' => $status, 'location' => $location, 'body' => $body, 'headers' => $headers];
    }

    public function dateExpirationFuture(int $annees = 2): string
    {
        return (new DateTime("+$annees years"))->format('m/y');
    }

    /** @param array<string, mixed> $override */
    public function postCommande(string $sid, array $override = []): array
    {
        $infos = [
            'action' => 'commande',
            'id_mode_livraison' => $this->retraitId,
            'id_mode_paiement' => $this->cbId,
            'titulaire_carte' => 'Client Test',
            'numero_carte' => '4242 4242 4242 4242',
            'expiration_carte' => $this->dateExpirationFuture(),
            'cvv_carte' => '123',
        ];
        foreach ($override as $cle => $valeur) {
            if ($valeur === null) {
                unset($infos[$cle]);
            } else {
                $infos[$cle] = $valeur;
            }
        }
        return $this->requete('POST', '/paiement.php', $infos, $sid);
    }

    public function nbCommandes(int $idClient): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM commande WHERE id_client = ?');
        $stmt->execute([$idClient]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, mixed>|false */
    public function derniereCommande(int $idClient): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM commande WHERE id_client = ? ORDER BY id_commande DESC LIMIT 1');
        $stmt->execute([$idClient]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|false */
    public function paiementDeCommande(int $idCommande): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM paiement WHERE id_commande = ? ORDER BY id_paiement DESC LIMIT 1');
        $stmt->execute([$idCommande]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|false */
    public function livraisonDeCommande(int $idCommande): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM livraison WHERE id_commande = ? ORDER BY id_livraison DESC LIMIT 1');
        $stmt->execute([$idCommande]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** @return array<int, array<string, mixed>> */
    public function lignesDeCommande(int $idCommande): array
    {
        $stmt = $this->db->prepare('SELECT * FROM ligne_commande WHERE id_commande = ? ORDER BY id_variante');
        $stmt->execute([$idCommande]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function stockVariante(int $idVariante): int
    {
        $stmt = $this->db->prepare('SELECT quantite_actuelle FROM stock WHERE id_variante = ?');
        $stmt->execute([$idVariante]);
        return (int) $stmt->fetchColumn();
    }

    public function nbCartes(int $idClient): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM carte_bancaire_client WHERE id_client = ?');
        $stmt->execute([$idClient]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, mixed>|false */
    public function derniereCarte(int $idClient): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM carte_bancaire_client WHERE id_client = ? ORDER BY id_carte DESC LIMIT 1');
        $stmt->execute([$idClient]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function idCommandeDepuisLocation(string $location): int
    {
        if (!preg_match('/[?&]cmd=(\d+)/', $location, $m)) {
            throw new AssertionFailed('Location sans paramètre cmd : ' . $location);
        }
        return (int) $m[1];
    }
}
