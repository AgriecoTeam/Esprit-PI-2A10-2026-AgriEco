<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Module4Model.php';

class Module4Controller
{
    private Module4Model $model;

    public function __construct()
    {
        $this->model = new Module4Model();
    }

    public function availableParcelles(?int $farmerId = null): array
    {
        return $this->model->listAvailableParcelles($farmerId);
    }

    public function methodes(?int $farmerId = null): array
    {
        return $this->model->listMethodes($farmerId);
    }

    public function saveMethod(array $post, ?int $id, int $userId, bool $admin): array
    {
        $errors = [];
        $name = trim((string) ($post['nom_methode'] ?? ''));
        $parcel = trim((string) ($post['parcelle_libelle'] ?? ''));
        $parcelIdRaw = trim((string) ($post['parcelle_id'] ?? ''));
        $duration = trim((string) ($post['duree_developpement_jours'] ?? ''));
        $start = trim((string) ($post['date_debut'] ?? ''));
        $end = trim((string) ($post['date_fin'] ?? ''));

        $parcelId = ($parcelIdRaw !== '' && ctype_digit($parcelIdRaw)) ? (int) $parcelIdRaw : null;
        if ($parcelId !== null) {
            $linkedParcel = $this->model->findParcelleById($parcelId);
            if ($linkedParcel !== null && $parcel === '') {
                $parcel = 'Parcelle #' . $linkedParcel['id_parc'] . ' (' . $linkedParcel['content_parc'] . ' - ' . $linkedParcel['taille_parc'] . ' ha)';
            }
        }

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = "Le nom de la méthode doit contenir entre 2 et 120 caractères.";
        }
        if ($parcel === '' || mb_strlen($parcel) > 150) {
            $errors[] = "Indiquez la parcelle concernée.";
        }
        if ($duration !== '' && (!ctype_digit($duration) || (int) $duration < 1 || (int) $duration > 3650)) {
            $errors[] = "La durée de développement doit être comprise entre 1 et 3650 jours.";
        }
        if ($start !== '' && !$this->validDate($start)) {
            $errors[] = "Date de début invalide.";
        }
        if ($end !== '' && !$this->validDate($end)) {
            $errors[] = "Date de fin invalide.";
        }
        if ($start !== '' && $end !== '' && $end < $start) {
            $errors[] = "La date de fin doit être postérieure ou égale à la date de début.";
        }
        if ($errors !== []) {
            return $errors;
        }

        $existing = $id ? $this->model->findMethod($id) : null;
        if ($id && !$existing) {
            return ["Méthode introuvable."];
        }
        if ($id && !$admin && (int) $existing['id_agriculteur'] !== $userId) {
            return ["Accès refusé."];
        }

        $owner = $admin
            ? (int) ($post['id_agriculteur'] ?? ($existing['id_agriculteur'] ?? 0))
            : $userId;
        if ($owner <= 0) {
            return ["Sélectionnez un ID agriculteur valide."];
        }

        $this->model->saveMethod([
            'id_agriculteur'            => $owner,
            'parcelle_id'               => $parcelId,
            'parcelle_libelle'          => $parcel,
            'nom_methode'               => $name,
            'description'               => trim((string) ($post['description'] ?? '')),
            'frequence_arrosage'        => trim((string) ($post['frequence_arrosage'] ?? '')),
            'duree_developpement_jours' => $duration !== '' ? (int) $duration : null,
            'periode_culture'           => trim((string) ($post['periode_culture'] ?? '')),
            'date_debut'                => $start !== '' ? $start : null,
            'date_fin'                  => $end !== '' ? $end : null,
        ], $id, $admin ? null : $userId);

        return [];
    }

    public function deleteMethod(int $id, int $userId, bool $admin): bool
    {
        return $this->model->deleteMethod($id, $admin ? null : $userId);
    }

    public function products(bool $activeOnly = false): array
    {
        return $this->model->listProducts($activeOnly);
    }

    public function findProduct(int $id): ?array
    {
        return $this->model->findProduct($id);
    }

    public function declarations(?int $farmerId = null, bool $prioritizeBestGrade = false, bool $validatedOnly = false): array
    {
        return $this->model->listDeclarations($farmerId, $prioritizeBestGrade, $validatedOnly);
    }

    public function saveProduct(array $post, ?int $id = null): array
    {
        $nom = trim((string) ($post['nom'] ?? ''));
        $type = (string) ($post['type'] ?? '');
        $unite = (string) ($post['unite'] ?? '');
        $coef = str_replace(',', '.', trim((string) ($post['coefficient_toxicite'] ?? '')));

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            return ["Nom de produit invalide (2 à 100 caractères)."];
        }
        if (!in_array($type, ['engrais', 'pesticide', 'fongicide', 'herbicide', 'insecticide', 'autre'], true)) {
            return ["Type de produit invalide."];
        }
        if (!in_array($unite, ['kg', 'g', 'L', 'mL', 'unite'], true)) {
            return ["Unité invalide."];
        }
        if (!is_numeric($coef) || (float) $coef < 0 || (float) $coef > 100000) {
            return ["Coefficient de toxicité invalide (doit être >= 0)."];
        }

        try {
            $this->model->saveProduct([
                'nom'                  => $nom,
                'type'                 => $type,
                'coefficient_toxicite' => (float) $coef,
                'unite'                => $unite,
                'actif'                => isset($post['actif']) ? 1 : 0,
            ], $id);
        } catch (PDOException $e) {
            return ["Ce nom de produit chimique existe déjà."];
        }

        return [];
    }

    public function deleteProduct(int $id): bool
    {
        return $this->model->deleteProduct($id);
    }

    public function createDeclaration(array $post, int $farmerId, array $files): array
    {
        $parcel = trim((string) ($post['parcelle_libelle'] ?? ''));
        $prodAgri = trim((string) ($post['nom_produit_agricole'] ?? ''));
        $surface = str_replace(',', '.', trim((string) ($post['surface_ha'] ?? '')));
        $date = (string) ($post['date_declaration'] ?? '');
        $ids = $post['produit_id'] ?? [];
        $qtys = $post['quantite'] ?? [];
        $parcelIdRaw = trim((string) ($post['parcelle_id'] ?? ''));
        $parcelId = ($parcelIdRaw !== '' && ctype_digit($parcelIdRaw)) ? (int) $parcelIdRaw : null;

        if ($parcelId !== null) {
            $linkedParcel = $this->model->findParcelleById($parcelId);
            if ($linkedParcel !== null) {
                if ($parcel === '') {
                    $parcel = 'Parcelle #' . $linkedParcel['id_parc'] . ' (' . $linkedParcel['content_parc'] . ')';
                }
                if ($surface === '') {
                    $surface = (string) $linkedParcel['taille_parc'];
                }
            }
        }

        if ($prodAgri === '' || mb_strlen($prodAgri) > 120) {
            return ["Indiquez l'aliment / la récolte concernée (ex: Tomates, Olives, Fraises)."];
        }
        if ($parcel === '' || mb_strlen($parcel) > 150) {
            return ["Indiquez la parcelle."];
        }
        if (!is_numeric($surface) || (float) $surface <= 0) {
            return ["La surface doit être strictement supérieure à zéro."];
        }
        if (!$this->validDate($date) || $date > date('Y-m-d')) {
            return ["Date de déclaration invalide ou future."];
        }
        if (!is_array($ids) || !is_array($qtys) || count($ids) < 1 || count($ids) !== count($qtys)) {
            return ["Ajoutez au moins un produit chimique et sa quantité."];
        }

        $items = [];
        foreach ($ids as $i => $pid) {
            $q = str_replace(',', '.', trim((string) ($qtys[$i] ?? '')));
            if (!filter_var($pid, FILTER_VALIDATE_INT) || !is_numeric($q) || (float) $q <= 0) {
                return ["Chaque produit sélectionné doit avoir une quantité positive."];
            }
            $items[] = [
                'produit_id' => (int) $pid,
                'quantite'   => (float) $q,
            ];
        }

        $fileName = null;
        if (($files['justificatif']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $files['justificatif'];
            if ($file['error'] !== UPLOAD_ERR_OK || (int) $file['size'] > 2 * 1024 * 1024 || !is_uploaded_file((string) $file['tmp_name'])) {
                return ["Justificatif invalide ou supérieur à 2 Mo."];
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
            $allowed = [
                'application/pdf' => 'pdf',
                'image/jpeg'      => 'jpg',
                'image/png'       => 'png',
            ];
            if (!isset($allowed[$mime])) {
                return ["Formats acceptés : PDF, JPG, PNG."];
            }
            $dir = __DIR__ . '/../uploads/justificatifs';
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                return ["Impossible de créer le dossier des justificatifs."];
            }
            $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $fileName)) {
                return ["Échec de l'enregistrement du justificatif."];
            }
        }

        $this->model->createDeclaration($farmerId, [
            'parcelle_id'          => $parcelId,
            'parcelle_libelle'     => $parcel,
            'nom_produit_agricole' => $prodAgri,
            'surface_ha'           => (float) $surface,
            'date_declaration'     => $date,
            'justificatif'         => $fileName,
        ], $items);

        return [];
    }

    public function deleteDeclaration(int $id, ?int $farmerId = null): bool
    {
        return $this->model->deleteDeclaration($id, $farmerId);
    }

    public function calculateScore(int $declarationId, int $adminId, array $seuils): bool
    {
        return $this->model->calculateAndValidateScore($declarationId, $adminId, $seuils);
    }

    public function refuseDeclaration(int $declarationId, int $adminId, string $motif): bool
    {
        return $this->model->refuseDeclaration($declarationId, $adminId, $motif);
    }

    private function validDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
