<?php

namespace App\Console\Commands;

use App\Services\KarmaConnection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class KarmaCheck extends Command
{
    protected $signature = 'karma:check {--erp-only : Skip model checks}';

    protected $description = 'Check Karma AI installation without reading student records';

    public function handle(KarmaConnection $ai): int
    {
        $checks = [
            'App key' => filled(config('app.key')),
            'Chat history table' => Schema::hasColumns('karma_turns', ['user_id', 'thread', 'reply', 'correction', 'elapsed_ms']),
            'Dynamic ERP links' => Schema::hasColumns('karma_intents', ['fingerprint', 'intent', 'group_key']),
            'Training queue' => Schema::hasColumns('karma_turns', ['training_status', 'training_key']) && view()->exists('admin.karma-training'),
            'Private storage' => is_writable(storage_path('app')),
            'Dashboard widget' => view()->exists('partials.karma') && str_contains(file_get_contents(resource_path('views/layouts/admin.blade.php')), 'partials.karma'),
            'Production debug disabled' => ! app()->isProduction() || ! config('app.debug'),
        ];
        foreach (['ask', 'history', 'library', 'index', 'guide', 'training', 'queue'] as $route) {
            $checks['Route '.$route] = Route::has('admin.karma.'.$route);
        }
        foreach (['training.js', 'training.css', 'reader.js', 'pdf.min.js', 'pdf.worker.min.js', 'ocr/worker.min.js', 'ocr/eng.traineddata.gz', 'ocr/hin.traineddata.gz', 'ocr/tesseract-core-lstm.wasm.js', 'ocr/tesseract.esm.min.js'] as $asset) {
            $checks[$asset] = is_readable(public_path('assets/karma/'.$asset));
        }
        if (! $this->option('erp-only')) {
            $status = $ai->status();
            $this->line('AI connection • '.$status['connection']);
            $checks['Tutor model'] = $status['tutor'];
            $checks['Embedding model'] = $status['search'];
        }
        $this->line(config('karma.enabled') ? 'Widget enabled' : 'Widget disabled');
        foreach ($checks as $name => $ok) {
            $this->line(($ok ? 'PASS  ' : 'FAIL  ').$name);
        }

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
