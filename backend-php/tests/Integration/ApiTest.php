<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Services\MlResult;
use App\Tests\Support\ApiTestCase;

final class ApiTest extends ApiTestCase
{
    public function testHealthOkWhenModelServiceIsUp(): void
    {
        $response = $this->call('GET', '/api/health');
        self::assertSame(200, $response->status);
        self::assertSame(['ok', 'ok', 'ok'], [$response->data()['status'], $response->data()['database'], $response->data()['ml_service']]);
    }

    public function testHealthDegradedWhenModelServiceIsDown(): void
    {
        $this->ml->up = false;
        $response = $this->call('GET', '/health');
        self::assertSame(503, $response->status);
        self::assertSame('degraded', $response->data()['status']);
    }

    public function testRegisterReturns201WithoutPassword(): void
    {
        $response = $this->call('POST', '/register', ['email' => 'new@example.com', 'password' => 'long-enough', 'name' => 'New']);
        self::assertSame(201, $response->status);
        self::assertSame('new@example.com', $response->data()['user']['email']);
        self::assertStringNotContainsString('long-enough', $response->body);
        self::assertStringNotContainsString('password', $response->body);
    }

    public function testDuplicateRegisterIs409AndInvalidIs422(): void
    {
        $body = ['email' => 'dup@example.com', 'password' => 'long-enough'];
        self::assertSame(201, $this->call('POST', '/register', $body)->status);
        self::assertSame(409, $this->call('POST', '/register', $body)->status);
        $invalid = $this->call('POST', '/register', ['email' => 'nope', 'password' => 'short']);
        self::assertSame(422, $invalid->status);
        self::assertArrayHasKey('email', $invalid->data()['details']);
        self::assertArrayHasKey('password', $invalid->data()['details']);
    }

    public function testLoginAndMe(): void
    {
        $token = $this->registerAndLogin();
        $me = $this->call('GET', '/me', null, $token);
        self::assertSame(200, $me->status);
        self::assertSame('analyst@example.com', $me->data()['user']['email']);
        self::assertSame(401, $this->call('POST', '/login', ['email' => 'analyst@example.com', 'password' => 'wrong-pass'])->status);
    }

    public function testProtectedRoutesRequireAValidToken(): void
    {
        foreach (['/me', '/flows', '/flows/1', '/results', '/results/1'] as $path) {
            self::assertSame(401, $this->call('GET', $path)->status, $path);
            self::assertSame(401, $this->call('GET', $path, null, 'deadbeef')->status, $path);
        }
        self::assertSame(401, $this->call('POST', '/predict', ['a' => 1])->status);
    }

    public function testCatalogListAndDetail(): void
    {
        $token = $this->registerAndLogin();
        $list = $this->call('GET', '/flows', null, $token);
        self::assertSame(200, $list->status);
        self::assertSame(5, $list->data()['total']);
        self::assertArrayNotHasKey('features', $list->data()['items'][0]);

        $filtered = $this->call('GET', '/flows', null, $token, ['class' => 'exfiltration']);
        self::assertSame(['Exfiltration'], array_column($filtered->data()['items'], 'label'));

        $id = $list->data()['items'][0]['id'];
        $detail = $this->call('GET', "/flows/$id", null, $token);
        self::assertSame(200, $detail->status);
        self::assertGreaterThan(50, count($detail->data()['flow']['features']));
        self::assertSame(404, $this->call('GET', '/flows/999', null, $token)->status);
        self::assertSame(422, $this->call('GET', '/flows', null, $token, ['page' => 'x'])->status);
    }

    public function testPredictStoresResultAndResultsShowIt(): void
    {
        $token = $this->registerAndLogin();
        $flow = $this->call('GET', '/flows/1', null, $token)->data()['flow'];

        $predict = $this->call('POST', '/predict', $flow['features'], $token);
        self::assertSame(201, $predict->status);
        self::assertSame('Reconnaissance', $predict->data()['prediction']);
        $resultId = $predict->data()['result_id'];
        self::assertIsInt($resultId);
        self::assertSame($flow['features'], $this->ml->predictCalls[0]);

        $list = $this->call('GET', '/results', null, $token);
        self::assertSame([$resultId], array_column($list->data()['items'], 'id'));
        $detail = $this->call('GET', "/results/$resultId", null, $token);
        self::assertSame(200, $detail->status);
        self::assertSame($flow['features'], $detail->data()['result']['features']);
    }

    public function testPredictWithFlowIdWrapper(): void
    {
        $token = $this->registerAndLogin();
        $flow = $this->call('GET', '/flows/2', null, $token)->data()['flow'];
        $predict = $this->call('POST', '/predict', ['features' => $flow['features'], 'flow_id' => 2], $token);
        self::assertSame(201, $predict->status);
        self::assertSame(2, $predict->data()['flow_id']);
        self::assertSame(404, $this->call('POST', '/predict', ['features' => $flow['features'], 'flow_id' => 99], $token)->status);
        self::assertSame(422, $this->call('POST', '/predict', ['features' => $flow['features'], 'flow_id' => 'two'], $token)->status);
    }

    public function testPredictRejectsNonNumericInputWithoutCallingModel(): void
    {
        $token = $this->registerAndLogin();
        $response = $this->call('POST', '/predict', ['Flow Duration' => 'abc'], $token);
        self::assertSame(400, $response->status);
        self::assertSame([], $this->ml->predictCalls);
    }

    public function testModelSchemaErrorIsPassedThroughAndNothingIsStored(): void
    {
        $token = $this->registerAndLogin();
        $this->ml->nextPrediction = new MlResult(400, ['error' => 'Input schema mismatch', 'missing' => ['Protocol'], 'extra' => ['bogus']]);
        $response = $this->call('POST', '/predict', ['bogus' => 1], $token);
        self::assertSame(400, $response->status);
        self::assertSame('Input schema mismatch', $response->data()['error']);
        self::assertSame(['Protocol'], $response->data()['details']['missing']);
        self::assertSame(0, $this->call('GET', '/results', null, $token)->data()['total']);
    }

    public function testModelOutageGives502AndNothingIsStored(): void
    {
        $token = $this->registerAndLogin();
        $this->ml->up = false;
        self::assertSame(502, $this->call('POST', '/predict', ['a' => 1], $token)->status);
        self::assertSame(0, $this->call('GET', '/results', null, $token)->data()['total']);
    }

    public function testUsersCannotSeeEachOthersResults(): void
    {
        $alice = $this->registerAndLogin('alice@example.com');
        $id = $this->call('POST', '/predict', ['a' => 1], $alice)->data()['result_id'];
        $bob = $this->registerAndLogin('bob@example.com');
        self::assertSame(404, $this->call('GET', "/results/$id", null, $bob)->status);
        self::assertSame(0, $this->call('GET', '/results', null, $bob)->data()['total']);
    }

    public function testLogsContainOutcomeOnlyNeverValuesOrSecrets(): void
    {
        $token = $this->registerAndLogin('logcheck@example.com', 'super-secret-pw');
        $this->call('POST', '/predict', ['Flow Duration' => 987654.321, 'Protocol' => 6], $token);
        $this->ml->up = false;
        $this->call('POST', '/predict', ['Flow Duration' => 987654.321], $token);

        self::assertCount(2, $this->logger->lines);
        self::assertStringContainsString('class=Reconnaissance', $this->logger->lines[0]);
        $all = implode("\n", $this->logger->lines);
        foreach (['987654', 'Flow Duration', 'super-secret-pw', $token, 'logcheck@example.com'] as $secret) {
            self::assertStringNotContainsString($secret, $all);
        }
    }

    public function testLogoutInvalidatesToken(): void
    {
        $token = $this->registerAndLogin();
        self::assertSame(204, $this->call('POST', '/logout', null, $token)->status);
        self::assertSame(401, $this->call('GET', '/me', null, $token)->status);
    }

    public function testCorsPreflightAndHeaders(): void
    {
        $preflight = $this->call('OPTIONS', '/api/predict');
        self::assertSame(204, $preflight->status);
        self::assertSame('http://localhost:4200', $preflight->headers['Access-Control-Allow-Origin']);
        self::assertStringContainsString('Authorization', $preflight->headers['Access-Control-Allow-Headers']);
        self::assertSame('http://localhost:4200', $this->call('GET', '/health')->headers['Access-Control-Allow-Origin']);
    }

    public function testErrorFormatForUnknownRouteWrongMethodBadJsonAndLargeBody(): void
    {
        self::assertSame(['error' => 'Not found'], $this->call('GET', '/nope')->data());
        self::assertSame(405, $this->call('GET', '/login')->status);
        self::assertSame(400, $this->call('POST', '/login', '{not json')->status);
        self::assertSame(413, $this->call('POST', '/register', str_repeat(' ', 70000))->status);
    }
}
