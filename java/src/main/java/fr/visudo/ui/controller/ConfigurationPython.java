package fr.visudo.ui.controller;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.HashMap;
import java.util.Map;

final class ConfigurationPython {

    static final String DOSSIER_ENTREE_DEFAUT = "Inputs/test1";
    static final String DOSSIER_SORTIE_DEFAUT = "Outputs/test1";

    private ConfigurationPython() {
        // Classe utilitaire
    }

    static Path fichierConfig() {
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

    static Path dossierEntree() {
        return resoudre(valeur("dossier_entree", DOSSIER_ENTREE_DEFAUT));
    }

    static Path dossierSortie() {
        return resoudre(valeur("dossier_sortie", DOSSIER_SORTIE_DEFAUT));
    }

    /**
     * @return le chemin d'un fichier d'entrée défini dans config.txt.
     */
    static Path fichierEntree(String cle, String nomParDefaut) {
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
     * @return le chemin d'un fichier de sortie défini dans config.txt.
     */
    static Path fichierSortie(String cle, String nomParDefaut) {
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
     * @return le fichier global (une ligne par processus) d'un algorithme.
     */
    static Path fichierGlobal(String algorithme) {
        if ("FIFO".equalsIgnoreCase(algorithme)) {
            return fichierSortie("fichier_global_FIFO", "resultats_fifo_global.csv");
        }
        return fichierSortie("fichier_global_RoundRobin", "resultats_roundrobin_global.csv");
    }

    /**
     * @return le fichier détaillé des allocations d'un algorithme.
     */
    static Path fichierAllocations(String algorithme) {
        if ("FIFO".equalsIgnoreCase(algorithme)) {
            return fichierSortie("fichier_allocations_FIFO", "resultats_fifo_allocations.csv");
        }
        return fichierSortie("fichier_allocations_RoundRobin", "resultats_roundrobin_allocations.csv");
    }

    static Path resoudre(String chemin) {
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

    static String relativiser(Path chemin) {
        Path absolu = chemin.toAbsolutePath().normalize();
        Path racine = CheminsPython.dossierPython().toAbsolutePath().normalize();

        if (absolu.startsWith(racine)) {
            return racine.relativize(absolu).toString().replace('\\', '/');
        }

        return absolu.toString();
    }
}
