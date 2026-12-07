<?php

declare(strict_types=1);

namespace Lingoda\ThinkingcapBundle\WebService\LearnerManagement\Type;

class CourseProctoringSettings
{
    private ?string $CourseID = null;

    private bool $ProctoringEnabled;

    private int $ProctoringMinInterval;

    private int $ProctoringMaxInterval;

    private int $ProctoringMaxScreenshots;

    private bool $ProctoringScreenshotAtStart;

    private bool $ProctoringBlockOnConsentDecline;

    private bool $SendProctoringImageFlaggedNotification;

    private bool $SendProctoringAccessDeniedNotification;

    private bool $ProctoringStopOnInvalidScreenshot;

    private ?string $ProctoringStopOnInvalidScreenshotMessage = null;

    private bool $ProctoringStopOnNoFace;

    private ?string $ProctoringStopOnNoFaceMessage = null;

    private bool $ProctoringStopOnFaceMismatch;

    private ?string $ProctoringStopOnFaceMismatchMessage = null;

    private bool $ProctoringBlockReentryOnFlagged;

    private ?string $ProctoringBlockReentryMessage = null;

    private ?string $ProctoringVerificationMode = null;

    public function getCourseID(): ?string
    {
        return $this->CourseID;
    }

    public function withCourseID(?string $CourseID): static
    {
        $new = clone $this;
        $new->CourseID = $CourseID;

        return $new;
    }

    public function getProctoringEnabled(): bool
    {
        return $this->ProctoringEnabled;
    }

    public function withProctoringEnabled(bool $ProctoringEnabled): static
    {
        $new = clone $this;
        $new->ProctoringEnabled = $ProctoringEnabled;

        return $new;
    }

    public function getProctoringMinInterval(): int
    {
        return $this->ProctoringMinInterval;
    }

    public function withProctoringMinInterval(int $ProctoringMinInterval): static
    {
        $new = clone $this;
        $new->ProctoringMinInterval = $ProctoringMinInterval;

        return $new;
    }

    public function getProctoringMaxInterval(): int
    {
        return $this->ProctoringMaxInterval;
    }

    public function withProctoringMaxInterval(int $ProctoringMaxInterval): static
    {
        $new = clone $this;
        $new->ProctoringMaxInterval = $ProctoringMaxInterval;

        return $new;
    }

    public function getProctoringMaxScreenshots(): int
    {
        return $this->ProctoringMaxScreenshots;
    }

    public function withProctoringMaxScreenshots(int $ProctoringMaxScreenshots): static
    {
        $new = clone $this;
        $new->ProctoringMaxScreenshots = $ProctoringMaxScreenshots;

        return $new;
    }

    public function getProctoringScreenshotAtStart(): bool
    {
        return $this->ProctoringScreenshotAtStart;
    }

    public function withProctoringScreenshotAtStart(bool $ProctoringScreenshotAtStart): static
    {
        $new = clone $this;
        $new->ProctoringScreenshotAtStart = $ProctoringScreenshotAtStart;

        return $new;
    }

    public function getProctoringBlockOnConsentDecline(): bool
    {
        return $this->ProctoringBlockOnConsentDecline;
    }

    public function withProctoringBlockOnConsentDecline(bool $ProctoringBlockOnConsentDecline): static
    {
        $new = clone $this;
        $new->ProctoringBlockOnConsentDecline = $ProctoringBlockOnConsentDecline;

        return $new;
    }

    public function getSendProctoringImageFlaggedNotification(): bool
    {
        return $this->SendProctoringImageFlaggedNotification;
    }

    public function withSendProctoringImageFlaggedNotification(bool $SendProctoringImageFlaggedNotification): static
    {
        $new = clone $this;
        $new->SendProctoringImageFlaggedNotification = $SendProctoringImageFlaggedNotification;

        return $new;
    }

    public function getSendProctoringAccessDeniedNotification(): bool
    {
        return $this->SendProctoringAccessDeniedNotification;
    }

    public function withSendProctoringAccessDeniedNotification(bool $SendProctoringAccessDeniedNotification): static
    {
        $new = clone $this;
        $new->SendProctoringAccessDeniedNotification = $SendProctoringAccessDeniedNotification;

        return $new;
    }

    public function getProctoringStopOnInvalidScreenshot(): bool
    {
        return $this->ProctoringStopOnInvalidScreenshot;
    }

    public function withProctoringStopOnInvalidScreenshot(bool $ProctoringStopOnInvalidScreenshot): static
    {
        $new = clone $this;
        $new->ProctoringStopOnInvalidScreenshot = $ProctoringStopOnInvalidScreenshot;

        return $new;
    }

    public function getProctoringStopOnInvalidScreenshotMessage(): ?string
    {
        return $this->ProctoringStopOnInvalidScreenshotMessage;
    }

    public function withProctoringStopOnInvalidScreenshotMessage(?string $ProctoringStopOnInvalidScreenshotMessage): static
    {
        $new = clone $this;
        $new->ProctoringStopOnInvalidScreenshotMessage = $ProctoringStopOnInvalidScreenshotMessage;

        return $new;
    }

    public function getProctoringStopOnNoFace(): bool
    {
        return $this->ProctoringStopOnNoFace;
    }

    public function withProctoringStopOnNoFace(bool $ProctoringStopOnNoFace): static
    {
        $new = clone $this;
        $new->ProctoringStopOnNoFace = $ProctoringStopOnNoFace;

        return $new;
    }

    public function getProctoringStopOnNoFaceMessage(): ?string
    {
        return $this->ProctoringStopOnNoFaceMessage;
    }

    public function withProctoringStopOnNoFaceMessage(?string $ProctoringStopOnNoFaceMessage): static
    {
        $new = clone $this;
        $new->ProctoringStopOnNoFaceMessage = $ProctoringStopOnNoFaceMessage;

        return $new;
    }

    public function getProctoringStopOnFaceMismatch(): bool
    {
        return $this->ProctoringStopOnFaceMismatch;
    }

    public function withProctoringStopOnFaceMismatch(bool $ProctoringStopOnFaceMismatch): static
    {
        $new = clone $this;
        $new->ProctoringStopOnFaceMismatch = $ProctoringStopOnFaceMismatch;

        return $new;
    }

    public function getProctoringStopOnFaceMismatchMessage(): ?string
    {
        return $this->ProctoringStopOnFaceMismatchMessage;
    }

    public function withProctoringStopOnFaceMismatchMessage(?string $ProctoringStopOnFaceMismatchMessage): static
    {
        $new = clone $this;
        $new->ProctoringStopOnFaceMismatchMessage = $ProctoringStopOnFaceMismatchMessage;

        return $new;
    }

    public function getProctoringBlockReentryOnFlagged(): bool
    {
        return $this->ProctoringBlockReentryOnFlagged;
    }

    public function withProctoringBlockReentryOnFlagged(bool $ProctoringBlockReentryOnFlagged): static
    {
        $new = clone $this;
        $new->ProctoringBlockReentryOnFlagged = $ProctoringBlockReentryOnFlagged;

        return $new;
    }

    public function getProctoringBlockReentryMessage(): ?string
    {
        return $this->ProctoringBlockReentryMessage;
    }

    public function withProctoringBlockReentryMessage(?string $ProctoringBlockReentryMessage): static
    {
        $new = clone $this;
        $new->ProctoringBlockReentryMessage = $ProctoringBlockReentryMessage;

        return $new;
    }

    public function getProctoringVerificationMode(): ?string
    {
        return $this->ProctoringVerificationMode;
    }

    public function withProctoringVerificationMode(?string $ProctoringVerificationMode): static
    {
        $new = clone $this;
        $new->ProctoringVerificationMode = $ProctoringVerificationMode;

        return $new;
    }
}
