package fr.visudo.ui.model;

/**
 * Représente une ligne de processus affichée dans l'interface.
 *
 * @author Antoine Morado (Crepe17)
 */
public class ProcessusLigne {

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
