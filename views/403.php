<?php

/*
 * 403 page, rendered by AccessControl::deny().
 */

require_once __DIR__ . '/partials/helpers.php';

http_response_code(403);

ob_start();

?>
<section class="auth-wrapper" lang="fr">
    <div class="card auth-card" style="border-top-color:var(--danger);max-width:560px;">
        <div class="alert alert-error" role="alert" style="margin-top:0;">
            <strong>Erreur 403 — Accès refusé</strong>
        </div>

        <h1 style="font-size:1.5rem;">Vous n'avez pas les autorisations nécessaires</h1>

        <p class="text-center text-muted">
            Votre profil actuel ne permet pas d'accéder à cette page ou d'effectuer cette action.
        </p>

        <p class="text-center mb-0">
            <a class="btn btn-primary" href="index.php?action=home">Retour à mon espace</a>
        </p>
    </div>
</section>
<?php

$content = ob_get_clean();
$title = '403 · Access denied';

require __DIR__ . '/layout.php';
