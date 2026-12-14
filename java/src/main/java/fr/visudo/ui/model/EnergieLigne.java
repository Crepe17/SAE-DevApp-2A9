package fr.visudo.ui.model;

/**
 * Représente une ligne de métriques d'énergie.
 *
 * @author Khaled Mdéré (Negrus976)
 */
public class EnergieLigne {

    private final String algorithme;
    private final int consommee;
    private final int disponible;
    private final Double taux;

    public EnergieLigne(String algorithme, int consommee,
                        int disponible, Double taux) {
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
