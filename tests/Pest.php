<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

// pest()->extend(Tests\TestCase::class)->in('Feature');

expect()->extend('toBeOne', fn () => $this->toBe(1));
