<?php
include_once __DIR__ . "/config.php";

class Database {
    private PDO $db;
    private static ?Database $instance = null;
    private function __construct() {
        $this->db = new PDO(
            "mysql:host=db;dbname=scuola;",
            getenv("DB_USER"),
            getenv("DB_PASSWORD")
        );
    }

    public static function getInstance() {
        if(self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getItem(string $itemName) : ?ItemDB {
        $query = "
            select
                id, item_name as name, tagline, (item_type = 'active') as is_active, quality, item_description as description, image_url, max_charges as recharge
            from
                item
            where
                item_name = ?
            limit 1;";
        $statement = $this->db->prepare($query);
        $statement->execute([$itemName]);
        $out = $statement->fetchObject(ItemDB::class);
        return $out ?: null;
    }

    public  function getItemById(int $itemId) : ?ItemDB {
        $query = "
            select
                id, item_name as name, tagline, (item_type = 'active') as is_active, quality, item_description as description, image_url, max_charges as recharge
            from
                item
            where
                id = ?
            limit 1;";
        $statement = $this->db->prepare($query);
        $statement->execute([$itemId]);
        $out = $statement->fetchObject(ItemDB::class);
        return $out ?: null;
    }

    public function insertItem(ItemDB $item): void {
        $query = "insert ignore into item (id, item_name, tagline, item_type, quality, item_description, image_url, max_charges)
            values (?,?,?,?,?,?,?,?);";
        $statement = $this->db->prepare($query);
        $statement->execute([
            $item->id,
            $item->name,
            $item->tagline,
            $item->is_active ? 'active' : 'passive',
            $item->quality,
            $item->description,
            $item->image_url,
            $item->is_active ? $item->recharge : null
        ]);
    }
    
    public function getCharacter(string $name): ?CharacterDB {
        $query = "
            select 
                id,
                character_name AS name,
                character_description AS description,
                is_tainted,
                image_url
            from `character`
            where character_name = ?
            limit 1;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$name]);
        $out = $statement->fetchObject(CharacterDB::class);
        return $out ?: null;
    }

    public function getCharacterById(int $id): ?CharacterDB {
        $query = "
            select 
                id,
                character_name AS name,
                character_description AS description,
                is_tainted,
                image_url
            from `character`
            where id = ?
            limit 1;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$id]);
        $out = $statement->fetchObject(CharacterDB::class);
        return $out ?: null;
    }

    public function insertCharacter(CharacterDB $character): void {
        $query = "insert ignore into `character` 
                (id, character_name, is_tainted, character_description, image_url) 
                values (?, ?, ?, ?, ?);";
        $statement = $this->db->prepare($query);
        $statement->execute([
            $character->id,
            $character->name,
            $character->is_tainted ? 1 : 0,
            $character->description,
            $character->image_url
        ]);
    }

    //RUN

    public function getRun(int $runId) : ?RunDB {
        $query = "
            select id, seed, character_id from run where id = ?;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$runId]);
         $tmp = $statement->fetchObject(RunDB::class);

        if(! $tmp) return null;

        $out = new RunDB();
        $out->id = $tmp->id;
        $out->seed = $tmp->seed;

        //Personaggio
        $query = "
            select 
                id,
                character_name AS name,
                character_description AS description,
                is_tainted,
                image_url
            from `character`
            where id = ?;";
        $statement = $this->db->prepare($query);
        $statement->execute([$tmp->character_id]);
        $out->character = $statement->fetchObject(CharacterDB::class);

        //Oggetti
        $query = "
            select 
                i.id,
                i.item_name as name,
                i.tagline,
                (i.item_type = 'active') as is_active,
                i.quality,
                i.item_description as description,
                i.image_url,
                i.max_charges as recharge
             from run_item ri
             inner join item i on ri.item_id = i.id
             where ri.run_id = ?
             order by ri.acquired_order asc;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$tmp->id]);
        $out->items = $statement->fetchAll(PDO::FETCH_CLASS, ItemDB::class);

        return $out;
    }

    //Post

    public function getPosts() : array {
        $query = "select id, user_id, titolo, body as descrizione, run_id from post";
        $statement = $this->db->prepare($query);
        $statement->execute();
        $tmp = $statement->fetchAll(PDO::FETCH_OBJ);

        $outs = [];
        foreach($tmp as $item) {
            $post = new PostDB();
            $post->id = $item->id;
            $post->userId = $item->user_id;
            $post->titolo = $item->titolo;
            $post->descrizione = $item->descrizione;
            $post->run = ($item->run_id != null) ? $this->getRun($item->run_id) : null;
            $outs[] = $post;
        }
        return $outs;
    }

    public function getMyPosts(string $userId): array {
        $query = "select id, user_id, titolo, body as descrizione, run_id from post where user_id = ?";
        $statement = $this->db->prepare($query);
        $statement->execute([$userId]);
        $tmp = $statement->fetchAll(PDO::FETCH_OBJ);

        $outs = [];
        foreach($tmp as $item) {
            $post = new PostDB();
            $post->id = $item->id;
            $post->userId = $item->user_id;
            $post->titolo = $item->titolo;
            $post->descrizione = $item->descrizione;
            $post->run = ($item->run_id != null) ? $this->getRun($item->run_id) : null;
            $outs[] = $post;
        }
        return $outs;
    }
    

    public function searchPosts(string $search) : array {
        $search = trim($search);
        if($search == "") {
            return $this->getPosts();
        }
        $search = "%" . $search ."%";
        $query = "
            select 
                p.id,
                p.titolo,
                p.body as descrizione,
                p.run_id
            from post p
                left join run r on p.run_id = r.id
                left join `character` c on r.character_id = c.id
                left join run_item ri on r.id = ri.run_id
                left join item i on ri.item_id = i.id
            where
                p.titolo like ? or
                p.body like ? or
                c.character_name like ? or
                i.item_name like ? or
                r.seed like ?;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$search, $search, $search, $search, $search]);
        $items = $statement->fetchAll(PDO::FETCH_OBJ);

        $outs = [];
        foreach($items as $item) {
            $post = new PostDB();
            $post->id = $item->id;
            $post->titolo = $item->titolo;
            $post->descrizione = $item->descrizione;
            $post->run = ($item->run_id != null) ? $this->getRun($item->run_id) : null;
            $outs[] = $post;
        }
        return $outs;
    }

    public function searchMyPosts(string $search, string $userId): array {
        $search = trim($search);
        if($search == "") {
            return $this->getMyPosts($userId);
        }
        $search = "%" . $search ."%";
        $query = "
            select 
                p.id,
                p.titolo,
                p.body as descrizione,
                p.run_id
            from post p
                left join run r on p.run_id = r.id
                left join `character` c on r.character_id = c.id
                left join run_item ri on r.id = ri.run_id
                left join item i on ri.item_id = i.id
            where
                p.user_id = ? and
                (
                p.titolo like ? or
                p.body like ? or
                c.character_name like ? or
                i.item_name like ? or
                r.seed like ?
                );
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$userId, $search, $search, $search, $search, $search]);
        $items = $statement->fetchAll(PDO::FETCH_OBJ);

        $outs = [];
        foreach($items as $item) {
            $post = new PostDB();
            $post->id = $item->id;
            $post->titolo = $item->titolo;
            $post->descrizione = $item->descrizione;
            $post->run = ($item->run_id != null) ? $this->getRun($item->run_id) : null;
            $outs[] = $post;
        }
        return $outs;
    }

    public function getPost(int $id) : ?PostDB {
        $query = "
            select id, user_id, titolo, body as descrizione, run_id from post where id = ?;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$id]);
        $post = $statement->fetch(PDO::FETCH_OBJ);

        if(!$post){
            return null;
        }

        $out = new PostDB();
        $out->id = $post->id;
        $out->userId = $post->user_id;
        $out->titolo = $post->titolo;
        $out->descrizione = $post->descrizione;
        $out->run = ($post->run_id != null) ? $this->getRun($post->run_id) : null;
        return $out;
    }

    public function insertPost(PostDB $post) : void {
        try{
            $this->db->beginTransaction();

        //Prima la run e poi il post
        if($post->run != null){
            $this->insertCharacter($post->run->character);

            $queryRun = "
                insert into run (seed, character_id) values (?, ?);
            ";
            $statementRun = $this->db->prepare($queryRun);
            $statementRun->execute([$post->run->seed, $post->run->character_id ?? $post->run->character->id]);
            $runId = $this->db->lastInsertId();
            $post->run->id = $runId;

            $queryItem = "
                insert into run_item (run_id, item_id, acquired_order) values (?, ?, ?);
            ";

            foreach($post->run->items as $index => $item){
                $this->insertItem($item);
                $statement = $this->db->prepare($queryItem);
                $statement->execute([$post->run->id, $item->id, $index + 1]);
            }
        
        }

        $query = "
            insert into post (titolo, body, run_id, user_id) values (?, ?, ?, ?);
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$post->titolo, $post->descrizione, $post->run->id, $post->userId]);
        $post->id = $this->db->lastInsertId();
        $this->db->commit();

        }catch(Exception $e){
            if($this->db->inTransaction()){
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deletePost(int $id, int $userId) : void {
        $query = "
            select run_id from post where id = ?;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$id]);
        $post = $statement->fetch(PDO::FETCH_OBJ);

        $query = "
            delete from post where id = ? and user_id = ?;
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$id, $userId]);

        if($post && $post->run_id != null){
            $query = "
                delete from run where id = ?;
            ";
            $statement = $this->db->prepare($query);
            $statement->execute([$post->run_id]);
        }
    }

    public function updatePost(PostDB $post) : void {
        try{
            $this->db->beginTransaction();

            $query = "
                select run_id from post where id = ?;
            ";
            $statement = $this->db->prepare($query);
            $statement->execute([$post->id]);
            $run_id = $statement->fetch(PDO::FETCH_OBJ);
            $old_run_id = ($run_id && $run_id->run_id != null) ? (int) $run_id->run_id : null;
            $new_run_id = null;

            //Update della run se esiste
            if($post->run != null) {
                $this->insertCharacter($post->run->character);

                if($old_run_id != null){
                    //La run esisteva già
                    $query = "
                        update run set seed = ?, character_id = ? where id = ?;
                    ";
                    $statement = $this->db->prepare($query);
                    $character_id = isset($post->run->character) ? $post->run->character->id : $post->run->character_id;
                    $statement->execute([$post->run->seed, $character_id, $old_run_id]);
                    $new_run_id = $old_run_id;

                    //Elimino item per rimetterli poi (se non mi dimentico)
                    $query = "
                        delete from run_item where run_id = ?;
                    ";
                    $statement = $this->db->prepare($query);
                    $statement->execute([$new_run_id]);
                }else{
                    //Bisogna creare la run
                    $query = "
                        insert into run (seed, character_id) values (?, ?);
                    ";
                    $statement = $this->db->prepare($query);
                    $character_id = isset($post->run->character) ? $post->run->character->id : $post->run->character_id;
                    $statement->execute([$post->run->seed, $character_id]);
                    $new_run_id = $this->db->lastInsertId();
                }

                $post->run->id = $new_run_id;

                //Inseriamo tutti gli elementi (mi sono ricordato di farlo)
                $query = "
                    insert into run_item (run_id, item_id, acquired_order) values (?, ?, ?);
                ";
                $statement = $this->db->prepare($query);

                foreach($post->run->items as $index => $item){
                    $this->insertItem($item);
                    $statement->execute([$new_run_id, $item->id, $index + 1]);
                }
            }

            $query = "
                update post set titolo = ?, body = ?, run_id = ? where id = ?;
            ";
            $statement = $this->db->prepare($query);
            $statement->execute([$post->titolo, $post->descrizione, $new_run_id, $post->id]);

            //Se la run viene rimossa
            if($old_run_id != null && $new_run_id == null) {
                $query = "
                    delete from run where id = ?;
                ";
                $statement = $this->db->prepare($query);
                $statement->execute([$old_run_id,]);
            }

            $this->db->commit();
        }catch(Exception $e){
            if($this->db->inTransaction()){
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // USER

    public function createUser(string $username, string $hash) : void {
        $query = "
            insert into user (username, password_hash) values (?, ?);
        ";
        $statement = $this->db->prepare($query);
        $statement->execute([$username, $hash]);
    }

    public function deleteUser(string $userId) : void {
        $query = "
            delete from user where id = ?;
        ";
        $statement = $this->db->prepare((int) $query);
        $statement->execute([$userId]);
    }

    public function checkUser(string $username, string $password): bool {
        $query = "select password_hash from user where username = ? limit 1";
        $statement = $this->db->prepare($query);
        $statement->execute([$username]);

        $user = $statement->fetch(PDO::FETCH_OBJ);

        if ($user && password_verify($password, $user->password_hash)) {
            return true;
        }

        return false;
    }

    public function getUser(string $username) : string {
        $query = "select id from user where username = ? limit 1;";
        $statement = $this->db->prepare($query);
        $statement->execute([$username]);
        return (string) $statement->fetchColumn();
    }

    public function getToken(string $userId): string {
        $query = "select sha2(concat(username, password_hash), 256) from user where id = ?";
        $statement = $this->db->prepare($query);
        $statement->execute([$userId]);
        return (string) $statement->fetchColumn();
    }   
    public function getUserIdByToken(string $token): ?string {
        $query = "select id from user where sha2(concat(username, password_hash), 256) = ? limit 1";
        $statement = $this->db->prepare($query);
        $statement->execute([$token]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (string) $id;
    }
}

?>