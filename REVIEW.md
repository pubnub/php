# REVIEW.md

Review instructions for the PubNub PHP SDK. The review action provides the general procedure, the severity definitions, the finding format with examples
and the handling of earlier findings; this file only holds what is specific to this repository.

## Scope

- Apply `AGENTS.md`. Before reviewing a changed area, read the rule listed for it in the "Where to find more" table in `AGENTS.md` (`.cursor/rules/*.mdc`) and apply it, naming the rule in each finding.
- Check new endpoints against `.claude/skills/add-endpoint/SKILL.md`, features ported from other SDKs against `.claude/skills/port-cross-sdk-feature/SKILL.md`, and verification claims against `.claude/skills/run-checks/SKILL.md`.
- Paths in these instructions are relative to the repository root, which is your working directory.
- You can't run PHP, tests or the linters. CI runs every test under `tests/` (`composer test`, PHP 8.1 to 8.5), PHPStan level 6 on `src/` and `tests/`, PHPCS (PSR-12) on changed files, the `.pubnub.yml` validation and the Behat acceptance tests. Concentrate on what those don't catch.
- The SDK is synchronous by design: one blocking HTTP request per call, and subscribe as a blocking long-poll loop.
- Trace production changes from the `PubNub` factory method (or `DataSync.php`) through `validateParams()`, `buildPath()`, `customParams()` and `buildParams()`, `buildData()`, `createResponse()`, the result model in `Models/Consumer/` and the tests.
- Search for subclasses, overrides, call sites, tests and examples outside the diff.

## Writing findings

Write the way a helpful teammate would in a code review: plain words, say what you noticed and why it matters, then suggest a fix. Explain, don't just assert.

## Review checklist

### Public API and breaking changes

Rule: `.cursor/rules/php-conventions.mdc`. Applies to `PubNub.php`, `DataSync.php`, `PNConfiguration.php`, the endpoint classes and their setters, `Models/Consumer/**`, `Callbacks/SubscribeCallback.php`, `Enums/**`, `Exceptions/**`, and any other public or protected declaration. Customers may extend non-final classes, so protected members are API too.

- Trace every setter and parameter of a new or changed endpoint to the correct path segment, query name, body property or header. None may be dropped, swapped, or sent when the caller didn't set it.
- Breaking changes may be intentional, but must be declared in the PR description and need a major version. Check removed and changed declarations:
  - API break: removal or renaming of a public or protected class, method, property or constant; a parameter added without a default; a changed parameter type or order; a narrowed parameter type; a class made `final`.
  - Subclass break: a new native return type on a non-final method that customers may override, or a new `abstract` method on an extendable class. New `SubscribeCallback` callbacks are non-abstract methods with an empty body.
  - Constant break: a changed value of a public constant, including `PNOperationType`, `PNStatusCategory` and `PNHttpMethod`.
  - Exception break: a different exception class for an existing failure, which breaks customers' `catch` blocks.
  - Behavior break: a changed default, timeout, validation rule, ordering or error message.
  - Historical misspellings (`MessagePersistance`, `examples/Membersips/`) are API; renaming them is a break.
- Replacements are marked `@deprecated`, and the old API keeps working.
- Report one `high` finding for all undeclared breaks. Anchor it to the most significant one, name the others, and prefer a compatibility-preserving `@deprecated` forwarder.
- New `PNConfiguration` setters call `$this->checkLock()` first, like the existing ones, so a configuration can't change after `new PubNub($config)`.

### Endpoints and requests

Rule: `.cursor/rules/endpoints.mdc`. Applies to `Endpoints/**`, `Models/Consumer/**`, `Enums/PNOperationType.php`, `PubNub.php` and `DataSync.php`.

- A new endpoint declares `$endpointHttpMethod`, `$endpointAuthRequired`, `$endpointOperationType` and `$endpointName` as typed property defaults, and sets both timeouts in the constructor: the request timeout from `getNonSubscribeRequestTimeout()` and the connect timeout from `getConnectTimeout()`. These properties have no defaults, so a missing one is a fatal error on the first call; report it as `high`.
- `sync()` narrows its return type with `return parent::sync();`. `createResponse($json)` keeps its untyped parameter and uses a docblock, because a native type on an override of an untyped parent method is a fatal error.
- Paths are a `PATH` constant filled with `sprintf()`, and every user-supplied segment goes through `PubNubUtil::urlEncode()`. A miss is `major`; several old endpoints don't encode, so don't treat them as a pattern.
- `customParams()` returns only endpoint-specific keys; the defaults (`pnsdk`, `uuid`, `auth`) overwrite custom keys with the same name. Only `pnsdk`, `uuid`, `auth`, `channel`, `channel-group` and `category` are URL-encoded centrally. A new user-controlled query value that is neither of those nor encoded after signing (as `DataSyncEndpoint::buildParams()` does) is sent unencoded or signed double-encoded, which breaks requests when a secret key is set.
- Bodies are built with `PubNubUtil::writeValueAsString()`, and `customHeaders()` sets the `Content-Type`. Raw or empty responses set `RESPONSE_IS_JSON = false` or `RESPONSE_MAY_BE_EMPTY = true`.
- Validation lives in `validateParams()`, not in setters. It throws `PubNubValidationException` and calls `validateSubscribeKey()`, `validatePublishKey()` or `validateSecretKey()` as the API requires.
- A new endpoint gets a `PNOperationType` constant with the next unused integer. A reused value is `major`; the existing duplicate 56 is a known quirk.
- Result models live in `Models/Consumer/<Feature>/PN<Name>Result.php`, with a static `fromJson()` or `fromPayload()`, typed properties and getters. Parsing reads optional keys with `??` defaults: a missing key raises a warning in production and fails tests, where warnings become exceptions.
- HTTP errors become `PubNubServerException`, network failures and timeouts `PubNubConnectionException`, and invalid JSON `PubNubResponseParsingException`. New exceptions extend `PubNubException`; only `PubNubUnsubscribeException` is exempt. `envelope()` returns the result plus a `PNStatus` instead of throwing.
- Data Sync endpoints (`.cursor/rules/data-sync.mdc`) extend `DataSyncEndpoint` and declare only `RESOURCE`, `MEDIA_TYPE` and their setters. Write bodies are wrapped as `{"data": ...}`, PATCH uses `application/json-patch+json`, no `Accept` header is sent, and query parameters are encoded after signing. Data Sync stays separate from App Context (`/v2/objects`).

### Subscribe loop

Rule: `.cursor/rules/subscribe-loop.mdc`. Applies to `Managers/**`, `Builders/**`, `Callbacks/**`, `Endpoints/PubSub/Subscribe.php` and `Models/Server/**`.

- No async code, threads, `pcntl`, event loops or async libraries. A miss is `major`.
- The loop still ends when a listener throws `PubNubUnsubscribeException`, when the channel list becomes empty, or when a non-timeout error is announced through `status()`.
- Decrypt failures stay `PubNubResponseParsingException`, which keeps the raw payload and attaches the error. Any other exception escapes and ends `execute()`.
- New payload types are dispatched in `processIncomingPayload()`, following the dispatch table in the rule.

### Security and crypto

Rule: `.cursor/rules/crypto.mdc` for `CryptoModule.php`, `Crypto/**`, `PubNubCrypto*.php` and the crypto tests.

- Never log publish, subscribe or secret keys, auth keys, tokens, cipher keys, signatures or decrypted payloads. A miss is `critical`.
- No real keys or tokens in the diff, including tests and examples. They use `demo` keys, `getenv()` or stubs. Nothing reads or commits `.env.dev`, `.env.test` or `.env.prod`.
- The crypto header (`PNED`, version, 4-byte cryptor ID, length, cryptor data) is shared by every PubNub SDK and never changes.
- The default cryptor doesn't change; new formats ship as decryptors first. `AesGcmCryptor` stays decrypt-only.
- IVs and nonces come from `random_bytes()`, never `mt_rand()`, `rand()` or `uniqid()`.
- Every decrypt failure throws `PubNubResponseParsingException("Decryption error: message decryption failed")`: one generic message, with no OpenSSL details.
- Don't recommend removing `LegacyCryptor`, its static IV or the legacy `PubNubCrypto*` classes; they exist for compatibility. New code doesn't build on them.
- Request signing keeps its inputs and order, and the secret key is used only for signing.
- No new packages in `composer.json` `require`, and the PHP `>=8.1` constraint and existing version ranges stay as they are, unless the PR explains why.

### Cross-SDK parity

Rule: the `port-cross-sdk-feature` skill.

- Wire formats, query names, body shapes, crypto layouts, signatures and error semantics match the other PubNub SDKs. Report differences the PR doesn't explain.
- Shared test vectors are inlined as a `public static` data provider. Non-ASCII literals are written as `\u{...}` escapes, and derived values (hashes, hex) are asserted so that a wrong literal fails.

### Tests

Rule: `.cursor/rules/tests.mdc`.

- A bug fix or behavior change comes with a test that would fail without it, preferably offline: `tests/unit`, a functional test with an `*Exposed` subclass, or an integrational test with `PsrStubClient`. A miss is `major`.
- A new endpoint has a functional test asserting the path, the query (including `pnsdk` and `uuid`) and each validation message, plus a stubbed integrational test that includes an error response, as in the `add-endpoint` skill.
- Existing assertions are never weakened or deleted to make a change pass. A miss is `major`.
- Live tests that need a special keyset (`DATASYNC_*`, `CATEGORY_*`) call `markTestSkipped()` when their environment variables are missing.
- New test classes use the `PubNubTests\<dir>\...` namespace matching their path and extend `PHPUnit\Framework\TestCase` unless they need the `PubNubTestCase` clients. Data providers are `public static`.
- Failure tests assert the exception class and message. Expected values are written inline, not derived from the code under test.

### Examples

Rule: `.cursor/rules/examples.mdc`. `examples/` is outside PHPStan's paths, and only the files a `tests/Examples/*Test.php` requires ever run, so read changed examples against the current API.

- Preserve `// snippet.<name>` and `// snippet.end` markers, file names and folder names; external tooling references them.
- Examples run as written: `require_once __DIR__ . '/../vendor/autoload.php';`, `demo` keys or `getenv()`, a user ID on the configuration, and `->sync()` calls.
- `getenv('X') ?? 'demo'` never falls back, because `getenv()` returns `false`; it must be `getenv('X') ?: 'demo'`. A miss is `major`.
- New or changed public API gets a snippet in the feature's `examples/` file, and a new example file that should run in CI gets a `tests/Examples/<Name>Test.php`.

### Build and release integrity

CI does not catch these.

- No new entries in `phpstan-baseline.neon`, and no new `@phpstan-ignore` or `phpcs:ignore` comments, apart from the established `// phpcs:ignore PSR1.Classes.ClassDeclaration` on in-file `*Exposed` test classes. Fix the code instead. A miss is `major`.
- PHP 8.1 is the ceiling. CI only runs code that tests exercise, so report functions, classes and syntax newer than 8.1 (`json_validate()`, readonly classes, typed class constants and others) in code that tests may not reach.
- No `declare(strict_types=1)`.
- The release bot owns versions and the changelog. A hand edit is `minor`: `"version"` in `composer.json`, `SDK_VERSION` in `src/PubNub/PubNub.php`, `version` and `changelog` in `.pubnub.yml`, and `CHANGELOG.md`.
- No changes to `vendor/`, `.github/.release/`, `coverage.txt` or local scratch folders (`_TEMP-*`).

### Documentation comments

- Docblock claims match the code: parameter names, types, defaults, `null` and empty-value behavior, and which exceptions are thrown.
- Shipped comments, examples and messages name no unreleased or internal feature, ticket ID or internal URL.
- Wording and punctuation problems in shipped docs are `nitpick`.

## Do not report

- What PHPCS (PSR-12, 120-character lines, LF line endings) and PHPStan level 6 enforce; CI runs both. CRLF line endings in a local checkout are environment noise.
- Taste and vague suggestions: naming preferences, new abstractions, and performance concerns without a concrete hot path. Doc wording is exempt.
- Design decisions: suggestions to add async code, retries, heartbeats, a reconnection policy or an event engine.
- The existing behaviors listed under "Known quirks" in `AGENTS.md`: the configuration lock and its workarounds, the broken `setCrypto()` and `setUseRandomIV()` ordering, `PubNub::setCrypto()`'s limited reach, default query parameters overwriting custom ones, unencoded path segments in old endpoints, the duplicate operation type 56, the swapped member and membership timeouts, the `SubscriptionManager::start()` parsing branch, events delivered to `message()`, and the dead `PubNubCryptoLegacy`. Do report new code that copies them or makes them worse.
- Test failures that the required `Tests` workflow reports, and live test failures caused by missing keys or network. Do report the gaps above that CI doesn't cover.
- Generated, vendored and out-of-scope paths: `vendor/`, `composer.lock`, `coverage.txt`, `.github/.release/`, the feature files CI copies into `tests/Acceptance/`, `tests/Acceptance/reports/` and `_TEMP-*` folders.
