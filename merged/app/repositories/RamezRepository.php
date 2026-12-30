<?php
abstract class RamezRepository {
    public static $table;
    public static $labelSql = 'id';
    public static $fields = [];

    static function thamer_vaccination_db() { return RamezDatabase::get(); }
    static function listAll() { return static::thamer_vaccination_db()->query('SELECT * FROM ' . static::$table . ' ORDER BY id DESC')->fetchAll(); }
    static function find($id) {
        $s = static::thamer_vaccination_db()->prepare('SELECT * FROM ' . static::$table . ' WHERE id=?');
        $s->execute([$id]);
        return $s->fetch();
    }
    static function options() {
        return static::thamer_vaccination_db()->query('SELECT id,' . static::$labelSql . ' FROM ' . static::$table . ' ORDER BY id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    static function insert(array $d) {
        $k = array_keys($d);
        $s = static::thamer_vaccination_db()->prepare('INSERT INTO ' . static::$table . ' (' . implode(',', $k) . ') VALUES (:' . implode(',:', $k) . ')');
        $s->execute($d);
        return static::thamer_vaccination_db()->lastInsertId();
    }
    static function update($id, array $d) {
        $set = implode(',', array_map(fn($k) => "$k=:$k", array_keys($d)));
        $d['id'] = $id;
        static::thamer_vaccination_db()->prepare('UPDATE ' . static::$table . " SET $set WHERE id=:id")->execute($d);
    }
    static function delete($id) {
        static::thamer_vaccination_db()->prepare('DELETE FROM ' . static::$table . ' WHERE id=?')->execute([$id]);
    }

    /**
     * Valide strictement les données côté serveur (PHP uniquement) selon static::$fields.
     * Retourne [données_nettoyées, erreurs_par_champ].
     */

}
