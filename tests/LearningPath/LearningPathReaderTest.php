<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\Tests\LearningPath;

use Lingoda\ThinkingcapBundle\Exception\MissingFieldException;
use Lingoda\ThinkingcapBundle\Exception\UnreadableResponseException;
use Lingoda\ThinkingcapBundle\LearningPath\LearningPath;
use Lingoda\ThinkingcapBundle\LearningPath\LearningPathActivity;
use Lingoda\ThinkingcapBundle\LearningPath\LearningPathReader;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\ArrayOfStudentRecord;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\GetStudentLPDetailsResponse;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\GetStudentTranscriptResponse;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\ServiceResultOfString;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\ServiceResultOfStudentRecordList;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\StudentActivityMap;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\StudentActivityMapXml;
use Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type\StudentRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use VeeWee\Xml\Exception\RuntimeException;

final class LearningPathReaderTest extends TestCase
{
    private const PATH = '11111111-1111-1111-1111-111111111111';
    private const ACTIVITY = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa';
    private const OTHER_ACTIVITY = 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb';
    private const RECORD = '22222222-2222-2222-2222-222222222222';

    public function testReadsTheActivitiesOfATranscript(): void
    {
        $tree = sprintf(
            <<<'XML'
                <organization xmlns="http://www.imsglobal.org/xsd/imscp_v1p1" identifier="%s"><item identifier="%s"><status>incomplete</status><interactions>
                <interaction id="x" identifier="%s" type="course"><status success="unknown">completed</status><studentrecordid>%s</studentrecordid></interaction>
                <interaction id="y" identifier="%s" type="course"><status>incomplete</status></interaction>
                </interactions></item></organization>
                XML,
            self::PATH,
            self::PATH,
            mb_strtoupper(self::ACTIVITY),
            self::RECORD,
            self::OTHER_ACTIVITY,
        );

        self::assertEquals([
            new LearningPath(self::PATH, [
                new LearningPathActivity(self::ACTIVITY, self::RECORD, 'completed'),
                new LearningPathActivity(self::OTHER_ACTIVITY, null, 'incomplete'),
            ]),
        ], LearningPathReader::fromTranscript(self::transcript(self::record($tree))));
    }

    public function testReadsANestedLearningPath(): void
    {
        $tree = sprintf('<organization><item><interactions><item><interactions><interaction identifier="%s"/></interactions></item></interactions></item></organization>', self::ACTIVITY);

        self::assertEquals(
            [new LearningPath(self::PATH, [new LearningPathActivity(self::ACTIVITY, null, null)])],
            LearningPathReader::fromTranscript(self::transcript(self::record($tree))),
        );
    }

    public function testALearningPathWithoutATreeHasNoActivities(): void
    {
        $learningPaths = LearningPathReader::fromTranscript(self::transcript(
            (new StudentActivityMap())->withCourseID(self::PATH),
            self::record('<organization><title>No activities</title></organization>'),
        ));

        self::assertEquals([new LearningPath(self::PATH, []), new LearningPath(self::PATH, [])], $learningPaths);
    }

    public function testReadsTheActivitiesOfALearningPath(): void
    {
        $activities = LearningPathReader::fromDetails(self::details(sprintf(
            <<<'XML'
                <StudentRecord><LearningPath><StudentActivityMap><Objective><Status>incomplete</Status><Activities>
                <Activity id="x"><CourseID>%s</CourseID><RecordID>%s</RecordID><Name><![CDATA[A & B]]></Name><CourseSessions><CourseSession><CourseID>%s</CourseID></CourseSession></CourseSessions><Status>Completed</Status></Activity>
                <Activity id="y"><CourseID>%s</CourseID><RecordID></RecordID><Status>incomplete</Status></Activity>
                <Activity id="z"><error>Not found</error></Activity>
                <Activity><Required>True</Required><Name>Not enrolled</Name></Activity>
                </Activities></Objective></StudentActivityMap></LearningPath></StudentRecord>
                XML,
            mb_strtoupper(self::ACTIVITY),
            self::RECORD,
            self::PATH,
            self::OTHER_ACTIVITY,
        )));

        self::assertEquals([
            new LearningPathActivity(self::ACTIVITY, self::RECORD, 'Completed'),
            new LearningPathActivity(self::OTHER_ACTIVITY, null, 'incomplete'),
        ], $activities);
    }

    public function testReadsALearningPathWithANamespace(): void
    {
        $xml = sprintf('<StudentRecord xmlns="urn:x"><Activities><Activity><CourseID>%s</CourseID></Activity></Activities></StudentRecord>', self::ACTIVITY);

        self::assertEquals([new LearningPathActivity(self::ACTIVITY, null, null)], LearningPathReader::fromDetails(self::details($xml)));
    }

    #[DataProvider('unreadableTranscripts')]
    public function testAnUnknownTranscriptStructureThrows(string $tree, string $reason): void
    {
        $this->expectException(UnreadableResponseException::class);
        $this->expectExceptionMessage('Cannot read the Thinkingcap response of GetStudentTranscript: ' . $reason);

        LearningPathReader::fromTranscript(self::transcript(self::record($tree)));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unreadableTranscripts(): iterable
    {
        yield 'not XML' => ['<organization>', 'not valid XML'];
        yield 'another root' => ['<course/>', 'the root is not <organization>'];
        yield 'an unknown activity element' => ['<organization><interactions><activity/></interactions></organization>', 'unknown element <activity>'];
        yield 'no activity id' => ['<organization><interaction/></organization>', 'an <interaction> without identifier'];
    }

    #[DataProvider('unreadableDetails')]
    public function testAnUnknownLearningPathStructureThrows(string $xml, string $reason): void
    {
        $this->expectException(UnreadableResponseException::class);
        $this->expectExceptionMessage('Cannot read the Thinkingcap response of GetStudentLPDetails: ' . $reason);

        LearningPathReader::fromDetails(self::details($xml));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unreadableDetails(): iterable
    {
        yield 'empty' => ['', 'empty'];
        yield 'not XML' => ['<StudentRecord>', 'not valid XML'];
        yield 'another root' => ['<LearningPath><Activities/></LearningPath>', 'no <Activities> in a <StudentRecord>'];
        yield 'no activities' => ['<StudentRecord/>', 'no <Activities> in a <StudentRecord>'];
        yield 'an unknown activity element' => ['<StudentRecord><Activities><Item/></Activities></StudentRecord>', 'unknown element <Item>'];
        yield 'a record without an activity id' => ['<StudentRecord><Activities><Activity><RecordID>x</RecordID></Activity></Activities></StudentRecord>', 'an <Activity> with a <RecordID> but without <CourseID>'];
    }

    #[TestWith(['<?xml version="1.0" encoding="utf-16"?><organization/>'])]
    #[TestWith(['<organization><title>A & B</title></organization>'])]
    #[TestWith(['<organization xmlns="thinkingcap"/>'])]
    public function testInvalidXmlNamesTheCause(string $tree): void
    {
        try {
            LearningPathReader::fromTranscript(self::transcript(self::record($tree)));
            self::fail('No exception.');
        } catch (UnreadableResponseException $e) {
            self::assertInstanceOf(RuntimeException::class, $e->getPrevious());
            self::assertStringContainsString($e->getPrevious()->getMessage(), $e->getMessage());
        }
    }

    public function testAFailedTranscriptCallThrows(): void
    {
        $this->expectExceptionObject(UnreadableResponseException::create('GetStudentTranscript', 'Invalid API key.'));

        LearningPathReader::fromTranscript((new GetStudentTranscriptResponse())->withGetStudentTranscriptResult(
            (new ServiceResultOfStudentRecordList())->withSuccess(false)->withMessage('Invalid API key.')->withResult(new ArrayOfStudentRecord()),
        ));
    }

    public function testAFailedLearningPathCallThrows(): void
    {
        $this->expectExceptionObject(UnreadableResponseException::create('GetStudentLPDetails', 'the call failed'));

        LearningPathReader::fromDetails((new GetStudentLPDetailsResponse())->withGetStudentLPDetailsResult((new ServiceResultOfString())->withSuccess(false)));
    }

    public function testAMissingResultThrows(): void
    {
        $this->expectException(MissingFieldException::class);

        LearningPathReader::fromDetails(new GetStudentLPDetailsResponse());
    }

    public function testATranscriptRecordOfAnotherTypeThrows(): void
    {
        $this->expectExceptionObject(UnreadableResponseException::create('GetStudentTranscript', 'a record is not a StudentActivityMap'));

        LearningPathReader::fromTranscript(self::transcript(new StudentRecord()));
    }

    private static function record(string $tree): StudentActivityMap
    {
        return (new StudentActivityMap())->withCourseID(self::PATH)->withXml((new StudentActivityMapXml())->withAny($tree));
    }

    private static function transcript(StudentRecord ...$records): GetStudentTranscriptResponse
    {
        return (new GetStudentTranscriptResponse())->withGetStudentTranscriptResult(
            (new ServiceResultOfStudentRecordList())->withSuccess(true)->withResult((new ArrayOfStudentRecord())->withStudentRecord(array_values($records))),
        );
    }

    private static function details(string $xml): GetStudentLPDetailsResponse
    {
        return (new GetStudentLPDetailsResponse())->withGetStudentLPDetailsResult((new ServiceResultOfString())->withSuccess(true)->withResult($xml));
    }
}
