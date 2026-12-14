"""Moteur de simulation commun aux politiques FIFO et Round Robin."""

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


def _prochain(file_attente: list[Processus], ram_libre: int) -> Processus | None:
    """Renvoie le premier processus de la file qui peut s'exécuter.

    Si le processus en tête ne tient pas dans la RAM, on cherche le suivant.
    Un processus déjà démarré a déjà réservé sa RAM.
    """
    for i in range(len(file_attente)):
        p = file_attente[i]

        if p.debut is not None or p.ram <= ram_libre:
            return file_attente.pop(i)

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


def _nb_cpu_occupes(cpus: list[_Cpu]) -> int:
    """Compte le nombre de CPU en cours d'exécution."""
    nombre = 0
    for cpu in cpus:
        if cpu.courant is not None:
            nombre += 1
    return nombre


def _cle_ordre(p: Processus) -> tuple[int, int]:
    """Clé de tri : date d'arrivée puis priorité décroissante."""
    return (p.arrivee, -p.priorite)


def _cle_allocation(allocation: Allocation) -> tuple[int, str]:
    """Clé de tri des allocations : par date de début, puis par CPU."""
    return (allocation.debut, allocation.cpu)


def simuler(nom: str, processus: list[Processus], ressources: Ressources,
            quantum: int | None = None,
            energie: list[int] | None = None) -> Resultat:
    """Simule un ordonnancement FIFO ou Round Robin.

    Args:
        nom: nom de la politique, placé dans le résultat.
        processus: processus à simuler.
        ressources: CPU et RAM disponibles.
        quantum: None pour FIFO, entier strictement positif pour Round Robin.
        energie: énergie disponible à chaque pas de temps. Si None, tous les
            CPU peuvent fonctionner.

    Returns:
        Resultat: processus terminés, Gantt par CPU et allocations.
    """
    _valider(processus, ressources)

    if energie is not None and not energie:
        raise ValueError("le profil d'énergie est vide")

    procs = deepcopy(processus)


    a_venir = deque(sorted(procs, key=_cle_ordre))
    file_attente = []
    preemptes = []

    cpus = []
    for nom_cpu in ressources.noms_processeurs:
        cpus.append(_Cpu(nom_cpu))

    ram_libre = ressources.ram_totale
    temps = 0

    while a_venir or file_attente or preemptes or _cpu_occupe(cpus):


        if (energie is not None and temps >= len(energie)
                and (a_venir or file_attente or preemptes)):
            raise ValueError(
                "le profil d'énergie est trop court pour terminer la simulation"
            )


        while a_venir and a_venir[0].arrivee <= temps:
            file_attente.append(a_venir.popleft())


        for p in preemptes:
            file_attente.append(p)
        preemptes.clear()


        if energie is None:
            cpu_max = len(cpus)
        elif temps < len(energie):
            cpu_max = energie[temps] // ressources.energie_par_proc
            cpu_max = min(cpu_max, len(cpus))
        else:
            cpu_max = 0


        if _nb_cpu_occupes(cpus) > cpu_max:
            arretes = []

            for cpu in reversed(cpus):
                if _nb_cpu_occupes(cpus) <= cpu_max:
                    break
                if cpu.courant is not None:
                    arretes.append(cpu.courant)
                    cpu.courant = None
                    cpu.tranche = 0

            if quantum is None:

                file_attente[0:0] = list(reversed(arretes))
            else:

                preemptes.extend(reversed(arretes))


        for cpu in cpus:
            if cpu.courant is None and _nb_cpu_occupes(cpus) < cpu_max:
                p = _prochain(file_attente, ram_libre)
                if p is not None:
                    if p.debut is None:
                        p.debut = temps
                        ram_libre -= p.ram
                    cpu.courant = p
                    cpu.tranche = 0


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
