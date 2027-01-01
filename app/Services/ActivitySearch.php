<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Searches activity by the words the reader sees. Descriptions are stored in
 * English and written again for display, so each word is looked up in the
 * wording of the reader's language and turned into what was recorded.
 */
class ActivitySearch
{
    private const TRANSACTION_ACTIONS = ['created', 'updated', 'deleted', 'restored'];

    private const TRANSACTION_TYPES = ['income', 'expense', 'transfer'];

    private const ACCOUNT_TEXTS = [
        'Created account',
        'Updated account',
        'Restored account',
        'Deleted account',
        'Exported report for account',
        'Printed report for account',
    ];

    private const PLAIN_TEXTS = [
        'Verified app passcode',
        'Failed passcode verification attempt',
        'Changed app passcode',
        'Set app passcode',
        'Disabled app passcode',
        'Hidden dashboard balance',
        'Shown dashboard balance',
    ];

    /**
     * Keeps entries that contain every word of the search.
     *
     * @param  Builder<Activity>  $query
     */
    public function apply(Builder $query, string $search): void
    {
        // Each word costs queries of its own.
        foreach (array_slice($this->words($search), 0, 8) as $word) {
            $query->where(fn (Builder $entry) => $this->matchWord($entry, $word));
        }
    }

    /**
     * @param  Builder<Activity>  $entry
     */
    private function matchWord(Builder $entry, string $word): void
    {
        $accounts = Account::query()
            ->where('name', 'like', "%{$word}%")
            ->orWhereHas('currency', fn (Builder $currency) => $currency->where('code', $word))
            ->pluck('id');

        $entry->where('description', 'like', "%{$word}%")
            ->orWhere('metadata->account_name', 'like', "%{$word}%")
            ->orWhereIn('metadata->account_id', $accounts)
            ->orWhereIn('description', $this->containing($word, self::PLAIN_TEXTS));

        foreach ($this->containing($word, self::ACCOUNT_TEXTS, " ':name'") as $text) {
            $entry->orWhere(fn (Builder $about) => $about
                ->where('subject_type', Account::class)
                ->where('description', 'like', "{$text} '%"));
        }

        $actions = array_filter(self::TRANSACTION_ACTIONS, fn (string $action) => $this->contains(
            __(ucfirst($action).' :type of :amount', ['type' => '', 'amount' => '']), $word
        ));
        $types = array_filter(self::TRANSACTION_TYPES, fn (string $type) => $this->contains(__($type), $word));
        $amount = $this->amount($word);

        $entry->orWhere(fn (Builder $about) => $about
            ->where('subject_type', Transaction::class)
            ->where(fn (Builder $transaction) => $transaction
                ->whereIn('action', $actions)
                ->orWhereIn('metadata->type', $types)
                ->when($amount, fn (Builder $figure) => $figure->orWhere('metadata->amount', 'like', "{$amount}%"))));
    }

    /**
     * The stored texts whose wording for the reader contains the word.
     *
     * @param  array<int, string>  $texts
     * @return array<int, string>
     */
    private function containing(string $word, array $texts, string $suffix = ''): array
    {
        return array_values(array_filter(
            $texts,
            fn (string $text) => $this->contains(__($text.$suffix, ['name' => '']), $word)
        ));
    }

    private function contains(string $text, string $word): bool
    {
        return str_contains($this->fold($text), $this->fold($word));
    }

    /**
     * Arabic is often typed without its hamzas, dots and vowel marks.
     */
    private function fold(string $text): string
    {
        $text = preg_replace('/[\x{0640}\x{064B}-\x{0652}]/u', '', Str::lower($text));

        return strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
    }

    /**
     * @return array<int, string>
     */
    private function words(string $search): array
    {
        // Text copied from the page carries invisible direction marks.
        $words = preg_split('/\s+/u', preg_replace('/\p{Cf}/u', '', $search), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(
            array_map(fn (string $word) => preg_replace('/^[\'"«»،,.:]+|[\'"«»،,.:]+$/u', '', $word), $words),
            fn (string $word) => $word !== ''
        ));
    }

    /**
     * The figure in a word such as "$1,234.50" or "١٠٫٥٠", if it is one.
     */
    private function amount(string $word): ?string
    {
        $word = strtr($word, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٫' => '.', '٬' => '', ',' => '',
        ]);

        return preg_match('/^[^\w.]*(\d+(?:\.\d+)?)$/u', $word, $parts) ? $parts[1] : null;
    }
}
