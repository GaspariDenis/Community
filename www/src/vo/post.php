<?php

class Post {

    public $titolo;
    public $descrizione;
    public $id;

    public function __construct($id, $title, $desc) {
        $this->id = $id;
        $this->titolo = $title;
        $this->descrizione = $desc;
    }
}

?>