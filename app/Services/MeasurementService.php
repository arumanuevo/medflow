<?php

namespace App\Services;

use App\Models\Measurement;
use App\Models\Sensor;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MeasurementService
{
    /**
     * Obtener el campo principal de un sensor según su plantilla
     */
    public function getMainFieldFromSensor($sensor)
    {
        $mainField = 'valor';

        if ($sensor && $sensor->group && $sensor->group->template) {
            $template = $sensor->group->template;
            if (isset($template->schema['campos'])) {
                foreach ($template->schema['campos'] as $campo) {
                    if ($campo['tipo'] === 'numero' && ($campo['requerido'] ?? false)) {
                        $mainField = $campo['nombre'];
                        break;
                    }
                }
            }
        }

        return $mainField;
    }

    /**
     * Obtiene los IDs de propietarios de grupos accesibles para el usuario
     * (el propio usuario + workspaces colaborativos activos).
     */
    public function getAllowedOwnerIds($user): array
    {
        $allowedOwnerIds = [$user->id];

        try {
            if (Schema::hasTable('workspace_collaborators')) {
                $collabIds = DB::table('workspace_collaborators')
                    ->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->where('is_paused', 0)
                    ->pluck('workspace_id')
                    ->all();

                if (!empty($collabIds)) {
                    $allowedOwnerIds = array_values(array_unique(array_merge($allowedOwnerIds, $collabIds)));
                }
            }
        } catch (\Throwable $e) {
            // Silencioso: mantener al menos el propio usuario si la tabla no está disponible
        }

        return $allowedOwnerIds;
    }

    /**
     * Verificar si el usuario puede acceder a un sensor
     */
    public function canAccessSensor($user, $sensor)
    {
        if (!$sensor || !$sensor->group) {
            return false;
        }

        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return true;
        }

        $allowedOwnerIds = $this->getAllowedOwnerIds($user);
        return in_array($sensor->group->user_id, $allowedOwnerIds);
    }

    /**
     * Calcula las estadísticas de error para un usuario de forma eficiente con caché.
     * Si se pasa $groupId, calcula únicamente para ese grupo.
     */
    public function calculateErrorStats($user, $groupId = null)
    {
        $cacheKey = "user_{$user->id}_error_stats" . (!empty($groupId) ? "_group_{$groupId}" : '');

        return Cache::remember($cacheKey, 30, function () use ($user, $groupId) {
            $query = DB::table('measurements')
                ->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
                ->join('sensor_groups', 'sensor_groups.id', '=', 'sensors.group_id');

            if (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
                $allowedOwnerIds = $this->getAllowedOwnerIds($user);
                $query->whereIn('sensor_groups.user_id', $allowedOwnerIds);
            }

            if (!empty($groupId)) {
                $query->where('sensor_groups.id', $groupId);
            }

            $rows = $query->selectRaw("
                    measurements.sensor_id,
                    measurements.measured_at,
                    JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.valor')) AS valor,
                    JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.is_reset')) AS is_reset
                ")
                ->orderBy('measurements.sensor_id')
                ->orderBy('measurements.measured_at', 'asc')
                ->orderBy('measurements.id', 'asc')
                ->cursor();

            $errorStats = [
                'negative_consumption' => 0,
                'inconsistent_date' => 0,
                'first_measurement' => 0,
                'valid' => 0
            ];

            $prevSensorId = null;
            $prevTime = null;
            $prevVal = 0.0;

            foreach ($rows as $row) {
                $currTime = strtotime((string) $row->measured_at);
                $currVal = (float) ($row->valor ?? 0);
                $isReset = !empty($row->is_reset) && $row->is_reset !== 'false' && $row->is_reset !== '0' && $row->is_reset !== 'null';

                if ($prevSensorId !== $row->sensor_id) {
                    $errorStats['first_measurement']++;
                    $prevSensorId = $row->sensor_id;
                    $prevTime = $currTime;
                    $prevVal = $currVal;
                    continue;
                }

                if ($currTime < $prevTime) {
                    $errorStats['inconsistent_date']++;
                } elseif ($isReset) {
                    $errorStats['valid']++;
                } elseif ($currVal < $prevVal) {
                    $errorStats['negative_consumption']++;
                } else {
                    $errorStats['valid']++;
                }

                $prevTime = $currTime;
                $prevVal = $currVal;
            }

            return $errorStats;
        });
    }

    /**
     * Obtener IDs de mediciones que coinciden con un tipo de error específico
     */
    public function getMeasurementIdsByErrorType($user, $errorType, $groupId = null)
    {
        $query = DB::table('measurements')
            ->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
            ->join('sensor_groups', 'sensor_groups.id', '=', 'sensors.group_id');

        if (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            $allowedOwnerIds = $this->getAllowedOwnerIds($user);
            $query->whereIn('sensor_groups.user_id', $allowedOwnerIds);
        }

        if (!empty($groupId)) {
            $query->where('sensor_groups.id', $groupId);
        }

        $measurements = $query->select(
                'measurements.id',
                'measurements.sensor_id',
                'measurements.measured_at',
                'measurements.data'
            )
            ->distinct()
            ->orderBy('measurements.sensor_id')
            ->orderBy('measurements.measured_at', 'asc')
            ->get();

        $bySensor = [];
        foreach ($measurements as $m) {
            $bySensor[$m->sensor_id][] = $m;
        }

        $matchingIds = [];

        foreach ($bySensor as $sensorId => $list) {
            $count = count($list);
            for ($i = 0; $i < $count; $i++) {
                if ($i === 0) {
                    if ($errorType === 'first_measurement') {
                        $matchingIds[] = $list[$i]->id;
                    }
                    continue;
                }

                $prev = $list[$i - 1];
                $curr = $list[$i];

                $prevTime = strtotime($prev->measured_at);
                $currTime = strtotime($curr->measured_at);

                if ($currTime < $prevTime) {
                    if ($errorType === 'inconsistent_date' || $errorType === 'any_error') {
                        $matchingIds[] = $curr->id;
                    }
                    continue;
                }

                $prevData = json_decode($prev->data, true);
                $currData = json_decode($curr->data, true);

                // Si la medición actual está marcada como cambio de medidor / reseteo
                if (!empty($currData['is_reset'])) {
                    if ($errorType === 'valid') {
                        $matchingIds[] = $curr->id;
                    }
                    continue;
                }

                $prevVal = (float) ($prevData['valor'] ?? 0);
                $currVal = (float) ($currData['valor'] ?? 0);

                if ($currVal < $prevVal) {
                    if ($errorType === 'negative_consumption' || $errorType === 'any_error') {
                        $matchingIds[] = $curr->id;
                    }
                } elseif ($errorType === 'valid') {
                    $matchingIds[] = $curr->id;
                }
            }
        }

        return $matchingIds;
    }

    /**
     * Obtener IDs de mediciones según el tipo de consumo calculado.
     */
    public function getMeasurementIdsByConsumptionType($user, $consumptionType, $groupId = null)
    {
        $query = DB::table('measurements')
            ->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
            ->join('sensor_groups', 'sensor_groups.id', '=', 'sensors.group_id');

        if (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            $allowedOwnerIds = $this->getAllowedOwnerIds($user);
            $query->whereIn('sensor_groups.user_id', $allowedOwnerIds);
        }

        if (!empty($groupId)) {
            $query->where('sensor_groups.id', $groupId);
        }

        $measurements = $query->select(
                'measurements.id',
                'measurements.sensor_id',
                'measurements.measured_at',
                'measurements.data'
            )
            ->distinct()
            ->orderBy('measurements.sensor_id')
            ->orderBy('measurements.measured_at', 'asc')
            ->get();

        $bySensor = [];
        foreach ($measurements as $m) {
            $bySensor[$m->sensor_id][] = $m;
        }

        $matchingIds = [];

        foreach ($bySensor as $sensorId => $list) {
            $count = count($list);
            for ($i = 0; $i < $count; $i++) {
                if ($i === 0) {
                    if ($consumptionType === 'zero') {
                        $matchingIds[] = $list[$i]->id;
                    }
                    continue;
                }

                $prev = $list[$i - 1];
                $curr = $list[$i];

                $prevData = json_decode($prev->data, true);
                $currData = json_decode($curr->data, true);

                if (!empty($currData['is_reset'])) {
                    if ($consumptionType === 'zero') {
                        $matchingIds[] = $curr->id;
                    }
                    continue;
                }

                $prevVal = (float) ($prevData['valor'] ?? 0);
                $currVal = (float) ($currData['valor'] ?? 0);
                $diff = $currVal - $prevVal;

                if ($consumptionType === 'positive' && $diff > 0) {
                    $matchingIds[] = $curr->id;
                } elseif ($consumptionType === 'zero' && $diff == 0) {
                    $matchingIds[] = $curr->id;
                } elseif ($consumptionType === 'negative' && $diff < 0) {
                    $matchingIds[] = $curr->id;
                }
            }
        }

        return $matchingIds;
    }

    /**
     * Obtener mensaje de error personalizado.
     */
    public function getErrorMessage($errorType, $current, $previous, $mainField)
    {
        $currentDate = Carbon::parse($current->measured_at)->format('d/m/Y H:i');
        $currentValue = (float) ($current->data[$mainField] ?? $current->data['valor'] ?? 0);

        if (!$previous) {
            return "Primera medición registrada ($currentValue el $currentDate). No se puede calcular consumo.";
        }

        $previousDate = Carbon::parse($previous->measured_at)->format('d/m/Y H:i');
        $previousValue = (float) ($previous->data[$mainField] ?? $previous->data['valor'] ?? 0);

        switch ($errorType) {
            case 'inconsistent_date':
                return "Fecha inconsistente: Esta medición ($currentDate) es anterior a la medición previa ($previousDate).";
            case 'negative_consumption':
                $diff = round($currentValue - $previousValue, 2);
                return "Consumo negativo ($diff detectado). La lectura actual ($currentValue el $currentDate) es menor que la anterior ($previousValue el $previousDate).";
            default:
                return "Error desconocido en la medición.";
        }
    }
    /**
     * Construye la consulta base para mediciones, aplicando filtros y permisos
     */
    public function buildMeasurementQuery($user, $filters, $sortField = 'measured_at', $sortDirection = 'desc')
    {
        $query = Measurement::with(['sensor', 'sensor.group', 'sensor.group.template']);

        if (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            $allowedOwnerIds = $this->getAllowedOwnerIds($user);
            $query->whereHas('sensor.group', function ($q) use ($allowedOwnerIds) {
                $q->whereIn('user_id', $allowedOwnerIds);
            });
        }

        if (!empty($filters['sensor_id'])) {
            $query->where('sensor_id', $filters['sensor_id']);
        }

        if (!empty($filters['group_id'])) {
            $groupId = $filters['group_id'];
            $query->whereHas('sensor.group', function ($q) use ($groupId) {
                $q->where('id', $groupId);
            });
        }

        if (array_key_exists('is_community', $filters) && $filters['is_community'] !== '') {
            $isCommunity = filter_var($filters['is_community'], FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('sensor', function ($q) use ($isCommunity) {
                $q->where('is_community', $isCommunity);
            });
        }

        // Filtro por Plantilla de Grupo
        if (!empty($filters['template_id'])) {
            $templateId = $filters['template_id'];
            $query->whereHas('sensor.group', function ($q) use ($templateId) {
                $q->where('template_id', $templateId);
            });
        }

        // Filtro por Fotografía (con o sin foto adjunta)
        if (!empty($filters['has_photo'])) {
            if ($filters['has_photo'] === 'with_photo') {
                $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.foto')) IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.foto')) != '' AND JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.foto')) != 'Sin Foto'");
            } elseif ($filters['has_photo'] === 'without_photo') {
                $query->where(function ($q) {
                    $q->whereNull('measurements.data->foto')
                      ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.foto')) = ''")
                      ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.foto')) = 'Sin Foto'");
                });
            }
        }

        // Filtro por Consumo / Costo tarifario
        if (!empty($filters['consumption_type'])) {
            $cType = $filters['consumption_type'];
            if ($cType === 'with_cost') {
                $query->whereHas('sensor.group', function ($q) {
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(billing_settings, '$.is_enabled')) = 'true'")
                      ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(billing_settings, '$.is_enabled')) = '1'");
                });
            } elseif ($cType === 'without_cost') {
                $query->whereHas('sensor.group', function ($q) {
                    $q->whereNull('billing_settings')
                      ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(billing_settings, '$.is_enabled')) = 'false'")
                      ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(billing_settings, '$.is_enabled')) = '0'");
                });
            } elseif (in_array($cType, ['positive', 'zero', 'negative'])) {
                $cMatchingIds = $this->getMeasurementIdsByConsumptionType($user, $cType, $filters['group_id'] ?? null);
                $query->whereIn('measurements.id', $cMatchingIds);
            }
        }

        if (!empty($filters['date_from'])) {
            $query->where('measured_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('measured_at', '<=', $filters['date_to'] . ' 23:59:59');
        }

        // Búsqueda por Identificador / Nombre de Sensor / ID de Medición / Nombre de Foto (admite múltiples separados por coma)
        if (!empty($filters['identifier'])) {
            $rawId = $filters['identifier'];
            $idParts = array_values(array_filter(array_map('trim', explode(',', $rawId)), fn($x) => $x !== ''));
            $query->where(function ($q) use ($idParts) {
                foreach ($idParts as $part) {
                    $q->orWhere(function ($q2) use ($part) {
                        // 1. Si es numérico, buscar por ID directo de la medición
                        if (is_numeric($part)) {
                            $q2->orWhere('measurements.id', (int) $part);
                        }
                        // 2. Buscar por Sensor (Identificador o Nombre del medidor)
                        $q2->orWhereHas('sensor', function ($q3) use ($part) {
                            $q3->where('identifier', 'like', "%{$part}%")
                               ->orWhere('name', 'like', "%{$part}%")
                               ->orWhere('metadata', 'like', "%{$part}%");
                        });
                        // 3. Buscar por Nombre de Foto
                        $q2->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.foto')) LIKE ?", ["%{$part}%"]);
                    });
                }
            });
        }

        // Búsqueda General (admite operadores OR con comas o 'OR', ej: "144, 178" o "Lote 14 OR Lote 15")
        if (!empty($filters['search'])) {
            $rawSearch = $filters['search'];
            $normalizedSearch = str_ireplace([' OR ', ' Y ', ' AND '], ',', $rawSearch);
            $terms = array_values(array_filter(array_map('trim', explode(',', $normalizedSearch)), fn($v) => $v !== ''));
            $query->where(function ($q) use ($terms) {
                foreach ($terms as $t) {
                    $q->orWhere(function ($q2) use ($t) {
                        if (is_numeric($t)) {
                            $q2->orWhere('measurements.id', (int) $t);
                        }
                        $q2->orWhereHas('sensor', function ($q3) use ($t) {
                            $q3->where('name', 'like', "%{$t}%")
                                ->orWhere('identifier', 'like', "%{$t}%")
                                ->orWhere('metadata', 'like', "%{$t}%");
                        })
                        ->orWhere('data->valor', 'like', "%{$t}%")
                        ->orWhere('data->tipo', 'like', "%{$t}%")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.foto')) LIKE ?", ["%{$t}%"]);
                    });
                }
            });
        }

        // ✅ FILTRADO POTENTE EN COLUMNAS DE TABLA, CAMPOS DEL MEDIDOR (METADATA) Y CAMPOS DE PLANTILLA (DATA)
        // Soporta AND, OR, exacto y excluir con rutas JSON seguras ($."clave") para nombres con espacios o guiones
        if (isset($filters['custom_values']) && trim((string) $filters['custom_values']) !== '') {
            $customField = trim($filters['custom_field'] ?? '');
            $customOp = $filters['custom_operator'] ?? 'or'; // 'or', 'and', 'exact', 'not'
            $rawCustom = $filters['custom_values'];
            $cleanCustom = str_ireplace([' OR ', ' Y ', ' AND ', ' E ', ';'], ',', $rawCustom);
            $customTokens = array_values(array_filter(array_map('trim', explode(',', $cleanCustom)), fn($v) => $v !== ''));

            if (!empty($customTokens)) {
                $buildJsonPath = static function (string $key): string {
                    $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $key);
                    return '$."' . $escaped . '"';
                };
                $buildNestedJsonPath = static function (string $parent, string $key): string {
                    $p = str_replace(['\\', '"'], ['\\\\', '\\"'], $parent);
                    $k = str_replace(['\\', '"'], ['\\\\', '\\"'], $key);
                    return '$."' . $p . '"."' . $k . '"';
                };

                // Helper que aplica una condición sobre un único token para el campo seleccionado
                $applySingleToken = function ($qBuilder, string $field, string $token, bool $exact, bool $negate) use ($buildJsonPath, $buildNestedJsonPath) {
                    $likeVal = "%{$token}%";

                    // 1) Columnas base de la tabla (col:...)
                    if (str_starts_with($field, 'col:')) {
                        $col = substr($field, 4);
                        if ($col === 'sensor_name' || $col === 'identifier') {
                            $dbCol = $col === 'sensor_name' ? 'name' : 'identifier';
                            $qBuilder->whereHas('sensor', function ($sq) use ($dbCol, $token, $likeVal, $exact, $negate) {
                                if ($negate) {
                                    $sq->where(function ($nq) use ($dbCol, $likeVal) {
                                        $nq->whereNull($dbCol)->orWhere($dbCol, 'NOT LIKE', $likeVal);
                                    });
                                } elseif ($exact) {
                                    $sq->where($dbCol, '=', $token);
                                } else {
                                    $sq->where($dbCol, 'LIKE', $likeVal);
                                }
                            });
                            return;
                        }
                        if ($col === 'group_name') {
                            $qBuilder->whereHas('sensor.group', function ($gq) use ($token, $likeVal, $exact, $negate) {
                                if ($negate) {
                                    $gq->where(function ($nq) use ($likeVal) {
                                        $nq->whereNull('name')->orWhere('name', 'NOT LIKE', $likeVal);
                                    });
                                } elseif ($exact) {
                                    $gq->where('name', '=', $token);
                                } else {
                                    $gq->where('name', 'LIKE', $likeVal);
                                }
                            });
                            return;
                        }
                        if ($col === 'valor' || $col === 'foto') {
                            $path = $buildJsonPath($col);
                            if ($negate) {
                                $qBuilder->where(function ($nq) use ($path, $likeVal) {
                                    $nq->whereRaw("JSON_EXTRACT(measurements.data, ?) IS NULL", [$path])
                                       ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) NOT LIKE ?", [$path, $likeVal]);
                                });
                            } elseif ($exact) {
                                $qBuilder->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) = ?", [$path, $token]);
                            } else {
                                $qBuilder->where(function ($mq) use ($path, $likeVal, $token) {
                                    $mq->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) LIKE ?", [$path, $likeVal])
                                       ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) = ?", [$path, $token]);
                                });
                            }
                            return;
                        }
                    }

                    // 2) Campos de la plantilla / medición (data:...)
                    if (str_starts_with($field, 'data:')) {
                        $dataKey = substr($field, 5);
                        $directPath = $buildJsonPath($dataKey);
                        $nestedPath = $buildNestedJsonPath('campos_personalizados', $dataKey);

                        if ($negate) {
                            $qBuilder->where(function ($nq) use ($directPath, $nestedPath, $likeVal) {
                                $nq->where(function ($n1) use ($directPath, $likeVal) {
                                    $n1->whereRaw("JSON_EXTRACT(measurements.data, ?) IS NULL", [$directPath])
                                       ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) NOT LIKE ?", [$directPath, $likeVal]);
                                })->where(function ($n2) use ($nestedPath, $likeVal) {
                                    $n2->whereRaw("JSON_EXTRACT(measurements.data, ?) IS NULL", [$nestedPath])
                                       ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) NOT LIKE ?", [$nestedPath, $likeVal]);
                                });
                            });
                        } elseif ($exact) {
                            $qBuilder->where(function ($eq) use ($directPath, $nestedPath, $token) {
                                $eq->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) = ?", [$directPath, $token])
                                   ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) = ?", [$nestedPath, $token]);
                            });
                        } else {
                            $qBuilder->where(function ($mq) use ($directPath, $nestedPath, $likeVal, $token) {
                                $mq->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) LIKE ?", [$directPath, $likeVal])
                                   ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) = ?", [$directPath, $token])
                                   ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) LIKE ?", [$nestedPath, $likeVal])
                                   ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(measurements.data, ?)) = ?", [$nestedPath, $token]);
                            });
                        }
                        return;
                    }

                    // 3) Cualquier campo (busca en sensors.metadata Y en measurements.data)
                    if ($field === '' || $field === 'any') {
                        if ($negate) {
                            $qBuilder->where(function ($nq) use ($likeVal) {
                                $nq->where(function ($d) use ($likeVal) {
                                    $d->whereNull('measurements.data')->orWhere('measurements.data', 'NOT LIKE', $likeVal);
                                })->whereHas('sensor', function ($sq) use ($likeVal) {
                                    $sq->whereNull('metadata')->orWhere('metadata', 'NOT LIKE', $likeVal);
                                });
                            });
                        } elseif ($exact) {
                            $exactJson = "%\"{$token}\"%";
                            $qBuilder->where(function ($eq) use ($exactJson) {
                                $eq->whereRaw("measurements.data LIKE ?", [$exactJson])
                                   ->orWhereHas('sensor', function ($sq) use ($exactJson) {
                                       $sq->whereRaw("metadata LIKE ?", [$exactJson]);
                                   });
                            });
                        } else {
                            $qBuilder->where(function ($mq) use ($likeVal) {
                                $mq->where('measurements.data', 'LIKE', $likeVal)
                                   ->orWhereHas('sensor', function ($sq) use ($likeVal) {
                                       $sq->where('metadata', 'LIKE', $likeVal)
                                          ->orWhere('name', 'LIKE', $likeVal)
                                          ->orWhere('identifier', 'LIKE', $likeVal);
                                   });
                            });
                        }
                        return;
                    }

                    // 4) Campo específico del Medidor (sensors.metadata, con prefijo opcional meta:)
                    $metaKey = str_starts_with($field, 'meta:') ? substr($field, 5) : $field;
                    $metaPath = $buildJsonPath($metaKey);

                    $qBuilder->whereHas('sensor', function ($sq) use ($metaPath, $token, $likeVal, $exact, $negate) {
                        if ($negate) {
                            $sq->where(function ($nq) use ($metaPath, $likeVal) {
                                $nq->whereRaw("JSON_EXTRACT(metadata, ?) IS NULL", [$metaPath])
                                   ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, ?)) NOT LIKE ?", [$metaPath, $likeVal]);
                            });
                        } elseif ($exact) {
                            $sq->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, ?)) = ?", [$metaPath, $token]);
                        } else {
                            $sq->where(function ($mq) use ($metaPath, $likeVal, $token) {
                                $mq->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, ?)) LIKE ?", [$metaPath, $likeVal])
                                   ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, ?)) = ?", [$metaPath, $token]);
                            });
                        }
                    });
                };

                if ($customOp === 'and') {
                    foreach ($customTokens as $token) {
                        $applySingleToken($query, $customField, $token, false, false);
                    }
                } elseif ($customOp === 'not') {
                    foreach ($customTokens as $token) {
                        $applySingleToken($query, $customField, $token, false, true);
                    }
                } elseif ($customOp === 'exact') {
                    $query->where(function ($outer) use ($customTokens, $customField, $applySingleToken) {
                        foreach ($customTokens as $token) {
                            $outer->orWhere(function ($inner) use ($customField, $token, $applySingleToken) {
                                $applySingleToken($inner, $customField, $token, true, false);
                            });
                        }
                    });
                } else {
                    // Por defecto 'or': coincide con cualquiera de los tokens (ej: 144 o 178)
                    $query->where(function ($outer) use ($customTokens, $customField, $applySingleToken) {
                        foreach ($customTokens as $token) {
                            $outer->orWhere(function ($inner) use ($customField, $token, $applySingleToken) {
                                $applySingleToken($inner, $customField, $token, false, false);
                            });
                        }
                    });
                }
            }
        }

        // ✅ ORDENAMIENTO COMPLETO Y FLEXIBLE EN CUALQUIER COLUMNA
        $query->select('measurements.*');
        $direction = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';

        if ($sortField === 'sensor' || $sortField === 'sensor_name') {
            $query->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
                  ->orderBy('sensors.name', $direction)
                  ->orderBy('measurements.measured_at', 'desc');
        } elseif ($sortField === 'sensor_id') {
            $query->orderBy('measurements.sensor_id', $direction)
                  ->orderBy('measurements.measured_at', 'desc');
        } elseif ($sortField === 'identifier') {
            $query->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
                  ->orderBy('sensors.identifier', $direction)
                  ->orderBy('measurements.measured_at', 'desc');
        } elseif ($sortField === 'group' || $sortField === 'group_name') {
            $query->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
                  ->leftJoin('sensor_groups', 'sensor_groups.id', '=', 'sensors.group_id')
                  ->orderBy('sensor_groups.name', $direction)
                  ->orderBy('measurements.measured_at', 'desc');
        } elseif ($sortField === 'valor') {
            $query->orderByRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(measurements.data, '$.valor')) AS DECIMAL(14,4)) {$direction}");
        } elseif ($sortField === 'measured_at') {
            $query->orderBy('measurements.measured_at', $direction);
        } elseif (str_starts_with($sortField, 'extra:') || str_starts_with($sortField, 'dyn:')) {
            // Ordenamiento natural para campos dinámicos con ruta JSON segura
            $extraKey = preg_replace('/^(extra:|dyn:)/', '', $sortField);
            $safePath = '$."' . str_replace(['\\', '"', "'"], ['\\\\', '\\"', "\\'"], $extraKey) . '"';
            $query->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
                  ->orderByRaw("(JSON_UNQUOTE(JSON_EXTRACT(sensors.metadata, '{$safePath}')) + 0) {$direction}, JSON_UNQUOTE(JSON_EXTRACT(sensors.metadata, '{$safePath}')) {$direction}")
                  ->orderBy('measurements.measured_at', 'desc');
        } else {
            // Fallback genérico: campo dinámico con ruta JSON segura
            $safePath = '$."' . str_replace(['\\', '"', "'"], ['\\\\', '\\"', "\\'"], $sortField) . '"';
            $query->join('sensors', 'sensors.id', '=', 'measurements.sensor_id')
                  ->orderByRaw("(JSON_UNQUOTE(JSON_EXTRACT(sensors.metadata, '{$safePath}')) + 0) {$direction}, JSON_UNQUOTE(JSON_EXTRACT(sensors.metadata, '{$safePath}')) {$direction}")
                  ->orderBy('measurements.measured_at', 'desc');
        }

        return $query;
    }
}
