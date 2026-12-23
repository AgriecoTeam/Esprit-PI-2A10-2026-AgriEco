<?php

class NotificationModel
{
    private $id;
    private $message;
    private $page;
    private $lue;
    private $id_user;

    public function __construct($id = null, $message = "", $page = "dashboard", $lue = 0, $id_user = null)
    {
        $this->id = $id;
        $this->message = $message;
        $this->page = $page;
        $this->lue = $lue;
        $this->id_user = $id_user;
    }

    public function getId() { return $this->id; }
    public function getMessage() { return $this->message; }
    public function getPage() { return $this->page; }
    public function getLue() { return $this->lue; }
    public function getIdUser() { return $this->id_user; }
}
