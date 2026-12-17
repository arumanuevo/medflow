<?php

namespace App\Console\Commands;

use App\Mail\ScheduledMeasurementReminder;
use App\Models\SensorGroup;
use App\Models\User;
use App\Services\MeasurementScheduleService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotifyScheduledMeasurements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:notify-scheduled-measurements {--user= : ID opcional de usuario específico} {--force : Ignora el control de 1 envío por día y reenvía inmediatamente}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evalúa el Calendario de Tomas y Tolerancias y envía 1 recordatorio diario por email al destinatario definido en cada calendario mientras existan mediciones en ventana de toma abierta, en tolerancia o vencidas';

    /**
     * Execute the console command.
     */
    public function handle(MeasurementScheduleService $scheduleService): int
    {
        $userId = $this->option('user');
        $force = (bool) $this->option('force');
        $todayStr = Carbon::now()->format('Y-m-d');

        $query = User::query()->whereNotNull('email');

        if ($userId) {
            $query->where('id', $userId);
        }

        $users = $query->get();
        $sentCount = 0;

        foreach ($users as $user) {
            try {
                $alerts = $scheduleService->getActiveAlerts($user, $user->id);
                $actionableItems = $alerts['actionable'] ?? [];

                if (empty($actionableItems)) {
                    continue;
                }

                // Agrupar avisos accionables (en ventana abierta, en tolerancia o vencidos) por email destinatario
                $byRecipient = []; // email => ['items' => [...], 'group_ids' => [...]]

                foreach ($actionableItems as $item) {
                    if (!in_array($item['status'] ?? '', ['overdue', 'in_tolerance', 'in_window'], true)) {
                        continue;
                    }

                    // Respetar si el calendario de ese grupo tiene desactivados los recordatorios por email
                    if (isset($item['notify_email_enabled']) && $item['notify_email_enabled'] === false) {
                        continue;
                    }

                    // Garantizar estrictamente 1 envío diario por calendario/grupo
                    if (!$force && !empty($item['last_notified_date']) && $item['last_notified_date'] === $todayStr) {
                        continue;
                    }

                    $recipients = $scheduleService->parseNotificationEmails(
                        $item['notification_email'] ?? null,
                        $user->email
                    );

                    foreach ($recipients as $recipientEmail) {
                        if (!isset($byRecipient[$recipientEmail])) {
                            $byRecipient[$recipientEmail] = [
                                'items' => [],
                                'group_ids' => [],
                            ];
                        }
                        $byRecipient[$recipientEmail]['items'][] = $item;
                        if (!empty($item['entity_id'])) {
                            $byRecipient[$recipientEmail]['group_ids'][] = (int) $item['entity_id'];
                        }
                    }
                }

                if (empty($byRecipient)) {
                    continue;
                }

                $notifiedGroupIds = [];

                foreach ($byRecipient as $recipientEmail => $payload) {
                    $recipientAlerts = [
                        'items' => $payload['items'],
                        'actionable' => $payload['items'],
                        'total_actionable' => count($payload['items']),
                    ];

                    try {
                        Mail::to($recipientEmail)->send(new ScheduledMeasurementReminder($user, $recipientAlerts));
                        $sentCount++;
                        $notifiedGroupIds = array_merge($notifiedGroupIds, $payload['group_ids']);
                        $this->info("Recordatorio diario enviado a {$recipientEmail} (" . count($payload['items']) . " grupo(s) en ventana o vencidos).");
                    } catch (\Throwable $mailErr) {
                        Log::error("Error enviando recordatorio de calendario a {$recipientEmail}: " . $mailErr->getMessage());
                        $this->error("Error enviando a {$recipientEmail}: " . $mailErr->getMessage());
                    }
                }

                // Marcar los grupos notificados hoy para no volver a enviar hasta mañana
                $uniqueGroupIds = array_values(array_unique(array_filter($notifiedGroupIds)));
                if (!empty($uniqueGroupIds)) {
                    $groups = SensorGroup::whereIn('id', $uniqueGroupIds)->get();
                    foreach ($groups as $grp) {
                        $scheduleService->markGroupNotifiedToday($grp, $todayStr);
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Error evaluando recordatorios de calendario para ' . $user->email . ': ' . $e->getMessage());
                $this->error("Error con {$user->email}: " . $e->getMessage());
            }
        }

        $this->info("Proceso finalizado. Total de correos enviados hoy ({$todayStr}): {$sentCount}");
        return Command::SUCCESS;
    }
}
