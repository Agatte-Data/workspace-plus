// Écran d'accueil de 5 secondes, affiché une fois par onglet
if (!sessionStorage.getItem('accueilVu')) {
  const photos = ['salle_b12', 'amphi_a101', 'espace_c3'];
  const accueil = document.createElement('div');
  accueil.className = 'accueil';
  accueil.innerHTML = `
    <div class="accueil-texte">
      <h2>WorkSpace+</h2>
      <p>Trouvez votre salle et réservez sans conflit.</p>
      <button type="button">Passer l'accueil</button>
    </div>`;
  document.body.append(accueil);

  let numero = 0;
  function changerPhoto() {
    const photo = photos[numero++ % photos.length];
    accueil.style.backgroundImage =
      `linear-gradient(transparent 40%, #0b1d3a), url(images/salles/${photo}.jpg)`;
  }
  changerPhoto();
  const diaporama = setInterval(changerPhoto, 3400);

  function fermerAccueil() {
    clearInterval(diaporama);
    accueil.remove();
    sessionStorage.setItem('accueilVu', 'oui');
  }
  setTimeout(fermerAccueil, 10000);
  accueil.querySelector('button').addEventListener('click', fermerAccueil);
}