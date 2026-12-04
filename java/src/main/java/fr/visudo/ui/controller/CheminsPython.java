package fr.visudo.ui.controller;

import java.nio.file.Files;
import java.nio.file.Path;

final class CheminsPython {

    private CheminsPython() {
    }

    static Path dossierPython() {
        Path courant = Path.of("").toAbsolutePath().normalize();

        for (Path dossier = courant; dossier != null; dossier = dossier.getParent()) {
            Path candidat = dossier.resolve("python");
            if (Files.isDirectory(candidat.resolve("Code"))) {
                return candidat;
            }
        }

        // Dernier recours : execution du code par défaut.
        return courant.resolve("python").normalize();
    }

    static Path dossierCode() {
        return dossierPython().resolve("Code");
    }
}
