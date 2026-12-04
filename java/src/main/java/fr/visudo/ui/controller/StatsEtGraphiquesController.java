package fr.visudo.ui.controller;

import java.io.IOException;
import java.net.URL;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.ResourceBundle;
import java.util.TreeMap;
import java.util.regex.Matcher;
import java.util.regex.Pattern;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.Initializable;
import javafx.scene.chart.BarChart;
import javafx.scene.chart.LineChart;
import javafx.scene.chart.XYChart;
import javafx.scene.control.ComboBox;
import javafx.scene.control.Label;
import javafx.scene.control.TableColumn;
import javafx.scene.control.TableView;
import javafx.scene.control.cell.PropertyValueFactory;

/**
 * Contrôleur de l'écran des statistiques.
 * Il affiche les processus, les métriques générales et l'énergie utilisée.
 */
public class StatsEtGraphiquesController implements Initializable {

    @FXML private ComboBox<String> cbAlgorithme;

    @FXML private TableView<ProcessusLigne> processusTableView;
    @FXML private TableColumn<ProcessusLigne, String> colId;
    @FXML private TableColumn<ProcessusLigne, Integer> colSoumission;
    @FXML private TableColumn<ProcessusLigne, Integer> colDuree;
    @FXML private TableColumn<ProcessusLigne, Integer> colRam;
    @FXML private TableColumn<ProcessusLigne, Integer> colPriorite;
    @FXML private TableColumn<ProcessusLigne, Integer> colButoir;
    @FXML private TableColumn<ProcessusLigne, Integer> colDebut;
    @FXML private TableColumn<ProcessusLigne, Integer> colFin;

    @FXML private TableView<MetriqueLigne> metriquesTableView;
    @FXML private TableColumn<MetriqueLigne, String> colAlgo;
    @FXML private TableColumn<MetriqueLigne, Double> colAttenteMoy;
    @FXML private TableColumn<MetriqueLigne, Double> colReponseMoy;
    @FXML private TableColumn<MetriqueLigne, Integer> colMakespan;

    @FXML private TableView<EnergieLigne> energieTableView;
    @FXML private TableColumn<EnergieLigne, String> colEnergieAlgo;
    @FXML private TableColumn<EnergieLigne, Integer> colEnergieConsommee;
    @FXML private TableColumn<EnergieLigne, Integer> colEnergieDisponible;
    @FXML private TableColumn<EnergieLigne, Double> colEnergieTaux;

    @FXML private BarChart<String, Number> metriquesBarChart;
    @FXML private LineChart<Number, Number> energieChart;
    @FXML private Label labelEnergie;

    private final ObservableList<ProcessusLigne> processusData = FXCollections.observableArrayList();
    private final ObservableList<MetriqueLigne> metriquesData = FXCollections.observableArrayList();
    private final ObservableList<EnergieLigne> energieData = FXCollections.observableArrayList();

    /**
     * Prépare les tableaux, le choix de l'algorithme et charge les données.
     */
    @Override
    public void initialize(URL location, ResourceBundle resources) {
        configurerColonnes();
        processusTableView.setItems(processusData);
        metriquesTableView.setItems(metriquesData);
        energieTableView.setItems(energieData);

        cbAlgorithme.getItems().setAll("FIFO", "RR");
        cbAlgorithme.setValue(choisirAlgorithmeParDefaut());
        cbAlgorithme.setOnAction(e -> recharger());

        try {
            chargerCSVMetrique();
            chargerTableauEnergie();
            mettreAJourGraphique();
            recharger();
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private void configurerColonnes() {
        colId.setCellValueFactory(new PropertyValueFactory<>("id"));
        colSoumission.setCellValueFactory(new PropertyValueFactory<>("soumission"));
        colDuree.setCellValueFactory(new PropertyValueFactory<>("duree"));
        colRam.setCellValueFactory(new PropertyValueFactory<>("ram"));
        colPriorite.setCellValueFactory(new PropertyValueFactory<>("priorite"));
        colButoir.setCellValueFactory(new PropertyValueFactory<>("butoir"));
        colDebut.setCellValueFactory(new PropertyValueFactory<>("debut"));
        colFin.setCellValueFactory(new PropertyValueFactory<>("fin"));

        colAlgo.setCellValueFactory(new PropertyValueFactory<>("politique"));
        colAttenteMoy.setCellValueFactory(new PropertyValueFactory<>("attenteMoy"));
        colReponseMoy.setCellValueFactory(new PropertyValueFactory<>("reponseMoy"));
        colMakespan.setCellValueFactory(new PropertyValueFactory<>("makespan"));

        colEnergieAlgo.setCellValueFactory(new PropertyValueFactory<>("algorithme"));
        colEnergieConsommee.setCellValueFactory(new PropertyValueFactory<>("consommee"));
        colEnergieDisponible.setCellValueFactory(new PropertyValueFactory<>("disponible"));
        colEnergieTaux.setCellValueFactory(new PropertyValueFactory<>("taux"));
    }

    /**
     * Recharge le tableau des processus et le graphique d'énergie pour
     * l'algorithme choisi.
     */
    private void recharger() {
        String algorithme = cbAlgorithme.getValue();
        if (algorithme == null) {
            return;
        }

        try {
            chargerCSVProcess(algorithme);
            chargerEnergie(algorithme);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    /**
     * Charge les processus du fichier global de l'algorithme choisi et
     * complète les informations avec le fichier processus.csv d'entrée.
     */
    private void chargerCSVProcess(String algorithme) throws IOException {
        processusData.clear();

        Map<String, Map<String, String>> infosEntree = lireInfosProcessus();
        List<Map<String, String>> lignes = CsvUtils.lire(ConfigurationPython.fichierGlobal(algorithme));

        for (Map<String, String> ligne : lignes) {
            String id = CsvUtils.texte(ligne, "id_processus");
            Map<String, String> info = infosEntree.get(id);

            int soumission = CsvUtils.entier(ligne, "date_soumission");
            int debut = CsvUtils.entier(ligne, "date_debut");
            int fin = CsvUtils.entier(ligne, "date_fin");
            int ram = CsvUtils.entier(ligne, "ram");
            int duree = info == null ? fin - debut : CsvUtils.entier(info, "duree_execution");
            int priorite = info == null ? 0 : CsvUtils.entier(info, "priorite");
            int butoir = info == null ? 0 : CsvUtils.entier(info, "date_butoir");

            processusData.add(new ProcessusLigne(id, soumission, duree, ram, priorite, butoir, debut, fin));
        }
    }

    /**
     * Lit le fichier processus.csv d'entrée pour récupérer la durée, la
     * priorité et la date butoir de chaque processus.
     */
    private Map<String, Map<String, String>> lireInfosProcessus() throws IOException {
        Map<String, Map<String, String>> infos = new HashMap<>();
        Path fichier = ConfigurationPython.fichierEntree("fichier_processus", "processus.csv");

        for (Map<String, String> ligne : CsvUtils.lire(fichier)) {
            infos.put(CsvUtils.texte(ligne, "id_processus"), ligne);
        }

        return infos;
    }

    /**
     * Charge les métriques générales de tous les algorithmes.
     */
    private void chargerCSVMetrique() throws IOException {
        metriquesData.clear();

        Path fichier = ConfigurationPython.fichierSortie("fichier_metriques", "metriques.csv");

        for (Map<String, String> ligne : CsvUtils.lire(fichier)) {
            String politique = CsvUtils.texte(ligne, "algorithme");
            Double attenteMoy = CsvUtils.decimal(ligne, "attente_moyenne");
            Double reponseMoy = CsvUtils.decimal(ligne, "reponse_moyenne");
            int makespan = CsvUtils.entier(ligne, "duree_totale");

            metriquesData.add(new MetriqueLigne(politique, attenteMoy, reponseMoy, makespan));
        }
    }

    /**
     * Calcule et affiche l'énergie disponible et consommée à chaque instant.
     */
    private void chargerEnergie(String algorithme) throws IOException {
        int energieParProc = lireEnergieParProc();
        Map<Integer, Integer> energieDisponible = lireEnergieDisponible();
        List<Map<String, String>> allocations = CsvUtils.lire(
                ConfigurationPython.fichierAllocations(algorithme));

        int tempsMax = 0;
        for (Map<String, String> allocation : allocations) {
            tempsMax = Math.max(tempsMax, CsvUtils.entier(allocation, "fin"));
        }
        for (int instant : energieDisponible.keySet()) {
            tempsMax = Math.max(tempsMax, instant + 1);
        }

        XYChart.Series<Number, Number> serieDisponible = new XYChart.Series<>();
        serieDisponible.setName("Énergie disponible");

        XYChart.Series<Number, Number> serieConsommee = new XYChart.Series<>();
        serieConsommee.setName("Énergie consommée");

        int totalConsomme = 0;
        int totalDisponible = 0;

        for (int t = 0; t < tempsMax; t++) {
            int cpuActifs = 0;

            for (Map<String, String> allocation : allocations) {
                int debut = CsvUtils.entier(allocation, "debut");
                int fin = CsvUtils.entier(allocation, "fin");
                if (debut <= t && t < fin) {
                    cpuActifs++;
                }
            }

            int consommee = cpuActifs * energieParProc;
            int disponible = energieDisponible.getOrDefault(t, 0);

            totalConsomme += consommee;
            totalDisponible += disponible;

            serieDisponible.getData().add(new XYChart.Data<>(t, disponible));
            serieConsommee.getData().add(new XYChart.Data<>(t, consommee));
        }

        energieChart.getData().setAll(serieDisponible, serieConsommee);

        double taux = totalDisponible == 0 ? 0.0 : 100.0 * totalConsomme / totalDisponible;
        labelEnergie.setText(String.format(
                "Énergie consommée : %d / %d disponible — taux : %.2f %%",
                totalConsomme, totalDisponible, taux));
    }

    /**
     * Remplit le tableau des métriques d'énergie pour FIFO et RR.
     */
    private void chargerTableauEnergie() throws IOException {
        energieData.clear();

        for (String algorithme : List.of("FIFO", "RR")) {
            Path allocations = ConfigurationPython.fichierAllocations(algorithme);
            if (!Files.exists(allocations)) {
                continue;
            }

            int energieParProc = lireEnergieParProc();
            Map<Integer, Integer> disponibles = lireEnergieDisponible();
            List<Map<String, String>> lignes = CsvUtils.lire(allocations);

            int tempsMax = 0;
            for (Map<String, String> ligne : lignes) {
                tempsMax = Math.max(tempsMax, CsvUtils.entier(ligne, "fin"));
            }
            for (int instant : disponibles.keySet()) {
                tempsMax = Math.max(tempsMax, instant + 1);
            }

            int consommee = 0;
            int disponible = 0;

            for (int t = 0; t < tempsMax; t++) {
                int cpuActifs = 0;

                for (Map<String, String> ligne : lignes) {
                    int debut = CsvUtils.entier(ligne, "debut");
                    int fin = CsvUtils.entier(ligne, "fin");
                    if (debut <= t && t < fin) {
                        cpuActifs++;
                    }
                }

                consommee += cpuActifs * energieParProc;
                disponible += disponibles.getOrDefault(t, 0);
            }

            double taux = disponible == 0 ? 0.0 : 100.0 * consommee / disponible;
            energieData.add(new EnergieLigne(algorithme, consommee, disponible, taux));
        }
    }

    private int lireEnergieParProc() throws IOException {
        Path fichier = ConfigurationPython.fichierEntree("fichier_ressources", "ressources.json");
        if (!Files.exists(fichier)) {
            return 1;
        }

        String contenu = Files.readString(fichier);
        Matcher matcher = Pattern.compile("\"energieParProc\"\\s*:\\s*(\\d+)").matcher(contenu);
        if (matcher.find()) {
            return Integer.parseInt(matcher.group(1));
        }

        return 1;
    }

    private Map<Integer, Integer> lireEnergieDisponible() throws IOException {
        Map<Integer, Integer> energies = new TreeMap<>();
        Path fichier = ConfigurationPython.fichierEntree("fichier_energie", "energie.csv");

        for (Map<String, String> ligne : CsvUtils.lire(fichier)) {
            int instant = CsvUtils.entier(ligne, "instant");
            int energie = CsvUtils.entier(ligne, "energie_disponible");
            energies.put(instant, energie);
        }

        return energies;
    }

    private String choisirAlgorithmeParDefaut() {
        Path fifo = ConfigurationPython.fichierGlobal("FIFO");
        Path rr = ConfigurationPython.fichierGlobal("RR");

        try {
            if (Files.exists(fifo) && Files.exists(rr)) {
                return Files.getLastModifiedTime(fifo)
                        .compareTo(Files.getLastModifiedTime(rr)) >= 0 ? "FIFO" : "RR";
            }
            if (Files.exists(rr) && !Files.exists(fifo)) {
                return "RR";
            }
        } catch (IOException e) {
            e.printStackTrace();
        }

        return "FIFO";
    }

    private void mettreAJourGraphique() {
        XYChart.Series<String, Number> serieAttente = new XYChart.Series<>();
        serieAttente.setName("Attente moyenne");

        XYChart.Series<String, Number> serieReponse = new XYChart.Series<>();
        serieReponse.setName("Réponse moyenne");

        XYChart.Series<String, Number> serieMakespan = new XYChart.Series<>();
        serieMakespan.setName("Makespan");

        for (MetriqueLigne m : metriquesData) {
            serieAttente.getData().add(new XYChart.Data<>(m.getPolitique(), m.getAttenteMoy()));
            serieReponse.getData().add(new XYChart.Data<>(m.getPolitique(), m.getReponseMoy()));
            serieMakespan.getData().add(new XYChart.Data<>(m.getPolitique(), m.getMakespan()));
        }

        metriquesBarChart.getData().setAll(serieAttente, serieReponse, serieMakespan);
    }

    /**
     * Ligne du tableau des processus.
     */
    public static class ProcessusLigne {
        private final String id;
        private final int soumission;
        private final int duree;
        private final int ram;
        private final int priorite;
        private final int butoir;
        private final int debut;
        private final int fin;

        public ProcessusLigne(String id, int soumission, int duree, int ram,
                              int priorite, int butoir, int debut, int fin) {
            this.id = id;
            this.soumission = soumission;
            this.duree = duree;
            this.ram = ram;
            this.priorite = priorite;
            this.butoir = butoir;
            this.debut = debut;
            this.fin = fin;
        }

        public String getId() { return id; }
        public int getSoumission() { return soumission; }
        public int getDuree() { return duree; }
        public int getRam() { return ram; }
        public int getPriorite() { return priorite; }
        public int getButoir() { return butoir; }
        public int getDebut() { return debut; }
        public int getFin() { return fin; }
    }

    /**
     * Ligne du tableau des métriques d'énergie.
     */
    public static class EnergieLigne {
        private final String algorithme;
        private final int consommee;
        private final int disponible;
        private final Double taux;

        public EnergieLigne(String algorithme, int consommee, int disponible, Double taux) {
            this.algorithme = algorithme;
            this.consommee = consommee;
            this.disponible = disponible;
            this.taux = taux;
        }

        public String getAlgorithme() { return algorithme; }
        public int getConsommee() { return consommee; }
        public int getDisponible() { return disponible; }
        public Double getTaux() { return taux; }
    }

    /**
     * Ligne du tableau des métriques.
     */
    public static class MetriqueLigne {
        private final String politique;
        private final Double attenteMoy;
        private final Double reponseMoy;
        private final int makespan;

        public MetriqueLigne(String politique, Double attenteMoy, Double reponseMoy, int makespan) {
            this.politique = politique;
            this.attenteMoy = attenteMoy;
            this.reponseMoy = reponseMoy;
            this.makespan = makespan;
        }

        public String getPolitique() { return politique; }
        public Double getAttenteMoy() { return attenteMoy; }
        public Double getReponseMoy() { return reponseMoy; }
        public int getMakespan() { return makespan; }
    }
}