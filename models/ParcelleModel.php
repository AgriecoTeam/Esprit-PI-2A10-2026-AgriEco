

<?php

class ParcelleModel
{
    private $id_parc;
    private $id_exp;
    private $taille_parc;
    private $content_parc;
    private $rating_parc;

    public function __construct(
        $id_parc = null,
        $id_exp = null,
        $taille_parc = null,
        $content_parc = "",
        $rating_parc = ""
    ) {
        $this->id_parc = $id_parc;
        $this->id_exp = $id_exp;
        $this->taille_parc = $taille_parc;
        $this->content_parc = $content_parc;
        $this->rating_parc = $rating_parc;
    }

    public function getIdParc()
    {
        return $this->id_parc;
    }

    public function getIdExp()
    {
        return $this->id_exp;
    }

    public function getTailleParc()
    {
        return $this->taille_parc;
    }

    public function getContentParc()
    {
        return $this->content_parc;
    }

    public function getRating()
    {
        return $this->rating_parc;
    }

    public function setIdParc($id_parc)
    {
        $this->id_parc = $id_parc;
    }

    public function setIdExp($id_exp)
    {
        $this->id_exp = $id_exp;
    }

    public function setTailleParc($taille_parc)
    {
        $this->taille_parc = $taille_parc;
    }

    public function setContentParc($content_parc)
    {
        $this->content_parc = $content_parc;
    }

    public function setRating($rating_parc)
    {
        $this->rating_parc = $rating_parc;
    }

    public static function fromArray($data)
    {
        return new ParcelleModel(
            $data['id_parc'] ?? null,
            $data['id_exp'] ?? null,
            $data['taille_parc'] ?? null,
            $data['content_parc'] ?? '',
            $data['rating_parc'] ?? ''
        );
    }
}

