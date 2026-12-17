<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\LearningPath;

final readonly class LearningPath
{
    /**
     * @param list<LearningPathActivity> $activities
     */
    public function __construct(
        public ?string $id,
        public array $activities,
    ) {
    }
}
