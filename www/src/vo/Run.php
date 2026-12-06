<?php
    include_once __DIR__ ."/Character.php";

    class Run{
        public ?string $seed;
        public Character $character;
        public array $items;
        
        public function __construct(string $seed, Character $character, array $items = []){
            $this->seed = $seed;
            $this->character = $character;
            $this->items = $items;
        }
    }
?>