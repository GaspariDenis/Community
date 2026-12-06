<?php
class ItemDB{
    public int $id;
    public string $name;
    public string $tagline;
    public bool $is_active;
    public int $quality;
    public string $description;
    public string $image_url;
    public ?int $recharge;
}
?>