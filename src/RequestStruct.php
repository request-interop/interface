<?php
declare(strict_types=1);

namespace RequestInterop\Interface;

use StreamInterop\Interface\StringableStream;
use UploadInterop\Interface\UploadTypeAliases;
use UriInterop\Interface\UriStruct;

/**
 *
 * [_RequestStruct_][] represents the current request values and
 * input stream.
 *
 * - Directives:
 *
 *     - Implementations MUST retain their properties in such way that they
 *       remain independent of the superglobal arrays.
 *
 * - Notes:
 *
 *     - **The interface defines readable properties, not getter methods.** PHP
 *       superglobals are presented as variables and not as functions; using
 *       properties instead of methods maintains symmetry with the language.
 *       In addition, using things like array access and null-coalesce against a
 *       property looks more idiomatic in PHP than with a getter method; it is
 *       the difference between `$request->query['foo'] ?? 'bar'` and
 *       `$request->getQuery()['foo'] ?? 'bar'` or
 *       `$request->query->get('foo', 'bar')`.
 *
 *     - **The interface defines property hooks for `get` but not `set`.** The
 *       interface only guarantees readability; writability is outside the scope
 *       of this package.
 *
 *     - **The properties and the superglobals are to be decoupled from each
 *       other.** For example, this means that a change to `$_GET` does not
 *       result in a corresponding change to `$query`. This is to keep the
 *       request object free from global mutable state.
 *
 *     - **A copy of a superglobal still shares its references.** When other
 *       code holds a reference to an element, as after
 *       `$foo = &$_GET['foo']`, a plain `$this->query = $_GET` carries that
 *       reference into the property, so a later change to `$foo` or to
 *       `$_GET['foo']` changes `$query` too, and the property does not remain
 *       independent of `$_GET`. An implementation can copy each element by
 *       value, descending into nested arrays, so that the property shares no
 *       references with the superglobal.
 *
 *     - **A copy of a superglobal can nest deeper than its property type
 *       allows.** PHP keeps a `$_GET`, `$_POST`, or `$_COOKIE` name with up
 *       to `max_input_nesting_level` bracketed keys, 64 by default, so a copy
 *       of `$_GET` can nest 65 arrays where `request_query_array` allows 17.
 *       `max_input_nesting_level` is a php.ini setting that `ini_set()`
 *       cannot change; at 16, it keeps `$_GET`, `$_POST`, and `$_COOKIE`
 *       within 17 nested arrays.
 *
 * @phpstan-import-type request_cookies_array from RequestTypeAliases
 * @phpstan-import-type request_headers_array from RequestTypeAliases
 * @phpstan-import-type request_body_array from RequestTypeAliases
 * @phpstan-import-type request_method_string from RequestTypeAliases
 * @phpstan-import-type request_query_array from RequestTypeAliases
 * @phpstan-import-type request_server_array from RequestTypeAliases
 * @phpstan-import-type upload_structs_array from UploadTypeAliases
 */
interface RequestStruct
{
    /**
     * Corresponds to a parsed array of the request body content.
     *
     * - Directives:
     *
     *     - Implementations SHOULD populate the property value from a copy of
     *       the `$_POST` superglobal array but MAY use some other data source,
     *       such as a parsed or decoded representation of the request body.
     *
     * - Notes:
     *
     *     - **`$_POST` is empty unless the method is exactly `POST`.** PHP
     *       parses a form body into `$_POST` only for `POST` in uppercase; for
     *       `PUT`, `PATCH`, `DELETE`, or a lowercase `post`, the body is only
     *       in `php://input`. An implementation that uppercases the method and
     *       copies `$_POST` thus reports a `post` request as a `POST` with an
     *       empty `$body`. An implementation can parse such a body itself, as
     *       Symfony does for a form-urlencoded `PUT`, `PATCH`, or `DELETE`.
     *
     *     - **`request_parse_body()` returns empty arrays once `php://input`
     *       has been read.** It parses a form-urlencoded or multipart body
     *       that PHP left in `php://input` only if the script has not yet read
     *       a byte of it. An implementation that reads `php://input` for
     *       `$bodyStream` before calling it gets an empty `$body`. For a
     *       `POST` with `enable_post_data_reading` off, or a request whose
     *       method is not exactly `POST`, an implementation can call
     *       `request_parse_body()` first; for a form-urlencoded body,
     *       `php://input` then still holds the body, and for a multipart body,
     *       `php://input` is then empty, as it is for a multipart `POST`. A
     *       second call returns empty arrays and leaves `php://input` empty,
     *       so a factory that calls `request_parse_body()` in each
     *       `newRequest()` gives its second request an empty `$body` and
     *       `$bodyStream`. For a `POST` with `enable_post_data_reading` on,
     *       calling `request_parse_body()` can leave `php://input` empty,
     *       whether the body is form-urlencoded, JSON, or of another type.
     *
     * @var request_body_array
     */
    public array $body { get; }

    /**
     * A [_StringableStream_][] corresponding to the unparsed body content.
     *
     * - Directives:
     *
     *     - Implementations SHOULD use `php://input` as the encapsulated
     *       resource but MAY use some other data source.
     *
     * - Notes:
     *
     *     - **This property is a [Stream-Interop][] [_StringableStream_][].**
     *       Although most of the researched projects use a `string` proper for
     *       the raw body content, some use a resource. A [_StringableStream_][]
     *       allows for treating the content as either a string or a resource
     *       stream.
     *
     *     - **`php://input` is empty for a `multipart/form-data` POST.** PHP
     *       parses such a body into `$_POST` and `$_FILES` without keeping it
     *       for `php://input`. With `enable_post_data_reading` off, PHP leaves
     *       the body in `php://input` instead, and `$_POST` and `$_FILES` stay
     *       empty.
     *
     *     - **`subString()` with a negative offset can fail on `php://input`.**
     *       For a `POST` with `enable_post_data_reading` off, or a request
     *       whose method is not exactly `POST`, such as `PUT`, `PATCH`, or a
     *       lowercase `post`, PHP reads the body only as the script reads
     *       `php://input`; under CGI, seeking to a negative offset from the
     *       end of a freshly opened `php://input` failed for each of them, and
     *       seeking to the end reported success but left the pointer at the
     *       start. An implementation can read the whole body before its first
     *       seek, or encapsulate a `php://memory` copy of `php://input`, which
     *       counts as some other data source. For a 5 MB `PUT` under CGI,
     *       reading the whole body in 64 KB chunks raised `memory_get_usage()`
     *       by 17 KB, while a `php://memory` copy raised it by about the size
     *       of the body.
     */
    public StringableStream $bodyStream { get; }

    /**
     * Corresponds to an array of the request cookie values.
     *
     * - Directives:
     *
     *     - Implementations SHOULD populate the property value from a copy of
     *       the `$_COOKIE` superglobal array but MAY use some other data source.
     *
     * @var request_cookies_array
     */
    public array $cookies { get; }

    /**
     * Corresponds to an array of the request headers.
     *
     * - Directives:
     *
     *     - Implementations SHOULD derive the property value from the
     *       `$server` array but MAY use some other data source.
     *
     *     - Implementations MUST normalize each header field array key to
     *       `lower-kebab-case`.
     *
     * - Notes:
     *
     *     - **Two headers can appear without the `HTTP_` prefix.** Most request
     *       headers appear in `$server` under `HTTP_*` keys, such as
     *       `HTTP_ACCEPT`. `Content-Type` and `Content-Length` also appear as
     *       `CONTENT_TYPE` and `CONTENT_LENGTH`, and under Apache with
     *       `mod_php` they appear only there. Under nginx with its stock
     *       `fastcgi_params`, those two keys are present but empty when the
     *       request has neither header, so an implementation can leave out an
     *       empty one. Under nginx and PHP's built-in web server,
     *       `CONTENT_TYPE` and `HTTP_CONTENT_TYPE` hold the same value for a
     *       request with one `Content-Type` header, and `CONTENT_LENGTH` and
     *       `HTTP_CONTENT_LENGTH` hold the same value when both are present.
     *
     *     - **`CONTENT_TYPE` and `HTTP_CONTENT_TYPE` can differ.** For a
     *       request with two `Content-Type` headers, nginx 1.22 gives
     *       `CONTENT_TYPE` the first and `HTTP_CONTENT_TYPE` the last, while
     *       nginx 1.23 and later, like PHP's built-in web server, give both
     *       keys the two values joined by a comma. PHP parses the body for
     *       `$_POST` and `request_parse_body()` by the type in
     *       `CONTENT_TYPE`, or by the first of two joined types, so an
     *       implementation that takes `CONTENT_TYPE` gives the type PHP parsed
     *       the body as.
     *
     *     - **`Authorization` can be missing from `$server`.** Under Apache
     *       with `mod_php`, `$server` has no `HTTP_AUTHORIZATION` unless the
     *       server configuration adds it, as Apache's `CGIPassAuth` does. PHP
     *       still gives `PHP_AUTH_USER` and `PHP_AUTH_PW` for a `Basic` header
     *       and `PHP_AUTH_DIGEST` for a `Digest` one, but no `$server` value
     *       holds a header with another scheme, such as `Bearer`. As Diactoros
     *       does, an implementation can read the header from
     *       `apache_request_headers()` when `HTTP_AUTHORIZATION` is missing,
     *       which counts as some other data source. An implementation can
     *       rebuild a `Basic` header from `PHP_AUTH_USER` and `PHP_AUTH_PW`,
     *       as Symfony does. `PHP_AUTH_DIGEST` holds the header without its
     *       scheme: `Digest username="u", realm="r"` gives
     *       `username="u", realm="r"`.
     *
     *     - **`Authorization` can appear only as
     *       `REDIRECT_HTTP_AUTHORIZATION`.** Under Apache with PHP-FPM through
     *       `mod_proxy_fcgi`, no `$server` value holds the header unless the
     *       server configuration adds it, as an `.htaccess` rewrite rule that
     *       sets `HTTP_AUTHORIZATION` can. When a later rule in that file
     *       rewrites the request to a front controller with the `[END]` flag,
     *       `$server` has `REDIRECT_HTTP_AUTHORIZATION` instead, and
     *       `apache_request_headers()` does not return the header. As
     *       Diactoros does, an implementation can read
     *       `REDIRECT_HTTP_AUTHORIZATION` when `HTTP_AUTHORIZATION` is
     *       missing.
     *
     * @var request_headers_array
     */
    public array $headers { get; }

    /**
     * Corresponds to the request method.
     *
     * - Directives:
     *
     *     - Implementations SHOULD derive the property value from the
     *       `$server` array `'REQUEST_METHOD'` value but MAY use some
     *       other data source.
     *
     * - Notes:
     *
     *     - **`REQUEST_METHOD` can be missing or lowercase.** Under the CLI,
     *       `$_SERVER` has no `REQUEST_METHOD`, and PHP keeps the method as the
     *       server passed it; for example, under Apache with `mod_php`, a
     *       request sent with the method `get` gives `'get'`. As Symfony's
     *       `getMethod()` does, an implementation can uppercase the value and
     *       use `GET` when it is missing, so that the property value fits the
     *       `request_method_string` type.
     *
     * @var request_method_string
     */
    public string $method { get; }

    /**
     * Corresponds to an array of the request query values.
     *
     * - Directives:
     *
     *     - Implementations SHOULD populate the property value from a copy of
     *       the `$_GET` superglobal array but MAY use some other data source.
     *
     * - Notes:
     *
     *     - **There is no requirement to keep `$query` and `$uri->queryParams`
     *       in sync.** Though they may originate from the same source, their
     *       values might diverge from each other.
     *
     * @var request_query_array
     */
    public array $query { get; }

    /**
     * Corresponds to an array of server and execution environment values.
     *
     * - Directives:
     *
     *     - Implementations SHOULD populate the property value from a copy of
     *       the `$_SERVER` superglobal array but MAY use some other data source.
     *
     * - Notes:
     *
     *     - **A copy of `$_SERVER` can hold values that are not strings.** PHP
     *       adds `REQUEST_TIME` as an `int` and `REQUEST_TIME_FLOAT` as a
     *       `float`, and when `register_argc_argv` is on, it adds `argv` as an
     *       `array` and `argc` as an `int`. An implementation can cast the
     *       scalar values to strings and leave out the arrays, so that the
     *       property value fits the `request_server_array` type. A `(string)`
     *       cast rounds a `float` to the `precision` setting, 14 significant
     *       digits by default, so `1700000000.123456` becomes
     *       `'1700000000.1235'`, while `var_export()` keeps every digit.
     *
     * @var request_server_array
     */
    public array $server { get; }

    /**
     * An array of [_UploadStruct_][] instances corresponding to the uploaded
     * files in the request.
     *
     * - Directives:
     *
     *     - Implementations SHOULD derive the property value from the `$_FILES`
     *       superglobal array but MAY use some other data source.
     *
     * - Notes:
     *
     *     - **This property is an [Upload-Interop][] [`upload_structs_array`][].**
     *       Thus, `$uploads` takes the place of a `$_FILES` superglobal equivalent.
     *
     *     - **An [_UploadStructFactory_][] can build this value from
     *       `$_FILES`.** Its `newUploadsFromFiles()` method returns an
     *       `upload_structs_array` indexed as the `$_FILES` fields were, and
     *       can throw an [_UploadThrowable_][] for some combinations of field
     *       names, such as a file field named `h[error]` followed by one
     *       named `h`.
     *
     *     - **`$_FILES` is empty unless the method is exactly `POST`.** As
     *       with `$_POST`, PHP parses a `multipart/form-data` body into
     *       `$_FILES` only for `POST` in uppercase. For a multipart `PUT`,
     *       `PATCH`, `DELETE`, or a lowercase `post`, the second array that
     *       `request_parse_body()` returns holds the files, in the shape
     *       `$_FILES` has for a `POST`. An implementation can pass that array
     *       to `newUploadsFromFiles()`, which counts as some other data
     *       source.
     *
     * @var upload_structs_array
     */
    public array $uploads { get; }

    /**
     * A [_UriStruct_][] corresponding to the requested URI.
     *
     * - Directives:
     *
     *     - Implementations SHOULD derive the property value from the
     *       `$server` array but MAY use some other data source.
     *
     * - Notes:
     *
     *     - **This property is a [Uri-Interop][] [_UriStruct_][].** Although
     *       most of the researched projects use a `string` for the request URI,
     *       some use an object. A [_UriStruct_][] allows for treating the URI
     *       as either an object or a string.
     */
    public UriStruct $uri { get; }
}
