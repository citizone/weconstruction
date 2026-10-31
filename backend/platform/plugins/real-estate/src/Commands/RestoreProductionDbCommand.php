<?php

namespace Botble\RealEstate\Commands;

use Database\Seeders\ProductionDataSeeder;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('cms:real-estate:restore-vps-db', 'Restore VPS production MySQL database from dump')]
class RestoreProductionDbCommand extends Command
{
    public function handle(): int
    {
        $this->components->info('Starting database restoration from VPS SQL dump...');

        $seeder = new ProductionDataSeeder();
        $seeder->setCommand($this);
        $seeder->run();

        $this->call('cms:real-estate:sync-media');
        $this->call('cache:clear');
        $this->call('view:clear');

        $this->components->info('VPS Database restored & synchronized successfully!');

        return self::SUCCESS;
    }
}
