package fr.visudo.service;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStreamReader;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.List;

/**
 * Lance le programme Python depuis l'interface Java.
 *
 * @author Khaled Mdéré (Negrus976)
 */
public final class ExecutionPython {

    private ExecutionPython() {
    }

    /**
     * Exécute main.py pour tous les algorithmes de la configuration.
     *
     * @return le code de retour de Python.
     * @throws IOException si Python ne peut pas être lancé.
     * @throws InterruptedException si le thread est interrompu.
     */
    public static int executer() throws IOException, InterruptedException {
        return executer(null);
    }

    /**
     * Exécute main.py pour un algorithme précis.
     *
     * @param algorithme FIFO, RR ou null pour tous les algorithmes.
     * @return le code de retour de Python.
     * @throws IOException si Python ne peut pas être lancé.
     * @throws InterruptedException si le thread est interrompu.
     */
    public static int executer(String algorithme) throws IOException, InterruptedException {
        Path dossierCode = CheminsPython.dossierCode();
        Path dossierEntree = ConfigurationPython.dossierEntree();
        Path dossierSortie = ConfigurationPython.dossierSortie();

        List<String> commande = new ArrayList<>();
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
