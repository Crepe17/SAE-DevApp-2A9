package fr.visudo.ui.controller;

import java.io.BufferedReader;
import java.io.File;
import java.io.FileReader;
import java.io.IOException;
import java.net.URL;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.ResourceBundle;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.Initializable;
import javafx.scene.chart.BarChart;
import javafx.scene.chart.XYChart;
import javafx.scene.control.TableColumn;
import javafx.scene.control.TableView;
import javafx.scene.control.cell.PropertyValueFactory;

public class StatsEtGraphiquesController implements Initializable {

    @FXML
    private TableView<ProcessusLigne> processusTableView;
    @FXML
    private TableColumn<ProcessusLigne, String> colId;
    @FXML
    private TableColumn<ProcessusLigne, Integer> colSoumission;
    @FXML
    private TableColumn<ProcessusLigne, Integer> colDebut;
    @FXML
    private TableColumn<ProcessusLigne, Integer> colFin;
    @FXML
    private TableColumn<ProcessusLigne, Integer> colRam;

    @FXML
    private TableView<MetriqueLigne> metriquesTableView;
    @FXML
    private TableColumn<MetriqueLigne, String> colAlgo;
    @FXML
    private TableColumn<MetriqueLigne, Double> colAttenteMoy;
    @FXML
    private TableColumn<MetriqueLigne, Double> colReponseMoy;
    @FXML
    private TableColumn<MetriqueLigne, Integer> colMakespan;

    @FXML
    private BarChart<String, Number> metriquesBarChart;

    private final ObservableList<ProcessusLigne> processusData = FXCollections.observableArrayList();
    private final ObservableList<MetriqueLigne> metriquesData = FXCollections.observableArrayList();

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        configurerColonnes();
        processusTableView.setItems(processusData);
        metriquesTableView.setItems(metriquesData);
        chargerResultatsActuels();
    }

    private void configurerColonnes() {
        colId.setCellValueFactory(new PropertyValueFactory<>("id"));
        colSoumission.setCellValueFactory(new PropertyValueFactory<>("soumission"));
        colDebut.setCellValueFactory(new PropertyValueFactory<>("debut"));
        colFin.setCellValueFactory(new PropertyValueFactory<>("fin"));
        colRam.setCellValueFactory(new PropertyValueFactory<>("ram"));

        colAlgo.setCellValueFactory(new PropertyValueFactory<>("politique"));
        colAttenteMoy.setCellValueFactory(new PropertyValueFactory<>("attenteMoy"));
        colReponseMoy.setCellValueFactory(new PropertyValueFactory<>("reponseMoy"));
        colMakespan.setCellValueFactory(new PropertyValueFactory<>("makespan"));
    }

    public void chargerResultatsActuels() {
        try {
            File dossierPython = new File("python/Code").getCanonicalFile();
            File dossierRacine = dossierPython.getParentFile();
            File dossierSortie = new File(dossierRacine, "Outputs/test1");

            File csvMetriques = new File(dossierSortie, "metriques.csv");
            File csvProcFifo = new File(dossierSortie, "resultats_fifo_global.csv");
            File csvAllocFifo = new File(dossierSortie, "resultats_fifo_allocations.csv");

            if (csvProcFifo.exists()) {
                Map<String, Integer> ramParProcessus = lireRamAllocations(csvAllocFifo);
                remplirProcessus(lireCSV(csvProcFifo), ramParProcessus);
            }
            if (csvMetriques.exists()) {
                remplirMetriques(lireCSV(csvMetriques));
                mettreAJourGraphique();
            }
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private List<String[]> lireCSV(File fichier) throws IOException {
        List<String[]> lignesCsv = new ArrayList<>();

        try (BufferedReader br = new BufferedReader(new FileReader(fichier))) {
            String ligne;
            boolean premiereLigne = true;

            while ((ligne = br.readLine()) != null) {
                ligne = ligne.trim();
                if (ligne.isEmpty()) {
                    continue;
                }
                if (premiereLigne) {
                    premiereLigne = false;
                    continue;
                }
                lignesCsv.add(ligne.split(","));
            }
        }

        return lignesCsv;
    }

    private Map<String, Integer> lireRamAllocations(File fichierAlloc) throws IOException {
        Map<String, Integer> ramParProcessus = new HashMap<>();
        if (!fichierAlloc.exists()) {
            return ramParProcessus;
        }
        for (String[] colonnes : lireCSV(fichierAlloc)) {
            String id = colonnes[1].trim();
            int ram = Integer.parseInt(colonnes[4].trim());
            ramParProcessus.put(id, ram);
        }
        return ramParProcessus;
    }

    private void remplirProcessus(List<String[]> lignesCsv, Map<String, Integer> ramParProcessus) {
        processusData.clear();
        for (String[] colonnes : lignesCsv) {
            String id = colonnes[0].trim();
            int soumission = Integer.parseInt(colonnes[1].trim());
            int debut = Integer.parseInt(colonnes[2].trim());
            int fin = Integer.parseInt(colonnes[3].trim());
            int ram = ramParProcessus.getOrDefault(id, 0);
            processusData.add(new ProcessusLigne(id, soumission, debut, fin, ram));
        }
    }

    private void remplirMetriques(List<String[]> lignesCsv) {
        metriquesData.clear();
        for (String[] colonnes : lignesCsv) {
            String politique = colonnes[0].trim();
            int makespan = Integer.parseInt(colonnes[1].trim());
            double attenteMoy = Double.parseDouble(colonnes[2].trim());
            double reponseMoy = Double.parseDouble(colonnes[4].trim());
            metriquesData.add(new MetriqueLigne(politique, attenteMoy, reponseMoy, makespan));
        }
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

    public static class ProcessusLigne {
        private final String id;
        private final int soumission;
        private final int debut;
        private final int fin;
        private final int ram;

        public ProcessusLigne(String id, int soumission, int debut, int fin, int ram) {
            this.id = id;
            this.soumission = soumission;
            this.debut = debut;
            this.fin = fin;
            this.ram = ram;
        }

        public String getId() {
            return id;
        }

        public int getSoumission() {
            return soumission;
        }

        public int getDebut() {
            return debut;
        }

        public int getFin() {
            return fin;
        }

        public int getRam() {
            return ram;
        }
    }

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

        public String getPolitique() {
            return politique;
        }

        public Double getAttenteMoy() {
            return attenteMoy;
        }

        public Double getReponseMoy() {
            return reponseMoy;
        }

        public int getMakespan() {
            return makespan;
        }
    }
}