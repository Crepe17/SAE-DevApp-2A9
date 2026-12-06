"""Calcul des métriques globales d'une simulation."""

from models import Ressources, Resultat


def calculer(resultat: Resultat, ressources: Ressources) -> dict:
    """Calcule les métriques d'un résultat de simulation.

    Args:
        resultat: résultat d'une simulation.
        ressources: ressources utilisées pour la simulation.

    Returns:
        dict: valeurs des différentes métriques.
    """
    procs = resultat.processus
    n = len(procs)

    ticks_actifs = 0
    for nom_cpu, gantt_cpu in resultat.gantt.items():
        for id_processus in gantt_cpu:
            if id_processus is not None:
                ticks_actifs += 1

    capacite = ressources.nb_processeurs * resultat.duree_totale

    somme_attente = 0
    somme_rotation = 0
    somme_reponse = 0
    butoirs_respectes = 0

    for p in procs:
        somme_attente += p.attente
        somme_rotation += p.rotation
        somme_reponse += p.reponse

        if p.butoir_respecte:
            butoirs_respectes += 1

    if capacite > 0:
        utilisation_cpu = round(100 * ticks_actifs / capacite, 2)
    else:
        utilisation_cpu = 0.0

    return {
        "algorithme": resultat.algorithme,
        "duree_totale": resultat.duree_totale,
        "attente_moyenne": round(somme_attente / n, 2),
        "rotation_moyenne": round(somme_rotation / n, 2),
        "reponse_moyenne": round(somme_reponse / n, 2),
        "utilisation_cpu_pct": utilisation_cpu,
        "energie": ticks_actifs * ressources.energie_par_proc,
        "butoirs_respectes": butoirs_respectes,
        "nb_processus": n,
    }
