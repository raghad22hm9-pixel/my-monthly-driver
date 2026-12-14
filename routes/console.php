<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('demo:refresh-accounts {--apply}',function(){
    $result=app(\App\Support\DemoAccountRefresh::class)->run((bool)$this->option('apply'));
    if($this->option('apply')){
        \Illuminate\Support\Facades\Storage::disk('local')->put('demo-account-refresh.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
    unset($result['name_changes']);
    $this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
})->purpose('Preview or apply natural sample account names and complete pending sample payments without changing paid records');

Artisan::command('emergency:process', function () {
    $this->info('Processed '.app(\App\Services\EmergencyReplacement::class)->processDue().' emergency cases.');
})->purpose('Expire unanswered replacement offers and try the next suitable driver');
\Illuminate\Support\Facades\Schedule::command('emergency:process')->everyMinute()->withoutOverlapping();



Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ai:check', function () {
    $manifest=json_decode(file_get_contents(base_path('ai/manifest.json')),true,512,JSON_THROW_ON_ERROR);
    foreach($manifest['files'] as $file=>$hash) {
        if(!is_file(base_path('ai/'.$file)) || !hash_equals($hash,hash('sha256',str_replace("\r\n","\n",file_get_contents(base_path('ai/'.$file)))))) {
            $this->error('Runtime integrity failure: '.$file); return 1;
        }
    }
    $this->info('AI5 runtime integrity OK; '.count(app(\App\Services\SubscriptionPricing::class)->districts()).' district reference points; PHP only.');
    $this->warn('Experimental estimates: operating assumptions and route references are not audited operator costs or live traffic.');
    return 0;
})->purpose('Check deployed AI5 runtime integrity without Python or network');

Artisan::command('demo:students {--month=} {--apply} {--approved-vehicle-upgrades}',function(){
    if(!$this->option('apply')){$this->info('Add --apply to create local sample students and subscriptions. Existing records are preserved.');return 0;}
    $seeder=new \Database\Seeders\DemoStudentFleetSeeder();$seeder->setCommand($this);
    $report=$seeder->populate($this->option('month'),(bool)$this->option('approved-vehicle-upgrades'));
    $this->info('Districts: '.$report['district_count'].'; drivers: '.count($report['drivers']).'; students added: '.$report['students_created'].'; subscriptions added: '.$report['subscriptions_created']);
    return 0;
})->purpose('Create repeatable local sample students with AI-priced subscriptions without overwriting existing records');
