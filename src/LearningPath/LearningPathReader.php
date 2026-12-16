<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\LearningPath;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Lingoda\ThinkingcapBundle\Exception\MissingFieldException;
use Lingoda\ThinkingcapBundle\Exception\UnreadableResponseException;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\GetStudentLPDetailsResponse;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\GetStudentTranscriptResponse;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\StudentActivityMap;

/**
 * Reads the activities of a student from the two calls that hide them as XML in a text field.
 */
final class LearningPathReader
{
    private const TRANSCRIPT = 'GetStudentTranscript';
    private const DETAILS = 'GetStudentLPDetails';

    /**
     * The learning paths of a transcript of type "Learning Path".
     *
     * @throws MissingFieldException when the call has no result
     * @throws UnreadableResponseException when the call failed or the XML does not have the known structure
     *
     * @return list<LearningPath>
     */
    public static function fromTranscript(GetStudentTranscriptResponse $response): array
    {
        $learningPaths = [];
        $result = $response->ensureGetStudentTranscriptResult();
        self::assertSuccess(self::TRANSCRIPT, $result->getSuccess(), $result->getMessage());

        foreach ($result->ensureResult()->getStudentRecord() ?? [] as $record) {
            if (!$record instanceof StudentActivityMap) {
                throw UnreadableResponseException::create(self::TRANSCRIPT, 'a record is not a StudentActivityMap');
            }

            $xml = $record->getXml()?->getAny() ?? '';
            $learningPaths[] = new LearningPath($record->getCourseID(), $xml === '' ? [] : self::transcriptActivities($xml));
        }

        return $learningPaths;
    }

    /**
     * The activities of one learning path. Thinkingcap also lists activities without any ID, for example when the student
     * is not enrolled in them. They are left out.
     *
     * @throws MissingFieldException when the call has no result
     * @throws UnreadableResponseException when the call failed or the XML does not have the known structure
     *
     * @return list<LearningPathActivity>
     */
    public static function fromDetails(GetStudentLPDetailsResponse $response): array
    {
        $result = $response->ensureGetStudentLPDetailsResult();
        self::assertSuccess(self::DETAILS, $result->getSuccess(), $result->getMessage());

        $xpath = self::load(self::DETAILS, $result->ensureResult(), 'StudentRecord');
        if (self::elements($xpath, '//*[local-name()="Activities"]') === []) {
            throw UnreadableResponseException::create(self::DETAILS, 'no <Activities>');
        }
        self::assertNone($xpath, self::DETAILS, '//*[local-name()="Activities"]/*[local-name()!="Activity"]');

        $activities = [];
        foreach (self::elements($xpath, '//*[local-name()="Activities"]/*') as $activity) {
            $activityId = self::child($xpath, $activity, 'CourseID');
            $recordId = self::child($xpath, $activity, 'RecordID');
            if ($activityId === null && $recordId === null) {
                continue;
            }

            $activities[] = new LearningPathActivity(
                mb_strtolower($activityId ?? throw UnreadableResponseException::create(self::DETAILS, 'an <Activity> with a <RecordID> but without <CourseID>')),
                $recordId,
                self::child($xpath, $activity, 'Status'),
            );
        }

        return $activities;
    }

    /**
     * @throws UnreadableResponseException
     *
     * @return list<LearningPathActivity>
     */
    private static function transcriptActivities(string $xml): array
    {
        $xpath = self::load(self::TRANSCRIPT, $xml, 'organization');
        self::assertNone($xpath, self::TRANSCRIPT, '//*[local-name()="interactions"]/*[local-name()!="interaction" and local-name()!="item"]');

        $activities = [];
        foreach (self::elements($xpath, '//*[local-name()="interaction"]') as $interaction) {
            $activityId = $interaction->getAttribute('identifier');
            if ($activityId === '') {
                throw UnreadableResponseException::create(self::TRANSCRIPT, 'an <interaction> without identifier');
            }

            $activities[] = new LearningPathActivity(
                mb_strtolower($activityId),
                self::child($xpath, $interaction, 'studentrecordid'),
                self::child($xpath, $interaction, 'status'),
            );
        }

        return $activities;
    }

    /**
     * @throws UnreadableResponseException
     */
    private static function assertSuccess(string $operation, bool $success, ?string $message): void
    {
        if (!$success) {
            throw UnreadableResponseException::create($operation, $message ?? 'the call failed');
        }
    }

    /**
     * @throws UnreadableResponseException
     */
    private static function load(string $operation, string $xml, string $root): DOMXPath
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);

        try {
            $loaded = $xml !== '' && $document->loadXML($xml, \LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (!$loaded) {
            throw UnreadableResponseException::create($operation, 'not valid XML');
        }
        if ($document->documentElement?->localName !== $root) {
            throw UnreadableResponseException::create($operation, sprintf('the root is not <%s>', $root));
        }

        return new DOMXPath($document);
    }

    /**
     * @throws UnreadableResponseException
     */
    private static function assertNone(DOMXPath $xpath, string $operation, string $expression): void
    {
        $unknown = self::elements($xpath, $expression)[0] ?? null;
        if ($unknown !== null) {
            throw UnreadableResponseException::create($operation, sprintf('unknown element <%s>', $unknown->localName));
        }
    }

    /**
     * @return list<DOMElement>
     */
    private static function elements(DOMXPath $xpath, string $expression, ?DOMElement $context = null): array
    {
        $elements = [];
        foreach ($xpath->query($expression, $context) ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private static function child(DOMXPath $xpath, DOMElement $element, string $name): ?string
    {
        $value = $xpath->evaluate(sprintf('normalize-space(*[local-name()="%s"])', $name), $element);

        return \is_string($value) && $value !== '' ? $value : null;
    }
}
