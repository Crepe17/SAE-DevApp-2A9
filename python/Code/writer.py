"""Écriture des fichiers CSV de résultats."""

import csv
from pathlib import Path

from models import Resultat


def _ecrire(chemin, entetes: list[str], lignes: list[list]) -> None:
    """Écrit un fichier CSV avec une ligne d'en-tête et les lignes fournies."""
    with open(chemin, "w", newline="", encoding="utf-8") as fichier:
        writer = csv.writer(fichier)
        writer.writerow(entetes)

        for ligne in lignes:
            writer.writerow(ligne)


def ecrire_global(chemin, resultat: Resultat) -> None:
    """Écrit une ligne par processus."""
    lignes = []

    for p in resultat.processus:
        butoir_respecte = "oui"
        if not p.butoir_respecte:
            butoir_respecte = "non"

        ligne = [
            p.id,
            p.arrivee,
            p.debut,
            p.fin,
            p.ram,
            p.attente,
            p.rotation,
            p.butoir,
            butoir_respecte,
        ]
        lignes.append(ligne)

    entetes = [
        "id_processus",
        "date_soumission",
        "date_debut",
        "date_fin",
        "ram",
        "attente",
        "rotation",
        "date_butoir",
        "butoir_respecte",
    ]
    _ecrire(chemin, entetes, lignes)


def ecrire_allocations(chemin, resultat: Resultat) -> None:
    """Écrit une ligne par intervalle d'occupation d'un CPU."""
    lignes = []

    for allocation in resultat.allocations:
        ligne = [
            allocation.cpu,
            allocation.id_processus,
            allocation.debut,
            allocation.fin,
            allocation.ram,
        ]
        lignes.append(ligne)

    entetes = [
        "processeur",
        "id_processus",
        "debut",
        "fin",
        "ram_allouee",
    ]
    _ecrire(chemin, entetes, lignes)


def _lire_metriques_existantes(chemin) -> dict:
    """Lit metriques.csv et range les lignes par nom d'algorithme."""
    chemin = Path(chemin)

    if not chemin.exists():
        return {}

    metriques = {}

    with open(chemin, newline="", encoding="utf-8") as fichier:
        lecteur = csv.DictReader(fichier)

        for ligne in lecteur:
            algorithme = ligne.get("algorithme")
            if algorithme:
                metriques[algorithme] = ligne

    return metriques


def ecrire_metriques(chemin, metriques: list[dict]) -> None:
    """Écrit les métriques en conservant les lignes des autres algorithmes.

    Si metriques.csv existe déjà, les lignes des algorithmes relancés sont
    remplacées et les lignes des autres algorithmes sont conservées.
    """
    if not metriques:
        return

    lignes_par_algorithme = _lire_metriques_existantes(chemin)

    for metrique in metriques:
        algorithme = metrique["algorithme"]
        lignes_par_algorithme[algorithme] = metrique

    entetes = []
    for entete in metriques[0].keys():
        entetes.append(entete)

    lignes = []

    for metrique in lignes_par_algorithme.values():
        ligne = []

        for entete in entetes:
            valeur = metrique.get(entete, "")
            ligne.append(valeur)

        lignes.append(ligne)

    _ecrire(chemin, entetes, lignes)
