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


def nb_cpu_actifs(cpus):
    nb = 0
    for nom in cpus:
        if cpus[nom] != None:
            nb = nb + 1
    return nb


def plus_prioritaire_dabord(liste):
    resultat = []
    while len(liste) > 0:
        meilleur = liste[0]
        for p in liste:
            if p.priorite > meilleur.priorite:
                meilleur = p
        liste.remove(meilleur)
        resultat.append(meilleur)
    return resultat


def choisir(file, ram_libre):
    for p in file:
        if p.debut != None or p.ram <= ram_libre:
            file.remove(p)
            return p
    return None


def noter(allocations, cpu, p, t):
    for a in allocations:
        if a.cpu == cpu and a.id_processus == p.id and a.fin == t:
            a.fin = a.fin + 1
            return
    allocations.append(Allocation(cpu, p.id, t, t + 1, p.ram))