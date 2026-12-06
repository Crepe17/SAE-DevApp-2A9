"""Point d'entrée du simulateur d'ordonnancement FIFO / Round Robin."""

import argparse
import sys
from pathlib import Path

import fifo
import metriques
import reader
import rr
import writer

DOSSIER = Path(__file__).resolve().parent
RACINE = DOSSIER.parent
CONFIG_GLOBALE = RACINE / "Inputs" / "config.txt"

ENTREE_PAR_DEFAUT = "Inputs/test1"
SORTIE_PAR_DEFAUT = "Outputs/test1"
ENERGIE_PAR_DEFAUT = "energie.csv"

ALGORITHMES = {
    "FIFO": fifo,
    "RR": rr,
}


def _resoudre_dossier(chemin: str) -> Path:
    """Résout un dossier relatif depuis la racine du projet python."""
    dossier = Path(chemin)

    if dossier.is_absolute():
        return dossier.resolve()

    for base in (RACINE, DOSSIER, Path.cwd()):
        candidat = (base / dossier).resolve()
        if candidat.is_dir():
            return candidat

    return (RACINE / dossier).resolve()


def _resoudre_fichier(base: Path, chemin: str) -> Path:
    """Résout un fichier, que le chemin soit relatif au dossier ou au projet."""
    fichier = Path(chemin)

    if fichier.is_absolute():
        return fichier

    candidat = base / fichier
    if candidat.exists():
        return candidat

    candidat = RACINE / fichier
    if candidat.exists():
        return candidat

    return base / fichier


def _resoudre_sortie(dossier_sortie: Path, chemin: str) -> Path:
    """Résout un fichier de sortie sans exiger qu'il existe déjà."""
    fichier = Path(chemin)

    if fichier.is_absolute():
        return fichier

    if len(fichier.parts) > 1:
        return RACINE / fichier

    return dossier_sortie / fichier


def _config_globale():
    """Lit Inputs/config.txt s'il existe."""
    if CONFIG_GLOBALE.is_file():
        return reader.lire_config(CONFIG_GLOBALE.parent, CONFIG_GLOBALE.name)
    return None


def _lire_config(fichier_config: str | None):
    """Lit un fichier de configuration précis, ou la configuration globale."""
    if fichier_config is None:
        return _config_globale()

    fichier = Path(fichier_config)

    if not fichier.is_absolute():
        candidats = (Path.cwd() / fichier, RACINE / fichier, DOSSIER / fichier)
        for candidat in candidats:
            if candidat.is_file():
                fichier = candidat
                break

    if not fichier.is_file():
        raise FileNotFoundError(f"Fichier de configuration introuvable : {fichier}")

    config = reader.lire_config(fichier.parent, fichier.name)

    if "dossier_entree" not in config:
        try:
            config["dossier_entree"] = str(fichier.parent.relative_to(RACINE))
        except ValueError:
            config["dossier_entree"] = str(fichier.parent)

    if "dossier_sortie" not in config:
        config["dossier_sortie"] = f"Outputs/{fichier.parent.name}"

    return config


def main(chemin_in: str | None = None, chemin_out: str | None = None,
         algorithmes: list[str] | None = None,
         fichier_config: str | None = None) -> None:
    """Lance les algorithmes demandés.

    Args:
        chemin_in: dossier des fichiers d'entrée. Si None, la configuration
            globale est utilisée.
        chemin_out: dossier des fichiers de résultats. Si None, la
            configuration globale est utilisée.
        algorithmes: algorithmes à lancer. Si None, la configuration est
            utilisée.
        fichier_config: fichier config.txt à utiliser. Si None, la
            configuration globale Inputs/config.txt est utilisée.
    """
    config = _lire_config(fichier_config)

    if config is None:
        if chemin_in is None:
            chemin_in = ENTREE_PAR_DEFAUT
        if chemin_out is None:
            chemin_out = SORTIE_PAR_DEFAUT

        chemin_in = _resoudre_dossier(chemin_in)
        chemin_out = _resoudre_dossier(chemin_out)
        config = reader.lire_config(chemin_in, "config.txt")
    else:
        if chemin_in is None:
            chemin_in = config.get("dossier_entree", ENTREE_PAR_DEFAUT)
        if chemin_out is None:
            chemin_out = config.get("dossier_sortie", SORTIE_PAR_DEFAUT)

        chemin_in = _resoudre_dossier(chemin_in)
        chemin_out = _resoudre_dossier(chemin_out)

    if not chemin_in.is_dir():
        raise FileNotFoundError(f"Dossier d'entrée introuvable : {chemin_in}")

    chemin_out.mkdir(parents=True, exist_ok=True)

    chemin_processus = _resoudre_fichier(
        chemin_in, config["fichier_processus"]
    )
    chemin_ressources = _resoudre_fichier(
        chemin_in, config["fichier_ressources"]
    )

    processus = reader.lire_processus(chemin_processus)
    ressources = reader.lire_ressources(chemin_ressources)

    nom_energie = config.get("fichier_energie", ENERGIE_PAR_DEFAUT)
    chemin_energie = _resoudre_fichier(chemin_in, nom_energie)
    config["energie"] = reader.lire_energie(chemin_energie)
    config["chemin_energie"] = str(chemin_energie)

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
        afficher_metrique(metrique)

        nom_global = f"fichier_global_{module.SUFFIXE}"
        nom_allocations = f"fichier_allocations_{module.SUFFIXE}"
        suffixe_fichier = module.SUFFIXE.lower()
        defaut_global = f"resultats_{suffixe_fichier}_global.csv"
        defaut_allocations = f"resultats_{suffixe_fichier}_allocations.csv"

        chemin_global = _resoudre_sortie(
            chemin_out, config.get(nom_global, defaut_global)
        )
        chemin_allocations = _resoudre_sortie(
            chemin_out, config.get(nom_allocations, defaut_allocations)
        )

        writer.ecrire_global(chemin_global, resultat)
        writer.ecrire_allocations(chemin_allocations, resultat)

    chemin_metriques = _resoudre_sortie(
        chemin_out, config.get("fichier_metriques", "metriques.csv")
    )
    writer.ecrire_metriques(chemin_metriques, toutes_metriques)


def afficher_metrique(metrique: dict) -> None:
    """Affiche les métriques globales d'une politique dans la console."""
    print(
        f"{metrique['algorithme']} : "
        f"attente moyenne={metrique['attente_moyenne']} | "
        f"reponse moyenne={metrique['reponse_moyenne']} | "
        f"makespan={metrique['duree_totale']} | "
        f"energie={metrique['energie']} | "
        f"butoirs={metrique['butoirs_respectes']}/{metrique['nb_processus']}"
    )


def normaliser_algorithme(nom: str) -> str:
    """Uniformise le nom d'un algorithme saisi en argument."""
    nom = nom.strip().upper()

    if nom in ("RR", "ROUNDROBIN", "ROUND-ROBIN", "ROUND_ROBIN"):
        return "RR"

    return nom


def lire_algorithmes(valeurs: list[str]) -> list[str] | None:
    """Transforme les arguments d'algorithmes en liste normalisée."""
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
    """Lit les arguments de la ligne de commande."""
    parseur = argparse.ArgumentParser(
        description="Simulateur d'ordonnancement FIFO et Round Robin"
    )
    parseur.add_argument(
        "entree",
        nargs="?",
        default=None,
        help="dossier d'entrée (par défaut : Inputs/config.txt)",
    )
    parseur.add_argument(
        "sortie",
        nargs="?",
        default=None,
        help="dossier de sortie (par défaut : Inputs/config.txt)",
    )
    parseur.add_argument(
        "algorithmes",
        nargs="*",
        help="algorithmes à lancer : FIFO et/ou RR",
    )
    parseur.add_argument(
        "--config",
        dest="fichier_config",
        default=None,
        help="fichier config.txt à utiliser à la place de Inputs/config.txt",
    )
    return parseur.parse_args()


if __name__ == "__main__":
    arguments = lire_arguments()
    try:
        algorithmes = lire_algorithmes(arguments.algorithmes)
        main(arguments.entree, arguments.sortie, algorithmes,
             arguments.fichier_config)
    except (FileNotFoundError, ValueError) as erreur:
        sys.exit(f"Erreur : {erreur}")
