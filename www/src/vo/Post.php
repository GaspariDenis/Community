<?php

class Post {

    public $titolo;
    public $descrizione;
    public $id;
    public ?Run $run;

    public function __construct($id, $title, $desc, ?Run $run = null) {
        $this->id = $id;
        $this->titolo = $title;
        $this->descrizione = $desc;
        $this->run = $run;
    }
}

?>