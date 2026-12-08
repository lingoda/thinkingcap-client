<?php

declare(strict_types = 1);

namespace spec\Lingoda\ThinkingcapBundle\Client;

use Lingoda\ThinkingcapBundle\WebService\CourseManagement\CourseManagementSoapClient;
use PhpSpec\ObjectBehavior;
use Psr\Http\Client\ClientInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class CourseClientFactorySpec extends ObjectBehavior
{
    function it_can_create_course_management_client(EventDispatcherInterface $eventDispatcher)
    {
        $this->beConstructedThrough(
            'create',
            [
                'https://www.lingoda.care/WebService/CourseManagement.asmx?WSDL',
                $eventDispatcher,
            ]
        );

        $this->shouldBeAnInstanceOf(CourseManagementSoapClient::class);
    }

    function it_can_create_course_management_client_with_an_http_client(
        EventDispatcherInterface $eventDispatcher,
        ClientInterface $httpClient
    ) {
        $this->beConstructedThrough(
            'create',
            [
                'https://www.lingoda.care/WebService/CourseManagement.asmx?WSDL',
                $eventDispatcher,
                $httpClient,
            ]
        );

        $this->shouldBeAnInstanceOf(CourseManagementSoapClient::class);
    }
}
