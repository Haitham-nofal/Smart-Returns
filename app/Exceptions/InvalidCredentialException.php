<?php

namespace App\Exceptions;

use Exception;

class InvalidCredentialException extends Exception
{
    public function __construct(){
        // parent::__construct('invalid credentials.');
         parent::__construct('Invalid email or password');
    }
}
