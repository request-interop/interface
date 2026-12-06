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

{{= list }}

{{= docs }}

## Implementations

Implementations advertised as readonly or immutable MUST be deeply readonly or immutable. With the exception of [_StringableStream_][] implementations meeting the specified readonly or immutable conditions, they MUST NOT encapsulate any references, resources, mutable objects, objects or arrays encapsulating references or resources or mutable objects, and so on.

Implementations MAY define additional class members not defined in these interfaces; implementations advertised as readonly or immutable MUST make those additional class members deeply readonly or immutable.

Notes:

- **Reflection does not invalidate advertisements of readonly or immutable implementations.** The ability of a consumer to use Reflection to mutate an implementation advertised as readonly or immutable does not constitute a failure to comply with Request-Interop.

- **"Advertised as readonly or immutable" includes a class name or documentation that says so.** Request-Interop defines no readonly or immutable interface to implement, so an implementation named `ReadonlyRequest`, or one documented as readonly or immutable, takes on the deeply readonly or immutable requirements above.

- **The readonly or immutable conditions for a [_StringableStream_][] are the directives of [_ReadonlyStream_][] or [_ImmutableStream_][].** A stream can meet them without implementing either interface; for example, one that opens `php://input` itself and does not expose it meets the [_ReadonlyStream_][] conditions.

- **The URI and the uploads are not exempt.** In a readonly or immutable implementation, the [_UriStruct_][] in `$uri` and each [_UploadStruct_][] in `$uploads` are to be deeply readonly or immutable as well.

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

This package is an intellectual descendant of that RFC, similar in form but much reduced in scope: only the superglobal-equivalent arrays other than `$files`, the headers, the method string, the URI, the uploads, and the body content properties remain.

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
`register_argc_argv` is on, `argv` as an `array` and `argc` as an `int`. PHP
can also turn a variable whose name holds a `[` into an array: under Apache with
`mod_php`, `SetEnv FOO[bar] x` gives `$_SERVER['FOO']` the value
`['bar' => 'x']`.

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
