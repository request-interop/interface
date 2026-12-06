# Request-Interop Standard Interface Package

Request-Interop provides an interoperable package of standard interfaces for
encapsulating readable server-side request values in PHP 8.4 or later, in
order to reduce the global mutable state problems that exist with PHP
superglobals. It reflects, refines, and reconciles the common practices
identified within [several pre-existing projects][README-RESEARCH.md].

The key words "MUST", "MUST NOT", "REQUIRED", "SHALL", "SHALL NOT", "SHOULD",
"SHOULD NOT", "RECOMMENDED",  "MAY", and "OPTIONAL" in this document are to be
interpreted as described in [BCP 14][] ([RFC 2119][], [RFC 8174][]).

## Interfaces

This package defines the following interfaces:

- [_RequestStruct_][] represents the current request values and input stream.

- [_RequestStructFactory_][] affords creating a new [_RequestStruct_][] instance for the current request.

- [_RequestThrowable_][] extends [_Throwable_][] to mark an [_Exception_][] as request-related.

- [_RequestTypeAliases_][] provides custom PHPStan types to aid static analysis.

### _RequestStruct_

[_RequestStruct_][] represents the current request values and
input stream.

- Directives:

    - Implementations MUST retain their properties in such way that they
      remain independent of the superglobal arrays.

- Notes:

    - **The interface defines readable properties, not getter methods.** PHP
      superglobals are presented as variables and not as functions; using
      properties instead of methods maintains symmetry with the language.
      In addition, using things like array access and null-coalesce against a
      property looks more idiomatic in PHP than with a getter method; it is
      the difference between `$request->query['foo'] ?? 'bar'` and
      `$request->getQuery()['foo'] ?? 'bar'` or
      `$request->query->get('foo', 'bar')`.

    - **The interface defines property hooks for `get` but not `set`.** The
      interface only guarantees readability; writability is outside the scope
      of this package.

    - **The properties and the superglobals are to be decoupled from each
      other.** For example, this means that a change to `$_GET` does not
      result in a corresponding change to `$query`. This is to keep the
      request object free from global mutable state.

    - **A copy of a superglobal still shares its references.** When other
      code holds a reference to an element, as after
      `$foo = &$_GET['foo']`, a plain `$this->query = $_GET` carries that
      reference into the property, so a later change to `$foo` or to
      `$_GET['foo']` changes `$query` too, and the property does not remain
      independent of `$_GET`. An implementation can copy each element by
      value, descending into nested arrays, so that the property shares no
      references with the superglobal.

    - **A copy of a superglobal can nest deeper than its property type
      allows.** PHP keeps a `$_GET`, `$_POST`, or `$_COOKIE` name with up
      to `max_input_nesting_level` bracketed keys, 64 by default, so a copy
      of `$_GET` can nest 65 arrays where `request_query_array` allows 17.
      `max_input_nesting_level` is a php.ini setting that `ini_set()`
      cannot change; at 16, it keeps `$_GET`, `$_POST`, and `$_COOKIE`
      within 17 nested arrays.

#### _RequestStruct_ Properties

- ```php
  public request_body_array $body { get; }
  ```
    - Corresponds to a parsed array of the request body content.

    - Directives:

        - Implementations SHOULD populate the property value from a copy of
          the `$_POST` superglobal array but MAY use some other data source,
          such as a parsed or decoded representation of the request body.

    - Notes:

        - **`$_POST` is empty unless the method is exactly `POST`.** PHP
          parses a form body into `$_POST` only for `POST` in uppercase; for
          `PUT`, `PATCH`, `DELETE`, or a lowercase `post`, the body is only
          in `php://input`. An implementation that uppercases the method and
          copies `$_POST` thus reports a `post` request as a `POST` with an
          empty `$body`. An implementation can parse such a body itself.

        - **`request_parse_body()` returns empty arrays once the script or an
          earlier call has read the body.** It parses a form-urlencoded or
          multipart body that PHP left in `php://input` only if no byte of it
          has been read yet. An implementation that reads `php://input` for
          `$bodyStream` before calling it gets an empty `$body`. For a `POST`
          with `enable_post_data_reading` off, or a request whose method is
          not exactly `POST`, an implementation can call
          `request_parse_body()` first; for a form-urlencoded body,
          `php://input` then still holds the body, and for a multipart body,
          `php://input` is then empty, as it is for a multipart `POST`. A
          second call also leaves `php://input` empty, so a factory that
          calls `request_parse_body()` in each `newRequest()` gives its
          second request an empty `$body` and `$bodyStream`. For a `POST`
          with `enable_post_data_reading` on, calling `request_parse_body()`
          can leave `php://input` empty, whether the body is form-urlencoded,
          JSON, or of another type.

- ```php
  public StreamInterop\Interface\StringableStream $bodyStream { get; }
  ```
    - A [_StringableStream_][] corresponding to the unparsed body content.

    - Directives:

        - Implementations SHOULD use `php://input` as the encapsulated
          resource but MAY use some other data source.

    - Notes:

        - **This property is a [Stream-Interop][] [_StringableStream_][].**
          Although most of the researched projects use a `string` proper for
          the raw body content, some use a resource. A [_StringableStream_][]
          allows for treating the content as either a string or a resource
          stream.

        - **`php://input` is empty for a `multipart/form-data` POST.** PHP
          parses such a body into `$_POST` and `$_FILES` without keeping it
          for `php://input`. With `enable_post_data_reading` off, PHP leaves
          the body in `php://input` instead, and `$_POST` and `$_FILES` stay
          empty.

        - **`subString()` with a negative offset can fail on `php://input`.**
          For a `POST` with `enable_post_data_reading` off, or a request
          whose method is not exactly `POST`, such as `PUT`, `PATCH`, or a
          lowercase `post`, PHP reads the body only as the script reads
          `php://input`; under CGI, seeking to a negative offset from the
          end of a freshly opened `php://input` failed for each of them, and
          seeking to the end reported success but left the pointer at the
          start. An implementation can read the whole body before its first
          seek, or encapsulate a `php://memory` copy of `php://input`, which
          counts as some other data source. For a 5 MB `PUT` under CGI,
          reading the whole body in 64 KB chunks raised `memory_get_usage()`
          by 17 KB, while a `php://memory` copy raised it by about the size
          of the body.

- ```php
  public request_cookies_array $cookies { get; }
  ```
    - Corresponds to an array of the request cookie values.

    - Directives:

        - Implementations SHOULD populate the property value from a copy of
          the `$_COOKIE` superglobal array but MAY use some other data source.

- ```php
  public request_headers_array $headers { get; }
  ```
    - Corresponds to an array of the request headers.

    - Directives:

        - Implementations SHOULD derive the property value from the
          `$server` array but MAY use some other data source.

        - Implementations MUST normalize each header field array key to
          `lower-kebab-case`.

    - Notes:

        - **Two headers can appear without the `HTTP_` prefix.** Most request
          headers appear in `$server` under `HTTP_*` keys, such as
          `HTTP_ACCEPT`. `Content-Type` and `Content-Length` also appear as
          `CONTENT_TYPE` and `CONTENT_LENGTH`, and under Apache with
          `mod_php` they appear only there. Under nginx with its stock
          `fastcgi_params`, those two keys are present but empty when the
          request has neither header, so an implementation can leave out an
          empty one. Under nginx and PHP's built-in web server,
          `CONTENT_TYPE` and `HTTP_CONTENT_TYPE` hold the same value for a
          request with one `Content-Type` header, and `CONTENT_LENGTH` and
          `HTTP_CONTENT_LENGTH` hold the same value when both are present.

        - **`CONTENT_TYPE` and `HTTP_CONTENT_TYPE` can differ.** For a
          request with two `Content-Type` headers, nginx 1.22 gives
          `CONTENT_TYPE` the first and `HTTP_CONTENT_TYPE` the last, while
          nginx 1.23 and later, like PHP's built-in web server, give both
          keys the two values joined by a comma. PHP parses the body for
          `$_POST` and `request_parse_body()` by the type in
          `CONTENT_TYPE`, or by the first of two joined types, so an
          implementation that takes `CONTENT_TYPE` gives the type PHP parsed
          the body as.

        - **`Authorization` can be missing from `$server`.** Under Apache
          with `mod_php`, `$server` has no `HTTP_AUTHORIZATION` unless the
          server configuration adds it, as Apache's `CGIPassAuth` does. PHP
          still gives `PHP_AUTH_USER` and `PHP_AUTH_PW` for a `Basic` header
          and `PHP_AUTH_DIGEST` for a `Digest` one, but no `$server` value
          holds a header with another scheme, such as `Bearer`. An
          implementation can read the header from `apache_request_headers()`
          when `HTTP_AUTHORIZATION` is missing, which counts as some other
          data source. An implementation can rebuild a `Basic` header from
          `PHP_AUTH_USER` and `PHP_AUTH_PW`. `PHP_AUTH_DIGEST` holds the
          header without its scheme: `Digest username="u", realm="r"` gives
          `username="u", realm="r"`.

        - **`Authorization` can appear only as
          `REDIRECT_HTTP_AUTHORIZATION`.** Under Apache with PHP-FPM through
          `mod_proxy_fcgi`, no `$server` value holds the header unless the
          server configuration adds it, as an `.htaccess` rewrite rule that
          sets `HTTP_AUTHORIZATION` can. When a later rule in that file
          rewrites the request to a front controller with the `[END]` flag,
          `$server` has `REDIRECT_HTTP_AUTHORIZATION` instead, and
          `apache_request_headers()` does not return the header. An
          implementation can read `REDIRECT_HTTP_AUTHORIZATION` when
          `HTTP_AUTHORIZATION` is missing.

- ```php
  public request_method_string $method { get; }
  ```
    - Corresponds to the request method.

    - Directives:

        - Implementations SHOULD derive the property value from the
          `$server` array `'REQUEST_METHOD'` value but MAY use some
          other data source.

    - Notes:

        - **`REQUEST_METHOD` can be missing or lowercase.** Under the CLI,
          `$_SERVER` has no `REQUEST_METHOD`, and PHP keeps the method as the
          server passed it; for example, under Apache with `mod_php`, a
          request sent with the method `get` gives `'get'`. An implementation
          can uppercase the value and use `GET` when it is missing, so that
          the property value fits the `request_method_string` type.

- ```php
  public request_query_array $query { get; }
  ```
    - Corresponds to an array of the request query values.

    - Directives:

        - Implementations SHOULD populate the property value from a copy of
          the `$_GET` superglobal array but MAY use some other data source.

    - Notes:

        - **There is no requirement to keep `$query` and `$uri->queryParams`
          in sync.** Though they may originate from the same source, their
          values might diverge from each other.

- ```php
  public request_server_array $server { get; }
  ```
    - Corresponds to an array of server and execution environment values.

    - Directives:

        - Implementations SHOULD populate the property value from a copy of
          the `$_SERVER` superglobal array but MAY use some other data source.

    - Notes:

        - **A copy of `$_SERVER` can hold values that are not strings.** PHP
          adds `REQUEST_TIME` as an `int` and `REQUEST_TIME_FLOAT` as a
          `float`, and when `register_argc_argv` is on, it adds `argv` as an
          `array` and `argc` as an `int`. An implementation can cast the
          scalar values to strings and leave out the arrays, so that the
          property value fits the `request_server_array` type. A `(string)`
          cast rounds a `float` to the `precision` setting, 14 significant
          digits by default, so `1700000000.123456` becomes
          `'1700000000.1235'`, while `var_export()` keeps every digit.

- ```php
  public upload_structs_array $uploads { get; }
  ```
    - An array of [_UploadStruct_][] instances corresponding to the uploaded
    files in the request.

    - Directives:

        - Implementations SHOULD derive the property value from the `$_FILES`
          superglobal array but MAY use some other data source.

    - Notes:

        - **This property is an [Upload-Interop][] [`upload_structs_array`][].**
          Thus, `$uploads` takes the place of a `$_FILES` superglobal equivalent.

        - **An [_UploadStructFactory_][] can build this value from
          `$_FILES`.** Its `newUploadsFromFiles()` method returns an
          `upload_structs_array` indexed as the `$_FILES` fields were, and
          can throw an [_UploadThrowable_][] for some combinations of field
          names, such as a file field named `h[error]` followed by one
          named `h`.

        - **`$_FILES` is empty unless the method is exactly `POST`.** As
          with `$_POST`, PHP parses a `multipart/form-data` body into
          `$_FILES` only for `POST` in uppercase. For a multipart `PUT`,
          `PATCH`, `DELETE`, or a lowercase `post`, the second array that
          `request_parse_body()` returns holds the files, in the shape
          `$_FILES` has for a `POST`. An implementation can pass that array
          to `newUploadsFromFiles()`, which counts as some other data
          source.

- ```php
  public UriInterop\Interface\UriStruct $uri { get; }
  ```
    - A [_UriStruct_][] corresponding to the requested URI.

    - Directives:

        - Implementations SHOULD derive the property value from the
          `$server` array but MAY use some other data source.

    - Notes:

        - **This property is a [Uri-Interop][] [_UriStruct_][].** Although
          most of the researched projects use a `string` for the request URI,
          some use an object. A [_UriStruct_][] allows for treating the URI
          as either an object or a string.

### _RequestStructFactory_

[_RequestStructFactory_][] affords creating a new
[_RequestStruct_][] instance for the current request.

#### _RequestStructFactory_ Methods

- ```php
  public function newRequest() : RequestStruct;
  ```
    - Creates a new [_RequestStruct_][] instance representing the current
    request.

    - Directives:

        - Implementations SHOULD create the new [_RequestStruct_][] from the
          superglobals and `php://input` of the current request, but MAY use
          some other data source.

        - Implementations SHOULD catch all [_Throwable_][]s encountered during
          new [_RequestStruct_][] creation.

        - Implementations SHOULD provide defaults for missing or invalid
          values discovered during [_RequestStruct_][] creation.

        - Implementations MAY throw a [_RequestThrowable_][] on failure to
          create a new [_RequestStruct_][].

    - Notes:

        - **This method should always succeed.** Most of the researched
          implementations always return a new instance, even if they have to
          provide default values for missing or invalid request elements.

          However, Request-Interop recognizes that there may be times where
          catastrophic failure is appropriate, thus the allowance for
          throwing a [_RequestThrowable_][].

          Consumers should consider failure to create a request object as
          deserving a 4xx ("Client Error") or 5xx ("Server Error") HTTP
          response code.

### _RequestThrowable_

[_RequestThrowable_][] extends [_Throwable_][] to mark an [_Exception_][] as
request-related.

It adds no class members.

### _RequestTypeAliases_

[_RequestTypeAliases_][] provides custom PHPStan types to aid static analysis.

- ```
  request_cookies_array: array<array-key, string|request_cookies_array>
  ```
   - An `array` representing `$_COOKIE` data up to 16 dimensions.

- ```
  request_headers_array: array<int|lowercase-string, string>
  ```
   - An `array` consisting of a header field name string in `lower-kebab-case`
     and the corresponding header field value string.

- ```
  request_body_array: array<array-key, null|scalar|request_body_array>
  ```
    - An `array` representing `$_POST` data (or other data parsed or decoded
      from the request body) up to 16 dimensions.

- ```
  request_method_string: non-empty-string&uppercase-string
  ```
    - A `string` representing the HTTP request method.

- ```
  request_query_array: array<array-key, string|request_query_array>
  ```
    - An `array` representing `$_GET` data up to 16 dimensions.

- ```
  request_server_array: array<array-key, string>
  ```
    - **The `request_server_array` type is `array<array-key, string>` and not
      `array<uppercase-string, string>`.** Some servers add `$_SERVER` keys
      in mixed case; for example, Microsoft IIS adds `IIS_WasUrlRewritten`.

- Notes:

    - **The `array-key` type allows for `int` keys.** Typically these keys
      are strings, but because of PHP's type-conversion rules for array keys,
      a string `'123'` array key will become an integer `123`. Such keys are
      unusual in some situations (e.g. as header or cookie names) but are
      valid nonetheless.

    - **The `request_query_array` type allows only `string` leaf values,
      while `request_body_array` allows `null` and any `scalar`.** The
      `request_query_array` values correspond to `$_GET`, whose leaf values
      are only strings. However, `request_body_array` corresponds to any
      parsed or decoded form of the request content body; different parsing
      strategies, such as `json_decode()`, may return `null` and various
      scalar types.

    - **The `*_[00-0F]` types are to enable limited recursion.** PHPStan does
      not handle recursive type aliases, so `request_body_array`,
      `request_cookies_array`, and `request_query_array` cannot ever refer
      back to themselves. As a result, those type aliases refer to the
      `*_[00-0F]` types to enable recursion to 16 dimensions. Consumers need
      not use these recursion-enabling type aliases.

    - **Recursion to 16 dimensions allows 17 nested arrays.** The top
      array can hold 16 more levels of arrays, one for each `*_[00-0F]`
      type. For example, the query string `a[b][c]...[q]=1`, whose name
      has 16 bracketed keys, gives a `$_GET` of 17 nested arrays, which
      fits `request_query_array`; a 17th bracketed key gives 18, which
      does not.

## Implementations

Implementations advertised as readonly or immutable MUST be deeply readonly or immutable. With the exception of [_StringableStream_][] implementations meeting the specified readonly or immutable conditions, they MUST NOT encapsulate any references, resources, mutable objects, objects or arrays encapsulating references or resources or mutable objects, and so on.

Implementations MAY define additional class members not defined in these interfaces; implementations advertised as readonly or immutable MUST make those additional class members deeply readonly or immutable.

Notes:

- **Reflection does not invalidate advertisements of readonly or immutable implementations.** The ability of a consumer to use Reflection to mutate an implementation advertised as readonly or immutable does not constitute a failure to comply with Request-Interop.

- **"Advertised as readonly or immutable" includes a class name or documentation that says so.** Request-Interop defines no readonly or immutable interface to implement, so an implementation named `ReadonlyRequest`, or one documented as readonly or immutable, takes on the deeply readonly or immutable requirements above.

- **The [_StringableStream_][] exception's conditions are the directives of [_ReadonlyStream_][] or [_ImmutableStream_][].** A stream can meet them without implementing either interface; for example, one that opens `php://input` itself and does not expose it meets the [_ReadonlyStream_][] conditions.

- **The URI and the uploads have no such exception.** In a readonly or immutable implementation, the [_UriStruct_][] in `$uri` and each [_UploadStruct_][] in `$uploads` are deeply readonly or immutable too.

- **Reference implementations** are available at <https://github.com/request-interop/impl>.

## Q & A

### Why is _RequestStruct_ not identical to a client-side request interface?

None of the researched projects model their request objects that way.

A more general answer is from Fowler in _Patterns of Enterprise Application Architecture_
(2003, p 21):

> ... I think there is a good distinction to be made between an interface that
> you provide as a service to others and your use of someone else's service.
> ... I find it beneficial to think about these differently because the
> difference in clients alters the way you think about the service.

Request-Interop attempts to model an interface that *uses* a request received
from an external source, not one that *provides* a request for sending.

### How is Request-Interop different from PSR-7 _ServerRequestInterface_?

In short:

- _ServerRequestInterface_ attempts to model the incoming HTTP request message, plus application-specific context, with shallow and inconsistent immutability requirements.

- Request-Interop attempts to model the PHP superglobals, provides no space for application context, and requires readonly or immutable implementations to be deeply so.

A longer answer is at [README-PSR-7.md][].

### How is Request-Interop different from the [Server-Side Request and Response Objects RFC](https://wiki.php.net/rfc/request_response)?

This package is an intellectual descendant of that RFC, similar in form but much reduced in scope: only the superglobal-equivalent arrays, the headers, the method string, the URI, the uploads, and the body stream properties remain.

### Why is there a separate _RequestStructFactory_ ?

Of the 16 researched projects, only 3 provide a separate factory class. The
remainder provide either a static factory method on the request object itself,
or use only `new` for creating a request object.

However, the Request-Interop request interface is modeled as a struct, meaning
it can have no methods, only properties.

As such, even though the use of a factory class is decidedly the minority
position, Request-Interop asserts that it is the more suitable choice here.

Further, Request-Interop opines that a separate factory interface better
separates the concern of creating or building the _RequestStruct_ using the
superglobals and related environment elements.

### Why are the `request_server_array` values only strings?

The values a web server passes to PHP, such as `HTTP_HOST`, `REQUEST_URI`,
and `SERVER_PORT`, are all strings. PHP adds a few values of its own that are
not: `REQUEST_TIME` as an `int`, `REQUEST_TIME_FLOAT` as a `float`, and, when
`register_argc_argv` is on, `argv` as an `array` and `argc` as an `int`.

Request-Interop types every `$server` value as a string, so that a consumer
can use any of them as a string without first checking its type. An
implementation can cast PHP's own scalar values to strings and leave out the
arrays.

* * *

[_Exception_]: https://php.net/Exception
[_ImmutableStream_]: https://github.com/stream-interop/interface#immutablestream
[_ReadonlyStream_]: https://github.com/stream-interop/interface#readonlystream
[_RequestStruct_]: #requeststruct
[_RequestStructFactory_]: #requeststructfactory
[_RequestThrowable_]: #requestthrowable
[_RequestTypeAliases_]: #requesttypealiases
[_StringableStream_]: https://github.com/stream-interop/interface#stringablestream
[_Throwable_]: https://php.net/Throwable
[_UploadStruct_]: https://github.com/upload-interop/interface#uploadstruct
[_UploadStructFactory_]: https://github.com/upload-interop/interface#uploadstructfactory
[_UploadThrowable_]: https://github.com/upload-interop/interface#uploadthrowable
[_UriStruct_]: https://github.com/uri-interop/interface#uristruct
[`upload_structs_array`]: https://github.com/upload-interop/interface#uploadtypealiases
[BCP 14]: https://datatracker.ietf.org/doc/bcp14/
[README-PSR-7.md]: ./README-PSR-7.md
[README-RESEARCH.md]: ./README-RESEARCH.md
[RFC 2119]: https://datatracker.ietf.org/doc/html/rfc2119
[RFC 8174]: https://datatracker.ietf.org/doc/html/rfc8174
[Stream-Interop]: https://github.com/stream-interop/interface
[Upload-Interop]: https://github.com/upload-interop/interface
[Uri-Interop]: https://github.com/uri-interop/interface
