// Guildes · métier 1 : notification « Level up ! » (toast existant de la page).
(function () {
  const niveau = document.documentElement.dataset.levelUp;
  if (!niveau) return;
  const t = document.createElement('div');
  t.className = 'toast';
  t.setAttribute('role', 'status');
  document.body.appendChild(t);
  const montrer = () => {
    t.textContent = 'Level up ! Votre guilde passe au niveau ' + niveau + '.';
    requestAnimationFrame(() => t.classList.add('show'));
    setTimeout(() => t.classList.remove('show'), 6000);
  };
  if (document.documentElement.classList.contains('yq-loading')) document.addEventListener('yallaquest:loaded', montrer, { once: true });
  else montrer();
})();
