<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\Client;

use Lingoda\ThinkingcapBundle\WebService\CourseManagement\CourseManagementClassmap;
use Lingoda\ThinkingcapBundle\WebService\CourseManagement\CourseManagementSoapClient;
use Phpro\SoapClient\Caller\EngineCaller;
use Phpro\SoapClient\Caller\EventDispatchingCaller;
use Phpro\SoapClient\Soap\DefaultEngineFactory;
use Phpro\SoapClient\Soap\EngineOptions;
use Psr\Http\Client\ClientInterface;
use Soap\Encoding\EncoderRegistry;
use Soap\Psr18Transport\Psr18Transport;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Webmozart\Assert\Assert;

class CourseClientFactory
{
    /**
     * @param ClientInterface|null $httpClient sends the SOAP calls, for example with a longer timeout; null uses the default client
     */
    public static function create(
        string $wsdlUrl,
        EventDispatcherInterface $eventDispatcher,
        ?ClientInterface $httpClient = null,
    ): CourseManagementSoapClient {
        Assert::stringNotEmpty($wsdlUrl, 'WSDL URL must not be empty');

        $options = EngineOptions::defaults($wsdlUrl)
            ->withEncoderRegistry(
                EncoderRegistry::default()
                    ->addClassMapCollection(CourseManagementClassmap::types())
                    ->addBackedEnumClassMapCollection(CourseManagementClassmap::enums())
            )
        ;
        if ($httpClient !== null) {
            $options = $options->withTransport(Psr18Transport::createForClient($httpClient));
        }

        $engine = DefaultEngineFactory::create($options);

        $caller = new EventDispatchingCaller(new EngineCaller($engine), $eventDispatcher);

        return new CourseManagementSoapClient($caller);
    }
}
