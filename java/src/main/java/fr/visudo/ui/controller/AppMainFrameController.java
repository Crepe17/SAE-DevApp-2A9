package fr.visudo.ui.controller;

import java.net.URL;
import java.util.ResourceBundle;

import javafx.fxml.FXML;
import javafx.fxml.Initializable;
import javafx.scene.control.Alert;
import javafx.scene.layout.StackPane;

/**
 * Contrôleur de la fenêtre principale de l'application.
 *
 * @author Khaled Mdéré (Negrus976)
 */
public class AppMainFrameController implements Initializable {

    @FXML
    private StackPane mainContentPane;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        Navigation.afficherPage(mainContentPane, Navigation.CONFIGURATION);
    }

    @FXML
    private void doAfficherConfiguration() {
        Navigation.afficherPage(mainContentPane, Navigation.CONFIGURATION);
    }

    @FXML
    private void doAfficherAPropos() {
        Alert alert = new Alert(Alert.AlertType.INFORMATION);
        alert.setTitle("À propos");
        alert.setHeaderText("Visudo");
        alert.setContentText("Application de configuration et de visualisation de l'ordonnanceur.");
        alert.showAndWait();
    }
}
