<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\FlowRepository;
use App\Services\AuthService;
use App\Services\Validator;

final class FlowController
{
    public const PER_PAGE = 20;

    public function __construct(private readonly FlowRepository $flows, private readonly AuthService $auth)
    {
    }

    /** GET /flows?class=&page= : catalog listing. */
    public function list(Request $request): Response
    {
        $this->auth->requireUser($request);
        $page = Validator::page($request->query['page'] ?? null);
        $class = $request->query['class'] ?? null;
        if ($class !== null && (!is_string($class) || $class === '' || strlen($class) > 50)) {
            throw new HttpException(422, 'Validation failed', ['class' => 'must be a class name']);
        }
        $result = $this->flows->list($class, $page, self::PER_PAGE);

        return Response::json($result + ['page' => $page, 'per_page' => self::PER_PAGE]);
    }

    /** GET /flows/{id} : catalog details, including features and the stored model prediction. */
    public function show(Request $request): Response
    {
        $this->auth->requireUser($request);
        $flow = $this->flows->find((int) $request->routeParam('id'));
        if ($flow === null) {
            throw new HttpException(404, 'Flow not found');
        }

        return Response::json(['flow' => $flow]);
    }
}
