<?php
declare(strict_types=1);

namespace RequestInterop\Interface;

/**
 * [_RequestTypeAliases_][] provides custom PHPStan types to aid static analysis.
 *
 * - ```
 *   request_cookies_array: array<array-key, string|request_cookies_array>
 *   ```
 *    - An `array` representing `$_COOKIE` data up to 16 dimensions.
 *
 * - ```
 *   request_headers_array: array<int|lowercase-string, string>
 *   ```
 *    - An `array` consisting of a header field name string in `lower-kebab-case`
 *      and the corresponding header field value string.
 *
 * - ```
 *   request_body_array: array<array-key, null|scalar|request_body_array>
 *   ```
 *     - An `array` representing `$_POST` data (or other data parsed or decoded
 *       from the request body) up to 16 dimensions.
 *
 * - ```
 *   request_method_string: non-empty-string&uppercase-string
 *   ```
 *     - A `string` representing the HTTP request method.
 *
 * - ```
 *   request_query_array: array<array-key, string|request_query_array>
 *   ```
 *     - An `array` representing `$_GET` data up to 16 dimensions.
 *
 * - ```
 *   request_server_array: array<array-key, string>
 *   ```
 *     - **The `request_server_array` type is `array<array-key, string>` and not
 *       `array<uppercase-string, string>`.** Some servers add `$_SERVER` keys
 *       in mixed case; for example, Microsoft IIS adds `IIS_WasUrlRewritten`.
 *
 * - Notes:
 *
 *     - **The `array-key` type allows for `int` keys.** Typically these keys
 *       are strings, but because of PHP's type-conversion rules for array keys,
 *       a string `'123'` array key will become an integer `123`. Such keys are
 *       unusual in some situations (e.g. as header or cookie names) but are
 *       valid nonetheless.
 *
 *     - **The `request_query_array` type allows only `string` leaf values,
 *       while `request_body_array` allows `null` and any `scalar`.** The
 *       `request_query_array` values correspond to `$_GET`, whose leaf values
 *       are only strings. However, `request_body_array` corresponds to any
 *       parsed or decoded form of the request content body; different parsing
 *       strategies, such as `json_decode()`, may return `null` and various
 *       scalar types.
 *
 *     - **The `*_[00-0F]` types are to enable limited recursion.** PHPStan does
 *       not handle recursive type aliases, so `request_body_array`,
 *       `request_cookies_array`, and `request_query_array` cannot ever refer
 *       back to themselves. As a result, those type aliases refer to the
 *       `*_[00-0F]` types to enable recursion to 16 dimensions. Consumers need
 *       not use these recursion-enabling type aliases.
 *
 *     - **Recursion to 16 dimensions allows 17 nested arrays.** The top
 *       array can hold 16 more levels of arrays, one for each `*_[00-0F]`
 *       type. For example, the query string `a[b][c]...[q]=1`, whose name
 *       has 16 bracketed keys, gives a `$_GET` of 17 nested arrays, which
 *       fits `request_query_array`; a 17th bracketed key gives 18, which
 *       does not.
 *
 * @phpstan-type request_cookies_array    array<array-key, string|request_cookies_array_00>
 * @phpstan-type request_cookies_array_00 array<array-key, string|request_cookies_array_01>
 * @phpstan-type request_cookies_array_01 array<array-key, string|request_cookies_array_02>
 * @phpstan-type request_cookies_array_02 array<array-key, string|request_cookies_array_03>
 * @phpstan-type request_cookies_array_03 array<array-key, string|request_cookies_array_04>
 * @phpstan-type request_cookies_array_04 array<array-key, string|request_cookies_array_05>
 * @phpstan-type request_cookies_array_05 array<array-key, string|request_cookies_array_06>
 * @phpstan-type request_cookies_array_06 array<array-key, string|request_cookies_array_07>
 * @phpstan-type request_cookies_array_07 array<array-key, string|request_cookies_array_08>
 * @phpstan-type request_cookies_array_08 array<array-key, string|request_cookies_array_09>
 * @phpstan-type request_cookies_array_09 array<array-key, string|request_cookies_array_0A>
 * @phpstan-type request_cookies_array_0A array<array-key, string|request_cookies_array_0B>
 * @phpstan-type request_cookies_array_0B array<array-key, string|request_cookies_array_0C>
 * @phpstan-type request_cookies_array_0C array<array-key, string|request_cookies_array_0D>
 * @phpstan-type request_cookies_array_0D array<array-key, string|request_cookies_array_0E>
 * @phpstan-type request_cookies_array_0E array<array-key, string|request_cookies_array_0F>
 * @phpstan-type request_cookies_array_0F array<array-key, string>
 *
 * @phpstan-type request_headers_array array<int|lowercase-string, string>
 *
 * @phpstan-type request_body_array    array<array-key, null|scalar|request_body_array_00>
 * @phpstan-type request_body_array_00 array<array-key, null|scalar|request_body_array_01>
 * @phpstan-type request_body_array_01 array<array-key, null|scalar|request_body_array_02>
 * @phpstan-type request_body_array_02 array<array-key, null|scalar|request_body_array_03>
 * @phpstan-type request_body_array_03 array<array-key, null|scalar|request_body_array_04>
 * @phpstan-type request_body_array_04 array<array-key, null|scalar|request_body_array_05>
 * @phpstan-type request_body_array_05 array<array-key, null|scalar|request_body_array_06>
 * @phpstan-type request_body_array_06 array<array-key, null|scalar|request_body_array_07>
 * @phpstan-type request_body_array_07 array<array-key, null|scalar|request_body_array_08>
 * @phpstan-type request_body_array_08 array<array-key, null|scalar|request_body_array_09>
 * @phpstan-type request_body_array_09 array<array-key, null|scalar|request_body_array_0A>
 * @phpstan-type request_body_array_0A array<array-key, null|scalar|request_body_array_0B>
 * @phpstan-type request_body_array_0B array<array-key, null|scalar|request_body_array_0C>
 * @phpstan-type request_body_array_0C array<array-key, null|scalar|request_body_array_0D>
 * @phpstan-type request_body_array_0D array<array-key, null|scalar|request_body_array_0E>
 * @phpstan-type request_body_array_0E array<array-key, null|scalar|request_body_array_0F>
 * @phpstan-type request_body_array_0F array<array-key, null|scalar>
 *
 * @phpstan-type request_method_string non-empty-string&uppercase-string
 *
 * @phpstan-type request_query_array    array<array-key, string|request_query_array_00>
 * @phpstan-type request_query_array_00 array<array-key, string|request_query_array_01>
 * @phpstan-type request_query_array_01 array<array-key, string|request_query_array_02>
 * @phpstan-type request_query_array_02 array<array-key, string|request_query_array_03>
 * @phpstan-type request_query_array_03 array<array-key, string|request_query_array_04>
 * @phpstan-type request_query_array_04 array<array-key, string|request_query_array_05>
 * @phpstan-type request_query_array_05 array<array-key, string|request_query_array_06>
 * @phpstan-type request_query_array_06 array<array-key, string|request_query_array_07>
 * @phpstan-type request_query_array_07 array<array-key, string|request_query_array_08>
 * @phpstan-type request_query_array_08 array<array-key, string|request_query_array_09>
 * @phpstan-type request_query_array_09 array<array-key, string|request_query_array_0A>
 * @phpstan-type request_query_array_0A array<array-key, string|request_query_array_0B>
 * @phpstan-type request_query_array_0B array<array-key, string|request_query_array_0C>
 * @phpstan-type request_query_array_0C array<array-key, string|request_query_array_0D>
 * @phpstan-type request_query_array_0D array<array-key, string|request_query_array_0E>
 * @phpstan-type request_query_array_0E array<array-key, string|request_query_array_0F>
 * @phpstan-type request_query_array_0F array<array-key, string>
 *
 * @phpstan-type request_server_array array<array-key, string>
 */
interface RequestTypeAliases
{
}
