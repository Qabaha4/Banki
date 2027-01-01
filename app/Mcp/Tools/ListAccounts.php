<?php

namespace App\Mcp\Tools;

use App\Mcp\Permission;
use App\Models\Account;
use App\Models\AiConnection;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Lists the accounts of the user with their ids, currencies and, where allowed, balances. Call this first: the other tools take account ids. When an account has no balance, balance_note says why.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
class ListAccounts extends MoneyTool
{
    /**
     * Every permission needs to know which accounts there are. Balances take
     * the permission to see them.
     */
    protected function permissions(): array
    {
        return Permission::cases();
    }

    public function handle(): ResponseFactory
    {
        $showsBalances = AiConnection::current()->allows(Permission::ViewAccounts);

        $accounts = Account::with('currency')->orderBy('name')->get()->map(function (Account $account) use ($showsBalances): array {
            $withheld = match (true) {
                $this->passcodes->isLocked($account) => 'The account is locked. Its balance and history are only shown in the app. New entries can be added to it.',
                $account->hide_balance => 'The user keeps this balance hidden.',
                ! $showsBalances => 'The user has not allowed this app to see balances.',
                default => null,
            };

            return [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type,
                'currency' => $account->currency?->code,
                'active' => $account->is_active,
                ...$withheld ? ['balance_note' => $withheld] : ['balance' => (float) $account->balance],
            ];
        });

        return Response::structured([
            'today' => $this->calendar->now()->toDateString(),
            'timezone' => $this->calendar->timezone(),
            'accounts' => $accounts->all(),
        ]);
    }
}
