<?php

class DemandeModel
{
    private $id;
    private $quantite_kg;
    private $statut;
    private $date_demande;
    private $id_non_vendu;
    private $id_association;
    private $code_retrait;
    private $date_retrait;

    public function __construct($id = null, $quantite_kg = 0, $statut = "en_attente", $date_demande = "", $id_non_vendu = null, $id_association = null, $code_retrait = null, $date_retrait = null)
    {
        $this->id = $id;
        $this->quantite_kg = $quantite_kg;
        $this->statut = $statut;
        $this->date_demande = $date_demande;
        $this->id_non_vendu = $id_non_vendu;
        $this->id_association = $id_association;
        $this->code_retrait = $code_retrait;
        $this->date_retrait = $date_retrait;
    }

    public function getId() { return $this->id; }
    public function getQuantiteKg() { return $this->quantite_kg; }
    public function getStatut() { return $this->statut; }
    public function getDateDemande() { return $this->date_demande; }
    public function getIdNonVendu() { return $this->id_non_vendu; }
    public function getIdAssociation() { return $this->id_association; }
    public function getCodeRetrait() { return $this->code_retrait; }
    public function getDateRetrait() { return $this->date_retrait; }

    public function setQuantiteKg($quantite_kg) { $this->quantite_kg = $quantite_kg; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setCodeRetrait($code_retrait) { $this->code_retrait = $code_retrait; }
    public function setDateRetrait($date_retrait) { $this->date_retrait = $date_retrait; }
}
