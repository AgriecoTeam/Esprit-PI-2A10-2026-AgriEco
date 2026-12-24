-- À exécuter UNIQUEMENT quand la table `parcelle` de Leith existe dans la base.
-- C'est "la ligne" demandée par le prof : lie traitement_produit à parcelle.
USE agrieco;
ALTER TABLE traitement_produit
  ADD CONSTRAINT fk_traitement_parcelle
  FOREIGN KEY (parcelle_id) REFERENCES parcelle(id_parc) ON DELETE SET NULL;
