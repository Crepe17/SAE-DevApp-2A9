package fr.visudo.service;

import java.nio.file.Files;
import java.nio.file.Path;

/**
 * Localise le projet Python depuis le répertoire de travail de l'application.
 *
 * @author Khaled Mdéré (Negrus976)
 */
public final class CheminsPython {

    private CheminsPython() {
    }

    /**
     * @return le dossier racine python/.
     */
    public static Path dossierPython() {
        Path courant = Path.of("").toAbsolutePath().normalize();

        for (Path dossier = courant; dossier != null; dossier = dossier.getParent()) {
            Path candidat = dossier.resolve("python");
            if (Files.isDirectory(candidat.resolve("Code"))) {
                return candidat;
            }
        }

        return courant.resolve("python").normalize();
    }

    /**
     * @return le dossier python/Code contenant main.py.
     */
    public static Path dossierCode() {
        return dossierPython().resolve("Code");
    }
}
