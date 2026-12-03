<?php

namespace App\Controllers\Api;

use App\Libraries\DbContext;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use Psr\Log\LoggerInterface;

class BaseApiController extends ResourceController
{
    protected BaseConnection $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        $this->db = DbContext::getConnection();

        parent::initController($request, $response, $logger);
    }
}
