<?php

namespace App\Console\Commands;

use App\Services\PreventaService;
use Illuminate\Console\Command;

class LiberarReservasCommand extends Command
{
    protected $signature = 'infometa:liberar-reservas';

    protected $description = 'Anula órdenes impagas cuyo plazo de reserva ha vencido y libera su stock reservado (CU-03 / RN-10).';

    public function handle(PreventaService $preventaService): int
    {
        $cantidad = $preventaService->liberarReservasVencidas();

        $this->info("Proceso completado: {$cantidad} reservas vencidas liberadas.");

        return self::SUCCESS;
    }
}
