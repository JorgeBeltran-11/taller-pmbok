<?php

namespace App\Exceptions;

use DomainException;

class ProyectoArchivadoException extends DomainException
{
    public function __construct()
    {
        parent::__construct('El proyecto está cerrado y su archivo es de solo lectura.');
    }
}
