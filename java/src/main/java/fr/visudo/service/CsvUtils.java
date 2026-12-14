package fr.visudo.service;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

/**
 * Fonctions de lecture des fichiers CSV produits par Python.
 *
 * @author Khaled Mdéré (Negrus976)
 */
public final class CsvUtils {

    private CsvUtils() {
    }

    /**
     * Lit un CSV dont la première ligne contient les noms de colonnes.
     *
     * @param fichier fichier à lire.
     * @return une liste de lignes, chaque ligne étant une map colonne -> valeur.
     * @throws IOException si le fichier ne peut pas être lu.
     */
    public static List<Map<String, String>> lire(Path fichier) throws IOException {
        List<Map<String, String>> lignes = new ArrayList<>();

        if (!Files.exists(fichier)) {
            return lignes;
        }

        List<String> contenu = Files.readAllLines(fichier);
        if (contenu.isEmpty()) {
            return lignes;
        }

        String[] entetes = contenu.get(0).split(",");

        for (int i = 1; i < contenu.size(); i++) {
            String ligne = contenu.get(i).trim();
            if (ligne.isEmpty()) {
                continue;
            }

            String[] valeurs = ligne.split(",");
            Map<String, String> colonnes = new HashMap<>();

            for (int j = 0; j < entetes.length; j++) {
                String valeur = j < valeurs.length ? valeurs[j].trim() : "";
                colonnes.put(entetes[j].trim(), valeur);
            }

            lignes.add(colonnes);
        }

        return lignes;
    }

    /**
     * Lit une valeur texte, ou une chaîne vide si la colonne est absente.
     *
     * @param ligne ligne CSV.
     * @param colonne nom de la colonne.
     * @return la valeur texte.
     */
    public static String texte(Map<String, String> ligne, String colonne) {
        return ligne.getOrDefault(colonne, "");
    }

    /**
     * Lit une valeur entière, ou 0 si la colonne est absente ou vide.
     *
     * @param ligne ligne CSV.
     * @param colonne nom de la colonne.
     * @return la valeur entière.
     */
    public static int entier(Map<String, String> ligne, String colonne) {
        String valeur = texte(ligne, colonne);
        if (valeur.isEmpty()) {
            return 0;
        }
        return (int) Math.round(Double.parseDouble(valeur));
    }

    /**
     * Lit une valeur décimale, ou 0.0 si la colonne est absente ou vide.
     *
     * @param ligne ligne CSV.
     * @param colonne nom de la colonne.
     * @return la valeur décimale.
     */
    public static double decimal(Map<String, String> ligne, String colonne) {
        String valeur = texte(ligne, colonne);
        if (valeur.isEmpty()) {
            return 0.0;
        }
        return Double.parseDouble(valeur);
    }
}
