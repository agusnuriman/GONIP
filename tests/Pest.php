<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Unit');

// tests/Db menyentuh database file sungguhan, jadi tanpa RefreshDatabase.
uses(TestCase::class)->in('Db');

require_once __DIR__.'/Helpers/demo.php';
require_once __DIR__.'/Helpers/exam.php';
require_once __DIR__.'/Helpers/inertia.php';
require_once __DIR__.'/Helpers/grading.php';
require_once __DIR__.'/Helpers/ranking.php';
