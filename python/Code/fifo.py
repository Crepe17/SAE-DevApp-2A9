from models import Processus, Ressources, Resultat
from scheduler import simuler

# Suffixe utilisé pour retrouver les noms de fichiers dans config.txt.
SUFFIXE = "FIFO"


def executer(processus: list[Processus], ressources: Ressources,
             config: dict) -> Resultat:
    """Exécute une simulation FIFO.

    Le paramètre config n'est pas utilisé par FIFO, mais il est conservé pour
    que toutes les politiques aient la même signature.
    """
    return simuler("FIFO", processus, ressources, quantum=None)
