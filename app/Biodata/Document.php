<?php

namespace App\Biodata;

final readonly class Document
{
    /** @param  string|null  $photo  raw image bytes of the first picture in the file */
    public function __construct(public string $text, public string $source, public ?string $photo = null) {}
}
