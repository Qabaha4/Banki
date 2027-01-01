<?php

namespace App\Mcp\Tools\Concerns;

use App\Http\Requests\TransactionRequest;
use App\Models\AiConnection;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

trait AddsTransactions
{
    /**
     * Adds a transaction once. When an answer gets lost, apps send the same
     * thing again, so the same thing within a few minutes has to be confirmed.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $asked  What the app sent.
     */
    private function add(array $data, array $asked, bool $again): ResponseFactory
    {
        ksort($asked);
        $key = 'ai-added:'.hash('xxh128', AiConnection::current()->id.static::class.json_encode($asked));

        return Cache::lock("{$key}:lock", 10)->block(5, function () use ($key, $data, $again): ResponseFactory {
            $earlier = $again ? null : Transaction::find(Cache::get($key));

            if ($earlier) {
                return Response::structured([
                    'added' => false,
                    'reason' => 'This exact transaction was already added a few minutes ago, so nothing was added now. If the user really means a second one, call this again with add_again set to true.',
                    'transaction' => $this->describe($earlier),
                ]);
            }

            $transaction = DB::transaction(fn () => Transaction::create(TransactionRequest::check($data)));
            Cache::put($key, $transaction->id, now()->addMinutes(10));

            return Response::structured(['added' => true, 'transaction' => $this->describe($transaction)]);
        });
    }
}
