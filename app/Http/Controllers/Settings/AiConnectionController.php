<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Mcp\Permission;
use App\Models\AiConnection;
use App\Services\AiAccess;
use App\Services\ReaderCalendar;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Client;

/**
 * The AI apps a user has let in, and the page where a new one asks to be.
 */
class AiConnectionController extends Controller
{
    public function __construct(private AiAccess $access) {}

    public function index(Request $request): Response
    {
        return Inertia::render('settings/AiApps', [
            'address' => route('mcp'),
            'allowed' => array_column($this->access->allowedFor($request->user()), 'value'),
            'timezones' => fn () => DateTimeZone::listIdentifiers(),
            'connections' => $request->user()->aiConnections()->latest()->get()->map(fn (AiConnection $connection) => [
                'id' => $connection->id,
                'name' => $connection->name,
                'permissions' => array_column($connection->granted(), 'value'),
                'timezone' => $connection->timezone ?? config('app.timezone'),
                'connected_at' => $connection->created_at->toIso8601String(),
                'last_used_at' => $connection->last_used_at?->toIso8601String(),
                'live' => $connection->isLive(),
            ]),
        ]);
    }

    /**
     * The page on which the user lets an app in. Passport shows it.
     */
    public function create(Client $client, string $authToken, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        if (! $request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $address = $request->query('redirect_uri', $client->redirect_uris[0] ?? '');
        $host = parse_url($address, PHP_URL_HOST);

        return Inertia::render('auth/ConnectApp', [
            'app' => $client->name,
            'host' => $host,
            'onThisComputer' => in_array($host, ['localhost', '127.0.0.1', '[::1]'], true),
            'email' => $request->user()->email,
            'permissions' => array_map(fn (Permission $permission) => [
                'name' => $permission->value,
                'onlyReads' => $permission->onlyReads(),
            ], $this->access->allowedFor($request->user())),
            'timezone' => app(ReaderCalendar::class)->timezone(),
            'authToken' => $authToken,
            'csrfToken' => csrf_token(),
        ])->toResponse($request);
    }

    public function update(Request $request, AiConnection $connection): RedirectResponse
    {
        abort_if($connection->user_id !== $request->user()->id, 403);

        $chosen = $request->validate([
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [Rule::in(array_column($this->access->allowedFor($request->user()), 'value'))],
            'timezone' => ['sometimes', Rule::in(DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC))],
        ]);

        $connection->update($chosen);

        return back();
    }

    public function destroy(Request $request, AiConnection $connection): RedirectResponse
    {
        abort_if($connection->user_id !== $request->user()->id, 403);

        $connection->disconnect();

        return back()->with('success', __('App disconnected.'));
    }
}
