<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Move every receipt out of the publicly served folder, including those left by deleted records.
     * Paths are unchanged, so transaction rows need no update.
     */
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        foreach ($public->allFiles('receipts') as $path) {
            $stream = $public->readStream($path);
            $copied = $stream && $private->writeStream($path, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }

            if (! $copied || $private->size($path) !== $public->size($path) || ! $public->delete($path)) {
                throw new RuntimeException("Could not move receipt [{$path}] to private storage.");
            }
        }
    }

    /**
     * Receipts stay private on rollback: publishing them again must be a deliberate step.
     */
    public function down(): void
    {
        //
    }
};
