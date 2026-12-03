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