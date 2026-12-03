<?php
// Test-only adapter for the subset of CodeIgniter's database API used by the domain service.
define('BASEPATH', __DIR__);
require __DIR__.'/../modules/amani_stock/libraries/Amani_stock_schema.php';
require __DIR__.'/../modules/amani_stock/libraries/Amani_stock_service.php';
class Result {
    private $stmt;
    public function __construct($stmt) { $this->stmt=$stmt; }
    public function row_array() { return $this->stmt->fetch(PDO::FETCH_ASSOC) ?: []; }
    public function result_array() { return $this->stmt->fetchAll(PDO::FETCH_ASSOC); }
}
class Database {
    public $db_debug=true;
    public $pdo;
    private $affected=0;
    public function __construct() {
        $this->pdo=new PDO('mysql:host='.(getenv('TEST_DB_HOST') ?: '127.0.0.1').';dbname=amani_test;charset=utf8mb4','root','',[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false,
        ]);
    }
    public function query($sql,$args=[]) { $s=$this->pdo->prepare($sql); $s->execute($args); $this->affected=$s->rowCount(); return new Result($s); }
    public function trans_begin() { return $this->pdo->beginTransaction(); }
    public function trans_commit() { return $this->pdo->commit(); }
    public function trans_rollback() { if($this->pdo->inTransaction())return $this->pdo->rollBack(); return true; }
    public function trans_status() { return true; }
    public function insert_id() { return (int)$this->pdo->lastInsertId(); }
    public function affected_rows() { return $this->affected; }
    public function table_exists($table) { return (bool)$this->query('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',[$table])->row_array(); }
}
function service($db,$prefix) { return new Amani_stock_service(['db'=>$db,'prefix'=>$prefix,'staff_id'=>1]); }
