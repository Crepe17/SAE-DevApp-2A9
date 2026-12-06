package fr.visudo.ui.controller;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStreamReader;
import java.nio.file.Path;

/**
 * Lance le programme Python depuis l'interface Java.
 */
final class ExecutionPython {

    private ExecutionPython() {
        // Classe utilitaire
    }

    /**
     * Exécute main.py avec le dossier d'entrée et le dossier de sortie
     * définis dans la configuration.
     *
     * @return le code de retour de Python (0 si tout s'est bien passé).
     * @throws IOException si Python ne peut pas être lancé.
     * @throws InterruptedException si le thread est interrompu.
     */
    static int executer() throws IOException, InterruptedException {
        return executer(null);
    }

    /**
     * Exécute main.py pour un algorithme précis, ou pour tous les algorithmes
     * de la configuration si algorithme vaut null.
     *
     * @param algorithme FIFO, RR ou null.
     * @return le code de retour de Python.
     * @throws IOException si Python ne peut pas être lancé.
     * @throws InterruptedException si le thread est interrompu.
     */
    static int executer(String algorithme) throws IOException, InterruptedException {
        Path dossierCode = CheminsPython.dossierCode();
        Path dossierEntree = ConfigurationPython.dossierEntree();
        Path dossierSortie = ConfigurationPython.dossierSortie();

        java.util.List<String> commande = new java.util.ArrayList<>();
        commande.add("python");
        commande.add("main.py");
        commande.add(dossierEntree.toString());
        commande.add(dossierSortie.toString());

        if (algorithme != null && !algorithme.isBlank()) {
            commande.add(algorithme);
        }

        ProcessBuilder pb = new ProcessBuilder(commande);
        pb.directory(dossierCode.toFile());
        pb.redirectErrorStream(true);

        Process process = pb.start();

        try (BufferedReader reader = new BufferedReader(
                new InputStreamReader(process.getInputStream()))) {
            String ligne;
            while ((ligne = reader.readLine()) != null) {
                System.out.println(ligne);
            }
        }

        return process.waitFor();
    }
}
