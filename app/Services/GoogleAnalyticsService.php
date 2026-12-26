<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleAnalyticsService
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const DATA_API_BASE = 'https://analyticsdata.googleapis.com/v1beta';

    private const REFRESH_COOLDOWN_SECONDS = 300;

    /**
     * @return array{
     *     trackingConfigured: bool,
     *     reportingConfigured: bool,
     *     measurementId: string|null,
     *     propertyId: string|null,
     *     credentialsFound: bool,
     *     excludeAdmin: bool,
     *     cacheTtl: int
     * }
     */
    public function getStatus(): array
    {
        $measurementId = $this->getMeasurementId();
        $propertyId = $this->getPropertyId();
        $credentials = $this->loadOAuthCredentials();

        return [
            'trackingConfigured' => $measurementId !== null,
            'reportingConfigured' => $propertyId !== null && $credentials !== null,
            'measurementId' => $measurementId,
            'propertyId' => $propertyId,
            'credentialsFound' => $credentials !== null,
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
    public function getDashboardReport(string $range = '7d', bool $forceRefresh = false): array
    {
        $rangeMap = [
            '7d' => '6daysAgo',
            '14d' => '13daysAgo',
            '30d' => '29daysAgo',
        ];
        $normalizedRange = array_key_exists($range, $rangeMap) ? $range : '7d';

        $propertyId = $this->getPropertyId();
        if ($propertyId === null) {
            throw new RuntimeException('GA4_PROPERTY_ID belum diatur di file .env.');
        }

        $credentials = $this->loadOAuthCredentials();
        if ($credentials === null) {
            throw new RuntimeException('Kredensial OAuth2 GA4 (GA4_OAUTH_CLIENT_ID/GOOGLE_CLIENT_ID, GA4_OAUTH_CLIENT_SECRET/GOOGLE_CLIENT_SECRET, dan GA4_OAUTH_REFRESH_TOKEN) belum lengkap di file .env.');
        }

        $cacheKey = "ga4:report:{$propertyId}:{$normalizedRange}";
        $cacheTtl = max(60, (int) config('services.ga4.cache_ttl', 900));

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $shouldUseCache = ! $forceRefresh;

            if ($forceRefresh && ! empty($cached['fetchedAt']) && is_string($cached['fetchedAt'])) {
                try {
                    $cacheAgeSeconds = Carbon::parse($cached['fetchedAt'])->diffInSeconds(now());
                    $shouldUseCache = $cacheAgeSeconds <= self::REFRESH_COOLDOWN_SECONDS;
                } catch (\Throwable) {
                    $shouldUseCache = false;
                }
            }

            if ($shouldUseCache) {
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

        $startDate = $rangeMap[$normalizedRange];
        $endDate = 'today';

        $accessToken = $this->getAccessToken($credentials, $forceRefresh);

        $reportRequests = [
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
        ];

        /** @var list<array<string, mixed>> $reports */
        $reports = [];

        foreach (array_chunk($reportRequests, 5) as $chunk) {
            $response = Http::withToken($accessToken)
                ->timeout(20)
                ->acceptJson()
                ->post(self::DATA_API_BASE."/properties/{$propertyId}:batchRunReports", [
                    'requests' => $chunk,
                ]);

            if (! $response->successful()) {
                $message = (string) ($response->json('error.message') ?? $response->body());
                throw new RuntimeException("Gagal mengambil data GA4 API (HTTP {$response->status()}): {$message}");
            }

            /** @var list<array<string, mixed>> $batchReports */
            $batchReports = $response->json('reports', []);
            $reports = array_merge($reports, $batchReports);
        }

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
     * @return array{client_id: string, client_secret: string, refresh_token: string}|null
     */
    private function loadOAuthCredentials(): ?array
    {
        $clientId = trim((string) (config('services.ga4.oauth_client_id') ?: config('services.google.client_id', '')));
        $clientSecret = trim((string) (config('services.ga4.oauth_client_secret') ?: config('services.google.client_secret', '')));
        $refreshToken = trim((string) config('services.ga4.oauth_refresh_token', ''));

        if ($clientId === '' || $clientSecret === '' || $refreshToken === '') {
            return null;
        }

        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
        ];
    }

    /**
     * @param  array{client_id: string, client_secret: string, refresh_token: string}  $credentials
     */
    private function getAccessToken(array $credentials, bool $forceRefresh = false): string
    {
        $cacheKey = 'ga4:oauth_token:'.md5($credentials['client_id'].'|'.$credentials['refresh_token']);

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $response = Http::asForm()
            ->timeout(15)
            ->post(self::TOKEN_URL, [
                'client_id' => $credentials['client_id'],
                'client_secret' => $credentials['client_secret'],
                'refresh_token' => $credentials['refresh_token'],
                'grant_type' => 'refresh_token',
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
}
