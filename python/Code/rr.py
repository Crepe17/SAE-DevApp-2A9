from models import Processus, Ressources, Resultat
from scheduler import simuler

# Suffixe utilisé pour retrouver les noms de fichiers dans config.txt.
SUFFIXE = "RoundRobin"


def executer(processus: list[Processus], ressources: Ressources,
             config: dict) -> Resultat:
    """Exécute une simulation Round Robin avec le quantum de la configuration."""
    quantum = config["quantum"]
    return simuler("RR", processus, ressources, quantum=quantum)
