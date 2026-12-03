<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Unit');

require_once __DIR__.'/Helpers/exam.php';
require_once __DIR__.'/Helpers/grading.php';
