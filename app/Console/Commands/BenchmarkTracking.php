<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Shipment;

class BenchmarkTracking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'benchmark:tracking {--requests=100 : Number of sequential requests to run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Load test and benchmark the public AWB Tracking API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $requestsCount = (int) $this->option('requests');

        $this->info("Fetching a valid AWB from the database...");
        $shipment = Shipment::first();

        if (!$shipment) {
            $this->error("No shipments found in database! Please run database seeders first.");
            return 1;
        }

        $awb = $shipment->awb_number;
        $this->info("Benchmarking tracking API with AWB: {$awb}");
        $this->info("Simulating {$requestsCount} internal HTTP requests...");

        $kernel = app()->make(\Illuminate\Contracts\Http\Kernel::class);

        // Start measurement
        $startTime = microtime(true);
        $startMemory = memory_get_peak_usage();
        
        // Enable DB query log for the first request to inspect query counts
        DB::enableQueryLog();
        
        $request = Request::create("/api/v1/tracking/{$awb}", 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $response = $kernel->handle($request);
        
        if ($response->getStatusCode() !== 200) {
            $this->error("Request failed with status code: " . $response->getStatusCode());
            $this->error("Response: " . $response->getContent());
            return 1;
        }
        
        $queries = DB::getQueryLog();
        $queriesCountPerRequest = count($queries);
        
        $this->newLine();
        $this->info("=== Query Log for Single Request ===");
        foreach ($queries as $idx => $query) {
            $this->line(($idx + 1) . ". SQL: " . $query['query'] . " [" . implode(',', $query['bindings']) . "]");
        }
        $this->info("====================================");
        
        DB::disableQueryLog();
        
        // Run the remaining requests
        for ($i = 1; $i < $requestsCount; $i++) {
            $ipSuffix = ($i % 254) + 2;
            $request = Request::create("/api/v1/tracking/{$awb}", 'GET', [], [], [], ['REMOTE_ADDR' => "127.0.0.{$ipSuffix}"]);
            $response = $kernel->handle($request);
            
            if ($response->getStatusCode() !== 200) {
                $this->error("Request failed with status code: " . $response->getStatusCode());
                $this->error("Response: " . $response->getContent());
                return 1;
            }
        }

        $endTime = microtime(true);
        $endMemory = memory_get_peak_usage();

        $totalTime = $endTime - $startTime;
        $requestsPerSecond = $requestsCount / $totalTime;
        $averageLatency = ($totalTime / $requestsCount) * 1000; // in ms
        $memoryUsed = ($endMemory - $startMemory) / 1024 / 1024; // in MB

        $this->newLine();
        $this->info("--------------------------------------------------");
        $this->info("Benchmark Results Summary:");
        $this->info("--------------------------------------------------");
        $this->line("Total Requests Run:      {$requestsCount}");
        $this->line("Total Time Elapsed:      " . number_format($totalTime, 4) . " seconds");
        $this->line("Throughput:              " . number_format($requestsPerSecond, 2) . " req/sec");
        $this->line("Average Request Latency: " . number_format($averageLatency, 2) . " ms");
        $this->line("Peak Memory Increase:    " . number_format($memoryUsed, 2) . " MB");
        $this->line("Database Queries/Req:    " . $queriesCountPerRequest);
        $this->info("--------------------------------------------------");

        return 0;
    }
}
