<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific
| PHPUnit test case class. By default, that class is "PHPUnit\Framework\TestCase".
| Here we bind the Laravel application test case to the unit tests.
|
*/

uses(Tests\TestCase::class)->in('Unit', 'Feature');
