<?php

declare(strict_types=1);

namespace LaravelUtils\StaticDataObject\Tests\Fixtures;

enum ItemStatus: string
{
    case Draft = 'draft';

    case Published = 'published';
}
