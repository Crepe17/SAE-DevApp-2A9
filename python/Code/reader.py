import csv
import json
import re

from models import Processus, Ressources

CLES_OBLIGATOIRES = ("fichier_processus", "fichier_ressources", "algorithmes")
COLONNES_PROCESSUS = (
    "id_processus",
    "date_soumission",
    "duree_execution",
    "ram_necessaire",
    "priorite",
    "date_butoir",
)


def lire_config(chemin, configuration) -> dict:
    """Lit un fichier de configuration au format "cle = valeur".

    Les lignes vides et les lignes commençant par # sont ignorées.
    """
    confile = chemin / configuration
    config = {}

    with open(confile, encoding="utf-8") as fichier:
        for numero_ligne, ligne in enumerate(fichier, 1):
            ligne = ligne.strip()

            if not ligne or ligne.startswith("#"):
                continue

            if "=" not in ligne:
                raise ValueError(
                    f"{confile.name}, ligne {numero_ligne} : "
                    "format 'cle = valeur' attendu"
                )

            cle, valeur = ligne.split("=", 1)
            config[cle.strip()] = valeur.strip()

    cles_manquantes = []
    for cle in CLES_OBLIGATOIRES:
        if cle not in config:
            cles_manquantes.append(cle)

    if cles_manquantes:
        liste_cles = ", ".join(cles_manquantes)
        raise ValueError(
            f"Clés manquantes dans {confile.name} : {liste_cles}"
        )

    algorithmes = []
    for algorithme in config["algorithmes"].split(","):
        algorithme = algorithme.strip().upper()
        if algorithme:
            algorithmes.append(algorithme)

    config["algorithmes"] = algorithmes

    try:
        config["quantum"] = int(config.get("quantum", 2))
    except ValueError:
        raise ValueError("quantum doit être un entier") from None

    if config["quantum"] <= 0:
        raise ValueError("quantum doit être strictement positif")

    return config


def lire_processus(fichier) -> list[Processus]:
    """Lit un fichier CSV contenant les processus à ordonnancer."""
    with open(fichier, newline="", encoding="utf-8-sig") as fichier_csv:
        lecteur = csv.DictReader(fichier_csv)

        colonnes = lecteur.fieldnames
        if colonnes is None:
            colonnes = []

        colonnes_manquantes = []
        for colonne in COLONNES_PROCESSUS:
            if colonne not in colonnes:
                colonnes_manquantes.append(colonne)

        if colonnes_manquantes:
            liste_colonnes = ", ".join(colonnes_manquantes)
            raise ValueError(
                f"{fichier.name} : colonnes manquantes {liste_colonnes}"
            )

        liste = []
        vus = set()

        for numero_ligne, ligne in enumerate(lecteur, 2):
            try:
                p = Processus(
                    id=ligne["id_processus"].strip(),
                    arrivee=int(ligne["date_soumission"]),
                    duree=int(ligne["duree_execution"]),
                    ram=int(ligne["ram_necessaire"]),
                    priorite=int(ligne["priorite"]),
                    butoir=int(ligne["date_butoir"]),
                )
            except (ValueError, TypeError, AttributeError) as erreur:
                raise ValueError(
                    f"{fichier.name}, ligne {numero_ligne} : "
                    f"valeur invalide ({erreur})"
                ) from erreur

            if p.id in vus:
                raise ValueError(
                    f"{fichier.name}, ligne {numero_ligne} : "
                    f"id '{p.id}' en double"
                )

            if p.duree <= 0 or p.arrivee < 0 or p.ram < 0:
                raise ValueError(
                    f"{fichier.name}, ligne {numero_ligne} : "
                    "durée/arrivée/RAM incohérente"
                )

            vus.add(p.id)
            liste.append(p)

    if not liste:
        raise ValueError(f"{fichier.name} : aucun processus")

    return liste


def lire_ressources(fichier) -> Ressources:
    """Lit un fichier de ressources au format JSON ou CSV."""
    if fichier.suffix.lower() == ".json":
        with open(fichier, encoding="utf-8") as fichier_json:
            brut = json.load(fichier_json)
    else:
        with open(fichier, newline="", encoding="utf-8-sig") as fichier_csv:
            lecteur = csv.DictReader(fichier_csv)
            brut = next(lecteur, None)

        if brut is None:
            raise ValueError(f"{fichier.name} : fichier vide")

    try:
        noms = brut.get("processeur")

        if isinstance(noms, str):
            noms_separes = []
            for nom in re.split(r"[;|]", noms):
                nom = nom.strip()
                if nom:
                    noms_separes.append(nom)
            noms = noms_separes

        if "nbProcesseurs" in brut:
            nb_processeurs = int(brut["nbProcesseurs"])
        else:
            if noms is None:
                nb_processeurs = 0
            else:
                nb_processeurs = len(noms)

        if not noms:
            noms = []
            for numero in range(1, nb_processeurs + 1):
                noms.append(f"CPU{numero}")

        if len(noms) != nb_processeurs:
            raise ValueError(
                f"nbProcesseurs={nb_processeurs} mais "
                f"{len(noms)} noms de CPU"
            )

        ressources = Ressources(
            ram_totale=int(brut["ramTotale"]),
            energie_par_proc=int(brut["energieParProc"]),
            noms_processeurs=noms,
        )
    except KeyError as erreur:
        raise ValueError(f"{fichier.name} : clé manquante {erreur}") from erreur

    if ressources.nb_processeurs <= 0 or ressources.ram_totale <= 0:
        raise ValueError(
            f"{fichier.name} : au moins 1 CPU et de la RAM sont nécessaires"
        )

    return ressources
