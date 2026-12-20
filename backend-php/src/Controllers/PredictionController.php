<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\HttpException;
use App\Logger;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\FlowRepository;
use App\Repositories\ResultRepository;
use App\Services\AuthService;
use App\Services\MlClient;
use App\Services\Validator;

final class PredictionController
{
    public const PER_PAGE = 20;

    public function __construct(
        private readonly MlClient $ml,
        private readonly ResultRepository $results,
        private readonly FlowRepository $flows,
        private readonly AuthService $auth,
        private readonly int $maxBodyBytes,
        private readonly Logger $logger,
    ) {
    }

    /**
     * POST /predict. Body: either a feature object, or {"features": {...}, "flow_id": n}.
     * Validates, calls the ML service, stores a result row and returns the prediction with its result_id.
     */
    public function predict(Request $request): Response
    {
        $user = $this->auth->requireUser($request);
        $data = $request->json($this->maxBodyBytes);
        $flowId = null;
        if (array_key_exists('features', $data)) {
            $flowId = $this->flowId($data['flow_id'] ?? null);
            $data = $data['features'];
        }
        $features = Validator::features($data);

        $started = microtime(true);
        $ml = $this->ml->predict($features);
        if ($ml->status === 400) {
            // The ML service owns the exact feature list (schema mismatch, invalid values).
            $details = array_intersect_key($ml->body, array_flip(['missing', 'extra', 'fields', 'detail']));
            throw new HttpException(400, is_string($ml->body['error'] ?? null) ? $ml->body['error'] : 'Invalid input', $details);
        }
        $prediction = $ml->body['prediction'] ?? null;
        $confidence = $ml->body['confidence'] ?? null;
        $probabilities = $ml->body['probabilities'] ?? null;
        if (!$ml->ok() || !is_string($prediction) || !is_numeric($confidence) || !is_array($probabilities)) {
            $this->logger->info(sprintf('predict ml_status=%d outcome=unavailable', $ml->status));
            throw new HttpException(502, 'Model service unavailable');
        }
        $modelVersion = is_string($ml->body['model_version'] ?? null) ? $ml->body['model_version'] : null;
        /** @var array<string, float|int> $probabilities */
        $resultId = $this->results->create($user['id'], $flowId, $features, $prediction, (float) $confidence, $probabilities, $modelVersion);
        // Log only the outcome, never the submitted feature values.
        $this->logger->info(sprintf('predict result_id=%d class=%s ms=%d', $resultId, $prediction, (int) ((microtime(true) - $started) * 1000)));

        return Response::json([
            'result_id' => $resultId,
            'prediction' => $prediction,
            'confidence' => (float) $confidence,
            'probabilities' => $probabilities,
            'model_version' => $modelVersion,
            'flow_id' => $flowId,
            'disclaimer' => $ml->body['disclaimer'] ?? null,
        ], 201);
    }

    /** GET /results : the user's saved predictions. */
    public function list(Request $request): Response
    {
        $user = $this->auth->requireUser($request);
        $page = Validator::page($request->query['page'] ?? null);

        return Response::json($this->results->listForUser($user['id'], $page, self::PER_PAGE) + ['page' => $page, 'per_page' => self::PER_PAGE]);
    }

    /** GET /results/{id} : one saved prediction (owner only; other users get 404). */
    public function show(Request $request): Response
    {
        $user = $this->auth->requireUser($request);
        $result = $this->results->findForUser((int) $request->routeParam('id'), $user['id']);
        if ($result === null) {
            throw new HttpException(404, 'Result not found');
        }

        return Response::json(['result' => $result]);
    }

    private function flowId(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }
        if (!is_int($value) || $value < 1) {
            throw new HttpException(422, 'Validation failed', ['flow_id' => 'must be a positive integer']);
        }
        if ($this->flows->find($value) === null) {
            throw new HttpException(404, 'Flow not found');
        }

        return $value;
    }
}
