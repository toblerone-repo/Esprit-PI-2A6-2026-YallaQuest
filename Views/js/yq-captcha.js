/**
 * YallaQuest · CAPTCHA « Puzzle Slider » (connexion, inscription).
 * Balisage : Views/front-office/includes/captcha.php ; styles : Views/css/yq-captcha.css.
 * Serveur : index.php?action=captcha&op=new|verify (Controllers/CaptchaController.php).
 * Souris, doigt et stylet via les Pointer Events ; clavier : flèches, Début/Fin, Entrée.
 * Aucune dépendance. Le navigateur ne connaît jamais la bonne position : seul le serveur décide.
 */
(function () {
  'use strict';

  const reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function jetonCsrf(form) {
    const champ = form && form.querySelector('input[name="csrf_token"]');
    if (champ && champ.value) return champ.value;
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function attendreImage(img) {
    if (img.complete && img.naturalWidth) return Promise.resolve();
    return new Promise((ok, ko) => { img.onload = () => ok(); img.onerror = ko; });
  }

  function Captcha(racine) {
    this.racine = racine;
    this.form = racine.closest('form');
    this.url = racine.dataset.endpoint;
    this.$ = (s) => racine.querySelector(s);
    this.champ = this.$('input[name="captcha_token"]');
    this.case = this.$('.yqc-check');
    this.etat = this.$('.yqc-etat');
    this.panneau = this.$('.yqc-panneau');
    this.scene = this.$('.yqc-scene');
    this.fond = this.$('.yqc-fond');
    this.piece = this.$('.yqc-piece');
    this.piste = this.$('.yqc-piste');
    this.trainee = this.$('.yqc-trainee');
    this.poignee = this.$('.yqc-poignee');
    this.message = this.$('.yqc-message');
    this.renouveler = this.$('.yqc-renouveler');
    this.defi = null;
    this.x = 0;
    this.occupe = false;
    this.minuterie = null;
    this.brancher();
  }

  Captcha.prototype = {
    /* ---------- événements ---------- */
    brancher() {
      this.case.addEventListener('click', () => {
        if (this.racine.classList.contains('yqc-valide')) return;
        this.panneau.hidden || !this.panneau.classList.contains('yqc-ouvert') ? this.ouvrir() : this.fermer();
      });
      this.renouveler.addEventListener('click', () => this.charger(true));

      // Glisser : un seul jeu d'événements pour souris, doigt et stylet
      this.poignee.addEventListener('pointerdown', (e) => this.debut(e));
      this.poignee.addEventListener('pointermove', (e) => this.deplacer(e));
      this.poignee.addEventListener('pointerup', (e) => this.fin(e));
      this.poignee.addEventListener('pointercancel', (e) => this.fin(e, true));
      this.poignee.addEventListener('keydown', (e) => this.clavier(e));

      // Le formulaire ne part pas sans jeton (le serveur le revérifie de toute façon)
      if (this.form) {
        this.form.addEventListener('submit', (e) => {
          if (this.champ.value) return;
          e.preventDefault();
          this.ouvrir();
          this.dire('Complète le puzzle avant d\'envoyer le formulaire.', 'erreur');
          this.secouer(this.racine);
        });
      }
      // Retour arrière (cache du navigateur) : le jeton a déjà été consommé
      window.addEventListener('pageshow', (e) => { if (e.persisted) this.reinitialiser('Recommence le puzzle pour continuer.'); });
      // Redimensionnement : la poignée suit la largeur de la piste
      if ('ResizeObserver' in window) new ResizeObserver(() => this.placer(this.x)).observe(this.piste);
    },

    /* ---------- panneau ---------- */
    ouvrir() {
      if (!this.panneau.hidden && this.panneau.classList.contains('yqc-ouvert')) return;
      this.panneau.hidden = false;
      this.case.setAttribute('aria-expanded', 'true');
      requestAnimationFrame(() => requestAnimationFrame(() => this.panneau.classList.add('yqc-ouvert')));
      if (!this.defi) this.charger(false);
    },
    fermer() {
      this.panneau.classList.remove('yqc-ouvert');
      this.case.setAttribute('aria-expanded', 'false');
      setTimeout(() => { if (!this.panneau.classList.contains('yqc-ouvert')) this.panneau.hidden = true; }, reduit ? 0 : 420);
    },

    /* ---------- échanges avec le serveur ---------- */
    async appeler(op, donnees) {
      const corps = new FormData();
      const csrf = jetonCsrf(this.form);
      corps.append('csrf_token', csrf);
      Object.entries(donnees || {}).forEach(([k, v]) => corps.append(k, v));
      const sep = this.url.includes('?') ? '&' : '?';
      const rep = await fetch(this.url + sep + 'op=' + op, {
        method: 'POST', body: corps, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' }
      });
      let json = null;
      try { json = await rep.json(); } catch (_) { /* réponse texte (ex. 403 CSRF) */ }
      if (!json) throw new Error(rep.status === 403 ? 'Session expirée : recharge la page.' : 'Le puzzle est indisponible pour le moment.');
      if (!rep.ok && !('restants' in json) && !json.expire) throw new Error(json.message || 'Erreur du serveur.');
      return json;
    },

    async charger(anime) {
      if (this.occupe) return;
      this.occupe = true;
      this.racine.classList.remove('yqc-echec', 'yqc-reussite');
      this.scene.classList.add('yqc-charge');
      if (anime && !reduit) this.renouveler.classList.add('yqc-tourne');
      this.dire('');
      try {
        const d = await this.appeler('new');
        this.defi = d;
        this.fond.src = d.fond;
        this.piece.src = d.piece;
        this.piece.style.width = (d.pieceL / d.largeur * 100) + '%';
        this.piece.style.top = (d.y / d.hauteur * 100) + '%';
        await Promise.all([attendreImage(this.fond), attendreImage(this.piece)]);
        this.placer(0, true);
        this.scene.classList.remove('yqc-charge');
        this.racine.classList.add('yqc-pret');
        this.poignee.disabled = false;
      } catch (err) {
        this.defi = null;
        this.dire(err.message, 'erreur');
      } finally {
        this.occupe = false;
        setTimeout(() => this.renouveler.classList.remove('yqc-tourne'), 500);
      }
    },

    async verifier() {
      if (!this.defi || this.occupe) return;
      this.occupe = true;
      this.poignee.disabled = true;
      const duree = Math.round(performance.now() - this.t0);
      this.trace.push([duree, +this.x.toFixed(1)]);
      try {
        const r = await this.appeler('verify', { id: this.defi.id, x: this.x.toFixed(2), duree: String(duree), trace: JSON.stringify(this.trace) });
        this.occupe = false;
        if (r.ok) return this.reussite(r);
        this.echec(r);
      } catch (err) {
        this.occupe = false;
        this.dire(err.message, 'erreur');
        this.retour();
      }
    },

    /* ---------- glisser ---------- */
    maxPx() { return Math.max(1, this.piste.clientWidth - this.poignee.offsetWidth); },
    maxX() { return this.defi ? this.defi.largeur - this.defi.pieceL : 1; },

    // Place la poignée, la traînée et la pièce pour une position logique x (0 … largeur − pièce).
    placer(x, sansAnim) {
      if (!this.defi) return;
      this.x = Math.min(this.maxX(), Math.max(0, x));
      const px = this.x / this.maxX() * this.maxPx();
      if (sansAnim) this.racine.classList.remove('yqc-retour');
      this.poignee.style.transform = 'translateX(' + px + 'px)';
      this.trainee.style.width = (px + this.poignee.offsetWidth) + 'px';
      this.piece.style.left = (this.x / this.defi.largeur * 100) + '%';
      const pct = Math.round(this.x / this.maxX() * 100);
      this.poignee.setAttribute('aria-valuenow', String(pct));
      this.poignee.setAttribute('aria-valuetext', pct + ' %');
      this.racine.classList.toggle('yqc-glisse', this.x > 0);
    },

    commencerGeste() {
      this.t0 = performance.now();
      this.trace = [[0, +this.x.toFixed(1)]];
      this.racine.classList.remove('yqc-retour', 'yqc-echec');
      this.dire('');
    },
    noter() {
      const t = Math.round(performance.now() - this.t0);
      const der = this.trace[this.trace.length - 1];
      if (this.trace.length < 300 && t - der[0] >= 10) this.trace.push([t, +this.x.toFixed(1)]);
    },

    debut(e) {
      if (!this.defi || this.occupe || this.poignee.disabled || (e.pointerType === 'mouse' && e.button !== 0)) return;
      e.preventDefault();
      this.poignee.setPointerCapture(e.pointerId);
      this.glisse = { depart: e.clientX, px: this.x / this.maxX() * this.maxPx() };
      this.commencerGeste();
      this.racine.classList.add('yqc-actif');
    },
    deplacer(e) {
      if (!this.glisse) return;
      const px = this.glisse.px + (e.clientX - this.glisse.depart);
      this.placer(px / this.maxPx() * this.maxX());
      this.noter();
    },
    fin(e, annule) {
      if (!this.glisse) return;
      this.glisse = null;
      this.racine.classList.remove('yqc-actif');
      if (this.poignee.hasPointerCapture(e.pointerId)) this.poignee.releasePointerCapture(e.pointerId);
      if (annule || this.x < 2) return this.retour();
      this.verifier();
    },
    clavier(e) {
      if (!this.defi || this.occupe) return;
      const pas = e.shiftKey ? 8 : 1.5;
      let x = null;
      if (e.key === 'ArrowRight' || e.key === 'ArrowUp') x = this.x + pas;
      else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') x = this.x - pas;
      else if (e.key === 'Home') x = 0;
      else if (e.key === 'End') x = this.maxX();
      else if ((e.key === 'Enter' || e.key === ' ') && this.trace && this.x > 0) { e.preventDefault(); return this.verifier(); }
      if (x === null) return;
      e.preventDefault();
      if (!this.trace || !this.t0 || this.racine.classList.contains('yqc-echec')) this.commencerGeste();
      this.placer(x, true);
      this.noter();
    },

    /* ---------- issues ---------- */
    reussite(r) {
      this.champ.value = r.jeton;
      this.defi = null;
      this.racine.classList.add('yqc-reussite', 'yqc-valide');
      this.case.setAttribute('aria-checked', 'true');
      this.case.setAttribute('role', 'checkbox');
      this.etat.textContent = 'Vérifié · tu peux envoyer le formulaire';
      this.dire('Bravo, aventurier ! Pièce en place.', 'succes');
      setTimeout(() => this.fermer(), reduit ? 600 : 1400);
      clearTimeout(this.minuterie);
      // Le jeton expire côté serveur : on prévient un peu avant.
      this.minuterie = setTimeout(() => this.reinitialiser('Vérification expirée : refais le puzzle.'), Math.max(5, r.duree - 5) * 1000);
    },
    echec(r) {
      this.racine.classList.add('yqc-echec');
      this.secouer(this.scene);
      this.dire(r.message + (r.restants ? ' (' + r.restants + ' essai' + (r.restants > 1 ? 's' : '') + ' restant' + (r.restants > 1 ? 's' : '') + ')' : ''), 'erreur');
      if (r.expire) {
        this.defi = null;
        setTimeout(() => this.charger(true), reduit ? 300 : 900);
      } else {
        setTimeout(() => this.retour(), reduit ? 0 : 450);
      }
    },
    retour() {
      this.racine.classList.add('yqc-retour');
      this.placer(0);
      this.poignee.disabled = !this.defi;
      this.trace = null;
    },
    reinitialiser(texte) {
      clearTimeout(this.minuterie);
      this.champ.value = '';
      this.defi = null;
      this.racine.classList.remove('yqc-valide', 'yqc-reussite', 'yqc-echec', 'yqc-pret');
      this.case.removeAttribute('role');
      this.case.removeAttribute('aria-checked');
      this.etat.textContent = texte || 'Résous le puzzle pour continuer';
      if (!this.panneau.hidden) this.charger(false);
    },

    /* ---------- utilitaires ---------- */
    dire(texte, ton) {
      this.message.textContent = texte;
      this.message.dataset.ton = ton || '';
    },
    secouer(el) {
      if (reduit) return;
      el.classList.remove('yqc-secousse');
      void el.offsetWidth; // relance l'animation
      el.classList.add('yqc-secousse');
    }
  };

  function demarrer() {
    document.querySelectorAll('[data-yq-captcha]').forEach((el) => {
      if (!el.yqCaptcha) el.yqCaptcha = new Captcha(el);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer);
  else demarrer();
})();
