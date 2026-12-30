<?php

abstract class MezenModel
{
    protected $id = null;

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }
}
