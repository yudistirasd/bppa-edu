<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_analytics(): void
    {
        $response = $this->get(route('admin.analytics.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_admin_analytics(): void
    {
        $user = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($user)->get(route('admin.analytics.index'));

        $response->assertForbidden();
    }

    public function test_admin_sees_setup_status_when_ga4_is_not_configured(): void
    {
        config()->set('services.ga4.measurement_id', null);
        config()->set('services.ga4.property_id', null);
        config()->set('services.ga4.oauth_client_id', null);
        config()->set('services.ga4.oauth_client_secret', null);
        config()->set('services.ga4.oauth_refresh_token', null);
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.analytics.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/Analytics')
            ->where('status.trackingConfigured', false)
            ->where('status.reportingConfigured', false)
            ->where('report', null)
            ->where('error', null)
        );
    }

    public function test_admin_sees_ga4_report_data_when_configured(): void
    {
        Cache::flush();

        config()->set('services.ga4.measurement_id', 'G-TEST123456');
        config()->set('services.ga4.property_id', '123456789');
        config()->set('services.ga4.oauth_client_id', 'ga4-client-id.apps.googleusercontent.com');
        config()->set('services.ga4.oauth_client_secret', 'ga4-client-secret');
        config()->set('services.ga4.oauth_refresh_token', 'ga4-refresh-token');
        config()->set('services.ga4.cache_ttl', 900);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-token',
                'expires_in' => 3600,
            ]),
            'https://analyticsdata.googleapis.com/v1beta/properties/123456789:batchRunReports' => Http::sequence()
                ->push([
                    'reports' => [
                        [
                            'rows' => [[
                                'metricValues' => [
                                    ['value' => '120'],
                                    ['value' => '80'],
                                    ['value' => '150'],
                                    ['value' => '420'],
                                    ['value' => '95.4'],
                                    ['value' => '0.68'],
                                    ['value' => '0.32'],
                                ],
                            ]],
                        ],
                        [
                            'rows' => [[
                                'dimensionValues' => [['value' => '20261224']],
                                'metricValues' => [
                                    ['value' => '20'],
                                    ['value' => '25'],
                                    ['value' => '70'],
                                ],
                            ]],
                        ],
                        [
                            'rows' => [[
                                'dimensionValues' => [
                                    ['value' => '/'],
                                    ['value' => 'BBP Academy'],
                                ],
                                'metricValues' => [
                                    ['value' => '200'],
                                    ['value' => '90'],
                                ],
                            ]],
                        ],
                        [
                            'rows' => [[
                                'dimensionValues' => [['value' => 'Organic Search']],
                                'metricValues' => [
                                    ['value' => '90'],
                                    ['value' => '70'],
                                ],
                            ]],
                        ],
                        [
                            'rows' => [[
                                'dimensionValues' => [['value' => 'mobile']],
                                'metricValues' => [
                                    ['value' => '75'],
                                    ['value' => '95'],
                                ],
                            ]],
                        ],
                    ],
                ])
                ->push([
                    'reports' => [
                        [
                            'rows' => [[
                                'dimensionValues' => [
                                    ['value' => 'Jakarta'],
                                    ['value' => 'Indonesia'],
                                ],
                                'metricValues' => [
                                    ['value' => '60'],
                                    ['value' => '80'],
                                ],
                            ]],
                        ],
                    ],
                ]),
            'https://analyticsdata.googleapis.com/v1beta/properties/123456789:runRealtimeReport' => Http::response([
                'rows' => [[
                    'metricValues' => [['value' => '3']],
                ]],
            ]),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.analytics.index', ['range' => '7d']));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/Analytics')
            ->where('status.trackingConfigured', true)
            ->where('status.reportingConfigured', true)
            ->where('range', '7d')
            ->where('error', null)
            ->where('report.realtimeUsers', 3)
            ->where('report.overview.activeUsers', 120)
            ->where('report.overview.screenPageViews', 420)
            ->where('report.overview.engagementRate', 68)
            ->where('report.topPages.0.path', '/')
            ->where('report.trafficSources.0.channel', 'Organic Search')
            ->where('report.devices.0.device', 'mobile')
            ->where('report.locations.0.city', 'Jakarta')
        );

        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'refresh_token'
            && $request['client_id'] === 'ga4-client-id.apps.googleusercontent.com'
            && $request['client_secret'] === 'ga4-client-secret'
            && $request['refresh_token'] === 'ga4-refresh-token'
        );
    }

    public function test_ga4_falls_back_to_google_oauth_client_credentials(): void
    {
        Cache::flush();

        config()->set('services.ga4.measurement_id', 'G-TEST123456');
        config()->set('services.ga4.property_id', '123456789');
        config()->set('services.ga4.oauth_client_id', null);
        config()->set('services.ga4.oauth_client_secret', null);
        config()->set('services.ga4.oauth_refresh_token', 'fallback-refresh-token');
        config()->set('services.google.client_id', 'shared-client-id.apps.googleusercontent.com');
        config()->set('services.google.client_secret', 'shared-client-secret');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fallback-access-token',
                'expires_in' => 3600,
            ]),
            'https://analyticsdata.googleapis.com/v1beta/properties/123456789:batchRunReports' => Http::response([
                'reports' => [[], [], [], [], [], []],
            ]),
            'https://analyticsdata.googleapis.com/v1beta/properties/123456789:runRealtimeReport' => Http::response([
                'rows' => [],
            ]),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.analytics.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/Analytics')
            ->where('status.reportingConfigured', true)
            ->where('error', null)
        );

        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'refresh_token'
            && $request['client_id'] === 'shared-client-id.apps.googleusercontent.com'
            && $request['client_secret'] === 'shared-client-secret'
            && $request['refresh_token'] === 'fallback-refresh-token'
        );
    }

    public function test_gtag_script_is_only_rendered_when_measurement_id_is_set(): void
    {
        config()->set('services.ga4.measurement_id', null);
        $withoutGa = $this->get(route('home'));
        $withoutGa->assertOk();
        $withoutGa->assertDontSee('googletagmanager.com/gtag/js', false);

        config()->set('services.ga4.measurement_id', 'G-TEST123456');
        $withGa = $this->get(route('home'));
        $withGa->assertOk();
        $withGa->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST123456', false);
    }
}
