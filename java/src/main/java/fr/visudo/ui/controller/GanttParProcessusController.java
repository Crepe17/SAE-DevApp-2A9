package fr.visudo.ui.controller;

import java.io.BufferedReader;
import java.io.FileReader;
import java.util.ArrayList;

import javafx.fxml.FXML;
import javafx.scene.canvas.Canvas;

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
        ArrayList<String[]> processus = lireCSV("python/Outputs/test1/resultats_roundrobin_global.csv");
        for (int i = 0; i < processus.size(); i++) {
            System.out.println(processus.get(i)[0] + " arrive a " + processus.get(i)[1]);
        }
    }
}