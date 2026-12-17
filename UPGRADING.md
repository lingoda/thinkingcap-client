# Upgrading to 5.2

Requires PHP 8.4. The SOAP packages no longer install on PHP 8.3 without versions that have security advisories. An app on
PHP 8.3 stays on 5.1.

`LearningPathReader` reads the activities that `GetStudentTranscript` and `GetStudentLPDetails` return as XML inside a
text field:

```php
foreach (LearningPathReader::fromTranscript($client->getStudentTranscript($request)) as $learningPath) {
    foreach ($learningPath->activities as $activity) {
        $activity->activityId; // lower case
        $activity->recordId;   // null when Thinkingcap leaves it out
        $activity->status;
    }
}

$activities = LearningPathReader::fromDetails($client->getStudentLPDetails($request));
```

It throws `UnreadableResponseException` when the call failed or the XML does not have the known structure. An activity
can occur more than once. Nothing else changes:
`StudentActivityMapXml::getAny()` and `ServiceResultOfString::getResult()` still return the text.

# Upgrading to 5.1

`CourseClientFactory::create()` takes an optional PSR-18 HTTP client as a third argument. The SOAP calls go through it,
for example to give `FindCourse` a longer timeout:

```php
$client = CourseClientFactory::create($wsdlUrl, $eventDispatcher, new Psr18Client($httpClient->withOptions(['timeout' => 150])));
```

Without it, nothing changes.

# Upgrading to 5.0

The types are regenerated from the current ThinkingCap WSDLs. ThinkingCap added fields, so 4.x fails to decode a
`Course` (for example in `FindCourse`): `CourseProctoringSettings` misses 10 fields.

Breaking changes:

- `GetLMSUserAutoLoginURLByUsername::__construct()` takes two more arguments: `$impersonator` and `$loginRole`. Pass
  `null` for both to keep the 4.x behaviour.
- `LearningType::getLog()` and `withLog()` are removed (both web services). ThinkingCap no longer sends the field.

Everything else only adds fields.

# Upgrading to 4.4

## New: `ensure<Field>()` getters

Selected nullable getters get a strict twin that returns the same value but throws
`Lingoda\ThinkingcapBundle\Exception\MissingFieldException` (an `\UnexpectedValueException`) when it is missing:

- every `<Operation>Response::get<Operation>Result()` → `ensure<Operation>Result()`
- every `ServiceResultOf*::getResult()` → `ensureResult()`
- `LearningActivity`: `ensureID()`, `ensureType()`, `ensureCode()`, `ensureLanguage()`
- `CourseSeries::ensureSeriesCode()`, `CourseSession::ensureSessionID()` (CourseManagement)
- `ServiceUser`: `ensureUserID()`, `ensureEmail()` (inherited by `ServiceSupervisor`)

```php
// before
$result = $response->getGetUserByEmailResult();
Assert::notNull($result);
$user = $result->getResult();
Assert::notNull($user);
$userId = $user->getUserID();
Assert::notNull($userId);

// after (keep the getSuccess() check: Result is null when the call failed)
$result = $response->ensureGetUserByEmailResult();
if (!$result->getSuccess()) { /* ... */ }
$userId = $result->ensureResult()->ensureUserID();
```

The `get*()` getters are unchanged. Fields where `null` is a valid answer (`Message`, lists, optional text) have no
`ensure*()`; the list is in the `EnsureGetterAssemblerOptions` of each `*SoapClientConfig.php`.

## Changed

- The custom code-generation assemblers in `Lingoda\ThinkingcapBundle\Resources\Assembler` (`GetterAssembler`,
  `PropertyAssembler`, `ImmutableSetterAssembler` and their options) are removed; types are generated with phpro's
  built-in assemblers plus `EnsureGetterAssembler`. Generated `get*()`/`with*()` signatures are identical.
- Generated properties are `private` and nullable ones default to `null`. Objects built with `new` (e.g. in tests)
  now return `null`, not `''`, for an unset `ServiceResultOf*::Result`/`Message` and `ServiceUser::UserID`/`Email`.
  Decoded responses are unaffected: the decoder already assigned `null` to missing elements.

# Upgrading from v3 to v4

## Requirements

| Dependency | v3 | v4 |
|---|---|---|
| PHP | `^8.1` | `^8.3` |
| Symfony | `^5.4 \|\| ^6.3 \|\| ^7.0` | `^7.0 \|\| ^8.0` |
| phpro/soap-client | `^3.0` | `^4.0` |
| PHPUnit (dev) | `^9.5` | `^11.0` |
| phpspec (dev) | `^7.2` | `^7.2 \|\| ^8.0` |

## Breaking changes

### 1. SOAP engine replaced

The underlying SOAP engine changed from `ext-soap` (PHP's native SOAP extension) to `soap/encoding` (a pure PHP implementation). This affects how SOAP responses are deserialized:

- **v3**: Used `SoapClient::__doRequest()` with PHP's native type coercion. Non-nullable properties could silently receive `null` values.
- **v4**: Uses reflection-based property assignment. Properties must be nullable if the SOAP response can contain `null`.

If you built your own client factory (bypassing `CourseClientFactory` / `LearnerClientFactory`), update it:

```php
// v3
use Phpro\SoapClient\Soap\DefaultEngineFactory;
use Soap\ExtSoapEngine\ExtSoapOptions;

$engine = DefaultEngineFactory::create(
    ExtSoapOptions::defaults($wsdlUrl, [])
        ->withClassMap(LearnerManagementClassmap::getCollection())
);

// v4
use Phpro\SoapClient\Soap\DefaultEngineFactory;
use Phpro\SoapClient\Soap\EngineOptions;
use Soap\Encoding\EncoderRegistry;

$engine = DefaultEngineFactory::create(
    EngineOptions::defaults($wsdlUrl)
        ->withEncoderRegistry(
            EncoderRegistry::default()
                ->addClassMapCollection(LearnerManagementClassmap::types())
                ->addBackedEnumClassMapCollection(LearnerManagementClassmap::enums())
        )
);
```

### 2. Classmap API changed

The classmap classes now expose `types()` and `enums()` static methods instead of `getCollection()`:

```php
// v3
LearnerManagementClassmap::getCollection()  // returns Soap\ExtSoapEngine\Configuration\ClassMap\ClassMapCollection

// v4
LearnerManagementClassmap::types()  // returns Soap\Encoding\ClassMap\ClassMapCollection
LearnerManagementClassmap::enums()  // returns Soap\Encoding\ClassMap\ClassMapCollection
```

### 3. `ServiceResultOf*::getResult()` return types are now nullable

All `ServiceResultOf*` types now correctly declare their `Result` property and `getResult()` return type as nullable. This matches the WSDL schema — the SOAP API returns `null` when operations fail.

```php
// v3
public function getResult(): ServiceUser   // non-nullable (but could silently be null at runtime)

// v4
public function getResult(): ?ServiceUser  // nullable (type-safe)
```

**Action required**: If your code calls `->getResult()` without checking `->getSuccess()` first, add a null check:

```php
$result = $response->getGetUserByEmailResult();
if (!$result->getSuccess()) {
    throw new \RuntimeException($result->getMessage() ?? 'SOAP call failed');
}
// Safe to access getResult() after success check
$user = $result->getResult();
```

### 4. WSDL method descriptions removed from client docblocks

The v3 generated client had WSDL documentation strings as docblock descriptions on each method (e.g., `"Returns a list of all the users registered in the API key domain."`). These are missing in v4 due to an upstream bug in `phpro/soap-client` v4 where `ReplaceMethodTypesManipulator` drops `MethodMeta` when rebuilding `Method` objects. The `@param`, `@return`, and `@throws` tags are still present.

The WSDL descriptions are still available in the WSDL files themselves for reference.

### 5. All generated types regenerated

All type classes, client classes, and classmaps were regenerated with the v4 code generator. Most method/property names are unchanged, with these WSDL-driven exceptions:

- `TrainingLocation::getGoToWebcast()` → `getGoTo_Webcast()` (both CourseManagement and LearnerManagement)
- `Course::getRecordScore()` → `getCompleteSessionWhenMarkedByLearner()` (both CourseManagement and LearnerManagement)

Other notable changes:

- `declare(strict_types=1)` is present on all files (enforced by ECS)
- Some internal type names in classmaps use disambiguated names (e.g., `LearningTypeCaptionInfo` in the classmap vs `CaptionInfo` in property types)
- Docblocks were added to all getters/setters
- WSDL updated with latest ThinkingCap schema (new endpoints: `GetLearningActivityStudentRecordsFiltered`, `GetCompletedStudentRecordsWithPreset`)

### 6. Custom assembler `withNillable()` semantics fixed

The custom assembler options (`PropertyAssemblerOptions`, `GetterAssemblerOptions`, `ImmutableSetterAssemblerOptions`) had a bug where `->withNillable()` (called without arguments) would set nillable to `false` due to the default parameter value. This has been fixed — `->withNillable()` now correctly preserves nullable types.

If you extended these custom assemblers and relied on `->withNillable()` stripping nullable types, update your code to use `->withNillable(false)` explicitly.

These assemblers were removed in 4.4 (see above).

## Testing

Tests no longer require a live ThinkingCap connection. SOAP responses are served from fixture files via `FixtureTransport`. To re-record fixtures from the live API:

```php
use Lingoda\ThinkingcapBundle\Tests\Transport\RecordingTransport;
use Soap\Psr18Transport\Psr18Transport;

$recording = new RecordingTransport(
    Psr18Transport::createWithDefaultClient(),
    __DIR__ . '/tests/fixtures/soap'
);
// Use $recording as the transport in EngineOptions::defaults($wsdl)->withTransport($recording)
```
