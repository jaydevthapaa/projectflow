<?php

namespace App\Traits;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

trait LogsActivity
{
    /** @var array<string, mixed> */
    protected array $activityLogBeforeState = [];

    /**
     * Only these persisted attributes may be copied into before/after audit data.
     * Models with sensitive fields must override this method.
     *
     * @return array<int, string>
     */
    public function activityLogTrackedAttributes(): array
    {
        return array_values(array_diff(
            $this->getFillable(),
            ['password', 'remember_token', 'token']
        ));
    }

    /** Capture the original persisted values before an update. */
    public function captureActivityLogBeforeState(): void
    {
        $this->activityLogBeforeState = Arr::only(
            $this->getRawOriginal(),
            $this->activityLogTrackedAttributes()
        );
    }

    /** @return array<string, mixed> */
    public function activityLogBeforeState(): array
    {
        return $this->activityLogBeforeState;
    }

    /** Clear the transient snapshot after recording the update. */
    public function clearActivityLogBeforeState(): void
    {
        $this->activityLogBeforeState = [];
    }

    /** @return array<string, mixed> */
    public function activityLogSnapshot(): array
    {
        return Arr::only(
            $this->getAttributes(),
            $this->activityLogTrackedAttributes()
        );
    }

    public function activityLogType(): string
    {
        return Str::snake(class_basename($this));
    }

    public function activityLogLabel(): string
    {
        $display = $this->getAttribute('name')
            ?? $this->getAttribute('title')
            ?? $this->getAttribute('original_name')
            ?? $this->getAttribute('email');

        $label = class_basename($this).' #'.$this->getKey();

        return filled($display) ? $label.' — '.$display : $label;
    }
}
