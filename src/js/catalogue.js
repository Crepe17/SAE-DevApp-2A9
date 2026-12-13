/* Catalogue : curseur double de prix synchronisé avec les champs numériques.
   Sans JS, les curseurs portent les names et les champs restent inactifs ;
   avec JS, les champs reprennent les names et pilotent les curseurs. */
(function () {
  'use strict';
  var bloc = document.querySelector('.price-slider');
  if (!bloc) { return; }
  var actif = bloc.querySelector('.range-actif');
  var cotes = ['min', 'max'].map(function (cote) {
    var curseur = bloc.querySelector('input[type="range"][name="prix_' + cote + '"]');
    var champ = bloc.querySelector('input[type="number"][name="prix_' + cote + '"]');
    curseur.removeAttribute('name');
    champ.disabled = false;
    return { cote: cote, curseur: curseur, champ: champ };
  });
  var bas = Number(cotes[0].curseur.min);
  var haut = Number(cotes[0].curseur.max);

  function maj(source) {
    var a = Number(cotes[0].champ.value);
    var b = Number(cotes[1].champ.value);
    if (a > b) {
      if (source === 'min') { b = a; } else { a = b; }
    }
    cotes[0].champ.value = a;
    cotes[1].champ.value = b;
    cotes[0].curseur.value = a;
    cotes[1].curseur.value = b;
    actif.style.left = ((a - bas) / (haut - bas) * 100) + '%';
    actif.style.right = (100 - (b - bas) / (haut - bas) * 100) + '%';
    /* Poignée min au-dessus dans la moitié haute : les deux restent saisissables. */
    cotes[0].curseur.style.zIndex = a >= (bas + haut) / 2 ? 5 : 3;
  }

  cotes.forEach(function (p) {
    p.curseur.addEventListener('input', function () {
      p.champ.value = p.curseur.value;
      maj(p.cote);
    });
    p.champ.addEventListener('input', function () {
      if (p.champ.value === '') { return; }
      p.champ.value = Math.max(bas, Math.min(haut, Number(p.champ.value)));
      maj(p.cote);
    });
    p.champ.addEventListener('change', function () {
      if (p.champ.value === '') { p.champ.value = p.cote === 'min' ? bas : haut; }
      maj(p.cote);
    });
  });
  maj(null);
})();