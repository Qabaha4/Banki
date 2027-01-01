<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * What a list is filtered by, from the address bar: anyone can put anything
     * there. Only short text is taken, so a query cannot be broken or made huge.
     *
     * @param  array<int, string>  $names
     * @return array<string, string>
     */
    protected function filters(Request $request, array $names): array
    {
        return array_map(
            fn (string $value) => mb_substr($value, 0, 100),
            array_filter($request->only($names), 'is_string'),
        );
    }
}
