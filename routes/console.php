<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

Artisan::command('his:backup', function () {
    $database = config('database.connections.sqlite.database');
    $dir = dirname($database).'/backups';
    File::ensureDirectoryExists($dir, 0700);
    $file = $dir.'/his-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sqlite';

    DB::statement('VACUUM INTO ?', [$file]);
    chmod($file, 0600);
    $this->info($file);
})->purpose('Create a consistent SQLite snapshot');
