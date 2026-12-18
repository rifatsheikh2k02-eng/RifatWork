<?php
/** Shared parent for all models: gives each one the PDO connection. */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::get();
    }
}
