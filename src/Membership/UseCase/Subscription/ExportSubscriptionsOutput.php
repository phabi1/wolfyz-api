<?php

namespace App\Membership\UseCase\Subscription;

final class ExportSubscriptionsOutput
{
    /**
     * @param string $fileUrl Path of the generated file
     * @param 'csv'|'xlsx' $format
     */
    public function __construct(
        public readonly string $fileUrl,
        public readonly string $format,
    ) {
    }
}
