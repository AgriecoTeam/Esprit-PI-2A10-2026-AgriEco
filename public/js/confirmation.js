/**
 * confirmation.js : fenêtre de confirmation avant toute suppression (pas d'alert()).
 * Utilisation : <form class="js-confirm" data-confirm="Voulez-vous vraiment supprimer ... ?">
 * Attributs facultatifs : data-confirm-titre="..." et data-confirm-bouton="...".
 * Fichier séparé, car la sécurité CSP du projet interdit le JavaScript écrit dans le HTML.
 * Le style est dans public/css/dons.css (classes .confirm-...).
 */
document.addEventListener('DOMContentLoaded', function () {

    /** Crée la fenêtre et renvoie ses éléments */
    function creerFenetre(message, texteTitre, texteBouton) {
        const fond = document.createElement('div');
        fond.className = 'confirm-fond';

        const boite = document.createElement('div');
        boite.className = 'confirm-boite';
        boite.setAttribute('role', 'dialog');
        boite.setAttribute('aria-modal', 'true');

        const icone = document.createElement('div');
        icone.className = 'confirm-icone';
        icone.textContent = '!';

        const titre = document.createElement('h3');
        titre.className = 'confirm-titre';
        titre.textContent = texteTitre || 'Confirmer la suppression';

        const texte = document.createElement('p');
        texte.className = 'confirm-texte';
        texte.textContent = message;          // textContent : jamais de HTML injecté

        const actions = document.createElement('div');
        actions.className = 'confirm-actions';

        const non = document.createElement('button');
        non.type = 'button';
        non.className = 'btn btn-secondaire';
        non.textContent = 'Annuler';

        const oui = document.createElement('button');
        oui.type = 'button';
        oui.className = 'btn btn-danger';
        oui.textContent = texteBouton || 'Oui, supprimer';

        actions.append(non, oui);
        boite.append(icone, titre, texte, actions);
        fond.appendChild(boite);
        document.body.appendChild(fond);
        non.focus();                          // par sécurité, le focus est sur « Annuler »
        return { fond: fond, oui: oui, non: non };
    }

    document.querySelectorAll('form.js-confirm').forEach(function (formulaire) {
        formulaire.addEventListener('submit', function (evenement) {
            evenement.preventDefault();       // on bloque l'envoi tant que l'utilisateur n'a pas répondu

            const fenetre = creerFenetre(
                formulaire.dataset.confirm || 'Voulez-vous vraiment supprimer cet élément ?',
                formulaire.dataset.confirmTitre,
                formulaire.dataset.confirmBouton
            );

            function fermer() {
                fenetre.fond.remove();
                document.removeEventListener('keydown', touche);
            }
            function touche(e) {
                if (e.key === 'Escape') { fermer(); }   // Échap = Annuler
            }

            fenetre.non.addEventListener('click', fermer);
            fenetre.fond.addEventListener('click', function (e) {
                if (e.target === fenetre.fond) { fermer(); }   // clic à côté = Annuler
            });
            document.addEventListener('keydown', touche);

            fenetre.oui.addEventListener('click', function () {
                fermer();
                formulaire.submit();          // Oui : envoi réel (submit() ne relance pas l'événement)
            });
        });
    });
});
