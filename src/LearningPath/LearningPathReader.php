<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\LearningPath;

use DOMNode;
use Lingoda\ThinkingcapBundle\Exception\MissingFieldException;
use Lingoda\ThinkingcapBundle\Exception\UnreadableResponseException;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\GetStudentLPDetailsResponse;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\GetStudentTranscriptResponse;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\StudentActivityMap;
use VeeWee\Xml\Dom\Document;
use VeeWee\Xml\Dom\Xpath;
use VeeWee\Xml\Exception\RuntimeException;
use function Psl\Type\string;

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
        $result = $response->ensureGetStudentTranscriptResult();
        self::assertSuccess(self::TRANSCRIPT, $result->getSuccess(), $result->getMessage());

        $learningPaths = [];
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

        $xpath = self::xpath(self::DETAILS, $result->ensureResult());
        if ($xpath->query('/*[local-name()="StudentRecord"]//*[local-name()="Activities"]')->count() === 0) {
            throw UnreadableResponseException::create(self::DETAILS, 'no <Activities> in a <StudentRecord>');
        }
        self::assertNone($xpath, self::DETAILS, '//*[local-name()="Activities"]/*[local-name()!="Activity"]');

        $activities = [];
        foreach ($xpath->query('//*[local-name()="Activities"]/*') as $activity) {
            $activityId = self::text($xpath, '*[local-name()="CourseID"]', $activity);
            $recordId = self::text($xpath, '*[local-name()="RecordID"]', $activity);
            if ($activityId === null && $recordId === null) {
                continue;
            }

            $activities[] = new LearningPathActivity(
                mb_strtolower($activityId ?? throw UnreadableResponseException::create(self::DETAILS, 'an <Activity> with a <RecordID> but without <CourseID>')),
                $recordId,
                self::text($xpath, '*[local-name()="Status"]', $activity),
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
        $xpath = self::xpath(self::TRANSCRIPT, $xml);
        if ($xpath->query('/*[local-name()="organization"]')->count() === 0) {
            throw UnreadableResponseException::create(self::TRANSCRIPT, 'the root is not <organization>');
        }
        self::assertNone($xpath, self::TRANSCRIPT, '//*[local-name()="interactions"]/*[local-name()!="interaction" and local-name()!="item"]');

        $activities = [];
        foreach ($xpath->query('//*[local-name()="interaction"]') as $interaction) {
            $activities[] = new LearningPathActivity(
                mb_strtolower(self::text($xpath, '@identifier', $interaction) ?? throw UnreadableResponseException::create(self::TRANSCRIPT, 'an <interaction> without identifier')),
                self::text($xpath, '*[local-name()="studentrecordid"]', $interaction),
                self::text($xpath, '*[local-name()="status"]', $interaction),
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
    private static function assertNone(Xpath $xpath, string $operation, string $expression): void
    {
        $unknown = $xpath->query($expression)->first();
        if ($unknown !== null) {
            throw UnreadableResponseException::create($operation, sprintf('unknown element <%s>', $unknown->localName));
        }
    }

    /**
     * @throws UnreadableResponseException
     */
    private static function xpath(string $operation, string $xml): Xpath
    {
        if ($xml === '') {
            throw UnreadableResponseException::create($operation, 'empty');
        }

        try {
            return Document::fromXmlString($xml)->xpath();
        } catch (RuntimeException $e) {
            throw UnreadableResponseException::create($operation, sprintf('not valid XML. %s', $e->getMessage()), $e);
        }
    }

    private static function text(Xpath $xpath, string $expression, DOMNode $node): ?string
    {
        $text = $xpath->evaluate("normalize-space({$expression})", string(), $node);

        return $text === '' ? null : $text;
    }
}
