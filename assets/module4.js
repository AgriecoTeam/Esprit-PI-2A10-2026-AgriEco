document.addEventListener('DOMContentLoaded', function () {
    // 1. Ajout / suppression dynamique de lignes de produits chimiques
    const addBtn = document.getElementById('add-chemical');
    const linesContainer = document.getElementById('chemical-lines');
    if (addBtn && linesContainer) {
        addBtn.addEventListener('click', function () {
            const first = linesContainer.querySelector('.chemical-line');
            if (!first) return;
            const clone = first.cloneNode(true);
            clone.querySelectorAll('select, input').forEach(function (field) {
                field.value = '';
                field.classList.remove('is-invalid');
            });
            const removeBtn = clone.querySelector('.remove-chemical');
            if (removeBtn) {
                removeBtn.style.display = 'inline-block';
            }
            linesContainer.appendChild(clone);
        });

        linesContainer.addEventListener('click', function (e) {
            if (e.target && e.target.classList.contains('remove-chemical')) {
                const lines = linesContainer.querySelectorAll('.chemical-line');
                if (lines.length > 1) {
                    e.target.closest('.chemical-line').remove();
                }
            }
        });
    }

    // 2. Pré-remplissage automatique si une parcelle existante (module Leith) est choisie
    const parcelleSelect = document.getElementById('parcelle_id_select');
    if (parcelleSelect) {
        parcelleSelect.addEventListener('change', function () {
            const opt = parcelleSelect.options[parcelleSelect.selectedIndex];
            if (!opt || !opt.value) return;
            const labelInput = document.getElementById('parcelle_libelle');
            const surfaceInput = document.getElementById('surface_ha');
            if (labelInput && opt.dataset.label) {
                labelInput.value = opt.dataset.label;
            }
            if (surfaceInput && opt.dataset.surface) {
                surfaceInput.value = opt.dataset.surface;
            }
        });
    }

    // 3. Contrôle de saisie JS (critère 2.1 : validation JS + PHP)
    function showClientError(form, messages) {
        let box = form.querySelector('.js-validation-errors');
        if (!box) {
            box = document.createElement('div');
            box.className = 'alert alert-error js-validation-errors';
            box.setAttribute('role', 'alert');
            form.prepend(box);
        }
        box.innerHTML = '<ul>' + messages.map(function (m) {
            return '<li>' + m + '</li>';
        }).join('') + '</ul>';
    }

    function clearClientError(form) {
        const box = form.querySelector('.js-validation-errors');
        if (box) box.remove();
        form.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
        });
    }

    // Validation formulaire Déclaration Produit Chimique
    const declForm = document.getElementById('declaration-form');
    if (declForm) {
        declForm.addEventListener('submit', function (e) {
            clearClientError(declForm);
            const errors = [];
            const prodAgri = declForm.querySelector('[name="nom_produit_agricole"]');
            const parcelle = declForm.querySelector('[name="parcelle_libelle"]');
            const surface = declForm.querySelector('[name="surface_ha"]');
            const dateDecl = declForm.querySelector('[name="date_declaration"]');

            if (!prodAgri || prodAgri.value.trim().length < 2) {
                errors.push("Veuillez saisir le nom de l'aliment / récolte (min. 2 caractères).");
                if (prodAgri) prodAgri.classList.add('is-invalid');
            }
            if (!parcelle || parcelle.value.trim().length < 2) {
                errors.push("Veuillez indiquer la parcelle concernée.");
                if (parcelle) parcelle.classList.add('is-invalid');
            }
            const surfVal = surface ? parseFloat(surface.value.replace(',', '.')) : NaN;
            if (isNaN(surfVal) || surfVal <= 0) {
                errors.push("La surface en hectares doit être strictement supérieure à 0.");
                if (surface) surface.classList.add('is-invalid');
            }
            const today = new Date().toISOString().split('T')[0];
            if (!dateDecl || !dateDecl.value || dateDecl.value > today) {
                errors.push("La date de déclaration est obligatoire et ne peut pas être dans le futur.");
                if (dateDecl) dateDecl.classList.add('is-invalid');
            }

            const selects = declForm.querySelectorAll('select[name="produit_id[]"]');
            const qtys = declForm.querySelectorAll('input[name="quantite[]"]');
            let validLineCount = 0;
            selects.forEach(function (sel, idx) {
                const qInput = qtys[idx];
                const qVal = qInput ? parseFloat(qInput.value.replace(',', '.')) : NaN;
                if (!sel.value) {
                    errors.push("Ligne " + (idx + 1) + " : choisissez un produit chimique.");
                    sel.classList.add('is-invalid');
                } else if (isNaN(qVal) || qVal <= 0) {
                    errors.push("Ligne " + (idx + 1) + " : la quantité doit être supérieure à 0.");
                    if (qInput) qInput.classList.add('is-invalid');
                } else {
                    validLineCount++;
                }
            });

            if (validLineCount === 0 && errors.length === 0) {
                errors.push("Ajoutez au moins un produit chimique avec une quantité valide.");
            }

            if (errors.length > 0) {
                e.preventDefault();
                showClientError(declForm, errors);
            }
        });
    }

    // Validation formulaire TraitementProduit (Méthode de culture)
    const methodForm = document.getElementById('methode-form');
    if (methodForm) {
        methodForm.addEventListener('submit', function (e) {
            clearClientError(methodForm);
            const errors = [];
            const parcelle = methodForm.querySelector('[name="parcelle_libelle"]');
            const nom = methodForm.querySelector('[name="nom_methode"]');
            const duree = methodForm.querySelector('[name="duree_developpement_jours"]');
            const debut = methodForm.querySelector('[name="date_debut"]');
            const fin = methodForm.querySelector('[name="date_fin"]');

            if (!parcelle || parcelle.value.trim().length < 2) {
                errors.push("Veuillez préciser la parcelle.");
                if (parcelle) parcelle.classList.add('is-invalid');
            }
            if (!nom || nom.value.trim().length < 2) {
                errors.push("Le nom de la méthode de culture doit contenir au moins 2 caractères.");
                if (nom) nom.classList.add('is-invalid');
            }
            if (duree && duree.value.trim() !== '') {
                const dVal = Number(duree.value);
                if (!Number.isInteger(dVal) || dVal < 1 || dVal > 3650) {
                    errors.push("La durée de développement doit être un entier entre 1 et 3650 jours.");
                    duree.classList.add('is-invalid');
                }
            }
            if (debut && fin && debut.value && fin.value && fin.value < debut.value) {
                errors.push("La date de fin doit être postérieure ou égale à la date de début.");
                fin.classList.add('is-invalid');
            }

            if (errors.length > 0) {
                e.preventDefault();
                showClientError(methodForm, errors);
            }
        });
    }

    // Validation formulaire Catalogue Produit Chimique (Admin)
    const prodForm = document.getElementById('produit-chimique-form');
    if (prodForm) {
        prodForm.addEventListener('submit', function (e) {
            clearClientError(prodForm);
            const errors = [];
            const nom = prodForm.querySelector('[name="nom"]');
            const coef = prodForm.querySelector('[name="coefficient_toxicite"]');

            if (!nom || nom.value.trim().length < 2) {
                errors.push("Le nom du produit chimique doit contenir au moins 2 caractères.");
                if (nom) nom.classList.add('is-invalid');
            }
            const cVal = coef ? parseFloat(coef.value.replace(',', '.')) : NaN;
            if (isNaN(cVal) || cVal < 0) {
                errors.push("Le coefficient de toxicité doit être un nombre positif ou nul.");
                if (coef) coef.classList.add('is-invalid');
            }

            if (errors.length > 0) {
                e.preventDefault();
                showClientError(prodForm, errors);
            }
        });
    }
});

// Confirmations (compatible avec la CSP : pas de JS inline)
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form && form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
    }
});
