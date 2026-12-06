<?php
    include_once __DIR__ . "/config.php";
    include_once ItemDB;
    include_once CharacterDB;

    class RunDB{
        public int $id;
        public ?string $seed;
        public string $character_id;
        public CharacterDB $character;
        public array $items = []; 
    }
?>