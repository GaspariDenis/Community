<?php
include_once __DIR__ ."/config.php";
include_once RunDB;

class PostDB {

    public string $titolo;
    public string $descrizione;
    public int $id;
    public ?RunDB $run = null;
    public string $userId;
}

?>