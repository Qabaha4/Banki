<?php

namespace App\Http\Controllers\Auth;

use App\Mcp\Permission;
use App\Models\AuditLog;
use App\Services\AiAccess;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use League\OAuth2\Server\AuthorizationServer;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets an AI app in, with what the user ticked.
 */
class ApproveAiConnectionController extends ApproveAuthorizationController
{
    public function __construct(
        AuthorizationServer $server,
        private ClientRepository $clients,
        private AiAccess $access,
    ) {
        parent::__construct($server);
    }

    public function approve(Request $request, ResponseInterface $psrResponse): Response
    {
        $user = $request->user();
        abort_unless($user->hasVerifiedEmail(), 403);

        $chosen = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => [Rule::in(array_column($this->access->allowedFor($user), 'value'))],
            'timezone' => ['nullable', 'string'],
        ]);

        $authRequest = $this->getAuthRequestFromSession($request);
        $client = $this->clients->find($authRequest->getClient()->getIdentifier());

        $user->aiConnections()->updateOrCreate(['client_id' => $client->getKey()], [
            'name' => Str::limit($client->name, 60),
            'permissions' => array_column(Permission::among($chosen['permissions']), 'value'),
            'timezone' => in_array($chosen['timezone'] ?? null, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true) ? $chosen['timezone'] : null,
        ]);

        AuditLog::record('ai_connected', $user, 'Let in the AI app '.Str::limit($client->name, 60));

        $authRequest->setAuthorizationApproved(true);

        return $this->withErrorHandling(fn () => $this->convertResponse(
            $this->server->completeAuthorizationRequest($authRequest, $psrResponse)
        ));
    }
}
