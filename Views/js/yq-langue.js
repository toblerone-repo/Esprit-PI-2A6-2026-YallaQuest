/* Langue du site (anglais) : traduit dans le navigateur les textes ajoutés par JavaScript
   (messages, fenêtres alert/confirm, contenus chargés), avec le dictionnaire de lang/en.php.
   Chargé seulement quand l'anglais est choisi (Controllers/langue.php), avant les autres scripts.
   Le HTML envoyé par le serveur est déjà traduit ; ce fichier suit les changements, avec les mêmes
   règles que Controllers/langue.php (texte exact, motifs à trous, dates, morceau par morceau). */
(function () {
    'use strict';
    var dico = window.YQ_I18N;
    if (!dico) { return; }
    var a = Object.prototype.hasOwnProperty;

    function normaliser(t) { return String(t).replace(/\s+/g, ' ').trim(); }

    var textes = {};
    Object.keys(dico.textes).forEach(function (fr) { textes[normaliser(fr)] = dico.textes[fr]; });

    function echapper(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
    var motifs = {};
    Object.keys(dico.motifs).forEach(function (fr) {
        var cle = normaliser(fr);
        var noms = [];
        var regex = cle.split(/(\{\d+#?\})/).map(function (m) {
            var n = /^\{(\d+)(#?)\}$/.exec(m);
            if (n) { noms.push(n[1]); return n[2] === '#' ? '([\\d\\s.,+\u2212-]*\\d)' : '(.+?)'; }
            return echapper(m);
        }).join('');
        var index = /^[^{]{2}/.test(cle) ? cle.slice(0, 2).toLowerCase() : '*';
        (motifs[index] = motifs[index] || []).push({ re: new RegExp('^' + regex + '$'), noms: noms, en: dico.motifs[fr],
            fixe: cle.replace(/\{\d+#?\}/g, '').length });
    });
    // Les motifs les plus précis (le plus de texte fixe) sont essayés d'abord.
    Object.keys(motifs).forEach(function (k) { motifs[k].sort(function (x, y) { return y.fixe - x.fixe; }); });

    var MOIS = { 'janvier': 'January', 'février': 'February', 'mars': 'March', 'avril': 'April', 'mai': 'May',
        'juin': 'June', 'juillet': 'July', 'août': 'August', 'septembre': 'September', 'octobre': 'October',
        'novembre': 'November', 'décembre': 'December', 'janv.': 'Jan.', 'févr.': 'Feb.', 'avr.': 'Apr.',
        'juil.': 'Jul.', 'sept.': 'Sept.', 'oct.': 'Oct.', 'nov.': 'Nov.', 'déc.': 'Dec.' };
    var JOURS = { 'lundi': 'Monday', 'mardi': 'Tuesday', 'mercredi': 'Wednesday', 'jeudi': 'Thursday',
        'vendredi': 'Friday', 'samedi': 'Saturday', 'dimanche': 'Sunday' };
    var RE_MOIS = /(^|[^\d])(\d{1,2})(?:er)?\s+(janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre|janv\.|févr\.|avr\.|juil\.|sept\.|oct\.|nov\.|déc\.)(?=\s|$|[,.;)·])/gi;
    var RE_JOURS = /(^|[^\p{L}])(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)(?=\s+\d)/giu;
    var RE_HEURE = /(\d{4}|\d{1,2}\s+\p{Lu}[\p{L}.]+)\s+à\s+(\d{1,2}[:h]\d{2})/gu;
    var RE_FRANCAIS = /[À-ÿœ’«»]|(^|[^\p{L}])(le|la|les|de|des|du|un|une|et|ou|en|au|aux|ton|ta|tes|votre|vos|pour|par|sur|avec|dans|pas|est|aucun|aucune|il|elle|jours?)(?=$|[^\p{L}])/iu;
    var RE_SEPARATEURS = /(\s+·\s*|\s*·\s+|\s+[-–—]\s+|\s*:\s+|^:\s*|\s*\(\s*|\s*\)\s*|…$)/u;

    function datesEnAnglais(t) {
        return t.replace(RE_MOIS, function (_, avant, j, m) { return avant + j + ' ' + MOIS[m.toLowerCase()]; })
            .replace(RE_JOURS, function (_, avant, j) { return avant + JOURS[j.toLowerCase()]; })
            .replace(RE_HEURE, '$1 at $2');
    }

    function exactOuMotif(cle) {
        if (a.call(textes, cle)) { return textes[cle]; }
        var candidats = (motifs[cle.slice(0, 2).toLowerCase()] || []).concat(motifs['*'] || []);
        for (var i = 0; i < candidats.length; i++) {
            var m = candidats[i].re.exec(cle);
            if (m) {
                var valeurs = {};
                candidats[i].noms.forEach(function (nom, j) { valeurs[nom] = m[j + 1]; });
                var traduit = candidats[i].en.replace(/\{(\d+)\}/g, function (_, n) {
                    var v = valeurs[n] || '';
                    if (a.call(textes, v)) { return textes[v]; }
                    if (a.call(textes, v.toLowerCase())) { return textes[v.toLowerCase()]; }
                    return datesEnAnglais(v);
                });
                if (traduit !== cle) { return traduit; }
            }
        }
        return null;
    }

    function simple(cle) {
        var t = exactOuMotif(cle);
        if (t !== null) { return t; }
        var d = datesEnAnglais(cle);
        if (d !== cle) {
            t = exactOuMotif(d);
            return t !== null ? t : (RE_FRANCAIS.test(d) ? null : d);
        }
        return null;
    }

    function morceaux(cle) {
        var parts = cle.split(RE_SEPARATEURS);
        if (parts.length < 2) { return null; }
        var traduits = 0;
        for (var i = 0; i < parts.length; i++) {
            if (i % 2 === 1) { parts[i] = /^\s+:\s+$/.test(parts[i]) ? ': ' : parts[i]; continue; }
            if (!parts[i] || !/\p{L}/u.test(parts[i])) { continue; }
            var t = simple(parts[i].trim());
            if (t !== null) { parts[i] = t; traduits++; }
        }
        return traduits > 0 ? parts.join('') : null;
    }

    var cache = new Map();
    function traduire(texte) {
        var cle = normaliser(texte);
        if (!cle || !/\p{L}/u.test(cle)) { return null; }
        if (cache.has(cle)) { return cache.get(cle); }
        var t = simple(cle);
        if (t === null) { t = morceaux(cle); }
        if (cache.size > 5000) { cache.clear(); }
        cache.set(cle, t);
        return t;
    }

    function garderEspaces(original, traduit) {
        return original.match(/^\s*/)[0] + traduit + original.match(/\s*$/)[0];
    }

    var EXCLUS = /^(SCRIPT|STYLE|TEXTAREA|NOSCRIPT|CODE|PRE)$/;
    var ATTRIBUTS = ['placeholder', 'title', 'alt', 'aria-label', 'label', 'data-confirm', 'data-message',
        'data-title', 'data-titre', 'data-texte', 'data-tooltip', 'data-bs-original-title'];

    function exclu(el) {
        for (; el && el.nodeType === 1; el = el.parentElement) {
            if (EXCLUS.test(el.tagName) || el.isContentEditable || el.hasAttribute('data-no-translate')
                || el.getAttribute('translate') === 'no') { return true; }
        }
        return false;
    }

    function traduireNoeudTexte(n) {
        if (!n.nodeValue || !/\p{L}/u.test(n.nodeValue) || exclu(n.parentElement)) { return; }
        var t = traduire(n.nodeValue);
        if (t === null) { return; }
        var parent = n.parentElement;
        // <option> sans value : le formulaire doit continuer d'envoyer le texte français.
        if (parent && parent.tagName === 'OPTION' && !parent.hasAttribute('value')) {
            parent.setAttribute('value', normaliser(n.nodeValue));
        }
        var nouveau = garderEspaces(n.nodeValue, t);
        if (nouveau !== n.nodeValue) { n.nodeValue = nouveau; }
    }

    function traduireAttributs(el) {
        if (exclu(el)) { return; }
        var liste = ATTRIBUTS;
        if (el.tagName === 'INPUT' && /^(submit|button|reset)$/i.test(el.type)) { liste = liste.concat('value'); }
        liste.forEach(function (nom) {
            var v = el.getAttribute(nom);
            if (v && /\p{L}/u.test(v)) {
                var t = traduire(v);
                if (t !== null && t !== v) { el.setAttribute(nom, t); }
            }
        });
    }

    function parcourir(racine) {
        if (!racine) { return; }
        if (racine.nodeType === 3) { traduireNoeudTexte(racine); return; }
        if (racine.nodeType !== 1 && racine.nodeType !== 11) { return; }
        if (racine.nodeType === 1) { traduireAttributs(racine); }
        var marcheur = document.createTreeWalker(racine, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
        var n;
        while ((n = marcheur.nextNode())) {
            if (n.nodeType === 3) { traduireNoeudTexte(n); } else { traduireAttributs(n); }
        }
    }

    // Fenêtres du navigateur
    ['alert', 'confirm', 'prompt'].forEach(function (nom) {
        var original = window[nom];
        if (typeof original !== 'function') { return; }
        window[nom] = function (message) {
            var args = Array.prototype.slice.call(arguments);
            if (typeof message === 'string') { args[0] = traduire(message) || message; }
            return original.apply(window, args);
        };
    });

    window.yqTraduire = function (texte) { return traduire(texte) || texte; };

    function demarrer() {
        var titre = traduire(document.title);
        if (titre) { document.title = titre; }
        parcourir(document.body);
        new MutationObserver(function (changements) {
            changements.forEach(function (c) {
                if (c.type === 'characterData') { traduireNoeudTexte(c.target); }
                else if (c.type === 'attributes') { traduireAttributs(c.target); }
                else { c.addedNodes.forEach(parcourir); }
            });
        }).observe(document.body, {
            childList: true, subtree: true, characterData: true,
            attributes: true, attributeFilter: ATTRIBUTS.concat('value')
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', demarrer);
    } else {
        demarrer();
    }
})();
