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
        Path dossierCode = CheminsPython.dossierCode();
        Path dossierEntree = ConfigurationPython.dossierEntree();
        Path dossierSortie = ConfigurationPython.dossierSortie();

        ProcessBuilder pb = new ProcessBuilder(
                "python", "main.py",
                dossierEntree.toString(),
                dossierSortie.toString());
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
