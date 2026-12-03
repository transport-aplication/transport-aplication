<?php

namespace App\Models;

use App\Libraries\DbContext;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Model;
use CodeIgniter\Validation\ValidationInterface;

class BaseApiModel extends Model
{
    public function __construct(?ConnectionInterface $db = null, ?ValidationInterface $validation = null)
    {
        parent::__construct($db ?? DbContext::getConnection(), $validation);
    }
}
