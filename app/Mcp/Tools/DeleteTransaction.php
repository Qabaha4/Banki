<?php

namespace App\Mcp\Tools;

use App\Mcp\Permission;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Description('Deletes one transaction. Make sure it is the one the user means before you call this. What is in a locked account cannot be deleted. The user can bring it back in the activity history of the app.')]
#[IsDestructive]
#[IsOpenWorld(false)]
class DeleteTransaction extends MoneyTool
{
    protected function permissions(): array
    {
        return [Permission::DeleteTransactions];
    }

    public function handle(Request $request): ResponseFactory
    {
        $asked = $request->validate(['transaction_id' => ['required', 'string']]);

        $transaction = $this->changeableTransaction($asked['transaction_id']);
        $deleted = $this->describe($transaction);

        DB::transaction(fn () => $transaction->delete());

        return Response::structured([
            'deleted' => true,
            'transaction' => $deleted,
            'note' => 'The user can restore it in the app, under Activity.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'transaction_id' => $schema->string()->description('An id from search_transactions, or from when it was added.')->required(),
        ];
    }
}
