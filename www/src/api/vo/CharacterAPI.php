<?php
    class CharacterAPI{
        public int $id;
        public string $name;
        public string $description;
        public bool $is_tainted;
        public string $image_url;

        public function __construct($id, $name, $description, bool $is_tainted, string $image_url){
            $this->id = $id;
            $this->name = $name;
            $this->description = $description;
            $this->is_tainted = $is_tainted;
            $this->image_url = $image_url;
        }
    }
?>