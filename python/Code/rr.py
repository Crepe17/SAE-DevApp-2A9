"""Politique d'ordonnancement Round Robin."""

from models import Processus, Ressources, Resultat
from scheduler import simuler


SUFFIXE = "RoundRobin"


def executer(processus: list[Processus], ressources: Ressources,
             config: dict) -> Resultat:
    """Exécute une simulation Round Robin avec les contraintes RAM et énergie."""
    return simuler(
        "RR",
        processus,
        ressources,
        quantum=config["quantum"],
        energie=config["energie"],
    )
