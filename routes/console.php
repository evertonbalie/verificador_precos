<?php

use App\Console\Commands\ScrapeProducts;
use Illuminate\Support\Facades\Schedule;

Schedule::command(ScrapeProducts::class)->hourly();
