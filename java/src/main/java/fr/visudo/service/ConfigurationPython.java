package fr.visudo.service;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.HashMap;
import java.util.Map;

/**
 * Lecture et résolution des chemins de la configuration partagée avec Python.
 *
 * @author Khaled Mdéré (Negrus976)
 */
public final class ConfigurationPython {

    public static final String DOSSIER_ENTREE_DEFAUT = "Inputs/test1";
    public static final String DOSSIER_SORTIE_DEFAUT = "Outputs/test1";

    private ConfigurationPython() {
    }

    /**
     * @return le chemin du fichier python/Inputs/config.txt.
     */
    public static Path fichierConfig() {
        return CheminsPython.dossierPython().resolve("Inputs").resolve("config.txt");
    }

    static Map<String, String> lire() {
        Map<String, String> valeurs = new HashMap<>();
        Path fichier = fichierConfig();

        if (!Files.isRegularFile(fichier)) {
            return valeurs;
        }

        try {
            for (String ligne : Files.readAllLines(fichier)) {
                ligne = ligne.trim();

                if (ligne.isEmpty() || ligne.startsWith("#")) {
                    continue;
                }

                int separateur = ligne.indexOf('=');
                if (separateur < 0) {
                    continue;
                }

                String cle = ligne.substring(0, separateur).trim();
                String valeur = ligne.substring(separateur + 1).trim();
                valeurs.put(cle, valeur);
            }
        } catch (IOException e) {
            e.printStackTrace();
        }

        return valeurs;
    }

    static String valeur(String cle, String valeurParDefaut) {
        String valeur = lire().get(cle);
        return valeur == null || valeur.isBlank() ? valeurParDefaut : valeur;
    }

    /**
     * @return le dossier d'entrée configuré.
     */
    public static Path dossierEntree() {
        return resoudre(valeur("dossier_entree", DOSSIER_ENTREE_DEFAUT));
    }

    /**
     * @return le dossier de sortie configuré.
     */
    public static Path dossierSortie() {
        return resoudre(valeur("dossier_sortie", DOSSIER_SORTIE_DEFAUT));
    }

    /**
     * @param cle clé du fichier d'entrée dans config.txt.
     * @param nomParDefaut nom utilisé si la clé est absente.
     * @return le chemin du fichier d'entrée.
     */
    public static Path fichierEntree(String cle, String nomParDefaut) {
        Path fichier = Path.of(valeur(cle, nomParDefaut));

        if (fichier.isAbsolute()) {
            return fichier.normalize();
        }

        Path dansEntree = dossierEntree().resolve(fichier).normalize();
        if (Files.exists(dansEntree)) {
            return dansEntree;
        }

        Path depuisRacine = CheminsPython.dossierPython().resolve(fichier).normalize();
        if (Files.exists(depuisRacine)) {
            return depuisRacine;
        }

        return dansEntree;
    }

    /**
     * @param cle clé du fichier de sortie dans config.txt.
     * @param nomParDefaut nom utilisé si la clé est absente.
     * @return le chemin du fichier de sortie.
     */
    public static Path fichierSortie(String cle, String nomParDefaut) {
        Path fichier = Path.of(valeur(cle, nomParDefaut));

        if (fichier.isAbsolute()) {
            return fichier.normalize();
        }

        if (fichier.getNameCount() > 1) {
            return CheminsPython.dossierPython().resolve(fichier).normalize();
        }

        return dossierSortie().resolve(fichier).normalize();
    }

    /**
     * @param algorithme FIFO ou RR.
     * @return le fichier global de l'algorithme.
     */
    public static Path fichierGlobal(String algorithme) {
        if ("FIFO".equalsIgnoreCase(algorithme)) {
            return fichierSortie("fichier_global_FIFO", "resultats_fifo_global.csv");
        }
        return fichierSortie("fichier_global_RoundRobin", "resultats_roundrobin_global.csv");
    }

    /**
     * @param algorithme FIFO ou RR.
     * @return le fichier des allocations de l'algorithme.
     */
    public static Path fichierAllocations(String algorithme) {
        if ("FIFO".equalsIgnoreCase(algorithme)) {
            return fichierSortie("fichier_allocations_FIFO", "resultats_fifo_allocations.csv");
        }
        return fichierSortie("fichier_allocations_RoundRobin", "resultats_roundrobin_allocations.csv");
    }

    /**
     * @param chemin chemin relatif ou absolu.
     * @return le chemin résolu.
     */
    public static Path resoudre(String chemin) {
        Path valeur = Path.of(chemin);

        if (valeur.isAbsolute()) {
            return valeur.normalize();
        }

        Path racine = CheminsPython.dossierPython();
        Path[] bases = {racine, racine.resolve("Code"), Path.of("").toAbsolutePath()};

        for (Path base : bases) {
            Path candidat = base.resolve(valeur).normalize();
            if (Files.exists(candidat)) {
                return candidat;
            }
        }

        return racine.resolve(valeur).normalize();
    }

    /**
     * @param chemin chemin à convertir.
     * @return le chemin relatif à python/ si possible.
     */
    public static String relativiser(Path chemin) {
        Path absolu = chemin.toAbsolutePath().normalize();
        Path racine = CheminsPython.dossierPython().toAbsolutePath().normalize();

        if (absolu.startsWith(racine)) {
            return racine.relativize(absolu).toString().replace('\\', '/');
        }

        return absolu.toString();
    }
}
