// Guildes · métier 10 : calendrier FullCalendar, créé quand la vue #evenements s'affiche.
(function () {
  const source = document.getElementById('donnees-evenements');
  const zone = document.getElementById('calendrier-guilde');
  if (!source || !zone) return;
  let cal = null;
  function dessiner() {
    if (cal || location.hash !== '#evenements' || !window.FullCalendar) return;
    cal = new window.FullCalendar.Calendar(zone, {
      locale: document.documentElement.lang === 'en' ? 'en' : 'fr',   // langue du site (Controllers/langue.php)
      height: 'auto', events: JSON.parse(source.textContent),
      initialView: innerWidth < 700 ? 'listMonth' : 'dayGridMonth',
      headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
      eventClick: function (info) {
        info.jsEvent.preventDefault();
        const carte = document.getElementById('evt-' + info.event.id);
        if (!carte) return;
        const lenis = window.YallaQuestFX && window.YallaQuestFX.lenis;
        if (lenis) lenis.scrollTo(carte, { offset: -24 });
        else carte.scrollIntoView({ block: 'start' });
      },
    });
    cal.render();
  }
  addEventListener('hashchange', dessiner);
  addEventListener('load', dessiner);
})();
