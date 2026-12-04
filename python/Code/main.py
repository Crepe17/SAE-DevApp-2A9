import argparse
import sys
from pathlib import Path

import fifo
import metriques
import reader
import rr
import writer

DOSSIER = Path(__file__).resolve().parent
ENTREE_PAR_DEFAUT = "../Inputs/test1"
SORTIE_PAR_DEFAUT = "../Outputs/test1"

ALGORITHMES = {
    "FIFO": fifo,
    "RR": rr,
}


def chemin_sortie(dossier_sortie: Path, config: dict, cle: str, nom_par_defaut: str) -> Path:
    """Construit le chemin d'un fichier de sortie à partir de la configuration."""
    nom_fichier = config.get(cle, nom_par_defaut)
    return dossier_sortie / nom_fichier


def main(chemin_in: str, chemin_out: str, algorithmes: list[str] | None = None) -> None:
    """Lance les algorithmes demandés.

    Args:
        chemin_in: dossier contenant config.txt et les fichiers d'entrée.
        chemin_out: dossier dans lequel écrire les fichiers de résultats.
        algorithmes: liste d'algorithmes à lancer. Si elle vaut None, on
            utilise la liste du fichier config.txt.
    """
    chemin_in = DOSSIER / Path(chemin_in)
    chemin_out = DOSSIER / Path(chemin_out)

    if not chemin_in.is_dir():
        raise FileNotFoundError(f"Dossier d'entrée introuvable : {chemin_in}")
    if not chemin_out.is_dir():
        raise FileNotFoundError(f"Dossier de sortie introuvable : {chemin_out}")

    config = reader.lire_config(chemin_in, "config.txt")

    chemin_processus = chemin_in / config["fichier_processus"]
    chemin_ressources = chemin_in / config["fichier_ressources"]

    processus = reader.lire_processus(chemin_processus)
    ressources = reader.lire_ressources(chemin_ressources)
    config["chemin_energie"] = chemin_in / config.get("fichier_energie", "energie.csv")

    if algorithmes is None:
        algorithmes_a_lancer = config["algorithmes"]
    else:
        algorithmes_a_lancer = algorithmes

    toutes_metriques = []

    for nom in algorithmes_a_lancer:
        module = ALGORITHMES.get(nom)

        if module is None:
            print(f"[ignoré] {nom} : algorithme non implémenté")
            continue

        resultat = module.executer(processus, ressources, config)
        metrique = metriques.calculer(resultat, ressources)
        toutes_metriques.append(metrique)

        nom_global = f"fichier_global_{module.SUFFIXE}"
        nom_allocations = f"fichier_allocations_{module.SUFFIXE}"
        defaut_global = f"resultats_{module.SUFFIXE}_global.csv"
        defaut_allocations = f"resultats_{module.SUFFIXE}_allocations.csv"

        chemin_global = chemin_sortie(chemin_out, config, nom_global, defaut_global)
        chemin_allocations = chemin_sortie(
            chemin_out, config, nom_allocations, defaut_allocations
        )

        writer.ecrire_global(chemin_global, resultat)
        writer.ecrire_allocations(chemin_allocations, resultat)

    chemin_metriques = chemin_sortie(
        chemin_out, config, "fichier_metriques", "metriques.csv"
    )
    writer.ecrire_metriques(chemin_metriques, toutes_metriques)


def normaliser_algorithme(nom: str) -> str:
    """Uniformise le nom d'un algorithme saisi en argument."""
    nom = nom.strip().upper()

    if nom in ("RR", "ROUNDROBIN", "ROUND-ROBIN", "ROUND_ROBIN"):
        return "RR"

    return nom


def lire_algorithmes(valeurs: list[str]) -> list[str] | None:
    """Transforme les arguments d'algorithmes en liste normalisée.

    Exemples acceptés :
    - ["FIFO"]
    - ["FIFO,RR"]
    - ["FIFO", "RR"]
    - ["fifo", "rr"]

    Returns:
        La liste des algorithmes en majuscules, ou None si aucun argument
        n'a été fourni.
    """
    if not valeurs:
        return None

    algorithmes = []

    for valeur in valeurs:
        valeur = valeur.replace(";", ",")
        morceaux = valeur.split(",")

        for morceau in morceaux:
            for nom in morceau.split():
                nom = normaliser_algorithme(nom)
                if nom:
                    algorithmes.append(nom)

    if not algorithmes:
        raise ValueError("aucun algorithme valide fourni en argument")

    return algorithmes


def lire_arguments():
    """Lit les arguments de la ligne de commande.

    Utilisation :
        python main.py [dossier_entree] [dossier_sortie] [algorithmes...]

    Exemples :
        python main.py
        python main.py ../Inputs/test1 ../Outputs/test1 FIFO
        python main.py ../Inputs/test1 ../Outputs/test1 FIFO RR
        python main.py ../Inputs/test1 ../Outputs/test1 FIFO,RR
    """
    parseur = argparse.ArgumentParser(
        description="Simulateur d'ordonnancement FIFO et Round Robin"
    )
    parseur.add_argument(
        "entree",
        nargs="?",
        default=ENTREE_PAR_DEFAUT,
        help="dossier d'entrée (par défaut : ../Inputs/test1)",
    )
    parseur.add_argument(
        "sortie",
        nargs="?",
        default=SORTIE_PAR_DEFAUT,
        help="dossier de sortie (par défaut : ../Outputs/test1)",
    )
    parseur.add_argument(
        "algorithmes",
        nargs="*",
        help=(
            "algorithmes à lancer : FIFO et/ou RR. "
            "Si absent, la liste de config.txt est utilisée"
        ),
    )
    return parseur.parse_args()


if __name__ == "__main__":
    arguments = lire_arguments()
    try:
        algorithmes = lire_algorithmes(arguments.algorithmes)
        main(arguments.entree, arguments.sortie, algorithmes)
    except (FileNotFoundError, ValueError) as erreur:
        sys.exit(f"Erreur : {erreur}")