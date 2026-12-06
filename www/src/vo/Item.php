<?php
    class Item{
        public string $name;
        public string $tagline;
        public bool $is_active;
        public int $quality;
        public string $description;
        public string $image_url;
        public ?int $recharge;

        public function __construct(
            string $name, 
            string $tagline, 
            bool $is_active, 
            int $quality, 
            string $description, 
            string $image_url, 
            ?int $recharge
        ){
            $this->name = $name;
            $this->tagline = $tagline;
            $this->is_active = $is_active;
            $this->quality = $quality;
            $this->description = $description;
            $this->image_url = $image_url;
            $this->recharge = $recharge;
        }
    }
?>