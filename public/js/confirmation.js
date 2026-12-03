/**
 * confirmation.js : fenêtre de confirmation avant toute suppression (pas d'alert()).
 * Utilisation : <form class="js-confirm" data-confirm="Voulez-vous vraiment supprimer ... ?">
 * Fichier séparé, car la sécurité CSP du projet interdit le JavaScript écrit dans le HTML.
 */
document.addEventListener('DOMContentLoaded', function () {

    /** Crée la fenêtre et renvoie ses éléments */
    function creerFenetre(message) {
        const fond = document.createElement('div');
        fond.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:1000';

        const boite = document.createElement('div');
        boite.style.cssText = 'background:#fff;padding:24px;border-radius:8px;max-width:420px;text-align:center';

        const texte = document.createElement('p');
        texte.textContent = message;          // textContent : jamais de HTML injecté

        const oui = document.createElement('button');
        oui.textContent = 'Oui, supprimer';
        const non = document.createElement('button');
        non.textContent = 'Non';
        non.style.marginLeft = '12px';

        boite.append(texte, oui, non);
        fond.appendChild(boite);
        document.body.appendChild(fond);
        return { fond: fond, oui: oui, non: non };
    }

    document.querySelectorAll('form.js-confirm').forEach(function (formulaire) {
        formulaire.addEventListener('submit', function (evenement) {
            evenement.preventDefault();       // on bloque l'envoi tant que l'utilisateur n'a pas répondu

            const fenetre = creerFenetre(formulaire.dataset.confirm || 'Voulez-vous vraiment supprimer cet élément ?');

            fenetre.non.addEventListener('click', function () {
                fenetre.fond.remove();        // Non : on ferme, rien n'est envoyé
            });
            fenetre.oui.addEventListener('click', function () {
                fenetre.fond.remove();
                formulaire.submit();          // Oui : envoi réel (submit() ne relance pas l'événement)
            });
        });
    });
});
