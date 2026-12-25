<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleAnalyticsService
{
    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const DATA_API_BASE = 'https://analyticsdata.googleapis.com/v1beta';

    /**
     * @return array{
     *     trackingConfigured: bool,
     *     reportingConfigured: bool,
     *     measurementId: string|null,
     *     propertyId: string|null,
     *     credentialsFound: bool,
     *     serviceAccountEmail: string|null,
     *     excludeAdmin: bool,
     *     cacheTtl: int
     * }
     */
    public function getStatus(): array
    {
        $measurementId = $this->getMeasurementId();
        $propertyId = $this->getPropertyId();
        $credentials = $this->loadCredentials();

        return [
            'trackingConfigured' => $measurementId !== null,
            'reportingConfigured' => $propertyId !== null && $credentials !== null,
            'measurementId' => $measurementId,
            'propertyId' => $propertyId,
            'credentialsFound' => $credentials !== null,
            'serviceAccountEmail' => $credentials['client_email'] ?? null,
            'excludeAdmin' => (bool) config('services.ga4.exclude_admin', true),
            'cacheTtl' => max(60, (int) config('services.ga4.cache_ttl', 900)),
        ];
    }

    public function getMeasurementId(): ?string
    {
        $id = trim((string) config('services.ga4.measurement_id', ''));

        return $id !== '' ? $id : null;
    }

    public function getPropertyId(): ?string
    {
        $id = trim((string) config('services.ga4.property_id', ''));

        if ($id === '') {
            return null;
        }

        return str_starts_with($id, 'properties/') ? substr($id, 11) : $id;
    }

    /**
     * @return array{
     *     range: string,
     *     startDate: string,
     *     endDate: string,
     *     fetchedAt: string,
     *     fromCache: bool,
     *     realtimeUsers: int|null,
     *     overview: array{
     *         activeUsers: int,
     *         newUsers: int,
     *         sessions: int,
     *         screenPageViews: int,
     *         averageSessionDuration: float,
     *         engagementRate: float,
     *         bounceRate: float
     *     },
     *     dailyTrend: list<array{
     *         date: string,
     *         label: string,
     *         activeUsers: int,
     *         sessions: int,
     *         pageViews: int
     *     }>,
     *     topPages: list<array{
     *         path: string,
     *         title: string,
     *         views: int,
     *         users: int
     *     }>,
     *     trafficSources: list<array{
     *         channel: string,
     *         sessions: int,
     *         users: int
     *     }>,
     *     devices: list<array{
     *         device: string,
     *         users: int,
     *         sessions: int
     *     }>,
     *     locations: list<array{
     *         city: string,
     *         country: string,
     *         users: int,
     *         sessions: int
     *     }>
     * }
     */
    public function getDashboardReport(string $range = '30d', bool $forceRefresh = false): array
    {
        $normalizedRange = match ($range) {
            '7d' => '7d',
            '90d' => '90d',
            default => '30d',
        };

        $propertyId = $this->getPropertyId();
        if ($propertyId === null) {
            throw new RuntimeException('GA4_PROPERTY_ID belum diatur di file .env.');
        }

        $credentials = $this->loadCredentials();
        if ($credentials === null) {
            throw new RuntimeException('File Service Account JSON GA4 belum ditemukan atau formatnya tidak valid.');
        }

        $cacheKey = "ga4:report:{$propertyId}:{$normalizedRange}";
        $cacheTtl = max(60, (int) config('services.ga4.cache_ttl', 900));

        if (! $forceRefresh && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return [
                    'range' => $normalizedRange,
                    'startDate' => (string) ($cached['startDate'] ?? ''),
                    'endDate' => (string) ($cached['endDate'] ?? ''),
                    'fetchedAt' => (string) ($cached['fetchedAt'] ?? now()->toIso8601String()),
                    'fromCache' => true,
                    'realtimeUsers' => isset($cached['realtimeUsers']) ? (int) $cached['realtimeUsers'] : null,
                    'overview' => $cached['overview'],
                    'dailyTrend' => $cached['dailyTrend'],
                    'topPages' => $cached['topPages'],
                    'trafficSources' => $cached['trafficSources'],
                    'devices' => $cached['devices'],
                    'locations' => $cached['locations'],
                ];
            }
        }

        $startDate = match ($normalizedRange) {
            '7d' => '6daysAgo',
            '90d' => '89daysAgo',
            default => '29daysAgo',
        };
        $endDate = 'today';

        $accessToken = $this->getAccessToken($credentials, $forceRefresh);

        $response = Http::withToken($accessToken)
            ->timeout(20)
            ->acceptJson()
            ->post(self::DATA_API_BASE."/properties/{$propertyId}:batchRunReports", [
                'requests' => [
                    [
                        'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
                        'metrics' => [
                            ['name' => 'activeUsers'],
                            ['name' => 'newUsers'],
                            ['name' => 'sessions'],
                            ['name' => 'screenPageViews'],
                            ['name' => 'averageSessionDuration'],
                            ['name' => 'engagementRate'],
                            ['name' => 'bounceRate'],
                        ],
                    ],
                    [
                        'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
                        'dimensions' => [['name' => 'date']],
                        'metrics' => [
                            ['name' => 'activeUsers'],
                            ['name' => 'sessions'],
                            ['name' => 'screenPageViews'],
                        ],
                        'orderBys' => [
                            ['dimension' => ['dimensionName' => 'date']],
                        ],
                    ],
                    [
                        'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
                        'dimensions' => [
                            ['name' => 'pagePath'],
                            ['name' => 'pageTitle'],
                        ],
                        'metrics' => [
                            ['name' => 'screenPageViews'],
                            ['name' => 'activeUsers'],
                        ],
                        'orderBys' => [
                            ['metric' => ['metricName' => 'screenPageViews'], 'desc' => true],
                        ],
                        'limit' => 10,
                    ],
                    [
                        'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
                        'dimensions' => [['name' => 'sessionDefaultChannelGroup']],
                        'metrics' => [
                            ['name' => 'sessions'],
                            ['name' => 'activeUsers'],
                        ],
                        'orderBys' => [
                            ['metric' => ['metricName' => 'sessions'], 'desc' => true],
                        ],
                        'limit' => 8,
                    ],
                    [
                        'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
                        'dimensions' => [['name' => 'deviceCategory']],
                        'metrics' => [
                            ['name' => 'activeUsers'],
                            ['name' => 'sessions'],
                        ],
                        'orderBys' => [
                            ['metric' => ['metricName' => 'activeUsers'], 'desc' => true],
                        ],
                        'limit' => 5,
                    ],
                    [
                        'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
                        'dimensions' => [
                            ['name' => 'city'],
                            ['name' => 'country'],
                        ],
                        'metrics' => [
                            ['name' => 'activeUsers'],
                            ['name' => 'sessions'],
                        ],
                        'orderBys' => [
                            ['metric' => ['metricName' => 'activeUsers'], 'desc' => true],
                        ],
                        'limit' => 8,
                    ],
                ],
            ]);

        if (! $response->successful()) {
            $message = (string) ($response->json('error.message') ?? $response->body());
            throw new RuntimeException("Gagal mengambil data GA4 API (HTTP {$response->status()}): {$message}");
        }

        /** @var list<array<string, mixed>> $reports */
        $reports = $response->json('reports', []);

        $overviewRow = $reports[0]['rows'][0]['metricValues'] ?? [];
        $overview = [
            'activeUsers' => (int) ($overviewRow[0]['value'] ?? 0),
            'newUsers' => (int) ($overviewRow[1]['value'] ?? 0),
            'sessions' => (int) ($overviewRow[2]['value'] ?? 0),
            'screenPageViews' => (int) ($overviewRow[3]['value'] ?? 0),
            'averageSessionDuration' => round((float) ($overviewRow[4]['value'] ?? 0), 1),
            'engagementRate' => round((float) ($overviewRow[5]['value'] ?? 0) * 100, 1),
            'bounceRate' => round((float) ($overviewRow[6]['value'] ?? 0) * 100, 1),
        ];

        $dailyTrend = [];
        foreach ($reports[1]['rows'] ?? [] as $row) {
            $rawDate = (string) ($row['dimensionValues'][0]['value'] ?? '');
            $label = strlen($rawDate) === 8
                ? substr($rawDate, 6, 2).'/'.substr($rawDate, 4, 2)
                : $rawDate;

            $dailyTrend[] = [
                'date' => $rawDate,
                'label' => $label,
                'activeUsers' => (int) ($row['metricValues'][0]['value'] ?? 0),
                'sessions' => (int) ($row['metricValues'][1]['value'] ?? 0),
                'pageViews' => (int) ($row['metricValues'][2]['value'] ?? 0),
            ];
        }

        $topPages = [];
        foreach ($reports[2]['rows'] ?? [] as $row) {
            $topPages[] = [
                'path' => (string) ($row['dimensionValues'][0]['value'] ?? '/'),
                'title' => (string) ($row['dimensionValues'][1]['value'] ?? '(Tanpa judul)'),
                'views' => (int) ($row['metricValues'][0]['value'] ?? 0),
                'users' => (int) ($row['metricValues'][1]['value'] ?? 0),
            ];
        }

        $trafficSources = [];
        foreach ($reports[3]['rows'] ?? [] as $row) {
            $trafficSources[] = [
                'channel' => (string) ($row['dimensionValues'][0]['value'] ?? 'Unassigned'),
                'sessions' => (int) ($row['metricValues'][0]['value'] ?? 0),
                'users' => (int) ($row['metricValues'][1]['value'] ?? 0),
            ];
        }

        $devices = [];
        foreach ($reports[4]['rows'] ?? [] as $row) {
            $devices[] = [
                'device' => (string) ($row['dimensionValues'][0]['value'] ?? 'other'),
                'users' => (int) ($row['metricValues'][0]['value'] ?? 0),
                'sessions' => (int) ($row['metricValues'][1]['value'] ?? 0),
            ];
        }

        $locations = [];
        foreach ($reports[5]['rows'] ?? [] as $row) {
            $city = (string) ($row['dimensionValues'][0]['value'] ?? '(not set)');
            $locations[] = [
                'city' => $city === '(not set)' ? 'Tidak diketahui' : $city,
                'country' => (string) ($row['dimensionValues'][1]['value'] ?? '-'),
                'users' => (int) ($row['metricValues'][0]['value'] ?? 0),
                'sessions' => (int) ($row['metricValues'][1]['value'] ?? 0),
            ];
        }

        $realtimeUsers = $this->fetchRealtimeUsers($propertyId, $accessToken);

        $result = [
            'range' => $normalizedRange,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'fetchedAt' => now()->toIso8601String(),
            'fromCache' => false,
            'realtimeUsers' => $realtimeUsers,
            'overview' => $overview,
            'dailyTrend' => $dailyTrend,
            'topPages' => $topPages,
            'trafficSources' => $trafficSources,
            'devices' => $devices,
            'locations' => $locations,
        ];

        Cache::put($cacheKey, $result, $cacheTtl);

        return $result;
    }

    private function fetchRealtimeUsers(string $propertyId, string $accessToken): ?int
    {
        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->acceptJson()
                ->post(self::DATA_API_BASE."/properties/{$propertyId}:runRealtimeReport", [
                    'metrics' => [
                        ['name' => 'activeUsers'],
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $value = $response->json('rows.0.metricValues.0.value');

            return $value !== null ? (int) $value : 0;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{client_email: string, private_key: string, token_uri?: string}|null
     */
    private function loadCredentials(): ?array
    {
        $configured = trim((string) config('services.ga4.service_account_json', ''));
        if ($configured === '') {
            return null;
        }

        $rawJson = null;

        if (str_starts_with($configured, '{')) {
            $rawJson = $configured;
        } else {
            $candidatePath = str_starts_with($configured, '/')
                || (strlen($configured) >= 3 && ctype_alpha($configured[0]) && $configured[1] === ':')
                ? $configured
                : base_path($configured);

            if (is_file($candidatePath) && is_readable($candidatePath)) {
                $contents = file_get_contents($candidatePath);
                $rawJson = $contents !== false ? $contents : null;
            } else {
                $decoded = base64_decode($configured, true);
                if ($decoded !== false && str_starts_with(trim($decoded), '{')) {
                    $rawJson = $decoded;
                }
            }
        }

        if ($rawJson === null) {
            return null;
        }

        $data = json_decode($rawJson, true);
        if (
            ! is_array($data)
            || empty($data['client_email'])
            || empty($data['private_key'])
            || ! is_string($data['client_email'])
            || ! is_string($data['private_key'])
        ) {
            return null;
        }

        return [
            'client_email' => $data['client_email'],
            'private_key' => $data['private_key'],
            'token_uri' => isset($data['token_uri']) && is_string($data['token_uri'])
                ? $data['token_uri']
                : self::TOKEN_URL,
        ];
    }

    /**
     * @param  array{client_email: string, private_key: string, token_uri?: string}  $credentials
     */
    private function getAccessToken(array $credentials, bool $forceRefresh = false): string
    {
        $cacheKey = 'ga4:oauth_token:'.md5($credentials['client_email']);

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $now = time();
        $tokenUri = $credentials['token_uri'] ?? self::TOKEN_URL;

        $header = $this->base64UrlEncode((string) json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ]));

        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => self::SCOPE,
            'aud' => $tokenUri,
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $unsignedJwt = "{$header}.{$claims}";
        $signature = '';

        $signed = openssl_sign($unsignedJwt, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
        if (! $signed) {
            throw new RuntimeException('Gagal menandatangani JWT untuk autentikasi Google Analytics.');
        }

        $assertion = "{$unsignedJwt}.".$this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(15)
            ->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);

        if (! $response->successful()) {
            $error = (string) ($response->json('error_description') ?? $response->json('error') ?? $response->body());
            throw new RuntimeException("Gagal mendapatkan access token Google OAuth2: {$error}");
        }

        $token = (string) $response->json('access_token', '');
        if ($token === '') {
            throw new RuntimeException('Google OAuth2 tidak mengembalikan access_token.');
        }

        $expiresIn = max(300, (int) $response->json('expires_in', 3600) - 300);
        Cache::put($cacheKey, $token, $expiresIn);

        return $token;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
