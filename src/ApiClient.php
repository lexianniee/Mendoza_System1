<?php
declare(strict_types=1);

/**
 * ============ KEY INTEGRATION CLASS ============
 * Server-side HTTP client for the Category Microservice (System 2).
 *
 * System 1 has NO database access to category_service_db. Every piece of
 * category information is obtained through this class over HTTP.
 *
 * Inside Docker we call http://nginx-api (the service name of System 2's web
 * server). From a browser the same data is fetched from
 * http://<hostname>:81/api/categories.php - see public/assets/categories.js
 */
final class ApiClient
{
    private string $baseUrl;

    public function __construct(?string $baseUrl = null)
    {
        // API_BASE_URL is injected by docker compose (http://nginx-api).
        $this->baseUrl = rtrim($baseUrl ?? (getenv('API_BASE_URL') ?: 'http://nginx-api'), '/');
    }

    /**
     * GET all active categories.
     * @return array{ok:bool,data:array,error:?string}
     */
    public function categories(): array
    {
        return $this->get('/api/categories.php');
    }

    /**
     * GET one category (used to snapshot category_name when saving a product).
     * @return array{ok:bool,data:array,error:?string}
     */
    public function category(int $id): array
    {
        return $this->get('/api/categories.php?id=' . $id);
    }

    private function get(string $path): array
    {
        $ch = curl_init($this->baseUrl . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);

        $body   = curl_exec($ch);
        $errNo  = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errNo !== 0 || $body === false) {
            return ['ok' => false, 'data' => [], 'error' => 'Category service is unreachable.'];
        }

        $json = json_decode((string) $body, true);
        if (!is_array($json) || !array_key_exists('success', $json)) {
            return ['ok' => false, 'data' => [], 'error' => 'Category service returned an invalid response.'];
        }
        if ($status >= 400 || $json['success'] !== true) {
            return ['ok' => false, 'data' => [], 'error' => (string) ($json['message'] ?? 'Category service error.')];
        }

        return ['ok' => true, 'data' => $json['data'] ?? [], 'error' => null];
    }
}
