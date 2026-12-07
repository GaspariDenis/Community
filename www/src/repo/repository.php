<?php
    include_once __DIR__ . "/config.php";
    include_once Database;
    include_once IsaacApi;

    class Repository{
        private Database $db;
        private IsaacApi $api;

        private static ?Repository $instance = null;

        private function __construct() {
            $this->db = Database::getInstance();
            $this->api = new IsaacApi();
        }

        public static function getInstance(): Repository {
            if (self::$instance === null) {
                self::$instance = new Repository();
            }
            return self::$instance;
        }

        //ITEM

        public function searchItems(string $query, int $limit = 10): array {
            return $this->api->searchItems($query, $limit);
        }


        public function getItemByName(string $name): ?ItemDB {
            $item = $this->db->getItem($name);
            if($item == null){
                $item = $this->api->getItemDetails($name);
                if($item == null) return null;
                $item = $this->mapItemApiToDb($item);
                $this->db->insertItem($item);
            }
            return $item;
        }

        public function getItemById(int $id): ?ItemDB {
            $item = $this->db->getItemById($id);
            if($item == null) return null;
            return $item;
        }

        //CHARACTER

        public function searchCharacters(string $query, int $limit = 10): array {
            return $this->api->searchCharacters($query, $limit);
        }

        public function getCharacterByName(string $name): ?CharacterDB {
            $character = $this->db->getCharacter($name);
            if($character == null){
                $character = $this->api->getCharacterDetails($name);
                if($character == null) return null;
                $character = $this->mapCharacterApiToDb($character);
                $this->db->insertCharacter($character);
            }
            return $character;
        }

        public function getCharacterById(int $id): ?CharacterDB {
            $character = $this->db->getCharacterById($id);
            if($character == null) return null;
            return $character;
        }

        //POST

        public function getPosts(): array {
            $posts = $this->db->getPosts();
            $out = [];
            foreach ($posts as $post) {
                $out[] = new Post(
                        $post->id,
                        $post->titolo,
                        $post->descrizione,
                        $this->mapRunDbToVo($post->run)
                    );

            }
            return $out;
        }

        public function getPostById(int $id): ?Post {
            $post = $this->db->getPost($id);
            if($post == null) return null;
            return new Post(
                $post->id,
                $post->titolo,
                $post->descrizione,
                $this->mapRunDbToVo($post->run)
            );
        }

        public function searchPosts(string $query): array {
            $posts = $this->db->searchPosts($query);
            $out = [];
            foreach ($posts as $post) {
                $out[] = new Post(
                    $post->id,
                    $post->titolo,
                    $post->descrizione,
                    $this->mapRunDbToVo($post->run)
                );
            }
            return $out;
        }

        public function createPost(
            string $titolo, 
            string $descrizione, 
            ?string $characterName = null, 
            array $itemNames = [], 
            ?string $seed = null): void {
            $ins = new PostDB();
            $ins->titolo = $titolo;
            $ins->descrizione = $descrizione;
            if($characterName != null){
                $ins->run = new RunDB();
                $ins->run->seed = $seed;
                $ins->run->character = $characterName ? $this->getCharacterByName($characterName) : null;
                $ins->run->items = [];
                foreach ($itemNames as $itemName) {
                    $ins->run->items[] = $this->getItemByName($itemName);
                }
            }
            $this->db->insertPost($ins);
        }

        public function updatePost(
            int $postId, 
            string $titolo, 
            string $descrizione, 
            ?string $characterName = null, 
            array $itemNames = [], 
            ?string $seed = null): void 
            {
            $upd = new PostDB();
            $upd->id = $postId;
            $upd->titolo = $titolo;
            $upd->descrizione = $descrizione;
            if($characterName != null){
                $upd->run = new RunDB();
                $upd->run->seed = $seed;
                $upd->run->character = $characterName ? $this->getCharacterByName($characterName) : null;
                $upd->run->items = [];
                foreach ($itemNames as $itemName) {
                    $upd->run->items[] = $this->getItemByName($itemName);
                }
            }
            $this->db->updatePost($upd);
        }

        public function deletePost(int $id): void {
            $this->db->deletePost($id);
        }

        //private utils
        private function mapItemApiToDb(ItemAPI $item): ItemDB {
            $out = new ItemDB();
            $out->id = $item->id;
            $out->name = $item->name;
            $out->tagline = $item->tagline;
            $out->is_active = $item->is_active;
            $out->quality = $item->quality;
            $out->description = $item->description;
            $out->image_url = $item->image_url;
            $out->recharge = $item->recharge;
            return $out;
        }

        private function mapCharacterApiToDb(CharacterAPI $character): CharacterDB {
            $out = new CharacterDB();
            $out->id = $character->id;
            $out->name = $character->name;
            $out->description = $character->description;
            $out->is_tainted = $character->is_tainted;
            $out->image_url = $character->image_url;
            return $out;
        }

        private function mapRunDbToVo(?RunDB $run): ?Run {
            if ($run === null) {
                return null;
            }

            $characterVo = new Character(
                $run->character->id,
                $run->character->name,
                $run->character->description,
                $run->character->is_tainted,
                $run->character->image_url
            );

            $itemsVo = [];
            foreach ($run->items as $item) {
                $itemsVo[] = new Item(
                    $item->id,
                    $item->name,
                    $item->tagline,
                    $item->is_active,
                    $item->quality,
                    $item->description,
                    $item->image_url,
                    $item->recharge
                );
            }

            return new Run(
                $run->seed ?? "none",
                $characterVo,
                $itemsVo
            );
        }   

    }
?>