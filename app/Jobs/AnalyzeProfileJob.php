<?php

namespace App\Jobs;

use App\Models\{Profile, Analysis};
use App\Services\ProfileAnalyzerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AnalyzeProfileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $profileId; public array $target;
    public function __construct(int $profileId, array $target = []){
        $this->profileId = $profileId; $this->target = $target;
    }
    public function handle(): void
    {
        $profile = Profile::findOrFail($this->profileId);
        $service = new ProfileAnalyzerService();
        $service->analyze($profile, $this->target);
    }
}
