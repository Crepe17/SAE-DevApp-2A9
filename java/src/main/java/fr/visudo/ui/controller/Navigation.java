package fr.visudo.ui.controller;

import java.net.URL;

import javafx.fxml.FXMLLoader;
import javafx.scene.Node;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.layout.StackPane;
import javafx.stage.Modality;
import javafx.stage.Stage;
import javafx.stage.Window;

/**
 * Navigation commune entre les pages de l'application.
 */
final class Navigation {

    static final String CONFIGURATION = "/fr/visudo/ui/controller/ConfigurationView.fxml";
    static final String GANTT_PROCESSEUR = "/fr/visudo/ui/controller/GanttParProcesseur.fxml";
    static final String GANTT_PROCESSUS = "/fr/visudo/ui/controller/GanttParProcessus.fxml";
    static final String STATS = "/fr/visudo/ui/controller/StatsEtGraphiques.fxml";
    static final String CSS = "/fr/visudo/ui/css/style.css";

    private Navigation() {
        // Classe utilitaire
    }

    /**
     * Charge le FXML demandé dans le StackPane "mainContentPane" de AppMainFrame.
     *
     * @param contenu     zone d'affichage principale
     * @param cheminFxml  chemin du FXML à afficher
     */
    static void afficherPage(StackPane contenu, String cheminFxml) {
        try {
            FXMLLoader loader = new FXMLLoader(Navigation.class.getResource(cheminFxml));
            Parent page = loader.load();
            contenu.getChildren().setAll(page);
        } catch (Exception e) {
            afficherErreur("Impossible de charger la page :\n" + e.getMessage());
        }
    }

    /**
     * Ouvre le FXML demandé dans une nouvelle fenêtre modale.
     *
     * @param source      nœud à l'origine de l'ouverture
     * @param cheminFxml  chemin du FXML à afficher
     * @param titre       titre de la fenêtre
     */
    static void ouvrirFenetre(Node source, String cheminFxml, String titre) {
        try {
            FXMLLoader loader = new FXMLLoader(Navigation.class.getResource(cheminFxml));
            Parent page = loader.load();

            Stage dialogStage = new Stage();
            dialogStage.setTitle(titre);
            dialogStage.initOwner(source.getScene().getWindow());
            dialogStage.initModality(Modality.WINDOW_MODAL);
            dialogStage.setResizable(true);

            Scene scene = new Scene(page);
            URL css = Navigation.class.getResource(CSS);
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }
            dialogStage.setScene(scene);

            centrerSur(dialogStage, source.getScene().getWindow());
            dialogStage.showAndWait();
        } catch (Exception e) {
            afficherErreur("Impossible d'ouvrir la fenêtre \"" + titre + "\" :\n" + e.getMessage());
        }
    }

    private static void centrerSur(Stage stage, Window proprietaire) {
        stage.setOnShown(e -> {
            stage.setX(proprietaire.getX() + (proprietaire.getWidth() - stage.getWidth()) / 2);
            stage.setY(proprietaire.getY() + (proprietaire.getHeight() - stage.getHeight()) / 2);
        });
    }

    static void afficherErreur(String message) {
        new Alert(Alert.AlertType.ERROR, message).showAndWait();
    }
}
