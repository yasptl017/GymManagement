<?php

namespace App\Support;

use App\Models\MessagingAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Facebook Login and the Graph API for Ads Connect, with the super admin's Facebook app.
 *
 * @see https://developers.facebook.com/docs/facebook-login/guides/advanced/manual-flow
 * @see https://developers.facebook.com/docs/marketing-api/insights
 */
class FacebookGraph
{
    /** The permissions Ads Connect asks for: the gym's pages, lead subscriptions and ad insights. */
    public const array SCOPES = ['pages_show_list', 'pages_manage_metadata', 'pages_read_engagement', 'leads_retrieval', 'ads_read'];

    /** The insight figures listed per campaign, in the reference panel's order. */
    public const array INSIGHT_FIELDS = ['campaign_name', 'reach', 'impressions', 'clicks', 'unique_clicks', 'unique_ctr', 'cost_per_unique_click', 'cpc', 'cpm', 'cpp', 'ctr', 'spend'];

    public function __construct(private MessagingAccount $app) {}

    /**
     * The super admin's app, when its ID and secret are saved.
     */
    public static function app(): ?self
    {
        $app = MessagingAccount::for(null, 'facebook-app');

        return filled($app->setting('app_id')) && $app->credential('app_secret') ? new self($app) : null;
    }

    public function loginUrl(string $redirectUri, string $state): string
    {
        return rtrim(config('services.facebook.dialog_url'), '/').'/'.config('services.facebook.version').'/dialog/oauth?'.http_build_query([
            'client_id' => $this->app->setting('app_id'), 'redirect_uri' => $redirectUri, 'state' => $state, 'scope' => implode(',', self::SCOPES), 'response_type' => 'code',
        ]);
    }

    /**
     * Swaps the login code for a user token, then for a long-lived (about 60 day) one.
     */
    public function exchangeCode(string $code, string $redirectUri): Response
    {
        $short = $this->request()->get('oauth/access_token', ['client_id' => $this->app->setting('app_id'), 'client_secret' => $this->app->credential('app_secret'), 'redirect_uri' => $redirectUri, 'code' => $code]);
        if (! $short->successful() || ! is_string($short->json('access_token'))) {
            return $short;
        }

        return $this->request()->get('oauth/access_token', ['grant_type' => 'fb_exchange_token', 'client_id' => $this->app->setting('app_id'), 'client_secret' => $this->app->credential('app_secret'), 'fb_exchange_token' => $short->json('access_token')]);
    }

    public function me(string $token): Response
    {
        return $this->request()->get('me', ['fields' => 'id,name', 'access_token' => $token]);
    }

    /**
     * The pages the user manages, each with its own page token.
     */
    public function pages(string $token): Response
    {
        return $this->request()->get('me/accounts', ['fields' => 'id,name,access_token', 'limit' => 100, 'access_token' => $token]);
    }

    /**
     * Subscribes the app to a page's lead forms, so new leads can reach the gym.
     */
    public function subscribePage(string $pageId, string $pageToken): Response
    {
        return $this->request()->asForm()->post(rawurlencode($pageId).'/subscribed_apps', ['subscribed_fields' => 'leadgen', 'access_token' => $pageToken]);
    }

    public function adAccounts(string $token): Response
    {
        return $this->request()->get('me/adaccounts', ['fields' => 'id,name', 'limit' => 100, 'access_token' => $token]);
    }

    /**
     * Campaign insights of an ad account between two dates (Y-m-d).
     */
    public function campaignInsights(string $adAccountId, string $token, string $since, string $until): Response
    {
        return $this->request()->get(rawurlencode($adAccountId).'/insights', [
            'level' => 'campaign', 'fields' => implode(',', self::INSIGHT_FIELDS), 'time_range' => json_encode(['since' => $since, 'until' => $until]), 'limit' => 200, 'access_token' => $token,
        ]);
    }

    public static function errorMessage(Response $response): string
    {
        return $response->json('error.error_user_msg') ?? $response->json('error.message') ?? "Facebook returned an error (HTTP {$response->status()}).";
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.facebook.graph_url'), '/').'/'.config('services.facebook.version').'/')->acceptJson()->timeout(20);
    }
}
