<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\LearningPath;

final readonly class LearningPathActivity
{
    /**
     * @param string $activityId the GUID of the activity, in lower case
     * @param string|null $recordId the GUID of the student's record, null when Thinkingcap leaves it out
     * @param string|null $status as Thinkingcap sends it. The spelling differs per call, for example "completed" and "Completed"
     */
    public function __construct(
        public string $activityId,
        public ?string $recordId,
        public ?string $status,
    ) {
    }
}
