<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Services\AuthService;
use App\Services\Validator;

final class AuthController
{
    public function __construct(private readonly AuthService $auth, private readonly int $maxBodyBytes)
    {
    }

    public function register(Request $request): Response
    {
        $input = Validator::registration($request->json($this->maxBodyBytes));
        $user = $this->auth->register($input['email'], $input['password'], $input['name']);

        return Response::json(['user' => $user], 201);
    }

    public function login(Request $request): Response
    {
        $input = Validator::credentials($request->json($this->maxBodyBytes));

        return Response::json($this->auth->login($input['email'], $input['password']));
    }

    public function logout(Request $request): Response
    {
        $this->auth->requireUser($request);
        $this->auth->logout($request);

        return Response::noContent();
    }

    public function me(Request $request): Response
    {
        return Response::json(['user' => $this->auth->requireUser($request)]);
    }
}
