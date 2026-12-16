// Ajoute un bouton « œil » à chaque champ mot de passe
const oeil = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">'
  + '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>';

document.querySelectorAll('input[type="password"]').forEach((champ) => {
  const zone = document.createElement('span');
  zone.className = 'champ-mdp';
  champ.before(zone);

  const bouton = document.createElement('button');
  bouton.type = 'button'; // ne doit pas envoyer le formulaire
  bouton.innerHTML = oeil;
  bouton.setAttribute('aria-label', 'Afficher le mot de passe');
  zone.append(champ, bouton);

  bouton.addEventListener('click', () => {
    const masque = champ.type === 'password';
    champ.type = masque ? 'text' : 'password';
    bouton.classList.toggle('visible', masque);
    bouton.setAttribute('aria-label', masque ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
  });
});