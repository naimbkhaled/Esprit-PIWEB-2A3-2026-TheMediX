<?php
abstract class AbdoRepository {
  protected PDO $db;
  public function __construct() { $this->db = AbdoDatabase::pdo(); }
}
