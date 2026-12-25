<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\MessagingAccount;
use App\Support\BranchContext;
use App\Support\FacebookGraph;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Instagram & Facebook Ads Connect: log in with Facebook, subscribe pages to lead forms and see campaign insights.
 */
class AdsConnectController extends Controller
{
    private const string STATE_KEY = 'ads_connect_state';

    private function account(BranchContext $context): MessagingAccount
    {
        return MessagingAccount::for($context->gymOrFail(), 'facebook');
    }

    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate([
            'ad_account' => ['nullable', 'string', 'max:40', 'regex:/^act_\d+$/'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
        $account = $this->account($context);
        $graph = FacebookGraph::app();
        $token = $account->credential('user_token');
        $adAccounts = [];
        $insights = [];
        $error = null;
        $from = $filters['from'] ?? today()->subDays(29)->toDateString();
        $to = $filters['to'] ?? today()->toDateString();
        if ($graph && $token) {
            try {
                $accounts = $graph->adAccounts($token);
                $accounts->successful() ? $adAccounts = collect($accounts->json('data', []))->pluck('name', 'id')->all() : $error = FacebookGraph::errorMessage($accounts);
                $selected = $filters['ad_account'] ?? array_key_first($adAccounts);
                if ($selected && isset($adAccounts[$selected])) {
                    $response = $graph->campaignInsights($selected, $token, $from, $to);
                    $response->successful() ? $insights = $response->json('data', []) : $error = FacebookGraph::errorMessage($response);
                }
            } catch (ConnectionException) {
                $error = 'Facebook could not be reached. Try again in a moment.';
            }
        }

        return view('gym.ads-connect.index', [
            'appReady' => $graph !== null, 'account' => $account, 'connected' => $token !== null, 'pages' => $account->setting('pages', []),
            'adAccounts' => $adAccounts, 'insights' => $insights, 'error' => $error, 'from' => $from, 'to' => $to, 'selectedAccount' => $filters['ad_account'] ?? array_key_first($adAccounts),
        ]);
    }

    /**
     * Sends the owner to Facebook Login with a one-time state that the callback checks.
     */
    public function connect(Request $request, BranchContext $context): RedirectResponse
    {
        $context->gymOrFail();
        $graph = FacebookGraph::app() ?? abort(404);
        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, $state);

        return redirect()->away($graph->loginUrl(route('gym.ads-connect.callback'), $state));
    }

    public function callback(Request $request, BranchContext $context): RedirectResponse
    {
        $expected = $request->session()->pull(self::STATE_KEY);
        $graph = FacebookGraph::app() ?? abort(404);
        if (! is_string($expected) || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('gym.ads-connect.index')->withErrors(['facebook' => 'The Facebook login could not be verified. Please try again.']);
        }
        if (! $request->filled('code')) {
            return redirect()->route('gym.ads-connect.index')->withErrors(['facebook' => 'Facebook login was cancelled.']);
        }
        try {
            $token = $graph->exchangeCode((string) $request->query('code'), route('gym.ads-connect.callback'));
            if (! $token->successful() || ! is_string($token->json('access_token'))) {
                return redirect()->route('gym.ads-connect.index')->withErrors(['facebook' => FacebookGraph::errorMessage($token)]);
            }
            $userToken = $token->json('access_token');
            $me = $graph->me($userToken);
            $pages = $graph->pages($userToken);
        } catch (ConnectionException) {
            return redirect()->route('gym.ads-connect.index')->withErrors(['facebook' => 'Facebook could not be reached. Try again in a moment.']);
        }
        $account = $this->account($context);
        $pageList = collect($pages->successful() ? $pages->json('data', []) : []);
        $account->credentials = ['user_token' => $userToken, 'page_tokens' => $pageList->pluck('access_token', 'id')->all()];
        $account->settings = [
            'user_name' => $me->json('name'),
            'pages' => $pageList->map(fn (array $page): array => ['id' => (string) $page['id'], 'name' => (string) $page['name'], 'subscribed' => false])->values()->all(),
        ];
        $account->verified_at = now();
        $account->save();

        return redirect()->route('gym.ads-connect.index')->with('status', 'Facebook connected.');
    }

    public function subscribe(string $page, BranchContext $context): RedirectResponse
    {
        $account = $this->account($context);
        $graph = FacebookGraph::app() ?? abort(404);
        $pageToken = $account->credentials['page_tokens'][$page] ?? null;
        abort_unless(is_string($pageToken), 404);
        try {
            $response = $graph->subscribePage($page, $pageToken);
        } catch (ConnectionException) {
            return back()->withErrors(['facebook' => 'Facebook could not be reached. Try again in a moment.']);
        }
        if (! $response->successful() || $response->json('success') !== true) {
            return back()->withErrors(['facebook' => FacebookGraph::errorMessage($response)]);
        }
        $account->settings = [...$account->settings, 'pages' => collect($account->setting('pages', []))->map(fn (array $item): array => $item['id'] === $page ? [...$item, 'subscribed' => true] : $item)->all()];
        $account->save();

        return back()->with('status', 'Page subscribed to lead forms.');
    }

    public function disconnect(BranchContext $context): RedirectResponse
    {
        $account = $this->account($context);
        if ($account->exists) {
            $account->delete();
        }

        return redirect()->route('gym.ads-connect.index')->with('status', 'Facebook disconnected.');
    }
}
