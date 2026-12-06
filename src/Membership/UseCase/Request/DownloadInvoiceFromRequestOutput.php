<?php

namespace App\Membership\UseCase\Request;

final class DownloadInvoiceFromRequestOutput
{
    /**
     * @param string $content The PDF document
     */
    public function __construct(
        public readonly string $content,
        public readonly string $filename,
        public readonly string $mimeType,
    ) {
    }
}
