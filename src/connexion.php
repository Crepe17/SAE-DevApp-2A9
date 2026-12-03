<?php require_once('./includes/TraitConnexion.php'); ?>

 <!-- Conteneur principal -->
 <div class="container-fluid flex-grow-1">
     <div class="row">

        
         <!-- partie contenu principal -->
         <main role="main" class="col-md-9 ms-sm-auto col-lg-10 px-4">
             <h2>Formulaires de connexion</h2>

             <?php if (isset($_GET['msgErreur'])) : ?>
            <h2>
            <?php echo htmlentities($_GET['msgErreur'], ENT_QUOTES, 'UTF-8'); ?>
            </h2>
            <?php endif; ?>
             <form method='POST' action=''>
                 <!-- Champ de texte -->
                 <div class="form-group">
                     <label for="exampleInputText">Nom</label>
                     <input type="text" class="form-control" id="exampleInputText" name="nom" placeholder="Entrez votre nom">
                 </div>
                
                 <!-- Champ mot de passe -->
                 <div class="form-group">
                     <label for="exampleInputPassword">Mot de passe</label>
                     <input type="password" class="form-control" id="exampleInputPassword" name="password" placeholder="Mot de passe">
                 </div>
    
                 <!-- Bouton d'envoi -->
                 <button type="submit" class="btn btn-primary">valider</button>
             </form>
         </main>
    </div>
</div>

 