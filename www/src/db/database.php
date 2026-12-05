<?php
include_once Post;
include_once __DIR__ . "/config.php";
include_once PostDB;

class Database {
    private $db;
    private static $instance = null;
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

    public function getPosts() : array {
        $statement = "select id, titolo, body from post;";
        $query = $this->db->query($statement);

        $posts = $query->fetchAll(PDO::FETCH_OBJ);
        return $posts;
    }

    public function getPost($id, /*TODO: Condition|null $condition = null */): Post {
        $statement = "select id, titolo, body as descrizione from post where id=?;";
        $query = $this->db->prepare($statement);
        $query->execute([$id]);
        $dbPost = $query->fetchObject(PostDB::class);
        return new Post(
            $dbPost->id,
            $dbPost->titolo,
            $dbPost->descrizione,
        );
    }

    public function insertPost($post) : void {
        $statement = "insert into post(titolo, body) values(?, ?);";
        $query = $this->db->prepare($statement);
        $query->execute([$post->titolo, $post->descrizione]);
    }

    public function deletePost($id) : void {
        $statement = "delete from post where id=?";
        $query = $this->db->prepare($statement);
        $query->execute([$id]);
    }

    public function updatePost($post) : void {
        $statement = "update post set titolo=?, body=? where id=?";
        $query = $this->db->prepare($statement);
        $query->execute([$post->titolo, $post->descrizione, $post->id]);
    }
}

?>