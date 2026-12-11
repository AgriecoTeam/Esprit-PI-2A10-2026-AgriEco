<?php

class NonVenduModel
{
    private $id;
    private $produit;
    private $quantite_kg;
    private $date_limite;
    private $statut;
    private $id_agriculteur;
    private $image;
    private $alerte_envoyee;
    private $latitude;
    private $longitude;

    public function __construct($id = null, $produit = "", $quantite_kg = 0, $date_limite = "", $statut = "disponible", $id_agriculteur = null, $image = null, $alerte_envoyee = 0, $latitude = null, $longitude = null)
    {
        $this->id = $id;
        $this->produit = $produit;
        $this->quantite_kg = $quantite_kg;
        $this->date_limite = $date_limite;
        $this->statut = $statut;
        $this->id_agriculteur = $id_agriculteur;
        $this->image = $image;
        $this->alerte_envoyee = $alerte_envoyee;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getId() { return $this->id; }
    public function getProduit() { return $this->produit; }
    public function getQuantiteKg() { return $this->quantite_kg; }
    public function getDateLimite() { return $this->date_limite; }
    public function getStatut() { return $this->statut; }
    public function getIdAgriculteur() { return $this->id_agriculteur; }
    public function getImage() { return $this->image; }
    public function getAlerteEnvoyee() { return $this->alerte_envoyee; }
    public function getLatitude() { return $this->latitude; }
    public function getLongitude() { return $this->longitude; }

    public function setProduit($produit) { $this->produit = $produit; }
    public function setQuantiteKg($quantite_kg) { $this->quantite_kg = $quantite_kg; }
    public function setDateLimite($date_limite) { $this->date_limite = $date_limite; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setImage($image) { $this->image = $image; }
    public function setAlerteEnvoyee($alerte_envoyee) { $this->alerte_envoyee = $alerte_envoyee; }
    public function setLatitude($latitude) { $this->latitude = $latitude; }
    public function setLongitude($longitude) { $this->longitude = $longitude; }
}
