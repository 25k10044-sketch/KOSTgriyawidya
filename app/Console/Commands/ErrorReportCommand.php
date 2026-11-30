<?php

namespace App\Console\Commands;

use App\Services\ErrorReportService;
use Exception;
use Illuminate\Console\Command;

class ErrorReportCommand extends Command
{
    protected $signature = 'error:report {--test : Trigger a test error to verify logging and reporting pipeline} {--limit=10 : Number of recent error logs to display}';

    protected $description = 'Display recent application error logs or test the error reporting service';

    public function handle(ErrorReportService $reporter): int
    {
        if ($this->option('test')) {
            $this->info('Triggering test exception through ErrorReportService...');
            $log = $reporter->report(new Exception('Pemeriksaan uji pipeline pelaporan error Kos Griya Widya 2'));

            if ($log) {
                $this->info("✓ Berhasil dicatat ke error_logs (ID #{$log->id}) dan berkas storage/logs/error-reports.log");

                return self::SUCCESS;
            }

            $this->error('Gagal mencatat error uji.');

            return self::FAILURE;
        }

        $summary = $reporter->getSummary();
        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Total Error Tercatat', $summary['total']],
                ['Kategori Error', $summary['errors']],
                ['Kategori Warning', $summary['warnings']],
                ['Error 24 Jam Terakhir', $summary['last_24h']],
            ]
        );

        $recent = $reporter->getRecent((int) $this->option('limit'));

        if ($recent->isEmpty()) {
            $this->info('Tidak ada log error yang tercatat.');

            return self::SUCCESS;
        }

        $rows = $recent->map(fn ($err) => [
            $err->id,
            $err->created_at->format('Y-m-d H:i:s'),
            $err->severity,
            $err->exception_class,
            \Illuminate\Support\Str::limit($err->message, 50),
            $err->url,
        ]);

        $this->table(['ID', 'Waktu', 'Tingkat', 'Exception', 'Pesan', 'URL'], $rows);

        return self::SUCCESS;
    }
}
