# Change Log

## 1.2.0

Adds Notes and a Q&A for implementors; no changes to the interfaces,
directives, or types.

- add notes on copying the superglobals: shared references, nesting deeper than
  the types allow, and `$_SERVER` values that are not strings
- add notes on the body: `$_POST` and `$_FILES` only for `POST`, calling
  `request_parse_body()` first or again, an empty `php://input`, and a negative
  `subString()` offset
- add notes on `$headers` and `$method`: `CONTENT_TYPE` and `CONTENT_LENGTH`, a
  missing or renamed `Authorization`, and a lowercase `REQUEST_METHOD`
- add notes on what "advertised as readonly or immutable" covers, including the
  body stream, the URI, and the uploads
- say the properties are to be decoupled from the superglobals
- add a Q&A on why `request_server_array` values are only strings
- correct the research tables, and say which researched factories can fail

## 1.1.1

Hygiene release:

- tighten docblock prose per per sibling packages
- match version constraints per sibling packages
- refresh meta-files

## 1.1.0

Widen custom types on `request_(cookies|header|server)_array` to use
`array-key`.

## 1.0.0

First stable release.

## 1.0.0-beta1

Added indications from public review.

- Improved language consistency with other *-interops.
- Added `request_*` prefixes on type aliases.
- Added research on creating from superglobals via factory.
- Per research and review, RequestStructFactory::newRequest() now returns an
  instance based on the current request.
- Per review, renamed `$input` to `$bodyStream`.

## 1.0.0-alpha1

Ready for public review (after a great deal of untagged private review).
