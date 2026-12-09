<?php

namespace App\Dashboard\Source;

/** The data of a source cannot be read for now (e.g. external service down) */
class SourceUnavailableException extends \RuntimeException
{
}
