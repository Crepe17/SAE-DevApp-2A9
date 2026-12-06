# Simulateur d'ordonnancement — partie Python

Ce programme simule l'exécution de processus sur plusieurs processeurs avec
deux politiques d'ordonnancement :

- **FIFO** : premier arrivé, premier servi ;
- **Round Robin (RR)** : exécution par tranches de temps (quantum).

La simulation respecte deux contraintes :

- la **RAM totale** disponible ;
- l'**énergie disponible** à chaque pas de temps.

Les résultats sont écrits dans des fichiers CSV dans `Outputs/`.

## Prérequis

- Python **3.10 ou plus**.
- Aucune bibliothèque externe : uniquement la bibliothèque standard.

## Structure

```text
python/
├── Code/
│   ├── main.py          # point d'entrée
│   ├── models.py        # modèles de données
│   ├── reader.py        # lecture et validation des entrées
│   ├── writer.py        # écriture des CSV
│   ├── scheduler.py     # moteur commun FIFO / RR
│   ├── fifo.py          # politique FIFO
│   ├── rr.py            # politique Round Robin
│   └── metriques.py     # calcul des métriques
├── Inputs/
│   ├── config.txt       # configuration utilisée par défaut
│   ├── test1/           # test nominal (2 CPU)
│   ├── test2/           # test nominal (1 CPU)
│   ├── test3/           # test avec ressources limitées
│   ├── test_erreur_fichier/  # cas d'erreur : fichier absent
│   └── test_erreur_ram/      # cas d'erreur : RAM insuffisante
└── Outputs/
    ├── test1/
    ├── test2/
    ├── test3/
    ├── test_erreur_fichier/
    └── test_erreur_ram/
```

Chaque dossier `Inputs/testN/` contient :

- `config.txt` : configuration du test ;
- `processus.csv` : liste des processus ;
- `ressources.json` : processeurs, RAM et énergie par processeur ;
- `energie.csv` : énergie disponible par instant.

## Lancement

Se placer dans le dossier `Code` :

```bash
cd python/Code
```

### Lancement avec la configuration par défaut

```bash
python main.py
```

Le programme utilise `python/Inputs/config.txt`.

### Lancement d'un test précis

```bash
python main.py ../Inputs/test1 ../Outputs/test1 FIFO,RR \
  --config ../Inputs/test1/config.txt
```

Autres exemples :

```bash
# Test 3 : ressources limitées, quantum 3
python main.py ../Inputs/test3 ../Outputs/test3 FIFO,RR \
  --config ../Inputs/test3/config.txt

# Seulement FIFO
python main.py ../Inputs/test1 ../Outputs/test1 FIFO \
  --config ../Inputs/test1/config.txt

# Seconde exécution : seulement RR
python main.py ../Inputs/test1 ../Outputs/test1 RR \
  --config ../Inputs/test1/config.txt
```

Les algorithmes peuvent être écrits `FIFO`, `RR`, `fifo`, `rr`, `roundrobin`,
`round-robin` ou `round_robin`.

## Configuration

Exemple de `config.txt` :

```ini
fichier_processus = processus.csv
fichier_ressources = ressources.json
fichier_energie = energie.csv
algorithmes = FIFO,RR

fichier_global_FIFO = resultats_fifo_global.csv
fichier_allocations_FIFO = resultats_fifo_allocations.csv
fichier_global_RoundRobin = resultats_roundrobin_global.csv
fichier_allocations_RoundRobin = resultats_roundrobin_allocations.csv
fichier_metriques = metriques.csv

quantum = 2
```

Le dossier `Inputs/config.txt` peut aussi contenir `dossier_entree` et
`dossier_sortie` pour définir le test courant.

## Format des entrées

### `processus.csv`

```csv
id_processus,date_soumission,duree_execution,ram_necessaire,priorite,date_butoir
P1,0,5,512,10,20
```

### `ressources.json`

```json
{
  "nbProcesseurs": 2,
  "ramTotale": 1024,
  "energieParProc": 40,
  "processeur": ["CPU1", "CPU2"]
}
```

### `energie.csv`

```csv
instant,energie_disponible
0,0
1,0
2,45
3,85
```

## Résultats produits

Pour chaque politique exécutée :

- `resultats_<politique>_global.csv` : une ligne par processus ;
- `resultats_<politique>_allocations.csv` : intervalles d'occupation des CPU ;
- `metriques.csv` : métriques globales de toutes les politiques exécutées.

La console affiche aussi un résumé des métriques :

```text
FIFO : attente moyenne=8.0 | reponse moyenne=8.0 | makespan=18 | energie=560 | butoirs=3/3
RR : attente moyenne=8.0 | reponse moyenne=8.0 | makespan=18 | energie=560 | butoirs=3/3
```

## Cas d'erreur

Deux jeux d'entrée sont fournis pour tester les erreurs :

```bash
# Fichier processus absent
python main.py ../Inputs/test_erreur_fichier ../Outputs/test_erreur_fichier FIFO \
  --config ../Inputs/test_erreur_fichier/config.txt

# RAM demandée supérieure à la RAM totale
python main.py ../Inputs/test_erreur_ram ../Outputs/test_erreur_ram FIFO \
  --config ../Inputs/test_erreur_ram/config.txt
```

Dans les deux cas, le programme affiche `Erreur : ...` et retourne le code 1.

## Documentation des tests

Le document `docs/Documentation_Tests.md` décrit les scénarios de test avec
leurs captures d'écran, les commandes exécutées et les résultats attendus.
