<?php
    class Character{
        public string $name;
        public string $description;
        public bool $is_tainted;
        public string $image_url;

        public function __construct($name, $description, bool $is_tainted, string $image_url){
            $this->name = $name;
            $this->description = $description;
            $this->is_tainted = $is_tainted;
            $this->image_url = $image_url;
        }
    }
?>