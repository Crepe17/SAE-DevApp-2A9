package fr.visudo.ui.model;

/**
 * Représente une ligne de métriques affichée dans l'interface.
 *
 * @author Antoine Morado (Crepe17)
 */
public class MetriqueLigne {

    private final String politique;
    private final Double attenteMoy;
    private final Double reponseMoy;
    private final int makespan;

    public MetriqueLigne(String politique, Double attenteMoy,
                         Double reponseMoy, int makespan) {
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
