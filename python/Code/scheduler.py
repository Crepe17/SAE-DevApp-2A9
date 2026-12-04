from collections import deque
from copy import deepcopy
from dataclasses import dataclass, field

from models import Allocation, Processus, Ressources, Resultat


@dataclass
class _Cpu:
    nom: str
    courant: Processus | None = None
    tranche: int = 0
    gantt: list[str | None] = field(default_factory=list)


def _valider(processus: list[Processus], ressources: Ressources) -> None:
    """Vérifie que chaque processus peut tenir dans la RAM totale.

    Args:
        processus: liste des processus à vérifier.
        ressources: ressources disponibles pour la simulation.

    Raises:
        ValueError: un processus demande plus de RAM que la RAM totale.
    """
    for p in processus:
        if p.ram > ressources.ram_totale:
            raise ValueError(
                f"{p.id} demande {p.ram} Mo mais la RAM totale est de "
                f"{ressources.ram_totale} Mo : il ne pourra jamais s'exécuter"
            )


def _prochain(file_attente: list[Processus], ram_libre: int,
              tete_de_file: bool) -> Processus | None:
    """Renvoie le prochain processus à exécuter, ou None si aucun ne convient.

    Args:
        file_attente: processus en attente.
        ram_libre: quantité de RAM encore disponible.
        tete_de_file: si True (FIFO), on ne contourne jamais le premier
            processus de la file. Si False (Round Robin), on peut prendre un
            processus déjà démarré ou un processus qui tient dans la RAM.
    """
    for i in range(len(file_attente)):
        p = file_attente[i]

        # Un processus déjà démarré a déjà réservé sa RAM.
        if p.debut is not None or p.ram <= ram_libre:
            return file_attente.pop(i)

        if tete_de_file:
            return None

    return None


def _segments(cpu: _Cpu, ram_par_id: dict[str, int]) -> list[Allocation]:
    """Transforme le Gantt d'un CPU en intervalles consécutifs.

    Exemple : [P1, P1, None, P2] devient :
    - P1 de 0 à 2 ;
    - P2 de 3 à 4.
    """
    segments = []
    debut = 0

    while debut < len(cpu.gantt):
        id_processus = cpu.gantt[debut]
        fin = debut + 1

        # On avance tant que le même processus occupe le CPU.
        while fin < len(cpu.gantt) and cpu.gantt[fin] == id_processus:
            fin += 1

        if id_processus is not None:
            ram = ram_par_id[id_processus]
            segments.append(
                Allocation(cpu.nom, id_processus, debut, fin, ram)
            )

        debut = fin

    return segments


def _cpu_occupe(cpus: list[_Cpu]) -> bool:
    """Indique si au moins un CPU est encore en train d'exécuter un processus."""
    for cpu in cpus:
        if cpu.courant is not None:
            return True
    return False


def _cle_arrivee(p: Processus) -> int:
    """Clé de tri des processus : par date d'arrivée."""
    return p.arrivee


def _cle_allocation(allocation: Allocation) -> tuple[int, str]:
    """Clé de tri des allocations : par date de début, puis par CPU."""
    return (allocation.debut, allocation.cpu)


def simuler(nom: str, processus: list[Processus], ressources: Ressources,
            quantum: int | None = None) -> Resultat:
    """Simule un ordonnancement FIFO ou Round Robin.

    Args:
        nom: nom de la politique, placé dans le résultat.
        processus: processus à simuler.
        ressources: CPU et RAM disponibles.
        quantum: None pour FIFO, entier strictement positif pour Round Robin.

    Returns:
        Resultat: processus terminés, Gantt par CPU et allocations.
    """
    _valider(processus, ressources)

    procs = deepcopy(processus)

    # Les processus sont triés par date d'arrivée. Une deque permet de retirer
    # le premier élément sans décaler toute la liste.
    a_venir = deque(sorted(procs, key=_cle_arrivee))
    file_attente = []
    preemptes = []

    cpus = []
    for nom_cpu in ressources.noms_processeurs:
        cpus.append(_Cpu(nom_cpu))

    ram_libre = ressources.ram_totale
    temps = 0

    while a_venir or file_attente or preemptes or _cpu_occupe(cpus):
        # 1) Les processus déjà arrivés entrent dans la file.
        while a_venir and a_venir[0].arrivee <= temps:
            file_attente.append(a_venir.popleft())

        # 2) Les processus préemptés au tick précédent passent après les
        # nouveaux arrivants, comme dans un Round Robin classique.
        for p in preemptes:
            file_attente.append(p)
        preemptes.clear()

        # 3) On affecte un processus à chaque CPU libre.
        for cpu in cpus:
            if cpu.courant is None:
                p = _prochain(
                    file_attente, ram_libre, tete_de_file=(quantum is None)
                )
                if p is not None:
                    if p.debut is None:
                        p.debut = temps
                        ram_libre -= p.ram
                    cpu.courant = p
                    cpu.tranche = 0

        # 4) Chaque CPU exécute une unité de temps.
        for cpu in cpus:
            p = cpu.courant
            if p is None:
                cpu.gantt.append(None)
                continue

            cpu.gantt.append(p.id)
            p.restant -= 1
            cpu.tranche += 1

            if p.restant == 0:
                p.fin = temps + 1
                ram_libre += p.ram
                cpu.courant = None
            elif quantum is not None and cpu.tranche >= quantum:
                preemptes.append(p)
                cpu.courant = None

        temps += 1

    ram_par_id = {}
    for p in procs:
        ram_par_id[p.id] = p.ram

    allocations = []
    for cpu in cpus:
        segments = _segments(cpu, ram_par_id)
        for segment in segments:
            allocations.append(segment)

    allocations.sort(key=_cle_allocation)

    gantt = {}
    for cpu in cpus:
        gantt[cpu.nom] = cpu.gantt

    return Resultat(
        algorithme=nom,
        processus=procs,
        gantt=gantt,
        allocations=allocations,
        duree_totale=temps,
    )
