"""Politique d'ordonnancement FIFO."""

from models import Processus, Ressources, Resultat
from scheduler import simuler


SUFFIXE = "FIFO"


def executer(processus: list[Processus], ressources: Ressources,
             config: dict) -> Resultat:
    """Exécute une simulation FIFO avec les contraintes RAM et énergie."""
    return simuler(
        "FIFO",
        processus,
        ressources,
        quantum=None,
        energie=config["energie"],
    )
