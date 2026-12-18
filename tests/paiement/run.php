<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$racine = dirname(__DIR__, 2);
$srcDir = $racine . '/src';

$host = '127.0.0.1';
$user = 'root';
$pass = 'root';
$sourceDb = 'imaginaire';
$dbTest = 'imaginaire_test_paiement_' . getmypid();

$tmpDir = sys_get_temp_dir() . '/imaginaire_tests_paiement_' . getmypid() . '_' . bin2hex(random_bytes(3));
$sessionDir = $tmpDir . '/sessions';
$docRoot = $tmpDir . '/src';
$logServeur = $tmpDir . '/serveur.log';
$fichierDump = $tmpDir . '/dump.sql';
$fichierErreur = $tmpDir . '/erreur.log';

$proc = null;
$pdoServeur = null;
$codeSortie = 1;

function supprimerDossier(string $dossier): void
{
    if (!is_dir($dossier)) {
        return;
    }
    $elements = scandir($dossier);
    if ($elements === false) {
        return;
    }
    foreach ($elements as $element) {
        if ($element === '.' || $element === '..') {
            continue;
        }
        $chemin = $dossier . '/' . $element;
        if (is_dir($chemin)) {
            supprimerDossier($chemin);
        } else {
            @unlink($chemin);
        }
    }
    @rmdir($dossier);
}

function copierDossier(string $source, string $destination): void
{
    if (!mkdir($destination, 0777, true) && !is_dir($destination)) {
        throw new RuntimeException('Impossible de créer : ' . $destination);
    }
    $elements = scandir($source);
    if ($elements === false) {
        throw new RuntimeException('Impossible de lire : ' . $source);
    }
    foreach ($elements as $element) {
        if ($element === '.' || $element === '..') {
            continue;
        }
        $cheminSource = $source . '/' . $element;
        $cheminDestination = $destination . '/' . $element;
        if (is_dir($cheminSource)) {
            copierDossier($cheminSource, $cheminDestination);
        } elseif (!copy($cheminSource, $cheminDestination)) {
            throw new RuntimeException('Copie impossible : ' . $cheminSource);
        }
    }
}

try {
    if (!is_dir($srcDir)) {
        throw new RuntimeException('Dossier source introuvable : ' . $srcDir);
    }
    if (!mkdir($tmpDir, 0777, true) && !is_dir($tmpDir)) {
        throw new RuntimeException('Impossible de créer le dossier temporaire : ' . $tmpDir);
    }
    if (!mkdir($sessionDir, 0777, true) && !is_dir($sessionDir)) {
        throw new RuntimeException('Impossible de créer le dossier de sessions : ' . $sessionDir);
    }

    // Copie du site dans un dossier temporaire : seul son connect.inc.php
    // pointe vers la base de test, le fichier réel du dépôt n'est pas modifié.
    copierDossier($srcDir, $docRoot);
    $connectTest = '<?php' . "\n"
        . 'try {' . "\n"
        . '    $conn = new PDO(' . "\n"
        . '        ' . var_export("mysql:host=$host;dbname=$dbTest;charset=utf8mb4", true) . ',' . "\n"
        . '        ' . var_export($user, true) . ',' . "\n"
        . '        ' . var_export($pass, true) . ',' . "\n"
        . '        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]' . "\n"
        . '    );' . "\n"
        . '} catch (PDOException $e) {' . "\n"
        . '    echo "Erreur: " . $e->getMessage() . "<br>";' . "\n"
        . '    die();' . "\n"
        . '}' . "\n"
        . '?>';
    if (file_put_contents($docRoot . '/connect.inc.php', $connectTest) === false) {
        throw new RuntimeException('Impossible d\'écrire le connect.inc.php de test');
    }

    $pdoServeur = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdoServeur->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $stmt->execute([$sourceDb]);
    if (!$stmt->fetchColumn()) {
        throw new RuntimeException("Base source introuvable : $sourceDb (importez sql/imaginaire.sql d'abord)");
    }

    echo "Base source     : $sourceDb\n";
    echo "Base de test    : $dbTest\n";

    $pdoServeur->exec("CREATE DATABASE `$dbTest` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $cmdDump = sprintf(
        'MYSQL_PWD=%s mysqldump --host=%s --user=%s --routines --triggers --single-transaction %s > %s 2>%s',
        escapeshellarg($pass),
        escapeshellarg($host),
        escapeshellarg($user),
        escapeshellarg($sourceDb),
        escapeshellarg($fichierDump),
        escapeshellarg($fichierErreur)
    );
    exec($cmdDump, $sortieDump, $codeDump);
    if ($codeDump !== 0) {
        throw new RuntimeException('mysqldump a échoué : ' . @file_get_contents($fichierErreur));
    }

    $cmdImport = sprintf(
        'MYSQL_PWD=%s mysql --host=%s --user=%s %s < %s 2>%s',
        escapeshellarg($pass),
        escapeshellarg($host),
        escapeshellarg($user),
        escapeshellarg($dbTest),
        escapeshellarg($fichierDump),
        escapeshellarg($fichierErreur)
    );
    exec($cmdImport, $sortieImport, $codeImport);
    if ($codeImport !== 0) {
        throw new RuntimeException('Import de la base de test échoué : ' . @file_get_contents($fichierErreur));
    }

    $pdoTest = new PDO(
        "mysql:host=$host;dbname=$dbTest;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    if (!$socket) {
        throw new RuntimeException("Impossible de trouver un port libre : $errstr");
    }
    $nomSocket = stream_socket_get_name($socket, false);
    fclose($socket);
    $port = (int) substr($nomSocket, strrpos($nomSocket, ':') + 1);

    $descripteurs = [
        0 => ['pipe', 'r'],
        1 => ['file', $logServeur, 'a'],
        2 => ['file', $logServeur, 'a'],
    ];
    $proc = proc_open(
        [PHP_BINARY, '-d', 'session.save_path=' . $sessionDir, '-S', '127.0.0.1:' . $port, '-t', $docRoot],
        $descripteurs,
        $pipes,
        $docRoot
    );
    if (!is_resource($proc)) {
        throw new RuntimeException('Impossible de démarrer le serveur PHP intégré');
    }
    fclose($pipes[0]);

    $limite = microtime(true) + 5.0;
    $pret = false;
    while (microtime(true) < $limite) {
        $connexion = @fsockopen('127.0.0.1', $port, $e1, $e2, 0.2);
        if ($connexion) {
            fclose($connexion);
            $pret = true;
            break;
        }
        $statut = proc_get_status($proc);
        if (!$statut['running']) {
            break;
        }
        usleep(100000);
    }
    if (!$pret) {
        throw new RuntimeException('Le serveur PHP de test n\'a pas démarré : ' . @file_get_contents($logServeur));
    }

    $ctx = new TestContext($pdoTest, 'http://127.0.0.1:' . $port, $sessionDir, $docRoot);
    $runner = new TestRunner();

    $fichiers = glob(__DIR__ . '/test_*.php') ?: [];
    sort($fichiers);
    if ($fichiers === []) {
        throw new RuntimeException('Aucun fichier test_*.php trouvé');
    }

    foreach ($fichiers as $fichier) {
        echo "\n== " . basename($fichier) . " ==\n";
        $enregistrer = require $fichier;
        if (!is_callable($enregistrer)) {
            throw new RuntimeException('Le fichier de test doit retourner une fonction : ' . $fichier);
        }
        $enregistrer($runner, $ctx);
    }

    $codeSortie = $runner->summary();
} catch (Throwable $e) {
    fwrite(STDERR, "\nERREUR : " . $e->getMessage() . "\n");
    if (is_file($logServeur)) {
        $log = trim((string) @file_get_contents($logServeur));
        if ($log !== '') {
            fwrite(STDERR, "--- Journal serveur ---\n$log\n");
        }
    }
    $codeSortie = 1;
} finally {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    if ($pdoServeur instanceof PDO) {
        try {
            $pdoServeur->exec("DROP DATABASE IF EXISTS `$dbTest`");
        } catch (Throwable $e) {
            fwrite(STDERR, "Nettoyage de la base impossible : " . $e->getMessage() . "\n");
        }
    }
    supprimerDossier($tmpDir);
}

exit($codeSortie);
