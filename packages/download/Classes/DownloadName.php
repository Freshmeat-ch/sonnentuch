<?php

declare(strict_types=1);

namespace Variabel\Download;

/**
 * Display names for files and folders in fileadmin/downloads/. Editors sort entries with a prefix
 * («07_», «01 », «1_», «A_») and use «_» instead of spaces; neither is meant to be read.
 * Only one or two digits or a single capital count as prefix, so codes like «LERO_ZIP» or
 * «Kollektion Columbus_B92» keep their parts. A capital needs the «_»: in «Z 9201-00046_Lero IV»
 * the «Z» belongs to the drawing number.
 */
final class DownloadName
{
    public static function fromName(string $name): string
    {
        $name = (string)preg_replace('/^(?:\d{1,2}[_ ]|[A-Z]_)/', '', $name);
        return trim(str_replace('_', ' ', $name));
    }
}
