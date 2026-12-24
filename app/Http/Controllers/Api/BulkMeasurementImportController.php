<?php
// app/Http/Controllers/Api/BulkMeasurementImportController.php

namespace App\Http\Controllers\Api;

use App\Models\Sensor;
use App\Models\Measurement;
use App\Models\SensorGroup;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Shuchkin\SimpleXLSX;
use Carbon\Carbon;

class BulkMeasurementImportController extends Controller
{
    /**
     * Obtener grupos del usuario para el selector
     */
    public function getGroups(Request $request)
    {
        try {
            $user = $request->user();

            $groups = SensorGroup::where(function($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhereHas('sharedAccess', function($q2) use ($user) {
                      $q2->where('shared_with', $user->id)
                         ->whereIn('role', ['inspector', 'admin']);
                  });
            })
            ->withCount('sensors')
            ->orderBy('name')
            ->get()
            ->map(function($group) {
                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'sensor_count' => $group->sensors_count,
                    'has_sensors' => $group->sensors_count > 0
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $groups
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener grupos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los grupos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener sensores de un grupo específico
     */
    public function getSensorsByGroup(Request $request, $groupId)
    {
        try {
            $user = $request->user();

            $group = SensorGroup::findOrFail($groupId);
            
            // Verificar permisos
            $canAccess = $user->hasRole('admin') ||
                        $group->user_id === $user->id ||
                        $group->sharedAccess()
                            ->where('shared_with', $user->id)
                            ->whereIn('role', ['inspector', 'admin'])
                            ->exists();

            if (!$canAccess) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para acceder a este grupo'
                ], 403);
            }

            $sensors = Sensor::where('group_id', $groupId)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier'])
                ->map(function($sensor) {
                    return [
                        'id' => $sensor->id,
                        'name' => $sensor->name,
                        'identifier' => $sensor->identifier
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $sensors
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener sensores del grupo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los sensores: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Analizar el archivo Excel/CSV y devolver los campos detectados
     */
    public function analyzeFile(Request $request)
    {
        @ini_set('max_execution_time', 300);
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        try {
            $user = $request->user();

            if (!$request->hasFile('file')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se ha subido ningún archivo'
                ], 400);
            }

            $file = $request->file('file');
            $fileExtension = strtolower($file->getClientOriginalExtension());

            $validExtensions = ['xlsx', 'csv'];
            if (!in_array($fileExtension, $validExtensions)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Extensión de archivo no válida. Solo se permiten archivos .xlsx o .csv'
                ], 400);
            }

            $tempPath = $file->getRealPath();
            $totalRows = 0;

            if ($fileExtension === 'csv') {
                $headers = $this->readCsvHeaders($tempPath);
                $sampleData = $this->getCsvSampleData($tempPath, 5);

                // Contar total de filas de forma rápida sin cargar todo en memoria
                $handle = @fopen($tempPath, 'r');
                if ($handle) {
                    while (fgets($handle) !== false) {
                        $totalRows++;
                    }
                    fclose($handle);
                    $totalRows = max(0, $totalRows - 1); // Descontar fila de encabezados
                }
            } else {
                if (!class_exists(SimpleXLSX::class)) {
                    throw new \Exception('La librería SimpleXLSX no está disponible.');
                }
                $xlsx = SimpleXLSX::parse($tempPath);
                if ($xlsx === false) {
                    throw new \Exception('No se pudo leer el archivo Excel.');
                }
                $allRows = $xlsx->rows();
                $headers = !empty($allRows) ? array_map('trim', $allRows[0]) : [];
                $totalRows = max(0, count($allRows) - 1);
                $sampleData = array_slice($allRows, 1, 5);
            }

            $headers = array_map('trim', $headers);

            return response()->json([
                'success' => true,
                'message' => 'Archivo analizado correctamente',
                'data' => [
                    'headers' => $headers,
                    'sample_data' => $sampleData,
                    'total_rows' => $totalRows
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error al analizar el archivo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al analizar el archivo: ' . $e->getMessage()
            ], 500);
        }
    }

  /**
 * Importar mediciones masivamente (múltiples sensores)
 */
public function bulkImport(Request $request)
{
    @ini_set('max_execution_time', 300);
    @set_time_limit(300);
    @ini_set('memory_limit', '512M');

    try {
        $user = $request->user();

        Log::info('Iniciando importación masiva de mediciones', [
            'user_id' => $user->id,
            'has_file' => $request->hasFile('file'),
            'group_id' => $request->input('group_id'),
            'field_mapping' => $request->input('field_mapping'),
            'overwrite_duplicates' => $request->input('overwrite_duplicates'),
            'identification_method' => $request->input('identification_method', 'name')
        ]);

        if (!$request->hasFile('file')) {
            return response()->json([
                'success' => false,
                'message' => 'No se ha subido ningún archivo'
            ], 400);
        }

        // ✅ Validación más permisiva para archivos CSV
        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();
        
        Log::info('📄 Información del archivo', [
            'original_name' => $originalName,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size' => $file->getSize()
        ]);

        // ✅ Validar extensión y MIME type manualmente
        $validExtensions = ['xlsx', 'csv'];
        $validMimes = [
            'text/csv',
            'text/plain',
            'application/vnd.ms-excel',
            'application/csv',
            'application/x-csv',
            'text/x-csv',
            'text/comma-separated-values',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];

        if (!in_array($extension, $validExtensions)) {
            return response()->json([
                'success' => false,
                'message' => "Extensión de archivo no válida: '{$extension}'. Solo se permiten archivos .xlsx o .csv"
            ], 422);
        }

        // ✅ Si es CSV, verificar que el MIME type sea válido (o permitir pasar)
        if ($extension === 'csv' && !in_array($mimeType, $validMimes)) {
            Log::warning('⚠️ MIME type inesperado para CSV: ' . $mimeType . ', pero permitiendo el archivo');
            // No bloqueamos, solo advertimos
        }

        // ✅ Validación personalizada
        $validator = Validator::make($request->all(), [
            'group_id' => 'required|exists:sensor_groups,id',
            'field_mapping' => 'required'
        ]);

        // ✅ Validar el archivo manualmente
        if ($file->getSize() > 10240 * 1024) { // 10MB
            return response()->json([
                'success' => false,
                'message' => 'El archivo es demasiado grande. Máximo 10MB.'
            ], 422);
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        $fieldMapping = $request->input('field_mapping');
        if (is_string($fieldMapping)) {
            $fieldMapping = json_decode($fieldMapping, true);
        }

        Log::info('Field Mapping decodificado', ['fieldMapping' => $fieldMapping]);

        if (!is_array($fieldMapping) || 
            !isset($fieldMapping['sensor']) || 
            !isset($fieldMapping['valor']) || 
            !isset($fieldMapping['fecha'])) {
            return response()->json([
                'success' => false,
                'message' => 'El mapeo de campos es inválido. Debe incluir "sensor", "valor" y "fecha".'
            ], 422);
        }

        // ✅ Obtener el método de identificación (por defecto: 'name')
        $identificationMethod = $request->input('identification_method', 'name');

        // Verificar permisos del grupo
        $group = SensorGroup::findOrFail($request->group_id);
        $canAccessGroup = $user->hasRole('admin') ||
                        $group->user_id === $user->id ||
                        $group->sharedAccess()
                            ->where('shared_with', $user->id)
                            ->whereIn('role', ['inspector', 'admin'])
                            ->exists();

        if (!$canAccessGroup) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para importar mediciones en este grupo'
            ], 403);
        }

        // ✅ Obtener todos los sensores del grupo
        $sensorsInGroup = Sensor::where('group_id', $request->group_id)->get();

        if ($sensorsInGroup->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'El grupo seleccionado no tiene sensores. Crea sensores primero.'
            ], 400);
        }

        // ✅ Crear mapas para búsqueda rápida por diferentes campos
        $sensorMapByName = [];
        $sensorMapByIdentifier = [];
        $sensorMapById = [];
        $sensorIds = [];
        
        foreach ($sensorsInGroup as $s) {
            $sensorIds[] = $s->id;
            $sensorMapByName[strtolower(trim($s->name))] = $s;
            if ($s->identifier) {
                $sensorMapByIdentifier[strtolower(trim($s->identifier))] = $s;
            }
            $sensorMapById[$s->id] = $s;
        }

        // Mapeo por metadata si aplica
        $sensorMapByMetadata = [];
        if ($identificationMethod && strpos($identificationMethod, 'metadata_') === 0) {
            $metaKey = str_replace('metadata_', '', $identificationMethod);
            $cleanMetaKey = strtolower(trim($metaKey));
            foreach ($sensorsInGroup as $sensor) {
                if ($sensor->metadata && is_array($sensor->metadata)) {
                    foreach ($sensor->metadata as $k => $v) {
                        if (strtolower(trim($k)) === $cleanMetaKey && $v !== null && $v !== '') {
                            $sensorMapByMetadata[strtolower(trim($v))] = $sensor;
                        }
                    }
                }
            }
        }

        // ✅ Procesar el archivo - leer según extensión
        $tempPath = $file->getRealPath();

        if ($extension === 'csv') {
            $allData = $this->readCsvAllData($tempPath);
        } else {
            $allData = $this->readExcelAllData($tempPath);
        }

        if (empty($allData) || count($allData) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'El archivo no contiene datos o solo tiene encabezados'
            ], 400);
        }

        // Tipo de plantilla y si es acumulativa
        $templateType = $group->template->type ?? 'personalizado';
        $isCumulative = in_array(strtolower($templateType), ['agua', 'gas', 'electricidad', 'caudal']);

        // ✅ Pre-cargar en memoria el historial de mediciones del grupo en 1 sola query
        // (si se eligió vaciar y reemplazar toda la tabla del grupo, arrancamos con historial limpio)
        $replaceAllGroupMeasurements = filter_var($request->input('replace_all_group_measurements', false), FILTER_VALIDATE_BOOLEAN);
        $clearedCount = 0;

        $sensorHistories = [];
        foreach ($sensorIds as $sId) {
            $sensorHistories[$sId] = [];
        }

        if (!$replaceAllGroupMeasurements) {
            $allExisting = Measurement::whereIn('sensor_id', $sensorIds)
                ->select('id', 'sensor_id', 'measured_at', 'data')
                ->orderBy('measured_at', 'asc')
                ->get();

            foreach ($allExisting as $m) {
                $val = isset($m->data['valor']) ? (float) $m->data['valor'] : 0.0;
                $dateObj = $m->measured_at instanceof Carbon ? $m->measured_at : Carbon::parse($m->measured_at);
                $sensorHistories[$m->sensor_id][] = [
                    'id' => $m->id,
                    'date_str' => $dateObj->format('Y-m-d'),
                    'timestamp' => $dateObj->timestamp,
                    'valor' => $val,
                    'is_reset' => !empty($m->data['is_reset']),
                ];
            }
        }

        // Procesar los datos de forma optimizada
        $successCount = 0;
        $errorCount = 0;
        $errors = [];
        $overwrittenRows = [];
        $measurementsToCreate = [];
        $measurementsToDelete = [];
        $overwrittenCount = 0;
        $overwriteDuplicates = filter_var($request->input('overwrite_duplicates', true), FILTER_VALIDATE_BOOLEAN);
        $allowNegativeConsumption = filter_var($request->input('allow_negative_consumption', true), FILTER_VALIDATE_BOOLEAN);
        $negativeConsumptionCount = 0;
        $now = Carbon::now();

        foreach ($allData as $index => $row) {
            if ($index === 0) continue;

            if (empty($row) || count(array_filter($row)) === 0) {
                continue;
            }

            try {
                // Obtener valores mapeados
                $sensorIdentifier = trim((string) $this->getMappedValue($row, $fieldMapping, 'sensor'));
                $valor = $this->getMappedValue($row, $fieldMapping, 'valor');
                $fechaStr = $this->getMappedValue($row, $fieldMapping, 'fecha');
                $foto = $this->normalizePhotoName($this->getMappedValue($row, $fieldMapping, 'foto'));
                $observaciones = $this->getMappedValue($row, $fieldMapping, 'observaciones') ?? '';

                $errorsForRow = [];

                // 1. Validar sensor
                if ($sensorIdentifier === '') {
                    $errorsForRow[] = 'El campo "Sensor" es obligatorio';
                } else {
                    $sensorKey = strtolower($sensorIdentifier);
                    $foundSensor = null;

                    switch ($identificationMethod) {
                        case 'id':
                            if (is_numeric($sensorKey)) {
                                $foundSensor = $sensorMapById[(int) $sensorKey] ?? null;
                            }
                            break;
                        case 'identifier':
                            $foundSensor = $sensorMapByIdentifier[$sensorKey] ?? null;
                            break;
                        case 'name':
                            $foundSensor = $sensorMapByName[$sensorKey] ?? null;
                            break;
                        default:
                            if (!empty($sensorMapByMetadata)) {
                                $foundSensor = $sensorMapByMetadata[$sensorKey] ?? null;
                            }
                            break;
                    }

                    // Fallbacks si no coincide por el método exacto
                    if (!$foundSensor) {
                        $foundSensor = $sensorMapByIdentifier[$sensorKey] ?? ($sensorMapByName[$sensorKey] ?? (is_numeric($sensorKey) ? ($sensorMapById[(int) $sensorKey] ?? null) : null));
                    }

                    if (!$foundSensor) {
                        $errorsForRow[] = "El sensor '{$sensorIdentifier}' no existe en el grupo.";
                    } else {
                        $sensorId = $foundSensor->id;
                    }
                }

                // 2. Validar valor numérico (admitiendo coma decimal simple ej: "120,5")
                if ($valor !== null && is_string($valor) && preg_match('/^-?\d+,\d+$/', trim($valor))) {
                    $valor = str_replace(',', '.', trim($valor));
                }
                if ($valor === null || $valor === '') {
                    $errorsForRow[] = 'El campo "Valor" es obligatorio';
                } elseif (!is_numeric($valor)) {
                    $errorsForRow[] = "El valor '{$valor}' no es un número válido";
                }

                // 3. Validar y parsear fecha (admite D/M/YYYY, DD/MM/YYYY, D-M-YYYY, YYYY-M-D, hora opcional y serial numérico de Excel)
                $fecha = null;
                if ($fechaStr === null || $fechaStr === '') {
                    $errorsForRow[] = 'El campo "Fecha" es obligatorio';
                } else {
                    $fecha = $this->parseFlexibleDate((string) $fechaStr);
                    if (!$fecha) {
                        $errorsForRow[] = "Fecha inválida: '{$fechaStr}'. Usa formato YYYY-MM-DD o D/M/YYYY";
                    }
                }

                // 4. Lógica de sensor: duplicados y coherencia temporal
                if (empty($errorsForRow) && isset($sensorId) && $fecha !== null) {
                    $fechaYmd = $fecha->format('Y-m-d');
                    $timestamp = $fecha->timestamp;
                    $valorFloat = (float) $valor;

                    // Buscar duplicado exacto en el historial en memoria de este sensor
                    $duplicateIndex = null;
                    $duplicateRecord = null;
                    if (isset($sensorHistories[$sensorId])) {
                        foreach ($sensorHistories[$sensorId] as $idx => $histItem) {
                            if ($histItem['date_str'] === $fechaYmd && abs($histItem['valor'] - $valorFloat) < 0.0001) {
                                $duplicateIndex = $idx;
                                $duplicateRecord = $histItem;
                                break;
                            }
                        }
                    }

                    if ($duplicateRecord !== null) {
                        if ($overwriteDuplicates) {
                            $replacedSourceMsg = !empty($duplicateRecord['id'])
                                ? "Reemplazó medición existente en BD (#{$duplicateRecord['id']}) con fecha {$fechaYmd} y valor {$valorFloat}"
                                : "Reemplazó una fila duplicada anterior dentro del mismo archivo (fecha {$fechaYmd}, valor {$valorFloat})";

                            if (!empty($duplicateRecord['id'])) {
                                $measurementsToDelete[] = $duplicateRecord['id'];
                            }
                            unset($sensorHistories[$sensorId][$duplicateIndex]);
                            $sensorHistories[$sensorId] = array_values($sensorHistories[$sensorId]);
                            $overwrittenCount++;

                            $overwrittenRows[] = [
                                'row' => $index + 1,
                                'sensor' => ($foundSensor->name ?? $sensorIdentifier) . (!empty($foundSensor->identifier) ? " ({$foundSensor->identifier})" : ''),
                                'valor' => $valorFloat,
                                'fecha' => $fechaYmd,
                                'observaciones' => $observaciones,
                                'status' => 'overwritten',
                                'message' => $replacedSourceMsg,
                            ];
                        } else {
                            $errorsForRow[] = "Ya existe una medición para la fecha {$fechaYmd} con el valor {$valorFloat}";
                        }
                    }

                    // Validación de secuencia para medidores acumulativos
                    if (empty($errorsForRow) && $isCumulative && !empty($sensorHistories[$sensorId])) {
                        $prevItem = null;
                        $nextItem = null;
                        foreach ($sensorHistories[$sensorId] as $histItem) {
                            if ($histItem['timestamp'] <= $timestamp) {
                                if ($prevItem === null || $histItem['timestamp'] > $prevItem['timestamp']) {
                                    $prevItem = $histItem;
                                }
                            }
                            if ($histItem['timestamp'] >= $timestamp) {
                                if ($nextItem === null || $histItem['timestamp'] < $nextItem['timestamp']) {
                                    $nextItem = $histItem;
                                }
                            }
                        }

                        if ($prevItem && $valorFloat < $prevItem['valor']) {
                            if ($allowNegativeConsumption) {
                                $negativeConsumptionCount++;
                            } else {
                                $errorsForRow[] = "El valor {$valorFloat} debe ser mayor o igual a la medición anterior ({$prevItem['valor']} del {$prevItem['date_str']})";
                            }
                        }
                        if ($nextItem && $valorFloat > $nextItem['valor']) {
                            if (!$allowNegativeConsumption) {
                                $errorsForRow[] = "El valor {$valorFloat} debe ser menor o igual a la medición siguiente ({$nextItem['valor']} del {$nextItem['date_str']})";
                            }
                        }
                    }

                    if (empty($errorsForRow)) {
                        $measurementsToCreate[] = [
                            'sensor_id' => $sensorId,
                            'measured_at' => $fecha->format('Y-m-d 00:00:00'),
                            'data' => json_encode([
                                'valor' => $valorFloat,
                                'foto' => $foto,
                                'observaciones' => $observaciones,
                                'tipo' => $group->template->type ?? 'personalizado'
                            ]),
                            'created_by' => $user->id,
                            'created_at' => $now,
                            'updated_at' => $now
                        ];

                        $sensorHistories[$sensorId][] = [
                            'id' => null,
                            'date_str' => $fechaYmd,
                            'timestamp' => $timestamp,
                            'valor' => $valorFloat,
                            'is_reset' => false,
                        ];

                        $successCount++;
                    }
                }

                if (!empty($errorsForRow)) {
                    $errorCount++;
                    $errors[] = [
                        'row' => $index + 1,
                        'sensor' => $sensorIdentifier ?: 'N/A',
                        'valor' => $valor ?: 'N/A',
                        'fecha' => $fechaStr ?: 'N/A',
                        'error' => implode('; ', $errorsForRow),
                        'status' => 'error'
                    ];
                }

            } catch (\Exception $e) {
                $errorCount++;
                $errors[] = [
                    'row' => $index + 1,
                    'sensor' => $sensorIdentifier ?? 'N/A',
                    'valor' => $valor ?? 'N/A',
                    'fecha' => $fechaStr ?? 'N/A',
                    'error' => $e->getMessage(),
                    'status' => 'error'
                ];
            }
        }

        // Ejecutar vaciado/sobrescritura e inserción de forma ATÓMICA dentro de la misma transacción
        // (Si el archivo no tiene ninguna fila válida, nunca se borra nada de la tabla existente)
        if (!empty($measurementsToCreate)) {
            $hasConsumptionsTable = Schema::hasTable('consumptions');
            $hasCalcTable = Schema::hasTable('consumption_calculations');

            $deleteMeasurementChunksSafely = function (array $idsToDelete) use ($hasConsumptionsTable, $hasCalcTable): int {
                $deletedTotal = 0;
                foreach (array_chunk(array_unique($idsToDelete), 500) as $chunk) {
                    if ($hasConsumptionsTable) {
                        DB::table('consumptions')
                            ->whereIn('current_measurement_id', $chunk)
                            ->orWhereIn('previous_measurement_id', $chunk)
                            ->delete();
                    }
                    if ($hasCalcTable) {
                        DB::table('consumption_calculations')
                            ->whereIn('measurement_id', $chunk)
                            ->orWhereIn('previous_measurement_id', $chunk)
                            ->delete();
                    }
                    $deletedTotal += Measurement::whereIn('id', $chunk)->delete();
                }
                return $deletedTotal;
            };

            DB::beginTransaction();
            try {
                if ($replaceAllGroupMeasurements) {
                    $existingGroupIds = Measurement::whereIn('sensor_id', $sensorIds)->pluck('id')->all();
                    if (!empty($existingGroupIds)) {
                        $clearedCount = $deleteMeasurementChunksSafely($existingGroupIds);
                    }
                } elseif (!empty($measurementsToDelete)) {
                    $deleteMeasurementChunksSafely($measurementsToDelete);
                }

                usort($measurementsToCreate, function($a, $b) {
                    return strcmp($a['measured_at'], $b['measured_at']);
                });

                $insertChunks = array_chunk($measurementsToCreate, 500);
                foreach ($insertChunks as $chunk) {
                    Measurement::insert($chunk);
                }
                DB::commit();
                Cache::forget("user_{$user->id}_error_stats");
                Cache::forget("user_{$user->id}_error_stats_group_{$group->id}");

                Log::info('Mediciones importadas correctamente', [
                    'user_id' => $user->id,
                    'group_id' => $request->group_id,
                    'count' => count($measurementsToCreate),
                    'overwritten' => $overwrittenCount,
                    'cleared_previous' => $clearedCount,
                    'replace_all_group_measurements' => $replaceAllGroupMeasurements,
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Error al importar mediciones en lote: ' . $e->getMessage());
                throw $e;
            }
        }

        // Recalcular de forma cronológica exacta los consumos negativos consolidados del grupo
        // (misma lógica que MeasurementService::calculateErrorStats para que coincida 100% con /mediciones)
        $negativeConsumptionCount = 0;
        foreach ($sensorHistories as $sId => $items) {
            if (count($items) < 2) {
                continue;
            }
            usort($items, function ($a, $b) {
                if ($a['timestamp'] !== $b['timestamp']) {
                    return $a['timestamp'] <=> $b['timestamp'];
                }
                return ((int) ($a['id'] ?? PHP_INT_MAX)) <=> ((int) ($b['id'] ?? PHP_INT_MAX));
            });

            $prevVal = null;
            foreach ($items as $idx => $item) {
                if ($idx === 0) {
                    $prevVal = (float) $item['valor'];
                    continue;
                }
                if (!empty($item['is_reset'])) {
                    $prevVal = (float) $item['valor'];
                    continue;
                }
                $currVal = (float) $item['valor'];
                if ($currVal < $prevVal) {
                    $negativeConsumptionCount++;
                }
                $prevVal = $currVal;
            }
        }

        // Generar ID único seguro para el informe y combinar incidencias (errores + sobrescritos)
        $reportId = 'import_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));

        $storedErrorRows = array_slice($errors, 0, 5000);
        $storedOverwrittenRows = array_slice($overwrittenRows, 0, 5000);
        $allIncidents = array_merge($storedErrorRows, $storedOverwrittenRows);
        usort($allIncidents, function ($a, $b) {
            return ((int) ($a['row'] ?? 0)) <=> ((int) ($b['row'] ?? 0));
        });

        $reportData = [
            'id' => $reportId,
            'file_name' => $file->getClientOriginalName(),
            'group_id' => $group->id,
            'group_name' => $group->name,
            'rows' => $allIncidents,
            'error_rows' => $storedErrorRows,
            'overwritten_rows' => $storedOverwrittenRows,
            'summary' => [
                'total' => $successCount + $errorCount,
                'success' => $successCount,
                'errors' => $errorCount,
                'overwritten' => $overwrittenCount,
                'cleared' => $clearedCount,
                'replaced_table' => $replaceAllGroupMeasurements,
                'negative_consumption' => $negativeConsumptionCount,
            ],
            'created_at' => now()->toDateTimeString(),
            'user_id' => $user->id,
            'user_name' => $user->name ?? 'Usuario',
        ];

        $this->storeReport($reportId, $reportData, (int) $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Importación de mediciones completada',
            'data' => [
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'overwritten_count' => $overwrittenCount,
                'cleared_count' => $clearedCount,
                'replaced_table' => $replaceAllGroupMeasurements,
                'negative_consumption_count' => $negativeConsumptionCount,
                'errors' => array_slice($errors, 0, 500),
                'overwritten_rows' => array_slice($overwrittenRows, 0, 500),
                'incidents' => array_slice($allIncidents, 0, 1000),
                'total_errors' => count($errors),
                'total_overwritten' => count($overwrittenRows),
                'total_processed' => $successCount + $errorCount,
                'group_id' => $group->id,
                'group_name' => $group->name,
                'file_name' => $file->getClientOriginalName(),
                'created_at' => $reportData['created_at'],
                'report_id' => $reportId
            ]
        ]);

    } catch (\Exception $e) {
        Log::error('Error en bulkImport', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Error al importar mediciones: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Validar la secuencia de mediciones (fechas y valores)
     * Permite inserciones en cualquier punto de la línea temporal
     * 
     * @param int $sensorId ID del sensor
     * @param Carbon $fecha Fecha de la nueva medición
     * @param float $valor Valor de la nueva medición
     * @param \Illuminate\Support\Collection $existingMeasurements Mediciones existentes en BD
     * @param array $newMeasurements Mediciones que ya se han procesado en este lote (en memoria)
     */
    private function validateMeasurementSequence($sensorId, Carbon $fecha, float $valor, $existingMeasurements, array $newMeasurements): array
    {
        try {
            // ✅ Combinar mediciones existentes con las nuevas (en memoria)
            $allMeasurements = collect();
            
            // Agregar mediciones existentes
            foreach ($existingMeasurements as $m) {
                $allMeasurements->push((object) [
                    'measured_at' => Carbon::parse($m->measured_at),
                    'data' => ['valor' => (float) ($m->data['valor'] ?? 0)]
                ]);
            }

            // ✅ Agregar mediciones nuevas (YA PROCESADAS en este lote)
            foreach ($newMeasurements as $newMeasurement) {
                if ($newMeasurement['sensor_id'] !== $sensorId) continue;
                
                $data = json_decode($newMeasurement['data'], true);
                $allMeasurements->push((object) [
                    'measured_at' => Carbon::parse($newMeasurement['measured_at']),
                    'data' => ['valor' => (float) ($data['valor'] ?? 0)]
                ]);
            }

            // ✅ Si no hay mediciones previas, la primera medición siempre es válida
            if ($allMeasurements->isEmpty()) {
                return ['valid' => true];
            }

            // Ordenar por fecha
            $sorted = $allMeasurements->sortBy(function($item) {
                return $item->measured_at;
            })->values();

            // Buscar posición de la nueva medición
            $position = null;
            $previous = null;
            $next = null;

            foreach ($sorted as $index => $measurement) {
                $measurementDate = $measurement->measured_at;
                
                // Comparar por fecha y valor
                if ($measurementDate->format('Y-m-d H:i:s') === $fecha->format('Y-m-d H:i:s') &&
                    isset($measurement->data['valor']) &&
                    abs((float) $measurement->data['valor'] - $valor) < 0.0001) {
                    $position = $index;
                    if ($index > 0) {
                        $previous = $sorted[$index - 1];
                    }
                    if ($index < $sorted->count() - 1) {
                        $next = $sorted[$index + 1];
                    }
                    break;
                }
            }

            // ✅ Si no se encontró la posición, insertar al final
            if ($position === null) {
                // Buscar la posición correcta (orden por fecha)
                $insertIndex = 0;
                foreach ($sorted as $index => $measurement) {
                    if ($fecha->gt($measurement->measured_at)) {
                        $insertIndex = $index + 1;
                    } else {
                        break;
                    }
                }
                
                // Obtener anterior y siguiente en la posición correcta
                if ($insertIndex > 0) {
                    $previous = $sorted[$insertIndex - 1] ?? null;
                }
                if ($insertIndex < $sorted->count()) {
                    $next = $sorted[$insertIndex] ?? null;
                }
                
                // Si no hay anterior y no hay siguiente, es la primera medición
                if (!$previous && !$next) {
                    return ['valid' => true];
                }
            }

            // ✅ Validar contra la medición anterior (si existe)
            if ($previous) {
                $previousDate = $previous->measured_at;
                $previousValue = (float) ($previous->data['valor'] ?? 0);

                // La fecha debe ser posterior o igual a la anterior
                if ($fecha->lt($previousDate)) {
                    return [
                        'valid' => false,
                        'message' => "La fecha {$fecha->format('d/m/Y')} debe ser posterior o igual a la medición anterior ({$previousDate->format('d/m/Y')})"
                    ];
                }

                // El valor debe ser mayor o igual al anterior
                if ($valor < $previousValue) {
                    return [
                        'valid' => false,
                        'message' => "El valor {$valor} debe ser mayor o igual a la medición anterior ({$previousValue})"
                    ];
                }
            }

            // ✅ Validar contra la medición siguiente (si existe)
            if ($next) {
                $nextDate = $next->measured_at;
                $nextValue = (float) ($next->data['valor'] ?? 0);

                // La fecha debe ser anterior o igual a la siguiente
                if ($fecha->gt($nextDate)) {
                    return [
                        'valid' => false,
                        'message' => "La fecha {$fecha->format('d/m/Y')} debe ser anterior o igual a la medición siguiente ({$nextDate->format('d/m/Y')})"
                    ];
                }

                // El valor debe ser menor o igual al siguiente
                if ($valor > $nextValue) {
                    return [
                        'valid' => false,
                        'message' => "El valor {$valor} debe ser menor o igual a la medición siguiente ({$nextValue})"
                    ];
                }
            }

            return ['valid' => true];

        } catch (\Exception $e) {
            Log::error('Error en validateMeasurementSequence', [
                'sensor_id' => $sensorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return ['valid' => false, 'message' => 'Error interno al validar la medición: ' . $e->getMessage()];
        }
    }

    /**
     * Obtener los campos disponibles para identificar sensores en un grupo
     */
    public function getSensorFields(Request $request, $groupId)
    {
        try {
            $user = $request->user();
            
            // ✅ Verificar que el grupo existe
            $group = SensorGroup::find($groupId);
            if (!$group) {
                return response()->json([
                    'success' => false,
                    'message' => 'Grupo no encontrado'
                ], 404);
            }
            
            // Verificar permisos
            $canAccess = $user->hasRole('admin') ||
                        $group->user_id === $user->id ||
                        $group->sharedAccess()
                            ->where('shared_with', $user->id)
                            ->whereIn('role', ['inspector', 'admin'])
                            ->exists();
            
            if (!$canAccess) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para acceder a este grupo'
                ], 403);
            }
            
            // ✅ Obtener sensores del grupo (limitado a 5 para ejemplo)
            $sensors = Sensor::where('group_id', $groupId)->limit(5)->get();
            $sampleSensor = $sensors->first();
            
            $fields = [];
            
            // ✅ Campos base siempre disponibles
            $fields[] = [
                'value' => 'name',
                'label' => 'Nombre del Sensor',
                'description' => 'Nombre descriptivo del sensor'
            ];
            
            $fields[] = [
                'value' => 'identifier',
                'label' => 'Identificador (Código)',
                'description' => 'Código único del sensor (ej: SENSOR_001)'
            ];
            
            $fields[] = [
                'value' => 'id',
                'label' => 'ID del Sensor',
                'description' => 'ID numérico del sensor en el sistema'
            ];
            
            // ✅ Si hay un sensor de ejemplo, agregar campos personalizados de metadata
            if ($sampleSensor && $sampleSensor->metadata) {
                $metadata = $sampleSensor->metadata;
                if (is_array($metadata) && !empty($metadata)) {
                    foreach (array_keys($metadata) as $key) {
                        if (!in_array($key, ['name', 'identifier', 'id'])) {
                            $fields[] = [
                                'value' => 'metadata_' . $key,
                                'label' => 'Campo: ' . ucfirst(str_replace('_', ' ', $key)),
                                'description' => 'Campo personalizado: ' . $key
                            ];
                        }
                    }
                }
            }
            
            // ✅ Construir lista de sensores para mostrar como ejemplo
            $sensorList = $sensors->map(function($s) {
                return [
                    'name' => $s->name,
                    'identifier' => $s->identifier,
                    'id' => $s->id
                ];
            });
            
            return response()->json([
                'success' => true,
                'data' => [
                    'fields' => $fields,
                    'default' => 'identifier',
                    'sample_sensor' => $sampleSensor ? [
                        'name' => $sampleSensor->name,
                        'identifier' => $sampleSensor->identifier,
                        'id' => $sampleSensor->id,
                        'metadata' => $sampleSensor->metadata
                    ] : null,
                    'sensors' => $sensorList
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error al obtener campos de sensores: ' . $e->getMessage());
            \Log::error('Trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener campos de sensores: ' . $e->getMessage()
            ], 500);
        }
    }
    private function getUserImportReportsDir(int $userId): string
    {
        $dir = storage_path("app/import_reports/user_{$userId}");
        if (!file_exists($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private function sanitizeReportId(string $reportId): string
    {
        return preg_replace('/[^a-zA-Z0-9_.\-]/', '', $reportId) ?: '';
    }

    /**
     * Guardar informe persistentemente en disco (historial del usuario) + caché por compatibilidad
     */
    private function storeReport($reportId, $reportData, ?int $userId = null)
    {
        $safeId = $this->sanitizeReportId((string) $reportId);
        $uid = $userId ?? (int) ($reportData['user_id'] ?? auth()->id());

        if ($uid > 0 && $safeId !== '') {
            try {
                $dir = $this->getUserImportReportsDir($uid);
                $filePath = $dir . DIRECTORY_SEPARATOR . $safeId . '.json';
                @file_put_contents($filePath, json_encode($reportData, JSON_UNESCAPED_UNICODE), LOCK_EX);

                // Mantener máximo 40 informes recientes por usuario para cuidar espacio en disco
                $files = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];
                if (count($files) > 40) {
                    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
                    foreach (array_slice($files, 40) as $oldFile) {
                        @unlink($oldFile);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('No se pudo persistir historial de importación en disco: ' . $e->getMessage());
            }
        }

        // Guardar también en caché por 24 horas como respaldo
        Cache::put("import_report_{$reportId}", $reportData, now()->addHours(24));
    }

    /**
     * Obtener informe desde el historial persistente del usuario (con fallback a caché/sesión)
     */
    private function getReport($reportId, ?int $userId = null)
    {
        $safeId = $this->sanitizeReportId((string) $reportId);
        $uid = $userId ?? (int) auth()->id();

        if ($uid > 0 && $safeId !== '') {
            $filePath = $this->getUserImportReportsDir($uid) . DIRECTORY_SEPARATOR . $safeId . '.json';
            if (file_exists($filePath) && is_file($filePath)) {
                $decoded = json_decode((string) @file_get_contents($filePath), true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        if (Cache::has("import_report_{$reportId}")) {
            $cached = Cache::get("import_report_{$reportId}");
            if (is_array($cached) && ($uid === 0 || (int) ($cached['user_id'] ?? 0) === $uid)) {
                return $cached;
            }
        }

        try {
            if (session()->has("import_report_{$reportId}")) {
                return session()->get("import_report_{$reportId}");
            }
        } catch (\Throwable $e) {}

        return null;
    }

    /**
     * Listar historial de importaciones masivas del usuario autenticado (más recientes primero).
     */
    public function listReports(Request $request)
    {
        $user = $request->user();
        $dir = $this->getUserImportReportsDir((int) $user->id);
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];

        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));

        $list = [];
        foreach ($files as $file) {
            $decoded = json_decode((string) @file_get_contents($file), true);
            if (!is_array($decoded) || empty($decoded['id'])) {
                continue;
            }
            $summary = $decoded['summary'] ?? [];
            $list[] = [
                'id' => $decoded['id'],
                'file_name' => $decoded['file_name'] ?? 'Archivo importado',
                'group_id' => $decoded['group_id'] ?? null,
                'group_name' => $decoded['group_name'] ?? 'Sin nombre',
                'created_at' => $decoded['created_at'] ?? date('Y-m-d H:i:s', filemtime($file)),
                'total' => (int) ($summary['total'] ?? 0),
                'success' => (int) ($summary['success'] ?? 0),
                'errors' => (int) ($summary['errors'] ?? 0),
                'overwritten' => (int) ($summary['overwritten'] ?? 0),
                'cleared' => (int) ($summary['cleared'] ?? 0),
                'replaced_table' => !empty($summary['replaced_table']),
                'negative_consumption' => (int) ($summary['negative_consumption'] ?? 0),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $list,
        ]);
    }

    /**
     * Obtener el detalle completo (errores y sobrescritos) de una importación pasada.
     */
    public function getReportDetail(Request $request, string $reportId)
    {
        $user = $request->user();
        $report = $this->getReport($reportId, (int) $user->id);

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Informe no encontrado.'
            ], 404);
        }

        $summary = $report['summary'] ?? [];
        $allRows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
        $errorRows = is_array($report['error_rows'] ?? null)
            ? $report['error_rows']
            : array_values(array_filter($allRows, fn($r) => ($r['status'] ?? 'error') === 'error'));
        $overwrittenRows = is_array($report['overwritten_rows'] ?? null)
            ? $report['overwritten_rows']
            : array_values(array_filter($allRows, fn($r) => ($r['status'] ?? '') === 'overwritten'));

        return response()->json([
            'success' => true,
            'data' => [
                'report_id' => $report['id'],
                'file_name' => $report['file_name'] ?? 'Archivo importado',
                'group_id' => $report['group_id'] ?? null,
                'group_name' => $report['group_name'] ?? 'Sin nombre',
                'created_at' => $report['created_at'] ?? '',
                'total_processed' => (int) ($summary['total'] ?? 0),
                'success_count' => (int) ($summary['success'] ?? 0),
                'error_count' => (int) ($summary['errors'] ?? count($errorRows)),
                'overwritten_count' => (int) ($summary['overwritten'] ?? count($overwrittenRows)),
                'cleared_count' => (int) ($summary['cleared'] ?? 0),
                'replaced_table' => !empty($summary['replaced_table']),
                'negative_consumption_count' => (int) ($summary['negative_consumption'] ?? 0),
                'errors' => array_slice($errorRows, 0, 500),
                'overwritten_rows' => array_slice($overwrittenRows, 0, 500),
                'incidents' => array_slice($allRows, 0, 1000),
            ],
        ]);
    }

    /**
     * Eliminar un informe del historial del usuario.
     */
    public function deleteReport(Request $request, string $reportId)
    {
        $user = $request->user();
        $safeId = $this->sanitizeReportId($reportId);
        if ($safeId === '') {
            return response()->json(['success' => false, 'message' => 'ID inválido'], 400);
        }

        $filePath = $this->getUserImportReportsDir((int) $user->id) . DIRECTORY_SEPARATOR . $safeId . '.json';
        if (file_exists($filePath) && is_file($filePath)) {
            @unlink($filePath);
        }
        Cache::forget("import_report_{$safeId}");

        return response()->json([
            'success' => true,
            'message' => 'Informe eliminado del historial.',
        ]);
    }

    /**
     * Generar contenido CSV del informe (UTF-8 BOM + separador ';' para apertura directa en Excel)
     */
    private function generateReportCSV($reportData, string $filter = 'all')
    {
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM para tildes en Microsoft Excel
        fwrite($handle, "\xEF\xBB\xBF");

        $allRows = is_array($reportData['rows'] ?? null) ? $reportData['rows'] : [];
        if ($filter === 'error') {
            $rowsToExport = is_array($reportData['error_rows'] ?? null)
                ? $reportData['error_rows']
                : array_values(array_filter($allRows, fn($r) => ($r['status'] ?? 'error') === 'error'));
        } elseif ($filter === 'overwritten') {
            $rowsToExport = is_array($reportData['overwritten_rows'] ?? null)
                ? $reportData['overwritten_rows']
                : array_values(array_filter($allRows, fn($r) => ($r['status'] ?? '') === 'overwritten'));
        } else {
            $rowsToExport = $allRows;
        }

        // Cabeceras
        fputcsv($handle, [
            'Fila Excel',
            'Sensor',
            'Valor',
            'Fecha',
            'Observaciones',
            'Estado',
            'Detalle / Motivo'
        ], ';');

        // Procesar filas del informe
        foreach ($rowsToExport as $row) {
            $st = $row['status'] ?? 'error';
            $stLabel = $st === 'overwritten' ? 'Sobrescrito' : ($st === 'success' ? 'Éxito' : 'Error');
            fputcsv($handle, [
                $row['row'] ?? $row['row_number'] ?? 'N/A',
                $row['sensor'] ?? 'N/A',
                $row['valor'] ?? 'N/A',
                $row['fecha'] ?? 'N/A',
                $row['observaciones'] ?? '',
                $stLabel,
                $row['error'] ?? $row['message'] ?? 'Sin mensaje'
            ], ';');
        }

        // Agregar resumen al final
        fputcsv($handle, [''], ';');
        fputcsv($handle, ['RESUMEN DE IMPORTACIÓN', '', '', '', '', '', ''], ';');
        fputcsv($handle, ['Grupo:', $reportData['group_name'] ?? 'N/A', '', '', '', '', ''], ';');
        fputcsv($handle, ['Archivo:', $reportData['file_name'] ?? 'N/A', '', '', '', '', ''], ';');
        fputcsv($handle, ['Filtro aplicado al CSV:', $filter === 'error' ? 'Solo Errores' : ($filter === 'overwritten' ? 'Solo Sobrescritos' : 'Todas las incidencias (Errores y Sobrescritos)'), '', '', '', '', ''], ';');
        fputcsv($handle, ['Total de registros:', $reportData['summary']['total'] ?? 0, '', '', '', '', ''], ';');
        fputcsv($handle, ['Registros importados:', $reportData['summary']['success'] ?? 0, '', '', '', '', ''], ';');
        fputcsv($handle, ['Registros con errores:', $reportData['summary']['errors'] ?? 0, '', '', '', '', ''], ';');
        fputcsv($handle, ['Registros sobrescritos:', $reportData['summary']['overwritten'] ?? 0, '', '', '', '', ''], ';');
        fputcsv($handle, ['Registros vaciados previos:', $reportData['summary']['cleared'] ?? 0, '', '', '', '', ''], ';');
        fputcsv($handle, ['Fecha y hora:', $reportData['created_at'] ?? date('Y-m-d H:i:s'), '', '', '', '', ''], ';');
        fputcsv($handle, ['Usuario:', $reportData['user_name'] ?? (auth()->user()->name ?? 'N/A'), '', '', '', '', ''], ';');

        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        return $csvContent;
    }

    /**
     * Generar informe de importación para descarga (soporta ?filter=all|error|overwritten)
     */
    public function generateReport(Request $request)
    {
        try {
            $user = $request->user();

            $reportId = $request->input('report_id');
            if (!$reportId) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID de informe no proporcionado'
                ], 400);
            }

            $filter = strtolower((string) $request->input('filter', 'all'));
            if (!in_array($filter, ['all', 'error', 'overwritten'], true)) {
                $filter = 'all';
            }

            $reportData = $this->getReport($reportId, (int) $user->id);

            if (!$reportData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Informe no encontrado o expirado'
                ], 404);
            }

            $suffix = $filter === 'error' ? '_solo_errores' : ($filter === 'overwritten' ? '_solo_sobrescritos' : '');
            $filename = "informe_importacion_{$reportId}{$suffix}.csv";
            $csvContent = $this->generateReportCSV($reportData, $filter);

            return response()->streamDownload(function () use ($csvContent) {
                echo $csvContent;
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\""
            ]);

        } catch (\Exception $e) {
            Log::error('Error al generar informe: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al generar informe: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Leer encabezados de un archivo CSV con detección automática de delimitador
     */
    private function readCsvHeaders($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('El archivo no existe.');
        }

        $file = fopen($filePath, 'r');
        if (!$file) {
            throw new \Exception('No se pudo abrir el archivo CSV.');
        }

        // ✅ Detectar delimitador desde la primera línea
        $firstLine = fgets($file);
        rewind($file);
        
        $delimiter = ';';
        if (strpos($firstLine, ',') !== false && strpos($firstLine, ';') === false) {
            $delimiter = ',';
        } elseif (strpos($firstLine, ';') !== false) {
            $delimiter = ';';
        } elseif (strpos($firstLine, "\t") !== false) {
            $delimiter = "\t";
        }

        $headers = fgetcsv($file, 0, $delimiter);
        fclose($file);

        if ($headers === false) {
            throw new \Exception('No se pudieron leer los encabezados del CSV.');
        }

        // Limpiar headers
        return array_map(function($header) {
            return trim($header, '" \'');
        }, $headers);
    }

    /**
     * Obtener datos de ejemplo de un archivo CSV
     */
    private function getCsvSampleData($filePath, $rows = 5)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('El archivo no existe.');
        }

        $file = fopen($filePath, 'r');
        if (!$file) {
            throw new \Exception('No se pudo abrir el archivo CSV.');
        }

        // ✅ Detectar delimitador
        $firstLine = fgets($file);
        rewind($file);
        
        $delimiter = ';';
        if (strpos($firstLine, ',') !== false && strpos($firstLine, ';') === false) {
            $delimiter = ',';
        } elseif (strpos($firstLine, ';') !== false) {
            $delimiter = ';';
        } elseif (strpos($firstLine, "\t") !== false) {
            $delimiter = "\t";
        }

        $sampleData = [];
        fgetcsv($file, 0, $delimiter); // Saltar encabezados
        
        for ($i = 0; $i < $rows && !feof($file); $i++) {
            $row = fgetcsv($file, 0, $delimiter);
            if ($row !== false) {
                // Limpiar campos
                $cleanRow = array_map(function($field) {
                    if (is_string($field)) {
                        return trim($field, '" \'');
                    }
                    return $field;
                }, $row);
                $sampleData[] = $cleanRow;
            }
        }
        
        fclose($file);
        return $sampleData;
    }

    /**
     * Leer encabezados de un archivo Excel
     */
    private function readExcelHeaders($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('El archivo no existe.');
        }

        if (!class_exists(SimpleXLSX::class)) {
            throw new \Exception('La librería SimpleXLSX no está disponible.');
        }

        $xlsx = SimpleXLSX::parse($filePath);
        if ($xlsx === false) {
            throw new \Exception('No se pudo leer el archivo Excel. Verifica que el archivo sea válido.');
        }

        $rows = $xlsx->rows();
        if (empty($rows)) {
            throw new \Exception('El archivo Excel está vacío.');
        }

        return $rows[0];
    }

    /**
     * Obtener datos de ejemplo de un archivo Excel
     */
    private function getExcelSampleData($filePath, $rows = 5)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('El archivo no existe.');
        }

        if (!class_exists(SimpleXLSX::class)) {
            throw new \Exception('La librería SimpleXLSX no está disponible.');
        }

        $xlsx = SimpleXLSX::parse($filePath);
        if ($xlsx === false) {
            throw new \Exception('No se pudo leer el archivo Excel.');
        }

        $allRows = $xlsx->rows();
        if (count($allRows) < 2) {
            return [];
        }

        return array_slice($allRows, 1, $rows);
    }

    /**
     * Leer todos los datos de un archivo CSV con detección automática de delimitador
     */
    private function readCsvAllData($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('El archivo no existe.');
        }

        $data = [];
        $file = fopen($filePath, 'r');
        if (!$file) {
            throw new \Exception('No se pudo abrir el archivo CSV.');
        }

        // ✅ Leer la primera línea para detectar el delimitador
        $firstLine = fgets($file);
        rewind($file);
        
        // Detectar delimitador: ; o ,
        $delimiter = ';'; // Por defecto punto y coma
        if (strpos($firstLine, ',') !== false && strpos($firstLine, ';') === false) {
            $delimiter = ',';
        } elseif (strpos($firstLine, ';') !== false) {
            $delimiter = ';';
        } else {
            // Si no se detecta, probar con tabulación
            if (strpos($firstLine, "\t") !== false) {
                $delimiter = "\t";
            }
        }
        
        Log::info('📊 Delimitador detectado para CSV: "' . $delimiter . '"');

        // ✅ Leer todo el archivo con el delimitador detectado
        while (($row = fgetcsv($file, 0, $delimiter)) !== false) {
            // Limpiar cada campo: eliminar comillas y espacios extras
            $cleanRow = array_map(function($field) {
                if (is_string($field)) {
                    return trim($field, '" \'');
                }
                return $field;
            }, $row);
            
            $data[] = $cleanRow;
        }
        
        fclose($file);

        if (empty($data)) {
            throw new \Exception('El archivo CSV está vacío o no se pudo leer correctamente.');
        }

        return $data;
    }

    /**
     * Leer todos los datos de un archivo Excel
     */
    private function readExcelAllData($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('El archivo no existe.');
        }

        if (!class_exists(SimpleXLSX::class)) {
            throw new \Exception('La librería SimpleXLSX no está disponible.');
        }

        $xlsx = SimpleXLSX::parse($filePath);
        if ($xlsx === false) {
            throw new \Exception('No se pudo leer el archivo Excel.');
        }

        $rows = $xlsx->rows();
        if (empty($rows)) {
            throw new \Exception('El archivo Excel está vacío.');
        }

        return $rows;
    }

    /**
     * Obtener el valor mapeado de una fila
     * ✅ Permite valores numéricos incluyendo 0
     */
    private function getMappedValue($row, $fieldMapping, $fieldName)
    {
        if (!isset($fieldMapping[$fieldName]) || $fieldMapping[$fieldName] === '') {
            return null;
        }

        $columnIndex = (int) $fieldMapping[$fieldName];
        
        if (!isset($row[$columnIndex])) {
            return null;
        }

        $value = trim($row[$columnIndex]);
        
        // ✅ Si el valor es un string vacío o null, devolver null
        if ($value === '' || $value === null) {
            return null;
        }
        
        // ✅ Si el valor es "NULL" (string), devolver null
        if (strtoupper($value) === 'NULL') {
            return null;
        }
        
        // ✅ PERMITIR "0" como valor válido (NO usar empty)
        // NOTA: No usar !empty($value) porque empty(0) es true
        return $value;
    }

    /**
     * Parsea fechas flexibles provenientes de Excel/CSV:
     * - YYYY-M-D / YYYY/M/D (con o sin hora)
     * - D/M/YYYY / D-M-YYYY / D/M/YY (1 o 2 dígitos para día y mes, con o sin hora)
     * - Número serial de Excel (ej: 44574)
     */
    private function parseFlexibleDate(string $rawDate): ?Carbon
    {
        $str = trim($rawDate);
        if ($str === '') {
            return null;
        }

        // 1. Formato ISO o año primero: YYYY-M-D o YYYY/M/D (con hora opcional)
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?:[ T]\d{1,2}:\d{2}(?::\d{2})?)?$/', $str, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return Carbon::create($year, $month, $day, 0, 0, 0);
            }
            return null;
        }

        // 2. Formato latino D/M/YYYY, DD/MM/YYYY, D-M-YYYY o D/M/YY (con hora opcional)
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{2,4})(?:[ T]\d{1,2}:\d{2}(?::\d{2})?)?$/', $str, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += ($year >= 70 ? 1900 : 2000);
            }
            if (checkdate($month, $day, $year)) {
                return Carbon::create($year, $month, $day, 0, 0, 0);
            }
            return null;
        }

        // 3. Número serial de Excel (días desde 1899-12-30)
        if (is_numeric($str)) {
            $serial = (float) $str;
            if ($serial >= 20000 && $serial <= 90000) {
                return Carbon::create(1899, 12, 30, 0, 0, 0)->addDays((int) floor($serial));
            }
            return null;
        }

        // 4. Fallback genérico
        try {
            return Carbon::parse($str)->setTime(0, 0, 0);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Normaliza el nombre o ruta de la foto para mediciones masivas.
     * Si no tiene extensión, se le agrega .jpg por defecto.
     * Se asegura de que apunte a /measurements/filename.
     * Si está vacío, es 'Sin Foto', 'N/A' o similar, retorna 'Sin Foto'.
     */
    private function normalizePhotoName(?string $rawFoto): string
    {
        if ($rawFoto === null) {
            return 'Sin Foto';
        }

        $cleanFoto = trim($rawFoto);

        if ($cleanFoto === '' || in_array(strtolower($cleanFoto), ['sin foto', 'sin_foto', 'n/a', 'na', 'null', 'none', '-', 'no'])) {
            return 'Sin Foto';
        }

        // Remover posibles prefijos previos para normalizar limpio
        $cleanFoto = ltrim($cleanFoto, '/');
        if (str_starts_with(strtolower($cleanFoto), 'measurements/')) {
            $cleanFoto = substr($cleanFoto, strlen('measurements/'));
        }

        // Si no tiene extensión típica de imagen, agregar .jpg por defecto
        if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $cleanFoto)) {
            $cleanFoto .= '.jpg';
        }

        return '/measurements/' . $cleanFoto;
    }

    /**
     * Descargar plantilla para importación de mediciones
     */
    public function downloadTemplate(Request $request)
    {
        try {
            // ✅ Cambiar el formato de fecha a solo YYYY-MM-DD
            $headers = ['Sensor *', 'Valor *', 'Fecha (YYYY-MM-DD) *', 'Foto', 'Observaciones'];
            $sampleData = [
                ['Sensor 1', '100.5', '2026-01-15', '100_17-06-2022', 'Medición inicial (nombre sin extensión -> .jpg)'],
                ['Sensor 2', '150.2', '2026-01-15', 'foto2.jpg', 'Medición con archivo con extensión'],
                ['Sensor 1', '200.8', '2026-02-15', '100_15-02-2026.png', 'Medición con archivo png'],
                ['Sensor 3', '75.3', '2026-01-20', '', 'Sin foto (se sube luego desde la app)'],
                ['Sensor 1', '300.1', '2026-03-15', 'foto4.jpg', 'Medición final']
            ];

            $tempFile = tempnam(sys_get_temp_dir(), 'plantilla_mediciones_') . '.csv';
            $file = fopen($tempFile, 'w');

            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers);

            foreach ($sampleData as $row) {
                fputcsv($file, $row);
            }

            fclose($file);

            return response()->download($tempFile, 'plantilla_importacion_mediciones.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="plantilla_importacion_mediciones.csv"'
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            Log::error('Error al descargar plantilla de mediciones: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al descargar plantilla: ' . $e->getMessage()
            ], 500);
        }
    }
}