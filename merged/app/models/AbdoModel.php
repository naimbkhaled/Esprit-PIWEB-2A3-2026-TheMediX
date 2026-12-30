<?php

abstract class AbdoModel
{
    protected $id = null;

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }
}
