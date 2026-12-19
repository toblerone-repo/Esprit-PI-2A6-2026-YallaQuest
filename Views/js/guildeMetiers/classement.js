// Guildes · métier 3 : graphiques Chart.js, créés quand la vue #classement s'affiche (un canvas caché mesure 0 px).
(function () {
  const source = document.getElementById('donnees-classement');
  if (!source) return;
  const d = JSON.parse(source.textContent);
  let fait = false;
  function dessiner() {
    if (fait || location.hash !== '#classement' || !window.Chart) return;
    fait = true;
    const css = (n) => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
    const accent = css('--accent'), texte = css('--muted'), grille = css('--border');
    const creer = (cle, type, labels, data) => {
      const c = document.querySelector('[data-graphique="' + cle + '"]');
      new window.Chart(c, {
        type: type,
        data: { labels: labels, datasets: [{ data: data, borderColor: accent, backgroundColor: accent, borderWidth: 2, pointRadius: 0, pointHitRadius: 12, tension: 0, maxBarThickness: 36 }] },
        options: {
          responsive: true, maintainAspectRatio: false, indexAxis: cle === 'top' ? 'y' : 'x',
          animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined,
          plugins: { legend: { display: false } },
          scales: ['x', 'y'].reduce((s, a) => {
            s[a] = { beginAtZero: true, grid: { color: grille }, ticks: { color: texte, precision: 0, maxTicksLimit: 8 } };
            return s;
          }, {}),
        },
      });
    };
    creer('actifs', 'bar', d.jours, d.actifs);
    creer('xp', 'line', d.jours, d.xp);
    creer('top', 'bar', d.noms, d.contributions);
  }
  addEventListener('hashchange', dessiner);
  addEventListener('load', dessiner);
})();
