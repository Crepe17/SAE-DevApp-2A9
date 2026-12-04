package fr.visudo.ui.controller;

import java.io.BufferedReader;
import java.io.FileReader;
import java.util.ArrayList;

import javafx.fxml.FXML;
import javafx.scene.canvas.Canvas;
import javafx.scene.canvas.GraphicsContext;
import javafx.scene.paint.Color;

public class GanttParProcessusController {

    @FXML
    private Canvas canvas;

    private ArrayList<String[]> lireCSV(String chemin) {
        ArrayList<String[]> lignes = new ArrayList<>();
        try {
            BufferedReader br = new BufferedReader(new FileReader(chemin));
            br.readLine();
            String ligne = br.readLine();
            while (ligne != null) {
                lignes.add(ligne.split(","));
                ligne = br.readLine();
            }
            br.close();
        } catch (Exception e) {
            System.out.println("fichier introuvable : " + chemin);
        }
        return lignes;
    }

    @FXML
    private void afficher() {
        GraphicsContext gc = canvas.getGraphicsContext2D();
        gc.clearRect(0, 0, canvas.getWidth(), canvas.getHeight());

        ArrayList<String[]> processus = lireCSV("python/Outputs/test1/resultats_roundrobin_global.csv");

        for (int t = 0; t <= 40; t++) {
            gc.setFill(Color.BLACK);
            gc.fillText("" + t, 60 + t * 30, 20);
        }

        for (int i = 0; i < processus.size(); i++) {
            String id = processus.get(i)[0];
            int y = 40 + i * 40;

            gc.setFill(Color.BLACK);
            gc.fillText(id, 10, y + 20);
        }
    }
}