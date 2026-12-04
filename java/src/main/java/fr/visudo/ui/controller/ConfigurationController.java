package fr.visudo.ui.controller;

import java.io.File;
import java.io.IOException;
import java.net.URL;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.ResourceBundle;
import javafx.application.Platform;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.Initializable;
import javafx.scene.Node;
import javafx.scene.control.Alert;
import javafx.scene.control.CheckBox;
import javafx.scene.control.Label;
import javafx.scene.control.Spinner;
import javafx.scene.control.SpinnerValueFactory;
import javafx.scene.control.TextField;
import javafx.scene.control.TitledPane;
import javafx.stage.DirectoryChooser;
import javafx.stage.FileChooser;
import javafx.stage.Window;

public class ConfigurationController implements Initializable {

    @FXML private TextField tfDossierEntree;
    @FXML private TextField tfDossierSortie;
    @FXML private TextField tfProcessus;
    @FXML private TextField tfRessources;
    @FXML private TextField tfEnergie;
    @FXML private TextField tfMetriques;
    @FXML private TextField tfMetriquesEnergie;

    @FXML private CheckBox cbFIFO;
    @FXML private CheckBox cbRR;

    @FXML private Spinner<Integer> spQuantum;

    @FXML private TextField tfGlobalFIFO;
    @FXML private TextField tfAllocFIFO;
    @FXML private TextField tfGlobalRR;
    @FXML private TextField tfAllocRR;

    @FXML private TitledPane paneFIFO;
    @FXML private TitledPane paneRR;

    @FXML private Label labelStatut;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        spQuantum.setValueFactory(new SpinnerValueFactory.IntegerSpinnerValueFactory(1, 1000, 2));

        // Un algorithme décoché grise sa section
        paneFIFO.disableProperty().bind(cbFIFO.selectedProperty().not());
        paneRR.disableProperty().bind(cbRR.selectedProperty().not());

        appliquerValeursParDefaut();

        // Le config.txt partagé avec Python est situé dans python/Inputs/.
        Path fichierConfig = ConfigurationPython.fichierConfig();
        if (Files.exists(fichierConfig)) {
            try {
                chargerDepuis(fichierConfig);
            } catch (IOException e) {
                afficherStatut("Lecture de config.txt impossible : " + e.getMessage());
            }
        }
    }

    // ------------------------------------------------------------------
    // Valeurs par défaut / chargement / enregistrement
    // ------------------------------------------------------------------

    private void appliquerValeursParDefaut() {
        tfDossierEntree.setText(ConfigurationPython.DOSSIER_ENTREE_DEFAUT);
        tfDossierSortie.setText(ConfigurationPython.DOSSIER_SORTIE_DEFAUT);

        tfProcessus.setText("processus.csv");
        tfRessources.setText("ressources.json");
        tfEnergie.setText("energie.csv");
        tfMetriques.setText("metriques.csv");
        tfMetriquesEnergie.setText("metriques_energie.csv");

        cbFIFO.setSelected(true);
        cbRR.setSelected(true);

        spQuantum.getValueFactory().setValue(2);

        tfGlobalFIFO.setText("resultats_fifo_global.csv");
        tfAllocFIFO.setText("resultats_fifo_allocations.csv");
        tfGlobalRR.setText("resultats_roundrobin_global.csv");
        tfAllocRR.setText("resultats_roundrobin_allocations.csv");
    }

    private void chargerDepuis(Path chemin) throws IOException {
        Map<String, String> p = new HashMap<>();
        for (String ligne : Files.readAllLines(chemin)) {
            ligne = ligne.trim();
            if (ligne.isEmpty() || ligne.startsWith("#")) {
                continue;
            }
            int idx = ligne.indexOf('=');
            if (idx < 0) {
                continue;
            }
            p.put(ligne.substring(0, idx).trim(), ligne.substring(idx + 1).trim());
        }

        String dossierEntree = p.get("dossier_entree");
        if (dossierEntree == null && chemin.getParent() != null) {
            // Compatibilité avec les anciens config.txt placés dans un dossier
            // d'entrée : ce dossier devient le dossier d'entrée courant.
            dossierEntree = ConfigurationPython.relativiser(chemin.getParent());
        }
        setSiPresent(tfDossierEntree, dossierEntree);
        setSiPresent(tfDossierSortie, p.get("dossier_sortie"));

        setSiPresent(tfProcessus, p.get("fichier_processus"));
        setSiPresent(tfRessources, p.get("fichier_ressources"));
        setSiPresent(tfEnergie, p.get("fichier_energie"));
        setSiPresent(tfMetriques, p.get("fichier_metriques"));
        setSiPresent(tfMetriquesEnergie, p.get("fichier_metriques_energie"));

        String algos = p.get("algorithmes");
        if (algos != null) {
            List<String> liste = new ArrayList<>();
            for (String a : algos.split(",")) {
                liste.add(a.trim().toUpperCase());
            }
            cbFIFO.setSelected(liste.contains("FIFO"));
            cbRR.setSelected(liste.contains("RR"));
        }

        String quantum = p.get("quantum");
        if (quantum != null) {
            try {
                spQuantum.getValueFactory().setValue(Integer.parseInt(quantum));
            } catch (NumberFormatException ignore) {
                // on garde la valeur actuelle
            }
        }

        setSiPresent(tfGlobalFIFO, p.get("fichier_global_FIFO"));
        setSiPresent(tfAllocFIFO, p.get("fichier_allocations_FIFO"));
        setSiPresent(tfGlobalRR, p.get("fichier_global_RoundRobin"));
        setSiPresent(tfAllocRR, p.get("fichier_allocations_RoundRobin"));

        afficherStatut("Configuration chargée depuis " + chemin);
    }

    private void setSiPresent(TextField champ, String valeur) {
        if (valeur != null) {
            champ.setText(valeur);
        }
    }

    private String validerFormulaire() {
        String dossierEntree = tfDossierEntree.getText().trim();
        if (dossierEntree.isEmpty()) {
            return "Le dossier d'entrée est obligatoire.";
        }
        if (!Files.isDirectory(ConfigurationPython.resoudre(dossierEntree))) {
            return "Le dossier d'entrée n'existe pas : " + dossierEntree;
        }
        if (tfDossierSortie.getText().isBlank()) {
            return "Le dossier de sortie est obligatoire.";
        }
        if (tfProcessus.getText().isBlank()) return "Le fichier processus est obligatoire.";
        if (tfRessources.getText().isBlank()) return "Le fichier ressources est obligatoire.";
        if (tfMetriques.getText().isBlank()) return "Le fichier métriques est obligatoire.";
        if (!cbFIFO.isSelected() && !cbRR.isSelected()) {
            return "Sélectionnez au moins un algorithme.";
        }
        if (cbFIFO.isSelected() && (tfGlobalFIFO.getText().isBlank() || tfAllocFIFO.getText().isBlank())) {
            return "Les fichiers de sortie FIFO sont obligatoires.";
        }
        if (cbRR.isSelected() && (tfGlobalRR.getText().isBlank() || tfAllocRR.getText().isBlank())) {
            return "Les fichiers de sortie RR sont obligatoires.";
        }
        if (cbRR.isSelected()) {
            try {
                spQuantum.increment(0);
            } catch (Exception e) {
                return "Le quantum doit être un entier positif.";
            }
            Integer q = spQuantum.getValue();
            if (q == null || q < 1) return "Le quantum doit être un entier supérieur ou égal à 1.";
        }
        return null;
    }

    private String genererContenu() {
        List<String> algos = new ArrayList<>();
        if (cbFIFO.isSelected()) algos.add("FIFO");
        if (cbRR.isSelected()) algos.add("RR");

        StringBuilder sb = new StringBuilder();
        sb.append("# Configuration de l'ordonnanceur\n");
        sb.append("# Ce fichier est partagé entre l'interface Java et Python.\n\n");

        sb.append("# Dossiers (relatifs à la racine du projet python)\n");
        sb.append("dossier_entree = ").append(tfDossierEntree.getText().trim()).append('\n');
        sb.append("dossier_sortie = ").append(tfDossierSortie.getText().trim()).append("\n\n");

        sb.append("# Fichiers d'entrée\n");
        sb.append("fichier_processus = ").append(tfProcessus.getText().trim()).append('\n');
        sb.append("fichier_ressources = ").append(tfRessources.getText().trim()).append('\n');
        if (!tfEnergie.getText().isBlank()) {
            sb.append("fichier_energie = ").append(tfEnergie.getText().trim()).append('\n');
        }
        sb.append("algorithmes = ").append(String.join(",", algos)).append("\n\n");

        sb.append("# Fichiers de sortie pour FIFO\n");
        sb.append("fichier_global_FIFO = ").append(tfGlobalFIFO.getText().trim()).append('\n');
        sb.append("fichier_allocations_FIFO = ").append(tfAllocFIFO.getText().trim()).append("\n\n");

        sb.append("# Fichiers de sortie pour RR\n");
        sb.append("fichier_global_RoundRobin = ").append(tfGlobalRR.getText().trim()).append('\n');
        sb.append("fichier_allocations_RoundRobin = ").append(tfAllocRR.getText().trim()).append("\n\n");

        sb.append("# Fichier métriques commun\n");
        sb.append("fichier_metriques = ").append(tfMetriques.getText().trim()).append('\n');
        sb.append("fichier_metriques_energie = ").append(tfMetriquesEnergie.getText().trim()).append("\n\n");

        sb.append("# Paramètres\n");
        sb.append("quantum = ").append(spQuantum.getValue()).append('\n');
        return sb.toString();
    }

    @FXML
    private void doEnregistrer() {
        enregistrer();
    }

    /**
     * Valide puis enregistre la configuration.
     *
     * @return true si l'enregistrement a réussi.
     */
    private boolean enregistrer() {
        String erreur = validerFormulaire();
        if (erreur != null) {
            afficherErreur(erreur);
            return false;
        }

        try {
            Path fichierConfig = ConfigurationPython.fichierConfig();
            Files.createDirectories(fichierConfig.getParent());
            Files.writeString(fichierConfig, genererContenu());

            Files.createDirectories(ConfigurationPython.dossierSortie());
            afficherStatut("Configuration enregistrée dans " + fichierConfig.toAbsolutePath());
            return true;
        } catch (IOException e) {
            afficherErreur("Écriture impossible : " + e.getMessage());
            return false;
        }
    }

    /**
     * Enregistre la configuration puis lance Python pour générer les sorties.
     */
    @FXML
    private void doExecuterPython() {
        if (!enregistrer()) {
            return;
        }

        afficherStatut("Exécution de Python en cours...");

        Thread thread = new Thread(() -> {
            try {
                int code = ExecutionPython.executer();

                Platform.runLater(() -> {
                    if (code == 0) {
                        afficherStatut("Simulation terminée. Résultats dans "
                                + ConfigurationPython.dossierSortie());
                    } else {
                        afficherErreur("Python s'est arrêté avec le code " + code);
                    }
                });
            } catch (Exception e) {
                e.printStackTrace();
                Platform.runLater(() ->
                        afficherErreur("Impossible d'exécuter Python : " + e.getMessage()));
            }
        });

        thread.start();
    }

    @FXML
    private void doCharger() {
        FileChooser fc = new FileChooser();
        fc.setTitle("Charger une configuration");
        fc.setInitialDirectory(dossierExistant(ConfigurationPython.dossierEntree()));
        fc.getExtensionFilters().add(new FileChooser.ExtensionFilter("Fichiers texte", "*.txt"));
        File f = fc.showOpenDialog(fenetre());
        if (f == null) {
            return;
        }
        try {
            chargerDepuis(f.toPath());
        } catch (IOException e) {
            afficherErreur("Lecture impossible : " + e.getMessage());
        }
    }

    @FXML
    private void doReinitialiser() {
        appliquerValeursParDefaut();
        afficherStatut("Valeurs par défaut restaurées (non enregistrées).");
    }

    @FXML
    private void doParcourirEntree() {
        File dossier = choisirDossier("Choisir le dossier d'entrée",
                ConfigurationPython.dossierEntree());
        if (dossier != null) {
            tfDossierEntree.setText(ConfigurationPython.relativiser(dossier.toPath()));
        }
    }

    @FXML
    private void doParcourirSortie() {
        File dossier = choisirDossier("Choisir le dossier de sortie",
                ConfigurationPython.dossierSortie());
        if (dossier != null) {
            tfDossierSortie.setText(ConfigurationPython.relativiser(dossier.toPath()));
        }
    }

    @FXML
    private void doParcourirProcessus() {
        choisirFichier(tfProcessus, "Choisir le fichier processus", "*.csv");
    }

    @FXML
    private void doParcourirRessources() {
        choisirFichier(tfRessources, "Choisir le fichier ressources", "*.json");
    }

    @FXML
    private void doParcourirEnergie() {
        choisirFichier(tfEnergie, "Choisir le fichier d'énergie", "*.csv");
    }

    private void choisirFichier(TextField cible, String titre, String extension) {
        FileChooser fc = new FileChooser();
        fc.setTitle(titre);
        fc.setInitialDirectory(dossierExistant(ConfigurationPython.dossierEntree()));
        fc.getExtensionFilters().add(new FileChooser.ExtensionFilter("Fichiers " + extension, extension));
        File f = fc.showOpenDialog(fenetre());
        if (f != null) {
            cible.setText(ConfigurationPython.relativiser(f.toPath()));
        }
    }

    private File choisirDossier(String titre, Path dossierInitial) {
        DirectoryChooser dc = new DirectoryChooser();
        dc.setTitle(titre);
        dc.setInitialDirectory(dossierExistant(dossierInitial));
        return dc.showDialog(fenetre());
    }

    private File dossierExistant(Path dossier) {
        if (dossier != null && Files.isDirectory(dossier)) {
            return dossier.toFile();
        }
        return new File(System.getProperty("user.home"));
    }

    @FXML
    private void doAllerStats(ActionEvent event) {
        Navigation.ouvrirFenetre((Node) event.getSource(), Navigation.STATS,
                "Statistiques et graphiques");
    }

    @FXML
    private void doAllerGanttProcesseur(ActionEvent event) {
        Navigation.ouvrirFenetre((Node) event.getSource(), Navigation.GANTT_PROCESSEUR,
                "Gantt par processeur");
    }

    @FXML
    private void doAllerGanttProcessus(ActionEvent event) {
        Navigation.ouvrirFenetre((Node) event.getSource(), Navigation.GANTT_PROCESSUS, "Gantt par processus");
    }

    // ------------------------------------------------------------------
    // Utilitaires
    // ------------------------------------------------------------------

    private Window fenetre() {
        return labelStatut.getScene().getWindow();
    }

    private void afficherStatut(String message) {
        labelStatut.setStyle("-fx-text-fill: #2e7d32;");
        labelStatut.setText(message);
    }

    private void afficherErreur(String message) {
        labelStatut.setStyle("-fx-text-fill: #c62828;");
        labelStatut.setText(message);
        new Alert(Alert.AlertType.ERROR, message).showAndWait();
    }
}
