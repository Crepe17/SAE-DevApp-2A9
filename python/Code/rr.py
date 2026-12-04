from models import Allocation, Processus, Resultat


def lire_energie(fichier):
    energie = []
    f = open(fichier)
    f.readline()
    for ligne in f:
        if ligne.strip() != "":
            morceaux = ligne.split(",")
            energie.append(int(morceaux[1]))
    f.close()
    return energie


def compter_cpu_occupes(cpus):
    nb = 0
    for nom in cpus:
        if cpus[nom] != None:
            nb = nb + 1
    return nb


def trier_par_priorite(liste):
    resultat = []
    while len(liste) > 0:
        plus_prioritaire = liste[0]
        for p in liste:
            if p.priorite > plus_prioritaire.priorite:
                plus_prioritaire = p
        liste.remove(plus_prioritaire)
        resultat.append(plus_prioritaire)
    return resultat


def prendre_processus(file, ram_libre):
    for p in file:
        if p.debut != None or p.ram <= ram_libre:
            file.remove(p)
            return p
    return None


def ajouter_allocation(allocations, cpu, p, t):
    for a in allocations:
        if a.cpu == cpu and a.id_processus == p.id and a.fin == t:
            a.fin = a.fin + 1
            return
    allocations.append(Allocation(cpu, p.id, t, t + 1, p.ram))


def round_robin(processus, ressources, quantum, energie):
    for p in processus:
        if p.ram > ressources.ram_totale:
            raise ValueError(p.id + " demande trop de RAM")
    if max(energie) < ressources.energie_par_proc:
        raise ValueError("pas assez d'energie pour un seul CPU")

    copie = []
    for p in processus:
        copie.append(Processus(p.id, p.arrivee, p.duree, p.ram, p.priorite, p.butoir))

    file = []
    a_remettre = []
    cpus = {}
    temps_utilise = {}
    gantt = {}
    for nom in ressources.noms_processeurs:
        cpus[nom] = None
        temps_utilise[nom] = 0
        gantt[nom] = []
    ram_libre = ressources.ram_totale
    allocations = []
    nb_termines = 0
    t = 0

    while nb_termines < len(copie):

        nouveaux = []
        for p in copie:
            if p.arrivee == t:
                nouveaux.append(p)
        nouveaux = trier_par_priorite(nouveaux)
        for p in nouveaux:
            file.append(p)
        for p in a_remettre:
            file.append(p)
        a_remettre = []

        energie_dispo = energie[t % len(energie)]
        cpu_max = energie_dispo // ressources.energie_par_proc

        for nom in cpus:
            if compter_cpu_occupes(cpus) > cpu_max and cpus[nom] != None:
                file.append(cpus[nom])
                cpus[nom] = None

        for nom in cpus:
            if cpus[nom] == None and compter_cpu_occupes(cpus) < cpu_max:
                p = prendre_processus(file, ram_libre)
                if p != None:
                    if p.debut == None:
                        p.debut = t
                        ram_libre = ram_libre - p.ram
                    cpus[nom] = p
                    temps_utilise[nom] = 0

        for nom in cpus:
            p = cpus[nom]
            if p == None:
                gantt[nom].append(None)
            else:
                gantt[nom].append(p.id)
                ajouter_allocation(allocations, nom, p, t)
                p.restant = p.restant - 1
                temps_utilise[nom] = temps_utilise[nom] + 1
                if p.restant == 0:
                    p.fin = t + 1
                    ram_libre = ram_libre + p.ram
                    cpus[nom] = None
                    nb_termines = nb_termines + 1
                elif temps_utilise[nom] == quantum:
                    a_remettre.append(p)
                    cpus[nom] = None

        t = t + 1

    return Resultat("RR", copie, gantt, allocations, t)


SUFFIXE = "RoundRobin"


def executer(processus, ressources, config):
    energie = lire_energie(config["chemin_energie"])
    return round_robin(processus, ressources, config["quantum"], energie)