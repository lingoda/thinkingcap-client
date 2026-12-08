<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\Tests\Client;

use Lingoda\ThinkingcapBundle\Client\CourseClientFactory;
use Lingoda\ThinkingcapBundle\Client\RequestFactory;
use Lingoda\ThinkingcapBundle\WebService\CourseManagement\Type\FindCourse;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CourseClientFactoryTest extends TestCase
{
    public function testTheSoapCallsGoThroughTheGivenHttpClient(): void
    {
        $actions = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$actions): MockResponse {
            $actions[] = $options['normalized_headers']['soapaction'][0] ?? '';

            return new MockResponse('<?xml version="1.0" encoding="utf-8"?><soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body><FindCourseResponse xmlns="http://www.thinkingcap.com/"><FindCourseResult><Success>false</Success><Message>Course not found</Message></FindCourseResult></FindCourseResponse></soap:Body></soap:Envelope>');
        });

        $client = CourseClientFactory::create(
            __DIR__ . '/../../src/WebService/CourseManagement/CourseManagement.wsdl',
            new EventDispatcher(),
            new Psr18Client($http),
        );
        $result = $client->findCourse(RequestFactory::create('root', FindCourse::class, '968e2908-4132-4fb7-a973-25ed97117a3e'))->getFindCourseResult();

        self::assertCount(1, $actions);
        self::assertStringContainsString('FindCourse', $actions[0]);
        self::assertNotNull($result);
        self::assertFalse($result->getSuccess());
        self::assertSame('Course not found', $result->getMessage());
    }
}
