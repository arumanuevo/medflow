<?php
namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Measurement;
use App\Models\Sensor;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\UserSetting;
use App\Services\Subscription\SubscriptionService;
use App\Services\MeasurementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class MeasurementController extends Controller
{
    protected $measurementService;

    public function __construct(MeasurementService $measurementService)
    {
        $this->measurementService = $measurementService;
    }
    /**
     * Listar todas las mediciones con filtrado y paginación.
     * Solo muestra mediciones de sensores a los que el usuario tiene acceso.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Validar parámetros de paginación
        $perPage = (int) ($request->per_page ?? 10);
        $page = (int) ($request->page ?? 1);

        // Obtener el campo y dirección de ordenamiento
        $sortField = $request->sort_field ?? 'measured_at';
        $sortDirection = $request->sort_direction ?? 'desc';

        // Validar que el campo de ordenamiento sea válido
        $validSortFields = ['id', 'sensor_id', 'sensor', 'measured_at', 'created_at', 'valor', 'identifier', 'group_name', 'sensor_name'];
        if (!in_array($sortField, $validSortFields) && !str_starts_with($sortField, 'extra:')) {
            $sortField = 'measured_at';
        }

        // Validar dirección de ordenamiento
        if (!in_array(strtolower($sortDirection), ['asc', 'desc'])) {
            $sortDirection = 'desc';
        }

        // Construir la consulta base usando el Service
        $query = $this->measurementService->buildMeasurementQuery(
            $user,
            $request->all(),
            $sortField,
            $sortDirection
        );

        // Calcular estadísticas de errores (filtradas por grupo si hay uno seleccionado, con caché de 30s)
        $errorStats = $this->measurementService->calculateErrorStats($user, $request->group_id);

        // Si hay filtro por estado/error, filtrar por IDs de forma ultrarrápida
        if ($request->filled('error_type')) {
            $matchingIds = $this->measurementService->getMeasurementIdsByErrorType($user, $request->error_type, $request->group_id);
            $query->whereIn('measurements.id', $matchingIds);
        }

        // Paginación directa en MySQL
        $measurements = $query->paginate($perPage);

        // Decorar únicamente las mediciones de la página actual (10 o 25 elementos)
        $measurementsWithData = $measurements->getCollection()->map(function ($measurement) {
            return $this->decorateMeasurementWithData($measurement);
        });

        $measurements->setCollection($measurementsWithData);

        // Extraer campos personalizados de los sensores del grupo si hay filtro activo por grupo (excluyendo claves internas)
        $internalMetaKeys = ['schedule'];
        $groupExtraFields = [];
        if ($request->filled('group_id')) {
            $sensorsInGroup = Sensor::where('group_id', $request->group_id)->get(['id', 'metadata']);
            $keysSet = [];
            foreach ($sensorsInGroup as $s) {
                $meta = is_array($s->metadata) ? $s->metadata : json_decode($s->metadata, true);
                if (!empty($meta) && is_array($meta)) {
                    foreach ($meta as $k => $v) {
                        if (in_array($k, $internalMetaKeys, true) || is_array($v) || is_object($v)) {
                            continue;
                        }
                        $keysSet[$k] = true;
                    }
                }
            }
            $groupExtraFields = array_keys($keysSet);
            sort($groupExtraFields);
        }

        // Extraer campos dinámicos de medidores (contextualizados al grupo si hay filtro de grupo)
        $allExtraKeys = [];
        $sampleSensorsQuery = Sensor::whereHas('group', function ($q) use ($user) {
            if (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('sharedAccess', function ($q2) use ($user) {
                        $q2->where('shared_with', $user->id);
                    });
            }
        });
        if ($request->filled('group_id')) {
            $sampleSensorsQuery->where('group_id', $request->group_id);
        }
        $sampleSensors = $sampleSensorsQuery->get(['metadata']);
        foreach ($sampleSensors as $s) {
            $meta = is_array($s->metadata) ? $s->metadata : json_decode($s->metadata, true);
            if (!empty($meta) && is_array($meta)) {
                foreach ($meta as $k => $v) {
                    if (in_array($k, $internalMetaKeys, true) || is_array($v) || is_object($v)) {
                        continue;
                    }
                    $allExtraKeys[$k] = true;
                }
            }
        }
        $availableExtraFields = array_keys($allExtraKeys);
        sort($availableExtraFields);

        // Extraer campos de la(s) plantilla(s) aplicable(s) al grupo o al usuario
        $templateFieldsSet = [];
        $groupsQuery = \App\Models\SensorGroup::with('template');
        if ($request->filled('group_id')) {
            $groupsQuery->where('id', $request->group_id);
        } elseif (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            $groupsQuery->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('sharedAccess', function ($q2) use ($user) {
                        $q2->where('shared_with', $user->id);
                    });
            });
        }
        if ($request->filled('template_id')) {
            $groupsQuery->where('template_id', $request->template_id);
        }
        foreach ($groupsQuery->get() as $g) {
            $schema = $g->template->schema ?? null;
            if (is_array($schema) && !empty($schema['campos']) && is_array($schema['campos'])) {
                foreach ($schema['campos'] as $campo) {
                    $cName = isset($campo['nombre']) ? trim((string) $campo['nombre']) : '';
                    if ($cName !== '' && !in_array(strtolower($cName), ['foto', 'tipo'], true)) {
                        $templateFieldsSet[$cName] = true;
                    }
                }
            }
        }
        $templateFieldsSet['observaciones'] = true;
        $availableTemplateFields = array_keys($templateFieldsSet);
        sort($availableTemplateFields);

        // Formatear la respuesta
        return response()->json([
            'success' => true,
            'message' => 'Mediciones obtenidas correctamente',
            'data' => $measurements->items(),
            'error_stats' => $errorStats,
            'group_extra_fields' => $groupExtraFields,
            'available_extra_fields' => $availableExtraFields,
            'available_template_fields' => $availableTemplateFields,
            'meta' => [
                'current_page' => $measurements->currentPage(),
                'from' => $measurements->firstItem(),
                'to' => $measurements->lastItem(),
                'total' => $measurements->total(),
                'last_page' => $measurements->lastPage(),
                'per_page' => $measurements->perPage()
            ]
        ]);
    }

    /**
     * Helper paramétrica extraída para enriquecer cada medición.
     */
    private function decorateMeasurementWithData($measurement, $allMeasurementsBySensor = null)
    {
        $sensor = $measurement->sensor;
        $mainField = $this->measurementService->getMainFieldFromSensor($sensor);

        // Buscar únicamente la medición previa para este sensor específico
        $previousMeasurement = Measurement::where('sensor_id', $measurement->sensor_id)
            ->where('measured_at', '<', $measurement->measured_at)
            ->orderBy('measured_at', 'desc')
            ->first();

        $data = $measurement->data ?? [];
        $valor = $data[$mainField] ?? ($data['valor'] ?? 0);
        $isReset = !empty($data['is_reset']);

        if ($isReset) {
            $measurement->consumption = 0;
            $measurement->days_between = $previousMeasurement ? max(1, Carbon::parse($measurement->measured_at)->diffInDays(Carbon::parse($previousMeasurement->measured_at))) : 0;
            $measurement->daily_average = 0;
            $measurement->cost = 0;
            $measurement->currency = null;
            $measurement->is_reset = true;
            $measurement->reset_type = $data['reset_type'] ?? 'simple';
            $measurement->error_type = 'valid';
        } elseif ($previousMeasurement) {
            $lastData = $previousMeasurement->data ?? [];
            $lastValue = $lastData[$mainField] ?? ($lastData['valor'] ?? 0);
            $consumption = $valor - $lastValue;
            $measurement->consumption = $consumption;

            $lastDate = Carbon::parse($previousMeasurement->measured_at);
            $currentDate = Carbon::parse($measurement->measured_at);

            $daysBetween = max(1, $currentDate->diffInDays($lastDate));
            $measurement->days_between = $daysBetween;
            $measurement->daily_average = ($consumption >= 0 && $daysBetween > 0) ? round($consumption / $daysBetween, 2) : 0;

            // Cálculo monetario según configuración tarifaria (billing_settings del grupo)
            $cost = null;
            $currency = null;
            if ($sensor && $sensor->group && !empty($sensor->group->billing_settings) && ($sensor->group->billing_settings['is_enabled'] ?? false)) {
                $billing = $sensor->group->billing_settings;
                $fixedCharge = (float) ($billing['fixed_charge'] ?? 0);
                $pricePerUnit = (float) ($billing['price_per_unit'] ?? 0);
                $cost = round($fixedCharge + (max(0, $consumption) * $pricePerUnit), 2);
                $currency = $billing['currency'] ?? 'ARS';
            }
            $measurement->cost = $cost;
            $measurement->currency = $currency;

            if ($currentDate->lt($lastDate)) {
                $measurement->error_type = 'inconsistent_date';
            } elseif ($consumption < 0) {
                $measurement->error_type = 'negative_consumption';
            } else {
                $measurement->error_type = 'valid';
            }
        } else {
            // Primera medición
            $measurement->consumption = 0;
            $measurement->days_between = 0;
            $measurement->daily_average = 0;
            $measurement->cost = null;
            $measurement->currency = null;
            $measurement->error_type = 'first_measurement';
        }

        $measurement->previous_measurement = $previousMeasurement;

        // ✅ AÑADIR CAMPOS EXTRA DEL SENSOR (dinámico desde metadata)
        $sensor = $measurement->sensor;
        if ($sensor) {
            $meta = is_array($sensor->metadata) ? $sensor->metadata : json_decode($sensor->metadata, true);
            // Enviar TODOS los campos extra dinámicamente desde metadata
            $measurement->sensor_extra_fields = array_filter(
                $meta ?? [],
                fn($v) => $v !== null && $v !== ''
            );

            // Campos explícitos para columnas dedicadas en la tabla
            $measurement->sensor_identifier = $sensor->identifier;
            $measurement->group_name = $sensor->group->name ?? null;
            $measurement->template_type = $sensor->group->template->type ?? null;
            $measurement->template_name = $sensor->group->template->name ?? null;
        }

        // Verificar si el archivo físico de foto existe realmente en el servidor
        $mData = is_array($measurement->data) ? $measurement->data : [];
        $rawFoto = trim((string) ($mData['foto'] ?? ''));
        $hasValidFotoRef = $rawFoto !== '' && !in_array(strtolower($rawFoto), ['sin foto', 'sin_foto', 'expirada', 'n/a', 'na', 'null', 'none', '-'], true);
        $resolvedPhotoPath = $hasValidFotoRef ? $this->resolveSafeMeasurementPhotoPath($rawFoto) : null;
        $measurement->photo_exists = $resolvedPhotoPath ? (file_exists($resolvedPhotoPath) && is_file($resolvedPhotoPath)) : false;

        return $measurement;
    }


    /**
     * Crear una nueva medición.
     * Acepta dos formatos:
     * 1. Desde formulario web: value, photo, custom_fields, measured_at
     * 2. Desde API: data.valor, data.foto, data.campos_personalizados, measured_at
     */
    /**
     * Crear una nueva medición.
     * Validaciones:
     * - La fecha no puede ser anterior a la última medición (a menos que sea una corrección explícita).
     * - El valor no puede ser menor al de la última medición (para evitar consumos negativos).
     */
    /*public function store(Request $request)
    {
        Log::info('Petición para guardar medición:', [
            'all' => $request->all(),
            'user_id' => $request->user() ? $request->user()->id : 'No autenticado',
            'method' => $request->method(),
            'url' => $request->url()
        ]);

        $user = $request->user();

        if (!$user) {
            Log::error('Usuario no autenticado intentó guardar medición');
            return response()->json([
                'success' => false,
                'message' => 'No autenticado'
            ], 401);
        }

        if (!$request->has('sensor_id')) {
            Log::error('Falta sensor_id en la petición', $request->all());
            return response()->json([
                'success' => false,
                'message' => 'El campo sensor_id es obligatorio'
            ], 422);
        }

        $sensor = Sensor::find($request->sensor_id);

        if (!$sensor) {
            Log::error('Sensor no encontrado', ['sensor_id' => $request->sensor_id]);
            return response()->json([
                'success' => false,
                'message' => 'Sensor no encontrado'
            ], 404);
        }

        $canTakeMeasurement = $user->hasRole('admin') ||
                             ($sensor->group && $sensor->group->user_id === $user->id) ||
                             ($sensor->group && $sensor->group->sharedAccess()
                                 ->where('shared_with', $user->id)
                                 ->whereIn('role', ['inspector', 'admin'])
                                 ->exists());

        if (!$canTakeMeasurement) {
            Log::warning('Usuario sin permisos intentó guardar medición', [
                'user_id' => $user->id,
                'sensor_id' => $sensor->id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para tomar mediciones en este sensor'
            ], 403);
        }

        // ✅ VERIFICAR LÍMITE DE SUSCRIPCIÓN
        $subscriptionService = new SubscriptionService($user);
        if (!$subscriptionService->canMeasureSensor($sensor)) {
            $planName = $subscriptionService->getPlan()->getPlanName();
            $maxSensors = $subscriptionService->getPlan()->getMaxSensors();
            Log::warning('Usuario superó límite de sensores en su plan e intentó medir', [
                'user_id' => $user->id,
                'sensor_id' => $sensor->id,
                'plan' => $planName
            ]);
            return response()->json([
                'success' => false,
                'message' => "No puedes tomar mediciones en este sensor con tu plan {$planName}. Tu plan permite medir solo en tus primeros {$maxSensors} sensores."
            ], 403);
        }

        if (!$sensor->group || !$sensor->group->template) {
            Log::error('Sensor sin plantilla asociada', ['sensor_id' => $sensor->id]);
            return response()->json([
                'success' => false,
                'message' => 'Este sensor no tiene una plantilla asociada. No puedes tomar mediciones.'
            ], 400);
        }

        $type = $sensor->group->template->type;

        // Validar los datos
        $validator = Validator::make($request->all(), [
            'sensor_id' => 'required|exists:sensors,id',
            'value' => 'sometimes|required|numeric',
            'photo' => 'nullable|string',
            'custom_fields' => 'nullable|array',
            'data.valor' => 'sometimes|required|numeric',
            'data.foto' => 'nullable|string',
            'data.campos_personalizados' => 'nullable|array',
            'measured_at' => 'required|date',
            'force' => 'sometimes|boolean' // Campo opcional para forzar el guardado (ej: correcciones)
        ]);

        if ($validator->fails()) {
            Log::error('Error de validación al guardar medición', [
                'errors' => $validator->errors(),
                'request' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Normalizar los datos
            $valor = $request->value ?? $request->data['valor'] ?? null;
            $foto = $request->photo ?? $request->data['foto'] ?? 'Sin Foto';
            $camposPersonalizados = $request->custom_fields ?? $request->data['campos_personalizados'] ?? [];
            $measuredAt = $request->measured_at;
            $force = $request->force ?? false; // ¿Forzar el guardado aunque haya errores de validación?

            if (!$valor) {
                return response()->json([
                    'success' => false,
                    'message' => 'El campo valor es obligatorio'
                ], 422);
            }

            // Obtener la última medición del sensor
            $lastMeasurement = Measurement::where('sensor_id', $sensor->id)
                ->orderBy('measured_at', 'desc')
                ->first();

            // Validar fecha: no puede ser anterior a la última medición (a menos que se fuerce)
            if ($lastMeasurement && !$force) {
                $lastDate = Carbon::parse($lastMeasurement->measured_at);
                $newDate = Carbon::parse($measuredAt);

                if ($newDate->lt($lastDate)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La fecha de la nueva medición no puede ser anterior a la última medición registrada (' . $lastDate->format('d/m/Y H:i') . ').',
                        'last_measurement_date' => $lastDate->toDateTimeString(),
                        'suggestion' => 'Si necesitas corregir una medición anterior, usa el parámetro "force=true" o edita la medición existente.'
                    ], 422);
                }
            }

            // Validar valor: no puede ser menor al de la última medición (a menos que se fuerce)
            if ($lastMeasurement && !$force) {
                $lastValue = $lastMeasurement->data['valor'] ?? 0;
                if ($valor < $lastValue) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El valor de la nueva medición (' . $valor . ') no puede ser menor al de la última medición registrada (' . $lastValue . ').',
                        'last_measurement_value' => $lastValue,
                        'suggestion' => 'Si necesitas corregir una medición, usa el parámetro "force=true" o edita la medición existente.'
                    ], 422);
                }
            }

            // Crear la medición
            $measurement = Measurement::create([
                'sensor_id' => $sensor->id,
                'created_by' => $user->id,
                'data' => [
                    'tipo' => $type,
                    'valor' => (float) $valor,
                    'foto' => $foto,
                    'campos_personalizados' => $camposPersonalizados
                ],
                'measured_at' => $measuredAt
            ]);

            // Actualizar la última medición del sensor (opcional, para optimizar consultas futuras)
            $sensor->ultima_medicion = $measuredAt;
            $sensor->save();

            Log::info('Medición guardada correctamente', [
                'measurement_id' => $measurement->id,
                'sensor_id' => $sensor->id,
                'user_id' => $user->id,
                'data' => $measurement->data,
                'measured_at' => $measurement->measured_at
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Medición guardada correctamente',
                    'data' => $measurement
                ], 201);
            } else {
                return redirect()->route('sensors.show', $sensor->id)
                    ->with('success', 'Medición guardada correctamente.');
            }

        } catch (\Exception $e) {
            Log::error('Error al guardar medición en la base de datos', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al guardar la medición: ' . $e->getMessage()
                ], 500);
            } else {
                return redirect()->back()
                    ->with('error', 'Error al guardar la medición: ' . $e->getMessage())
                    ->withInput();
            }
        }
    }*/



    /**
     * Mostrar una medición específica.
     */
    public function show(Measurement $measurement)
    {
        $user = request()->user();

        // Verificar que el usuario tenga permiso para ver esta medición
        $canViewMeasurement = $user->hasRole('admin') ||
            ($measurement->sensor->group && $measurement->sensor->group->user_id === $user->id) ||
            ($measurement->sensor->group && $measurement->sensor->group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists());

        if (!$canViewMeasurement) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para ver esta medición'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Medición obtenida correctamente',
            'data' => $measurement
        ]);
    }

    /**
     * Actualizar una medición.
     * Validaciones:
     * - La nueva fecha no puede ser posterior a la fecha de la medición siguiente (si existe).
     * - El nuevo valor no puede ser mayor al valor de la medición siguiente (si existe).
     */
    /**
     * Actualizar una medición.
     * Validaciones:
     * - La nueva fecha no puede ser posterior a la fecha de la medición siguiente (si existe).
     * - El nuevo valor no puede ser mayor al valor de la medición siguiente (si existe).
     */
    public function update(Request $request, Measurement $measurement)
    {
        $user = $request->user();

        // Verificar permisos
        $canUpdateMeasurement = $user->hasRole('admin') ||
            ($measurement->sensor->group && $measurement->sensor->group->user_id === $user->id) ||
            ($measurement->sensor->group && $measurement->sensor->group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists());

        if (!$canUpdateMeasurement) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para actualizar esta medición'
            ], 403);
        }

        // Validar los datos
        $validator = Validator::make($request->all(), [
            'data.tipo' => 'sometimes|string|in:agua,gas,electricidad,personalizado',
            'data.valor' => 'sometimes|numeric',
            'data.foto' => 'nullable|string',
            'data.campos_personalizados' => 'nullable|array',
            'measured_at' => 'sometimes|date',
            'force' => 'sometimes|boolean',
            'rename_physical_file' => 'sometimes|boolean',
            'sync_photo_date_name' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        // Obtener todas las mediciones del mismo sensor, ordenadas por fecha
        $sensorMeasurements = Measurement::where('sensor_id', $measurement->sensor_id)
            ->orderBy('measured_at')
            ->get();

        // Encontrar el índice de la medición actual en el array ordenado
        $currentIndex = $sensorMeasurements->search(function ($m) use ($measurement) {
            return $m->id === $measurement->id;
        });

        // Obtener la medición siguiente (en el tiempo)
        $nextMeasurement = ($currentIndex < $sensorMeasurements->count() - 1) ? $sensorMeasurements->get($currentIndex + 1) : null;

        $updateData = [];

        // Validar fecha: la nueva fecha no puede ser posterior a la fecha de la medición siguiente
        if ($request->has('measured_at')) {
            $newDate = Carbon::parse($request->measured_at);

            if ($nextMeasurement && !$request->force) {
                $nextDate = Carbon::parse($nextMeasurement->measured_at);
                if ($newDate->gt($nextDate)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La fecha de la medición no puede ser posterior a la fecha de la medición siguiente (' . $nextDate->format('d/m/Y H:i') . ').',
                        'next_measurement_date' => $nextDate->toDateTimeString(),
                        'suggestion' => 'Si necesitas corregir la fecha, usa el parámetro "force=true" o edita la medición siguiente.'
                    ], 422);
                }
            }

            $updateData['measured_at'] = $request->measured_at;

            // Si se actualiza la fecha, recalcular proxima_medicion usando el período existente
            if (isset($measurement->periodo_medicion)) {
                $updateData['proxima_medicion'] = Carbon::parse($request->measured_at)
                    ->addDays($measurement->periodo_medicion);
            }
        }

        // Validar valor: el nuevo valor no puede ser mayor al valor de la medición siguiente
        if ($request->has('data.valor')) {
            $newValue = $request->data['valor'];

            if ($nextMeasurement && !$request->force) {
                $nextValue = $nextMeasurement->data['valor'] ?? 0;
                if ($newValue > $nextValue) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El valor de la medición (' . $newValue . ') no puede ser mayor al valor de la medición siguiente (' . $nextValue . ').',
                        'next_measurement_value' => $nextValue,
                        'suggestion' => 'Si necesitas corregir el valor, usa el parámetro "force=true" o edita la medición siguiente.'
                    ], 422);
                }
            }

            // Actualizar el valor en los datos
            $updateData['data']['valor'] = $newValue;
        }

        $existingData = is_array($measurement->data) ? $measurement->data : [];
        $oldPhotoRel = $existingData['foto'] ?? 'Sin Foto';
        $oldMeasuredAt = $measurement->measured_at ? Carbon::parse($measurement->measured_at) : null;
        $physicalFileRenamed = false;
        $photoRenameNotice = null;

        // Actualizar la foto si se envía en la petición (con normalización segura y renombrado físico opcional)
        $photoExplicitlyChanged = false;
        if ($request->has('data.foto')) {
            $rawNewFoto = trim((string) ($request->data['foto'] ?? ''));
            if ($rawNewFoto === '' || in_array(strtolower($rawNewFoto), ['sin foto', 'sin_foto', 'none', 'null', 'n/a', '-'], true)) {
                $normalizedNewFoto = 'Sin Foto';
            } else {
                $normalizedSlash = str_replace('\\', '/', $rawNewFoto);
                $subDir = str_contains($normalizedSlash, 'measurements/fotos/') ? 'measurements/fotos' : 'measurements';
                $cleanBase = basename($normalizedSlash);
                if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $cleanBase)) {
                    $oldExt = pathinfo(basename(str_replace('\\', '/', (string) $oldPhotoRel)), PATHINFO_EXTENSION);
                    $cleanBase .= '.' . ($oldExt ?: 'jpg');
                }
                $normalizedNewFoto = '/' . $subDir . '/' . $cleanBase;
            }

            $updateData['data']['foto'] = $normalizedNewFoto;
            $photoExplicitlyChanged = ($normalizedNewFoto !== $oldPhotoRel);

            // Si se pidió renombrar también el archivo físico en el servidor
            if ($photoExplicitlyChanged && $request->boolean('rename_physical_file', false) && $normalizedNewFoto !== 'Sin Foto' && $oldPhotoRel && $oldPhotoRel !== 'Sin Foto' && $oldPhotoRel !== 'Expirada') {
                $oldFullPath = $this->resolveSafeMeasurementPhotoPath($oldPhotoRel);
                $newFullPath = $this->resolveSafeMeasurementPhotoPath($normalizedNewFoto);
                if ($oldFullPath && $newFullPath && file_exists($oldFullPath) && is_file($oldFullPath) && $oldFullPath !== $newFullPath) {
                    @mkdir(dirname($newFullPath), 0775, true);
                    if (@rename($oldFullPath, $newFullPath)) {
                        $physicalFileRenamed = true;
                        $photoRenameNotice = 'Archivo físico renombrado en el servidor a ' . basename($newFullPath);
                    }
                }
            }
        }

        // Si cambió la fecha y se pidió sincronizar el nombre de la foto asociada (BD + archivo físico en servidor)
        if (!$photoExplicitlyChanged && $request->has('measured_at') && $request->boolean('sync_photo_date_name', false) && $oldMeasuredAt && $oldPhotoRel && $oldPhotoRel !== 'Sin Foto' && $oldPhotoRel !== 'Expirada') {
            $newDateObj = Carbon::parse($request->measured_at);
            if ($newDateObj->format('Y-m-d') !== $oldMeasuredAt->format('Y-m-d')) {
                $oldSlash = str_replace('\\', '/', $oldPhotoRel);
                $oldBase = basename($oldSlash);
                $dirPrefix = str_contains($oldSlash, 'measurements/fotos/') ? '/measurements/fotos/' : '/measurements/';

                $datePairs = [
                    [$oldMeasuredAt->format('d-m-Y'), $newDateObj->format('d-m-Y')],
                    [$oldMeasuredAt->format('Y-m-d'), $newDateObj->format('Y-m-d')],
                    [$oldMeasuredAt->format('Ymd'), $newDateObj->format('Ymd')],
                    [$oldMeasuredAt->format('d_m_Y'), $newDateObj->format('d_m_Y')],
                    [$oldMeasuredAt->format('Y_m_d'), $newDateObj->format('Y_m_d')],
                ];

                $newBase = $oldBase;
                foreach ($datePairs as [$fromPattern, $toPattern]) {
                    if (str_contains($newBase, $fromPattern)) {
                        $newBase = str_replace($fromPattern, $toPattern, $newBase);
                        break;
                    }
                }

                if ($newBase !== $oldBase) {
                    $newRel = $dirPrefix . $newBase;
                    $updateData['data']['foto'] = $newRel;

                    $oldFullPath = $this->resolveSafeMeasurementPhotoPath($oldPhotoRel);
                    $newFullPath = $this->resolveSafeMeasurementPhotoPath($newRel);
                    if ($oldFullPath && $newFullPath && file_exists($oldFullPath) && is_file($oldFullPath) && $oldFullPath !== $newFullPath) {
                        @mkdir(dirname($newFullPath), 0775, true);
                        if (@rename($oldFullPath, $newFullPath)) {
                            $physicalFileRenamed = true;
                            $photoRenameNotice = "Foto renombrada en BD y servidor a {$newBase}";
                        }
                    }
                }
            }
        }

        // Validar otros campos de data
        if ($request->has('data')) {
            $newData = $request->data;
            foreach ($newData as $key => $value) {
                if ($key !== 'valor' && $key !== 'foto' && $key !== 'tipo') {
                    $updateData['data'][$key] = $value;
                }
            }
        }

        // Fusionar los datos existentes con los nuevos
        if (isset($updateData['data'])) {
            $updateData['data'] = array_merge($existingData, $updateData['data']);
        }

        // Actualizar la medición
        $measurement->update($updateData);

        Cache::forget("user_{$user->id}_error_stats");
        if ($measurement->sensor && $measurement->sensor->group_id) {
            Cache::forget("user_{$user->id}_error_stats_group_{$measurement->sensor->group_id}");
        }

        $finalPhotoRel = $measurement->data['foto'] ?? 'Sin Foto';
        $finalFullPath = ($finalPhotoRel && $finalPhotoRel !== 'Sin Foto' && $finalPhotoRel !== 'Expirada')
            ? $this->resolveSafeMeasurementPhotoPath($finalPhotoRel)
            : null;
        $physicalExists = $finalFullPath ? (file_exists($finalFullPath) && is_file($finalFullPath)) : false;

        return response()->json([
            'success' => true,
            'message' => $photoRenameNotice ?: 'Medición actualizada correctamente',
            'data' => $measurement,
            'physical_file_renamed' => $physicalFileRenamed,
            'physical_file_exists' => $physicalExists,
        ]);
    }

    /**
     * Resuelve de forma segura una ruta relativa de foto dentro de public/measurements (evita path traversal).
     */
    private function resolveSafeMeasurementPhotoPath(string $relativePhoto): ?string
    {
        $cleanSlash = ltrim(str_replace('\\', '/', trim($relativePhoto)), '/');
        if ($cleanSlash === '' || str_contains($cleanSlash, '..')) {
            return null;
        }
        $baseName = basename($cleanSlash);
        if ($baseName === '' || $baseName === '.' || $baseName === '..') {
            return null;
        }
        if (str_starts_with($cleanSlash, 'measurements/fotos/')) {
            return public_path('measurements/fotos/' . $baseName);
        }
        return public_path('measurements/' . $baseName);
    }

    /**
     * Verifica si un nombre de archivo de foto ya existe físicamente en public/measurements/
     * para mostrar una vista previa real antes de guardar cambios en la BD.
     */
    public function checkPhotoFile(Request $request)
    {
        $raw = trim((string) $request->query('filename', ''));
        if ($raw === '' || in_array(strtolower($raw), ['sin foto', 'sin_foto', 'expirada', 'n/a', 'na', 'null', 'none', '-'], true)) {
            return response()->json([
                'success' => true,
                'exists' => false,
                'filename' => '',
                'url' => null,
            ]);
        }

        $cleanSlash = ltrim(str_replace('\\', '/', $raw), '/');
        $base = basename($cleanSlash);
        if ($base === '' || $base === '.' || $base === '..' || str_contains($cleanSlash, '..')) {
            return response()->json([
                'success' => true,
                'exists' => false,
                'filename' => '',
                'url' => null,
            ]);
        }

        $candidates = [
            '/measurements/' . $base => public_path('measurements/' . $base),
            '/measurements/fotos/' . $base => public_path('measurements/fotos/' . $base),
        ];

        // Si el usuario escribió el nombre sin extensión, probar extensiones de imagen habituales
        if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $base)) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $candidates['/measurements/' . $base . '.' . $ext] = public_path('measurements/' . $base . '.' . $ext);
            }
        }

        foreach ($candidates as $relUrl => $fullPath) {
            if (file_exists($fullPath) && is_file($fullPath)) {
                return response()->json([
                    'success' => true,
                    'exists' => true,
                    'filename' => basename($fullPath),
                    'url' => $relUrl,
                    'size_kb' => round(filesize($fullPath) / 1024, 1),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'exists' => false,
            'filename' => $base,
            'url' => null,
        ]);
    }

    /**
     * Actualiza la foto de una medición existente manualmente o desde el asistente de vinculación masiva.
     * Soporta naming_mode:
     * - 'keep_db_name': guarda/renombra el archivo físico al nombre ya registrado en la BD.
     * - 'keep_uploaded_name': conserva el nombre del archivo subido y actualiza la BD.
     * - 'auto' (por defecto): genera measurement_{id}_{timestamp}.{ext}.
     */
    public function updatePhoto(Request $request, Measurement $measurement)
    {
        $request->validate([
            'foto' => 'required_without:temp_photo_file|nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'temp_photo_file' => 'required_without:foto|nullable|string|max:255',
            'naming_mode' => 'sometimes|string|in:auto,keep_db_name,keep_uploaded_name',
        ]);

        $user = auth()->user();
        $sensor = $measurement->sensor;

        if (!$this->canUploadPhoto($user, $sensor)) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para actualizar esta medición.'], 403);
        }

        try {
            $namingMode = $request->input('naming_mode', 'auto');
            $destDir = public_path('measurements');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0775, true);
            }

            // Lectura defensiva del JSON data para jamás perder valor ni metadatos de la medición
            $currentData = $measurement->data;
            if (!is_array($currentData)) {
                $decodedRaw = json_decode((string) $measurement->getRawOriginal('data'), true);
                $currentData = is_array($decodedRaw) ? $decodedRaw : [];
            }

            $existingDbFoto = trim((string) ($currentData['foto'] ?? ''));
            $hasDbFilename = $existingDbFoto !== '' && !in_array(strtolower($existingDbFoto), ['sin foto', 'sin_foto', 'expirada', 'n/a', 'na', 'null', 'none', '-'], true);
            $dbBaseName = $hasDbFilename ? basename(str_replace('\\', '/', $existingDbFoto)) : '';

            $isTempFile = !$request->hasFile('foto') && $request->filled('temp_photo_file');
            $tempFullPath = null;

            if ($isTempFile) {
                $tempBase = basename(str_replace('\\', '/', (string) $request->input('temp_photo_file')));
                $tempFullPath = storage_path('app/tmp_bulk_photos/' . $user->id . DIRECTORY_SEPARATOR . $tempBase);
                if (!file_exists($tempFullPath) || !is_file($tempFullPath)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El archivo temporal expiró o no se encontró. Vuelve a cargar el ZIP.'
                    ], 404);
                }
                $uploadedBase = $tempBase;
                $extension = strtolower(pathinfo($tempBase, PATHINFO_EXTENSION)) ?: 'jpg';
            } else {
                $file = $request->file('foto');
                $uploadedBase = basename($file->getClientOriginalName());
                $extension = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
            }

            if ($namingMode === 'keep_db_name' && $hasDbFilename && $dbBaseName !== '') {
                $filename = $dbBaseName;
                if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $filename)) {
                    $filename .= '.' . $extension;
                }
            } elseif ($namingMode === 'keep_uploaded_name') {
                $filename = $uploadedBase;
                if (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $filename)) {
                    $filename .= '.' . $extension;
                }
            } else {
                $timestamp = now()->format('Ymd_His');
                $filename = 'measurement_' . $measurement->id . '_' . $timestamp . '.' . $extension;
            }

            $targetFullPath = $destDir . DIRECTORY_SEPARATOR . $filename;

            // Eliminar foto vieja si tenía un nombre distinto y existía físicamente
            if ($hasDbFilename) {
                $oldPath = $this->resolveSafeMeasurementPhotoPath($existingDbFoto);
                if ($oldPath && $oldPath !== $targetFullPath && file_exists($oldPath) && is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            if ($isTempFile) {
                if (!@rename($tempFullPath, $targetFullPath)) {
                    @copy($tempFullPath, $targetFullPath);
                    @unlink($tempFullPath);
                }
            } else {
                $request->file('foto')->move($destDir, $filename);
            }

            $newRelativeFoto = '/measurements/' . $filename;
            // Si el nombre en BD ya coincide exactamente, ni siquiera hace falta reescribir la fila
            if ($existingDbFoto !== $newRelativeFoto) {
                $currentData['foto'] = $newRelativeFoto;
                $measurement->data = $currentData;
                $measurement->save();
            }

            $msg = ($namingMode === 'keep_db_name' && $hasDbFilename)
                ? "Foto guardada en el servidor como {$filename} (coincide con la BD; medición #{$measurement->id} intacta)."
                : "Foto guardada como {$filename} y vinculada a la medición #{$measurement->id}.";

            return response()->json([
                'success' => true,
                'message' => $msg,
                'photo_path' => $newRelativeFoto,
                'filename' => $filename,
                'photo_exists' => true,
                'naming_mode' => $namingMode,
                'measurement_id' => $measurement->id,
            ]);

        } catch (\Exception $e) {
            \Log::error('Error actualizando foto de medición: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al subir imagen: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar una medición.
     */
    public function destroy(Measurement $measurement)
    {
        $user = request()->user();

        // Verificar que el usuario tenga permiso para eliminar esta medición
        $canDeleteMeasurement = $user->hasRole('admin') ||
            ($measurement->sensor->group && $measurement->sensor->group->user_id === $user->id);

        if (!$canDeleteMeasurement) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para eliminar esta medición'
            ], 403);
        }

        $groupId = $measurement->sensor ? $measurement->sensor->group_id : null;

        // Limpiar referencias dependientes en tablas de consumos si existen para evitar errores FK
        try {
            DB::table('consumptions')
                ->where('start_measurement_id', $measurement->id)
                ->orWhere('end_measurement_id', $measurement->id)
                ->delete();
        } catch (\Throwable $e) {
            // Ignorar si la tabla o columnas no existen
        }
        try {
            DB::table('consumption_calculations')
                ->where('start_measurement_id', $measurement->id)
                ->orWhere('end_measurement_id', $measurement->id)
                ->delete();
        } catch (\Throwable $e) {
            // Ignorar si la tabla o columnas no existen
        }

        $measurement->delete();

        Cache::forget("user_{$user->id}_error_stats");
        if ($groupId) {
            Cache::forget("user_{$user->id}_error_stats_group_{$groupId}");
        }

        return response()->json([
            'success' => true,
            'message' => 'Medición eliminada correctamente'
        ]);
    }

    /**
     * Subir foto de medición (guarda en /public/measurements).
     */
    /*public function uploadPhoto(Request $request)
    {
        $user = $request->user();

        // Validar que el usuario esté autenticado
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No autenticado'
            ], 401);
        }

        // Validar datos
        $validator = Validator::make($request->all(), [
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'sensor_id' => 'required|exists:sensors,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        $sensor = Sensor::find($request->sensor_id);

        // Verificar permisos
        $canUpload = $user->hasRole('admin') ||
                     ($sensor->group && $sensor->group->user_id === $user->id) ||
                     ($sensor->group && $sensor->group->sharedAccess()
                         ->where('shared_with', $user->id)
                         ->whereIn('role', ['inspector', 'admin'])
                         ->exists());

        if (!$canUpload) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para subir fotos para este sensor'
            ], 403);
        }

        try {
            // Guardar la foto en /public/measurements
            $file = $request->file('foto');
            $filename = $file->getClientOriginalName();

            // Asegurarse de que el directorio exista
            if (!file_exists(public_path('measurements'))) {
                mkdir(public_path('measurements'), 0775, true);
            }

            // Mover el archivo a /public/measurements
            $file->move(public_path('measurements'), $filename);

            // Devolver la ruta relativa desde /public
            return response()->json([
                'success' => true,
                'message' => 'Foto subida correctamente',
                'path' => 'measurements/' . $filename
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar la foto: ' . $e->getMessage()
            ], 500);
        }
    }*/

    /**
     * Obtener detalles de errores de una medición específica.
     * Compara con la medición anterior en el tiempo (no por ID).
     */
    public function getMeasurementErrors(Request $request, Measurement $measurement)
    {
        $user = $request->user();

        // Verificar permisos
        $canViewMeasurement = $user->hasRole('admin') ||
            ($measurement->sensor->group && $measurement->sensor->group->user_id === $user->id) ||
            ($measurement->sensor->group && $measurement->sensor->group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists());

        if (!$canViewMeasurement) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para ver esta medición'
            ], 403);
        }

        // Obtener TODAS las mediciones del mismo sensor, ordenadas por fecha
        $sensorMeasurements = Measurement::where('sensor_id', $measurement->sensor_id)
            ->orderBy('measured_at')
            ->get();

        // Encontrar el índice de la medición actual en el array ordenado
        $currentIndex = $sensorMeasurements->search(function ($m) use ($measurement) {
            return $m->id === $measurement->id;
        });

        // Obtener la medición anterior (en el tiempo)
        $previousMeasurement = ($currentIndex > 0) ? $sensorMeasurements->get($currentIndex - 1) : null;

        $errors = [];
        $warnings = [];

        if (!$previousMeasurement) {
            $warnings[] = [
                'type' => 'Primera Medición',
                'message' => 'Esta es la primera medición registrada para este sensor.',
                'suggestion' => 'No hay datos previos para comparar.'
            ];
        } else {
            // Validar fecha: la fecha actual debe ser >= a la fecha anterior
            $lastDate = Carbon::parse($previousMeasurement->measured_at);
            $currentDate = Carbon::parse($measurement->measured_at);

            if ($currentDate->lt($lastDate)) {
                $errors[] = [
                    'type' => 'Fecha Inconsistente',
                    'message' => 'La fecha de esta medición (' . $currentDate->format('d/m/Y H:i') . ') es anterior a la última medición registrada (' . $lastDate->format('d/m/Y H:i') . ').',
                    'suggestion' => 'Considera corregir la fecha o contactar con un administrador.'
                ];
            }

            // Validar consumo
            $lastValue = $previousMeasurement->data['valor'] ?? 0;
            $currentValue = $measurement->data['valor'] ?? 0;
            $consumption = $currentValue - $lastValue;

            if ($consumption < 0) {
                $errors[] = [
                    'type' => 'Consumo Negativo',
                    'message' => 'El consumo calculado (' . $consumption . ') es negativo (valor actual: ' . $currentValue . ', valor anterior: ' . $lastValue . ').',
                    'suggestion' => 'Verifica que los valores sean correctos. Si es una corrección, usa el parámetro "force=true".'
                ];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Detalles de errores obtenidos correctamente',
            'data' => [
                'measurement_id' => $measurement->id,
                'sensor_id' => $measurement->sensor_id,
                'previous_measurement_id' => $previousMeasurement ? $previousMeasurement->id : null,
                'previous_measurement_date' => $previousMeasurement ? $previousMeasurement->measured_at : null,
                'previous_measurement_value' => $previousMeasurement ? ($previousMeasurement->data['valor'] ?? 0) : null,
                'errors' => $errors,
                'warnings' => $warnings
            ]
        ]);
    }

    /**
     * Obtener estadísticas de errores de mediciones.
     * Usa la MISMA lógica que el método index para garantizar consistencia.
     */
    public function getErrorStats(Request $request)
    {
        $user = $request->user();
        return $this->measurementService->calculateErrorStats($user, $request->group_id);
    }

    /**
     * Obtener mediciones con errores de un tipo específico.
     *
     * @param Request $request
     * @param string $errorType
     * @param bool $returnArray Si es true, devuelve un array en lugar de JsonResponse
     * @return array|JsonResponse
     */
    /**
     * Obtener mediciones con un tipo de error específico (filtrado eficiente).
     */
    public function getMeasurementsByErrorType(Request $request, $errorType, $returnArray = false)
    {
        $user = $request->user();

        // Validar tipo de error
        $validErrorTypes = ['negative_consumption', 'inconsistent_date', 'first_measurement'];
        if (!in_array($errorType, $validErrorTypes)) {
            if ($returnArray) {
                return [
                    'success' => false,
                    'message' => 'Tipo de error no válido'
                ];
            }
            return response()->json([
                'success' => false,
                'message' => 'Tipo de error no válido'
            ], 400);
        }

        // Obtener los IDs que coinciden exactamente con el tipo de error
        $matchingIds = $this->measurementService->getMeasurementIdsByErrorType(
            $user,
            $errorType,
            $request->input('group_id')
        );

        if (empty($matchingIds)) {
            $emptyResult = [
                'success' => true,
                'message' => 'No se encontraron mediciones con este tipo de error',
                'data' => collect(),
                'error_type' => $errorType,
                'count' => 0
            ];
            return $returnArray ? $emptyResult : response()->json($emptyResult);
        }

        $measurements = Measurement::with(['sensor', 'sensor.group', 'sensor.group.template'])
            ->whereIn('id', $matchingIds)
            ->orderBy('measured_at', 'desc')
            ->get();

        $measurementsWithData = $measurements->map(function ($measurement) {
            return $this->decorateMeasurementWithData($measurement);
        });

        if ($returnArray) {
            return [
                'success' => true,
                'message' => 'Mediciones con errores obtenidas correctamente',
                'data' => $measurementsWithData,
                'error_type' => $errorType,
                'count' => $measurementsWithData->count()
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Mediciones con errores obtenidas correctamente',
            'data' => $measurementsWithData,
            'error_type' => $errorType,
            'count' => $measurementsWithData->count()
        ]);
    }

    /**
     * Obtener detalles de un error específico para el modal de auditoría.
     * Garantiza rigurosamente el orden cronológico y la relación medición actual vs anterior.
     */
    public function getErrorDetails(Request $request, $errorType)
    {
        $user = $request->user();

        // Validar tipo de error
        $validErrorTypes = ['negative_consumption', 'inconsistent_date', 'first_measurement'];
        if (!in_array($errorType, $validErrorTypes)) {
            return response()->json([
                'success' => false,
                'message' => 'Tipo de error no válido'
            ], 400);
        }

        try {
            $matchingIds = $this->measurementService->getMeasurementIdsByErrorType(
                $user,
                $errorType,
                $request->input('group_id')
            );

            if (empty($matchingIds)) {
                return response()->json([
                    'success' => true,
                    'message' => 'No se encontraron registros con este tipo de error',
                    'data' => [],
                    'error_type' => $errorType,
                    'count' => 0
                ]);
            }

            // Cargar mediciones erróneas ordenadas por sensor y fecha
            $measurements = Measurement::with(['sensor', 'sensor.group', 'sensor.group.template'])
                ->whereIn('id', $matchingIds)
                ->orderBy('sensor_id')
                ->orderBy('measured_at', 'asc')
                ->get();

            $errorDetails = [];
            $recordNumber = 1;

            foreach ($measurements as $current) {
                $sensor = $current->sensor;
                $mainField = $this->measurementService->getMainFieldFromSensor($sensor);
                $currData = $current->data ?? [];
                $currVal = $currData[$mainField] ?? ($currData['valor'] ?? 0);

                // Obtener cronológicamente la medición anterior inmediata de este sensor
                $previous = Measurement::where('sensor_id', $current->sensor_id)
                    ->where('measured_at', '<', $current->measured_at)
                    ->orderBy('measured_at', 'desc')
                    ->first();

                $prevData = $previous ? ($previous->data ?? []) : [];
                $prevVal = $previous ? ($prevData[$mainField] ?? ($prevData['valor'] ?? 0)) : null;

                // Obtener cronológicamente la medición siguiente inmediata (para análisis secuencial)
                $next = Measurement::where('sensor_id', $current->sensor_id)
                    ->where('measured_at', '>', $current->measured_at)
                    ->orderBy('measured_at', 'asc')
                    ->first();
                $nextData = $next ? ($next->data ?? []) : [];
                $nextVal = $next ? ($nextData[$mainField] ?? ($nextData['valor'] ?? null)) : null;

                $currPhoto = !empty($currData['foto']) && $currData['foto'] !== 'Sin Foto' && $currData['foto'] !== 'Expirada'
                    ? (str_starts_with($currData['foto'], '/') ? $currData['foto'] : '/' . $currData['foto'])
                    : null;
                $prevPhoto = !empty($prevData['foto']) && $prevData['foto'] !== 'Sin Foto' && $prevData['foto'] !== 'Expirada'
                    ? (str_starts_with($prevData['foto'], '/') ? $prevData['foto'] : '/' . $prevData['foto'])
                    : null;
                $nextPhoto = !empty($nextData['foto']) && $nextData['foto'] !== 'Sin Foto' && $nextData['foto'] !== 'Expirada'
                    ? (str_starts_with($nextData['foto'], '/') ? $nextData['foto'] : '/' . $nextData['foto'])
                    : null;

                $consumption = null;
                $difference = null;
                if ($previous) {
                    $consumption = round((float) $currVal - (float) $prevVal, 2);
                    $diffDays = (int) round(Carbon::parse($previous->measured_at)->diffInDays(Carbon::parse($current->measured_at)));
                    $difference = [
                        'value' => $consumption,
                        'days' => $diffDays
                    ];
                }

                $errorMessage = $this->measurementService->getErrorMessage($errorType, $current, $previous, $mainField);

                $rawMeta = is_array($sensor->metadata ?? null)
                    ? $sensor->metadata
                    : (is_string($sensor->metadata ?? null) ? (json_decode($sensor->metadata, true) ?: []) : []);
                $cleanMeta = [];
                foreach ($rawMeta as $mKey => $mVal) {
                    if ($mKey === 'schedule' || is_array($mVal) || is_object($mVal)) {
                        continue;
                    }
                    $strVal = trim((string) $mVal);
                    if ($strVal !== '') {
                        $cleanMeta[$mKey] = $strVal;
                    }
                }

                $detail = [
                    'sensor_id' => $current->sensor_id,
                    'sensor_name' => $sensor->name ?? 'Sensor #' . $current->sensor_id,
                    'sensor_identifier' => $sensor->identifier ?? 'N/A',
                    'sensor_metadata' => $cleanMeta,
                    'group_name' => $sensor->group->name ?? 'Sin grupo',
                    'current_measurement' => [
                        'id' => $current->id,
                        'value' => $currVal,
                        'date' => $current->measured_at,
                        'consumption' => $consumption,
                        'is_reset' => !empty($currData['is_reset']),
                        'reset_type' => $currData['reset_type'] ?? null,
                        'photo' => $currPhoto
                    ],
                    'previous_measurement' => $previous ? [
                        'id' => $previous->id,
                        'value' => $prevVal,
                        'date' => $previous->measured_at,
                        'photo' => $prevPhoto
                    ] : null,
                    'next_measurement' => $next ? [
                        'id' => $next->id,
                        'value' => $nextVal,
                        'date' => $next->measured_at,
                        'photo' => $nextPhoto
                    ] : null,
                    'error_type' => $errorType,
                    'error_message' => $errorMessage,
                    'difference' => $difference,
                    'record_number' => $recordNumber++
                ];

                $errorDetails[] = $detail;
            }

            return response()->json([
                'success' => true,
                'message' => 'Detalles del error obtenidos correctamente',
                'data' => $errorDetails,
                'error_type' => $errorType,
                'count' => count($errorDetails)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar los detalles del error: ' . $e->getMessage(),
                'error' => $e->getTraceAsString()
            ], 500);
        }
    }

    /**
     * Marcar o desmarcar una medición como Cambio de Medidor (Reseteo de contador).
     * Esto normaliza el consumo evitando anomalías negativas en reemplazos de hardware.
     */
    public function markReset(Request $request, Measurement $measurement)
    {
        $user = $request->user();

        // Verificar permisos
        $canUpdate = $user->hasRole('admin') ||
            ($measurement->sensor->group && $measurement->sensor->group->user_id === $user->id) ||
            ($measurement->sensor->group && $measurement->sensor->group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists());

        if (!$canUpdate) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para modificar esta medición.'
            ], 403);
        }

        $data = $measurement->data ?? [];
        $currentReset = !empty($data['is_reset']);
        $newReset = $request->has('is_reset') ? (bool) $request->input('is_reset') : !$currentReset;

        if ($newReset) {
            $data['is_reset'] = true;
            $data['reset_type'] = $request->input('reset_type', 'simple');
            $data['reset_notes'] = $request->input('notes', 'Marcado como cambio de medidor / reseteo');
            $message = 'Medición marcada como Cambio de Medidor (Reseteo) exitosamente.';
        } else {
            unset($data['is_reset'], $data['reset_type'], $data['reset_notes']);
            $message = 'Se quitó la marca de Cambio de Medidor de la medición.';
        }

        $measurement->data = $data;
        $measurement->save();

        Cache::forget("user_{$user->id}_error_stats");
        if ($measurement->sensor && $measurement->sensor->group_id) {
            Cache::forget("user_{$user->id}_error_stats_group_{$measurement->sensor->group_id}");
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'is_reset' => $newReset,
            'data' => $measurement
        ]);
    }


    /**
     * Obtener el siguiente sensor marcado para medición (para flujo masivo).
     */
    public function getNextSensorForBulkMeasurement(Request $request)
    {
        $user = $request->user();

        // Obtener el sensor actual (opcional, para evitar ciclos)
        $currentSensorId = $request->current_sensor_id;

        // Obtener el primer sensor marcado para medición
        $nextSensor = Sensor::with([
            'group',
            'lastMeasurement' => function ($q) {
                $q->orderBy('measured_at', 'desc')->limit(1);
            }
        ])
            ->where('marcado_para_medicion', true)
            ->whereHas('group', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('sharedAccess', function ($q2) use ($user) {
                        $q2->where('shared_with', $user->id)
                            ->whereIn('role', ['inspector', 'admin']);
                    });
            })
            ->when($currentSensorId, function ($q) use ($currentSensorId) {
                $q->where('id', '!=', $currentSensorId); // Excluir el sensor actual
            })
            ->orderBy('id') // Ordenar por ID para consistencia
            ->first();

        if (!$nextSensor) {
            return response()->json([
                'success' => true,
                'message' => 'No hay más sensores marcados para medición',
                'data' => null
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Próximo sensor para medición',
            'data' => [
                'sensor_id' => $nextSensor->id,
                'url' => route('measurements.create', $nextSensor->id)
            ]
        ]);
    }

    public function create(Sensor $sensor)
    {
        $user = auth()->user();
        $activeWorkspace = session('active_workspace', $user->id);

        // Verificar permisos
        $canTakeMeasurement = $user->hasRole('admin') ||
            ($sensor->group && $sensor->group->user_id === $user->id) ||
            ($sensor->group && $sensor->group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists());

        if (!$canTakeMeasurement) {
            abort(403, 'No tienes permiso para tomar mediciones en este sensor.');
        }

        if (!$sensor->group || !$sensor->group->template) {
            return redirect()->route('measurements.select-sensor')
                ->with('error', 'Este sensor no tiene una plantilla asociada.');
        }

        $previousMeasurement = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'desc')
            ->first();

        // ✅ Obtener todas las mediciones para validación en frontend
        $allMeasurements = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'asc')
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'date' => $m->measured_at->toISOString(),
                    'value' => (float) ($m->data['consumo_m3'] ?? 0)
                ];
            });

        $defaultPeriod = (int) UserSetting::get($user->id, 'default_measurement_period', 30);
        $periodoMedicion = $sensor->group->periodo_medicion ?? $defaultPeriod;

        return view('measurements.create', compact(
            'sensor',
            'previousMeasurement',
            'allMeasurements',
            'periodoMedicion'
        ));
    }
    /**
     * Generar nombre de archivo para la foto de medición
     */
    /*public function generatePhotoPath($user, $sensor, $measuredAt)
    {
        $userId = $user->id;
        $sensorId = $sensor->id;
        $year = $measuredAt->format('Y');
        $month = $measuredAt->format('M');
        $sensorName = Str::slug($sensor->name);
        $timestamp = $measuredAt->format('Ymd_His');

        // Generar nombre único
        $filename = $sensorName . '_' . $timestamp . '.png';

        // Ruta completa
        return "uploads/measurements/{$userId}/{$sensorId}/{$year}/{$month}/{$filename}";
    }*/

    /**
     * Subir foto de medición (guarda en /public/measurements).
     */
    public function uploadPhoto(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No autenticado'
            ], 401);
        }

        // ✅ Validación simplificada
        $validator = Validator::make($request->all(), [
            'foto' => 'required|image|max:5120', // ✅ Solo image, sin mimes
            'sensor_id' => 'required|exists:sensors,id'
        ]);

        if ($validator->fails()) {
            \Log::error('❌ Error de validación en uploadPhoto', [
                'errors' => $validator->errors()->toArray(),
                'file_size' => $request->file('foto')?->getSize(),
                'file_extension' => $request->file('foto')?->getClientOriginalExtension(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        $sensor = Sensor::with('group')->find($request->sensor_id);

        // ✅ Verificar permisos (incluyendo colaboradores)
        $canUpload = $this->canUploadPhoto($user, $sensor);

        if (!$canUpload) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para subir fotos para este sensor'
            ], 403);
        }

        try {
            $file = $request->file('foto');

            // ✅ Generar nombre único
            $extension = $file->getClientOriginalExtension();
            $sensorIdentifier = $sensor->identifier ?? 'sensor_' . $sensor->id;
            $timestamp = now()->format('Ymd_His');
            $filename = $sensorIdentifier . '_' . $timestamp . '.' . $extension;
            $filename = str_replace(' ', '_', $filename);

            // ✅ Guardar en /public/measurements
            $path = public_path('measurements');
            if (!file_exists($path)) {
                mkdir($path, 0775, true);
            }

            $file->move($path, $filename);

            \Log::info('✅ Foto subida correctamente', [
                'filename' => $filename,
                'sensor_id' => $sensor->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Foto subida correctamente',
                'path' => 'measurements/' . $filename
            ]);

        } catch (\Exception $e) {
            \Log::error('❌ Error al guardar la foto: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar la foto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verificar si el usuario puede subir fotos para un sensor
     */
    private function canUploadPhoto($user, $sensor)
    {
        // Admin tiene permiso
        if ($user->hasRole('admin')) {
            return true;
        }

        // Propietario del sensor
        if ($sensor->group && $sensor->group->user_id === $user->id) {
            return true;
        }

        // Usuario con acceso compartido al grupo
        if (
            $sensor->group && $sensor->group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists()
        ) {
            return true;
        }

        // ✅ COLABORADOR A TRAVÉS DE WORKSPACE (verificando is_paused)
        $workspaceId = $sensor->group->user_id ?? null;
        if ($workspaceId) {
            $collaboration = \App\Models\WorkspaceCollaborator::where('workspace_id', $workspaceId)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where('is_paused', false) // ✅ Importante: no pausados
                ->whereIn('role', ['inspector', 'admin'])
                ->exists();

            if ($collaboration) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generar nombre de archivo para la foto de medición
     */
    private function generatePhotoPath($user, $sensor, $measuredAt)
    {
        $userId = $user->id;
        $sensorId = $sensor->id;
        $year = $measuredAt->format('Y');
        $month = $measuredAt->format('m');
        $sensorName = Str::slug($sensor->name);
        $timestamp = $measuredAt->format('Ymd_His');
        $random = Str::random(6);

        $filename = $sensorName . '_' . $timestamp . '_' . $random . '.png';

        return "uploads/measurements/{$userId}/{$sensorId}/{$year}/{$month}/{$filename}";
    }

    /**
     * Guardar una nueva medición con validaciones estrictas.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // ✅ Validar que el sensor existe
        $sensor = Sensor::with('group.template')->findOrFail($request->sensor_id);

        // ✅ Verificar permisos
        $canAccess = $this->measurementService->canAccessSensor($user, $sensor);
        if (!$canAccess) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para acceder a este sensor'
            ], 403);

            // Verificar limites de suscripcion para toma de mediciones
            $subscriptionService = new SubscriptionService($user);
            $plan = $subscriptionService->getPlan();

            // Verificar si el sensor pertenece al usuario y si el plan permite tomar mediciones
            if ($sensor->group && $sensor->group->user_id === $user->id) {
                // Si el sensor es del usuario, verificar que el plan permita crear mediciones
                // Para planes Free y Basico, verificar que no se exceda el limite de sensores activos
                $currentSensorCount = $subscriptionService->getCurrentSensorCount();
                $maxSensors = $plan->getMaxSensors();

                if ($currentSensorCount > $maxSensors) {
                    return response()->json([
                        'success' => false,
                        'message' => "Tu plan {$plan->getPlanName()} permite solo {$maxSensors} sensor(es). " .
                            "Tienes {$currentSensorCount} sensores. " .
                            "Elimina algunos sensores o actualiza tu plan para tomar mediciones.",
                        'code' => 'sensor_limit_exceeded_for_measurements',
                        'data' => [
                            'current_sensors' => $currentSensorCount,
                            'max_sensors' => $maxSensors,
                            'plan' => $plan->getPlanKey()
                        ]
                    ], 403);
                }
            }
        }

        // ✅ Validación básica
        $validator = Validator::make($request->all(), [
            'sensor_id' => 'required|exists:sensors,id',
            'measured_at' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        // ✅ Validar que data existe y es un array
        $data = $request->input('data', []);
        if (empty($data) || !is_array($data)) {
            return response()->json([
                'success' => false,
                'message' => 'Los datos de la medición son obligatorios'
            ], 422);
        }

        // ✅ Encontrar el campo principal de la plantilla
        $mainField = 'consumo_m3';
        $template = $sensor->group->template ?? null;
        if ($template && isset($template->schema['campos'])) {
            foreach ($template->schema['campos'] as $campo) {
                if ($campo['tipo'] === 'numero' && ($campo['requerido'] ?? false)) {
                    $mainField = $campo['nombre'];
                    break;
                }
            }
        }

        // ✅ Validar que el campo principal tenga valor
        if (!isset($data[$mainField]) || $data[$mainField] === '' || $data[$mainField] === null) {
            return response()->json([
                'success' => false,
                'message' => "El campo '{$mainField}' es obligatorio",
                'field' => $mainField
            ], 422);
        }

        $currentValue = (float) $data[$mainField];
        $currentDate = Carbon::parse($request->measured_at);

        // ✅ INYECTAR 'tipo' DESDE LA PLANTILLA PARA EVITAR EL 'N/A'
        $templateType = $sensor->group->template->type ?? 'personalizado';
        $data['tipo'] = $templateType;

        // =============================================
        // ✅ VALIDACIÓN DE SECUENCIA POR FECHA
        // =============================================

        // Obtener TODAS las mediciones del sensor ordenadas por fecha
        $allMeasurements = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'asc')
            ->get();

        // Si no hay mediciones, es la primera → siempre válida
        if ($allMeasurements->isEmpty()) {
            // Crear la medición
            $measurement = Measurement::create([
                'sensor_id' => $sensor->id,
                'measured_at' => $request->measured_at,
                'data' => $data,
                'created_by' => $user->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Medición guardada correctamente (primera medición)',
                'data' => $measurement
            ], 201);
        }

        // =============================================
        // ✅ BUSCAR POSICIÓN EN LA SECUENCIA
        // =============================================

        $previousMeasurement = null;
        $nextMeasurement = null;
        $position = 'last'; // Por defecto, es la última

        foreach ($allMeasurements as $index => $measurement) {
            $measurementDate = Carbon::parse($measurement->measured_at);

            // Si la nueva fecha es igual a esta medición
            if ($currentDate->eq($measurementDate)) {
                return response()->json([
                    'success' => false,
                    'message' => "Ya existe una medición con la misma fecha ({$currentDate->format('d/m/Y H:i')}).",
                    'code' => 'duplicate_date'
                ], 422);
            }

            // Si la nueva fecha es anterior a esta medición
            if ($currentDate->lt($measurementDate)) {
                $position = 'intermediate';
                $nextMeasurement = $measurement;
                if ($index > 0) {
                    $previousMeasurement = $allMeasurements[$index - 1];
                }
                break;
            }
        }

        // Si no se encontró una fecha posterior, es la última
        if ($position === 'last') {
            $previousMeasurement = $allMeasurements->last();
            $nextMeasurement = null;
        }

        // =============================================
        // ✅ VALIDAR SEGÚN LA POSICIÓN
        // =============================================

        // Caso 1: Es la PRIMERA medición (no hay anterior)
        if ($position === 'intermediate' && $previousMeasurement === null) {
            // Es la primera medición pero con fecha anterior a la primera existente
            // Esto solo es válido si el valor es MENOR al siguiente
            if ($nextMeasurement) {
                $nextValue = $nextMeasurement->data[$mainField] ?? 0;
                if ($currentValue >= $nextValue) {
                    return response()->json([
                        'success' => false,
                        'message' => "Siendo la primera medición (fecha anterior a todas), el valor ({$currentValue}) debe ser MENOR al siguiente ({$nextValue}).",
                        'code' => 'first_measurement_value_too_high'
                    ], 422);
                }
            }
        }

        // Caso 2: Es la ÚLTIMA medición (fecha posterior a todas)
        if ($position === 'last' && $previousMeasurement) {
            $previousValue = $previousMeasurement->data[$mainField] ?? 0;

            // El valor debe ser MAYOR al anterior
            if ($currentValue <= $previousValue) {
                return response()->json([
                    'success' => false,
                    'message' => "Siendo la última medición (fecha posterior a todas), el valor ({$currentValue}) debe ser MAYOR al anterior ({$previousValue}).",
                    'code' => 'last_measurement_value_too_low'
                ], 422);
            }
        }

        // Caso 3: Es una medición INTERMEDIA (entre dos fechas)
        if ($position === 'intermediate' && $previousMeasurement && $nextMeasurement) {
            $previousValue = $previousMeasurement->data[$mainField] ?? 0;
            $nextValue = $nextMeasurement->data[$mainField] ?? 0;

            // El valor debe estar ENTRE el anterior y el siguiente
            if ($currentValue <= $previousValue) {
                return response()->json([
                    'success' => false,
                    'message' => "Siendo una medición intermedia, el valor ({$currentValue}) debe ser MAYOR al anterior ({$previousValue}).",
                    'code' => 'intermediate_value_too_low'
                ], 422);
            }

            if ($currentValue >= $nextValue) {
                return response()->json([
                    'success' => false,
                    'message' => "Siendo una medición intermedia, el valor ({$currentValue}) debe ser MENOR al siguiente ({$nextValue}).",
                    'code' => 'intermediate_value_too_high'
                ], 422);
            }
        }

        // =============================================
        // ✅ CREAR LA MEDICIÓN
        // =============================================

        $measurement = Measurement::create([
            'sensor_id' => $sensor->id,
            'measured_at' => $request->measured_at,
            'data' => $data,
            'created_by' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Medición guardada correctamente',
            'data' => $measurement,
            'position' => $position,
            'previous' => $previousMeasurement ? $previousMeasurement->id : null,
            'next' => $nextMeasurement ? $nextMeasurement->id : null,
        ], 201);
    }



    /**
     * Eliminación masiva de mediciones
     */
    public function bulkDelete(Request $request)
    {
        @set_time_limit(300);
        $user = $request->user();

        $deleteAllFiltered = $request->boolean('delete_all_filtered', false);

        if ($deleteAllFiltered) {
            $filters = $request->input('filters', []);
            if (!is_array($filters)) {
                $filters = [];
            }

            // Construir exactamente la misma consulta filtrada que index()
            $query = $this->measurementService->buildMeasurementQuery($user, $filters);

            if (!empty($filters['error_type'])) {
                $matchingIds = $this->measurementService->getMeasurementIdsByErrorType(
                    $user,
                    $filters['error_type'],
                    $filters['group_id'] ?? null
                );
                if (empty($matchingIds)) {
                    return response()->json([
                        'success' => true,
                        'message' => 'No se encontraron mediciones que coincidan con el filtro.',
                        'deleted_count' => 0,
                        'unauthorized_count' => 0
                    ]);
                }
                $query->whereIn('measurements.id', $matchingIds);
            }

            // Recolectar IDs únicos y grupos afectados para limpiar caché
            $rows = $query->reorder()->select('measurements.id', 'measurements.sensor_id')->distinct()->get();
            if ($rows->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No se encontraron mediciones que coincidan con el filtro.',
                    'deleted_count' => 0,
                    'unauthorized_count' => 0
                ]);
            }

            $sensorIds = $rows->pluck('sensor_id')->unique()->values();
            $sensors = Sensor::with('group')->whereIn('id', $sensorIds)->get()->keyBy('id');

            $authorizedIds = [];
            $affectedGroupIds = [];
            $unauthorizedCount = 0;

            foreach ($rows as $row) {
                $sensor = $sensors->get($row->sensor_id);
                $canDelete = $user->hasRole('admin') ||
                    ($sensor && $sensor->group && $sensor->group->user_id === $user->id);

                if (!$canDelete && $sensor) {
                    $canDelete = $this->measurementService->canAccessSensor($user, $sensor);
                }

                if ($canDelete) {
                    $authorizedIds[] = $row->id;
                    if ($sensor && $sensor->group_id) {
                        $affectedGroupIds[$sensor->group_id] = true;
                    }
                } else {
                    $unauthorizedCount++;
                }
            }

            $deletedCount = 0;
            foreach (array_chunk($authorizedIds, 500) as $chunk) {
                try {
                    DB::table('consumptions')
                        ->whereIn('start_measurement_id', $chunk)
                        ->orWhereIn('end_measurement_id', $chunk)
                        ->delete();
                } catch (\Throwable $e) {}
                try {
                    DB::table('consumption_calculations')
                        ->whereIn('start_measurement_id', $chunk)
                        ->orWhereIn('end_measurement_id', $chunk)
                        ->delete();
                } catch (\Throwable $e) {}
                $deletedCount += Measurement::whereIn('id', $chunk)->delete();
            }

            if ($deletedCount > 0) {
                Cache::forget("user_{$user->id}_error_stats");
                foreach (array_keys($affectedGroupIds) as $gId) {
                    Cache::forget("user_{$user->id}_error_stats_group_{$gId}");
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Se eliminaron {$deletedCount} mediciones filtradas correctamente.",
                'deleted_count' => $deletedCount,
                'unauthorized_count' => $unauthorizedCount
            ]);
        }

        $validator = Validator::make($request->all(), [
            'measurement_ids' => 'required|array',
            'measurement_ids.*' => 'exists:measurements,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        $measurementIds = $request->input('measurement_ids');
        $measurements = Measurement::with('sensor.group')->whereIn('id', $measurementIds)->get();

        $deletedCount = 0;
        $unauthorizedCount = 0;
        $affectedGroupIds = [];

        foreach ($measurements as $measurement) {
            /** @var \App\Models\Measurement $measurement */
            $sensor = $measurement->sensor;

            // Verificar permisos (mismo método que canAccessSensor pero aquí es para eliminar)
            $canDelete = $user->hasRole('admin') ||
                ($sensor && $sensor->group && $sensor->group->user_id === $user->id);

            if (!$canDelete && $sensor) {
                $canDelete = $this->measurementService->canAccessSensor($user, $sensor);
            }

            if ($canDelete) {
                if ($sensor && $sensor->group_id) {
                    $affectedGroupIds[$sensor->group_id] = true;
                }
                try {
                    DB::table('consumptions')
                        ->where('start_measurement_id', $measurement->id)
                        ->orWhere('end_measurement_id', $measurement->id)
                        ->delete();
                } catch (\Throwable $e) {}
                try {
                    DB::table('consumption_calculations')
                        ->where('start_measurement_id', $measurement->id)
                        ->orWhere('end_measurement_id', $measurement->id)
                        ->delete();
                } catch (\Throwable $e) {}
                $measurement->delete();
                $deletedCount++;
            } else {
                $unauthorizedCount++;
            }
        }

        if ($deletedCount > 0) {
            Cache::forget("user_{$user->id}_error_stats");
            foreach (array_keys($affectedGroupIds) as $gId) {
                Cache::forget("user_{$user->id}_error_stats_group_{$gId}");
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Se eliminaron {$deletedCount} mediciones correctamente.",
            'deleted_count' => $deletedCount,
            'unauthorized_count' => $unauthorizedCount
        ]);
    }

    /**
     * Exportar mediciones y consumos filtrados o seleccionados a Excel / CSV.
     */
    public function export(Request $request)
    {
        @set_time_limit(300);
        $user = $request->user();

        // 1. Construir la consulta base con filtros (o solo permisos si se exportan IDs seleccionados manualmente)
        $sortField = $request->input('sort_field', 'measured_at');
        $sortDirection = $request->input('sort_direction', 'desc');
        $isManualSelection = false;

        if ($request->filled('ids')) {
            $ids = is_array($request->ids) ? $request->ids : explode(',', (string) $request->ids);
            $ids = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));
            $query = $this->measurementService->buildMeasurementQuery($user, [], $sortField, $sortDirection);
            if (!empty($ids)) {
                $query->whereIn('measurements.id', $ids);
                $isManualSelection = true;
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            $filters = $request->all();
            $query = $this->measurementService->buildMeasurementQuery($user, $filters, $sortField, $sortDirection);

            // 2. Si hay filtro por tipo de error, aplicar el conjunto de IDs
            $errorType = $request->input('error_type');
            if ($errorType) {
                $matchingIds = $this->measurementService->getMeasurementIdsByErrorType(
                    $user,
                    $errorType,
                    $request->input('group_id')
                );
                $query->whereIn('measurements.id', $matchingIds);
            }
        }

        // Helper seguro para formatear datos extra sin errores de Array-to-string
        $formatExtraData = static function ($data, $sensor, $mainField): string {
            $extraDataStr = [];
            if (is_array($data)) {
                foreach ($data as $k => $v) {
                    if (in_array($k, [$mainField, 'valor', 'foto', 'foto_evidencia', 'tipo'], true)) {
                        continue;
                    }
                    if ($v === null || $v === '') {
                        continue;
                    }
                    if (is_array($v) || is_object($v)) {
                        foreach ((array) $v as $sk => $sv) {
                            if (is_scalar($sv) && trim((string) $sv) !== '') {
                                $extraDataStr[] = "{$sk}: {$sv}";
                            }
                        }
                    } elseif (is_scalar($v)) {
                        $extraDataStr[] = "{$k}: {$v}";
                    }
                }
            }
            if ($sensor && is_array($sensor->metadata)) {
                foreach ($sensor->metadata as $mk => $mv) {
                    if ($mk === 'schedule' || $mv === null || $mv === '' || is_array($mv) || is_object($mv)) {
                        continue;
                    }
                    $extraDataStr[] = "[{$mk}: {$mv}]";
                }
            }
            return implode(' | ', $extraDataStr);
        };

        $filePrefix = $isManualSelection ? 'mediciones_seleccionadas_' : 'mediciones_consumos_';

        // 3. Cargar mediciones con relaciones requeridas
        $measurements = $query->with([
            'sensor',
            'sensor.group',
            'sensor.group.template',
            'sensor.group.user'
        ])->get();

        $headers = [
            'ID',
            'Sensor',
            'Identificador',
            'Grupo',
            'Plantilla',
            'Fecha Medición',
            'Lectura (Valor)',
            'Unidad',
            'Lectura Anterior',
            'Consumo Calculado',
            'Días Transcurridos',
            'Promedio Diario',
            'Costo ($)',
            'Moneda',
            'Estado / Aviso',
            'Foto',
            'Campos Personalizados / Observaciones'
        ];

        // 4. Si PhpSpreadsheet está disponible en el servidor, generar .xlsx
        if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Mediciones y Consumos');

            $colIdx = 1;
            foreach ($headers as $h) {
                $sheet->setCellValueByColumnAndRow($colIdx++, 1, $h);
            }

            $row = 2;
            foreach ($measurements as $m) {
                $this->decorateMeasurementWithData($m);
                $sensor = $m->sensor;
                $data = $m->data ?? [];
                $mainField = $this->measurementService->getMainFieldFromSensor($sensor);
                $val = $data[$mainField] ?? ($data['valor'] ?? 'N/A');

                $unit = 'unidades';
                if ($sensor && $sensor->group && $sensor->group->template) {
                    foreach ($sensor->group->template->schema['campos'] ?? [] as $c) {
                        if (($c['tipo'] ?? '') === 'numero' && ($c['requerido'] ?? false)) {
                            $unit = $c['unidad'] ?? 'unidades';
                            break;
                        }
                    }
                }

                $extraDataFormatted = $formatExtraData($data, $sensor, $mainField);

                $lastVal = '—';
                if ($m->previous_measurement) {
                    $pData = $m->previous_measurement->data ?? [];
                    $lastVal = $pData[$mainField] ?? ($pData['valor'] ?? '—');
                }

                $sheet->setCellValue('A' . $row, $m->id);
                $sheet->setCellValue('B' . $row, $sensor->name ?? 'N/A');
                $sheet->setCellValue('C' . $row, $sensor->identifier ?? '—');
                $sheet->setCellValue('D' . $row, $sensor->group->name ?? 'Sin grupo');
                $sheet->setCellValue('E' . $row, $sensor->group->template->name ?? ($sensor->group->template->type ?? 'N/A'));
                $sheet->setCellValue('F' . $row, $m->measured_at ? Carbon::parse($m->measured_at)->format('d/m/Y H:i') : 'N/A');
                $sheet->setCellValue('G' . $row, $val);
                $sheet->setCellValue('H' . $row, $unit);
                $sheet->setCellValue('I' . $row, $lastVal);
                $sheet->setCellValue('J' . $row, $m->consumption ?? 0);
                $sheet->setCellValue('K' . $row, $m->days_between ?? 0);
                $sheet->setCellValue('L' . $row, $m->daily_average ?? 0);
                $sheet->setCellValue('M' . $row, $m->cost !== null ? $m->cost : '—');
                $sheet->setCellValue('N' . $row, $m->currency ?? '—');
                $sheet->setCellValue('O' . $row, $m->error_type ?? 'valid');
                $sheet->setCellValue('P' . $row, $data['foto'] ?? 'Sin Foto');
                $sheet->setCellValue('Q' . $row, $extraDataFormatted);

                $row++;
            }

            $sheet->getStyle('A1:Q1')->getFont()->setBold(true);
            $sheet->getStyle('A1:Q1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE9ECEF');

            foreach (range('A', 'Q') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $filename = $filePrefix . date('Ymd_His') . '.xlsx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            $writer->save('php://output');
            exit;
        }

        // 5. Fallback nativo CSV con UTF-8 BOM para Excel (compatible con cualquier servidor compartido)
        $filename = $filePrefix . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $out = fopen('php://output', 'w');
        // Escribir UTF-8 BOM para que Microsoft Excel en Windows abra tildes automáticamente sin asistentes
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';');

        foreach ($measurements as $m) {
            $this->decorateMeasurementWithData($m);
            $sensor = $m->sensor;
            $data = $m->data ?? [];
            $mainField = $this->measurementService->getMainFieldFromSensor($sensor);
            $val = $data[$mainField] ?? ($data['valor'] ?? 'N/A');

            $unit = 'unidades';
            if ($sensor && $sensor->group && $sensor->group->template) {
                foreach ($sensor->group->template->schema['campos'] ?? [] as $c) {
                    if (($c['tipo'] ?? '') === 'numero' && ($c['requerido'] ?? false)) {
                        $unit = $c['unidad'] ?? 'unidades';
                        break;
                    }
                }
            }

            $extraDataFormatted = $formatExtraData($data, $sensor, $mainField);

            $lastVal = '—';
            if ($m->previous_measurement) {
                $pData = $m->previous_measurement->data ?? [];
                $lastVal = $pData[$mainField] ?? ($pData['valor'] ?? '—');
            }

            $csvRow = [
                $m->id,
                $sensor->name ?? 'N/A',
                $sensor->identifier ?? '—',
                $sensor->group->name ?? 'Sin grupo',
                $sensor->group->template->name ?? ($sensor->group->template->type ?? 'N/A'),
                $m->measured_at ? Carbon::parse($m->measured_at)->format('d/m/Y H:i') : 'N/A',
                $val,
                $unit,
                $lastVal,
                $m->consumption ?? 0,
                $m->days_between ?? 0,
                $m->daily_average ?? 0,
                $m->cost !== null ? $m->cost : '—',
                $m->currency ?? '—',
                $m->error_type ?? 'valid',
                $data['foto'] ?? 'Sin Foto',
                $extraDataFormatted
            ];

            fputcsv($out, $csvRow, ';');
        }

        fclose($out);
        exit;
    }

    /**
     * Subida masiva de fotos con verificación estricta de correlación contra la BD
     * y aplicación estricta de la regla de caducidad (máximo 365 días).
     */
    public function bulkUploadPhotos(Request $request)
    {
        @set_time_limit(300);
        $user = auth()->user();

        // 1. Obtener grupos del usuario y de workspaces colaborativos
        $userGroups = DB::table('sensor_groups')
            ->where('user_id', $user->id)
            ->pluck('id');

        $collabWorkspaceIds = DB::table('workspace_collaborators')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->pluck('workspace_id');

        if ($collabWorkspaceIds->isNotEmpty()) {
            $collabGroups = DB::table('sensor_groups')->whereIn('user_id', $collabWorkspaceIds)->pluck('id');
            $userGroups = $userGroups->merge($collabGroups)->unique();
        }

        // 2. Pre-cargar el índice de fotos de las mediciones de estos grupos
        $oneYearAgo = Carbon::now()->subDays(365)->startOfDay();

        $measurements = DB::table('measurements')
            ->join('sensors', 'measurements.sensor_id', '=', 'sensors.id')
            ->leftJoin('sensor_groups', 'sensors.group_id', '=', 'sensor_groups.id')
            ->whereIn('sensors.group_id', $userGroups)
            ->select(
                'measurements.id',
                'measurements.measured_at',
                'measurements.data',
                'sensors.name as sensor_name',
                'sensors.identifier as sensor_identifier',
                'sensor_groups.name as group_name'
            )
            ->get();

        $validPhotoTargets = [];   // [ normalized_key => [measurement_id, original_foto_target, ...] ]
        $expiredPhotoTargets = []; // [ normalized_key => [measurement_id, ...] ]

        foreach ($measurements as $m) {
            $data = is_array($m->data) ? $m->data : json_decode($m->data, true);
            $foto = $data['foto'] ?? null;
            if (!$foto || in_array(strtolower(trim($foto)), ['sin foto', 'sin_foto', 'n/a', 'na', 'null', 'none', '-', 'no', ''])) {
                continue;
            }

            $normalizedFoto = ltrim(str_replace('\\', '/', trim($foto)), '/');
            $rawBase = basename($normalizedFoto);
            if ($rawBase === '' || $rawBase === '.' || $rawBase === '..') {
                continue;
            }
            $subDir = str_starts_with($normalizedFoto, 'measurements/fotos/') ? 'measurements/fotos' : 'measurements';
            $cleanBaseLower = strtolower($rawBase);
            $nameWithoutExt = strtolower(pathinfo($rawBase, PATHINFO_FILENAME));

            $isExpired = Carbon::parse($m->measured_at)->lt($oneYearAgo);

            $targetInfo = [
                'id' => $m->id,
                'raw_base' => $rawBase,
                'sub_dir' => $subDir,
                'measured_at' => $m->measured_at,
                'sensor_name' => $m->sensor_name ?? 'N/A',
                'sensor_identifier' => $m->sensor_identifier ?? 'N/A',
                'group_name' => $m->group_name ?? 'N/A',
            ];

            if ($isExpired) {
                $expiredPhotoTargets[$cleanBaseLower] = $targetInfo;
                $expiredPhotoTargets[$nameWithoutExt] = $targetInfo;
            } else {
                $validPhotoTargets[$cleanBaseLower] = $targetInfo;
                $validPhotoTargets[$nameWithoutExt] = $targetInfo;
            }
        }

        $destDir = public_path('measurements');
        if (!file_exists($destDir)) {
            @mkdir($destDir, 0775, true);
        }

        $totalEvaluated = 0;
        $linkedCount = 0;
        $rejectedOlderThanYear = 0;
        $skippedNoMatch = 0;
        $rejectedInvalidFormat = 0;
        $processingItems = [];

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

        // ========================================================
        // CASO A: Archivo ZIP (100% solo lectura sobre la BD: solo guarda el archivo físico)
        // ========================================================
        if ($request->hasFile('zip_file')) {
            $zipFile = $request->file('zip_file');
            $zip = new \ZipArchive();
            $openRes = $zip->open($zipFile->getRealPath());

            if ($openRes !== true) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo abrir el archivo ZIP. Verifique que sea un archivo comprimido válido.'
                ], 422);
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (str_ends_with($entryName, '/') || str_ends_with($entryName, '\\') || str_contains($entryName, '__MACOSX')) {
                    continue;
                }

                $cleanBase = basename(str_replace('\\', '/', $entryName));
                if (str_starts_with($cleanBase, '.') || empty($cleanBase)) {
                    continue;
                }

                $totalEvaluated++;
                $ext = strtolower(pathinfo($cleanBase, PATHINFO_EXTENSION));

                if (!in_array($ext, $allowedExtensions)) {
                    $rejectedInvalidFormat++;
                    $processingItems[] = [
                        'file' => $cleanBase,
                        'status' => 'invalid_format',
                        'status_label' => 'Formato no permitido',
                        'reason' => "Extensión (.{$ext}) no permitida. Solo se admiten JPG, JPEG, PNG y WEBP.",
                        'sensor' => '-',
                        'identifier' => '-',
                        'group' => '-',
                        'date' => '-',
                        'measurement_id' => '-'
                    ];
                    continue;
                }

                $cleanBaseLower = strtolower($cleanBase);
                $nameWithoutExt = strtolower(pathinfo($cleanBase, PATHINFO_FILENAME));

                if (isset($expiredPhotoTargets[$cleanBaseLower]) || isset($expiredPhotoTargets[$nameWithoutExt])) {
                    $rejectedOlderThanYear++;
                    $exp = $expiredPhotoTargets[$cleanBaseLower] ?? $expiredPhotoTargets[$nameWithoutExt] ?? null;
                    $expDate = ($exp && !empty($exp['measured_at'])) ? Carbon::parse($exp['measured_at'])->format('d/m/Y') : '> 365 días';
                    $processingItems[] = [
                        'file' => $cleanBase,
                        'status' => 'expired',
                        'status_label' => 'Rechazada (> 1 año)',
                        'reason' => "Toma del {$expDate} supera los 365 días de antigüedad máxima permitida.",
                        'sensor' => $exp['sensor_name'] ?? '-',
                        'identifier' => $exp['sensor_identifier'] ?? '-',
                        'group' => $exp['group_name'] ?? '-',
                        'date' => $expDate,
                        'measurement_id' => $exp['id'] ?? '-'
                    ];
                    continue;
                }

                $target = $validPhotoTargets[$cleanBaseLower] ?? $validPhotoTargets[$nameWithoutExt] ?? null;
                if (!$target) {
                    // Guardar temporalmente la imagen no coincidente del ZIP para permitir vinculación/renombrado con 1 clic
                    $tempDir = storage_path('app/tmp_bulk_photos/' . $user->id);
                    if (!file_exists($tempDir)) {
                        @mkdir($tempDir, 0775, true);
                    }
                    $tempStream = $zip->getStream($entryName);
                    $savedTempFile = null;
                    if ($tempStream) {
                        $tempDest = $tempDir . DIRECTORY_SEPARATOR . $cleanBase;
                        $tempOut = @fopen($tempDest, 'wb');
                        if ($tempOut) {
                            stream_copy_to_stream($tempStream, $tempOut);
                            fclose($tempOut);
                            $savedTempFile = $cleanBase;
                        }
                        fclose($tempStream);
                    }

                    $skippedNoMatch++;
                    $processingItems[] = [
                        'file' => $cleanBase,
                        'status' => 'no_match',
                        'status_label' => 'Sin coincidencia (BD)',
                        'reason' => "No existe ninguna medición en tus grupos que requiera este archivo.",
                        'sensor' => '-',
                        'identifier' => '-',
                        'group' => '-',
                        'date' => '-',
                        'measurement_id' => '-',
                        'temp_photo_file' => $savedTempFile,
                    ];
                    continue;
                }

                // Guardar el archivo físico exactamente con el nombre y carpeta que ya espera la BD (sin escribir en measurements)
                $targetDir = public_path($target['sub_dir'] ?? 'measurements');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0775, true);
                }
                $targetFileName = !empty($target['raw_base']) ? $target['raw_base'] : $cleanBase;
                $destPath = $targetDir . DIRECTORY_SEPARATOR . $targetFileName;
                $stream = $zip->getStream($entryName);
                if ($stream) {
                    $out = fopen($destPath, 'wb');
                    stream_copy_to_stream($stream, $out);
                    fclose($out);
                    fclose($stream);

                    $measurementId = $target['id'];
                    $linkedCount++;

                    $mDate = Carbon::parse($target['measured_at'])->format('d/m/Y');
                    $processingItems[] = [
                        'file' => $cleanBase,
                        'status' => 'linked',
                        'status_label' => 'Guardada en servidor',
                        'reason' => "Imagen guardada en disco como {$targetFileName} para la medición #{$measurementId} (BD intacta).",
                        'sensor' => $target['sensor_name'] ?? '-',
                        'identifier' => $target['sensor_identifier'] ?? '-',
                        'group' => $target['group_name'] ?? '-',
                        'date' => $mDate,
                        'measurement_id' => $measurementId
                    ];
                }
            }

            $zip->close();
        }

        // ========================================================
        // CASO B: Lote de fotos individuales (Multi-file, 100% solo lectura sobre la BD)
        // ========================================================
        if ($request->hasFile('photos')) {
            $photos = $request->file('photos');
            foreach ($photos as $photo) {
                if (!$photo->isValid()) {
                    $rejectedInvalidFormat++;
                    continue;
                }

                $cleanBase = basename($photo->getClientOriginalName());
                $ext = strtolower($photo->getClientOriginalExtension());
                $totalEvaluated++;

                if (!in_array($ext, $allowedExtensions)) {
                    $rejectedInvalidFormat++;
                    $processingItems[] = [
                        'file' => $cleanBase,
                        'status' => 'invalid_format',
                        'status_label' => 'Formato no permitido',
                        'reason' => "Extensión (.{$ext}) no permitida. Solo se admiten JPG, JPEG, PNG y WEBP.",
                        'sensor' => '-',
                        'identifier' => '-',
                        'group' => '-',
                        'date' => '-',
                        'measurement_id' => '-'
                    ];
                    continue;
                }

                $cleanBaseLower = strtolower($cleanBase);
                $nameWithoutExt = strtolower(pathinfo($cleanBase, PATHINFO_FILENAME));

                if (isset($expiredPhotoTargets[$cleanBaseLower]) || isset($expiredPhotoTargets[$nameWithoutExt])) {
                    $rejectedOlderThanYear++;
                    $exp = $expiredPhotoTargets[$cleanBaseLower] ?? $expiredPhotoTargets[$nameWithoutExt] ?? null;
                    $expDate = ($exp && !empty($exp['measured_at'])) ? Carbon::parse($exp['measured_at'])->format('d/m/Y') : '> 365 días';
                    $processingItems[] = [
                        'file' => $cleanBase,
                        'status' => 'expired',
                        'status_label' => 'Rechazada (> 1 año)',
                        'reason' => "Toma del {$expDate} supera los 365 días de antigüedad máxima permitida.",
                        'sensor' => $exp['sensor_name'] ?? '-',
                        'identifier' => $exp['sensor_identifier'] ?? '-',
                        'group' => $exp['group_name'] ?? '-',
                        'date' => $expDate,
                        'measurement_id' => $exp['id'] ?? '-'
                    ];
                    continue;
                }

                $target = $validPhotoTargets[$cleanBaseLower] ?? $validPhotoTargets[$nameWithoutExt] ?? null;
                if (!$target) {
                    // Guardar temporalmente la imagen no coincidente para permitir vinculación/renombrado con 1 clic sin re-subir
                    $tempDir = storage_path('app/tmp_bulk_photos/' . $user->id);
                    if (!file_exists($tempDir)) {
                        @mkdir($tempDir, 0775, true);
                    }
                    $savedTempFile = null;
                    try {
                        $photo->move($tempDir, $cleanBase);
                        $savedTempFile = $cleanBase;
                    } catch (\Throwable $e) {
                        $savedTempFile = null;
                    }

                    $skippedNoMatch++;
                    $processingItems[] = [
                        'file' => $cleanBase,
                        'status' => 'no_match',
                        'status_label' => 'Sin coincidencia (BD)',
                        'reason' => "No existe ninguna medición en tus grupos que requiera este archivo.",
                        'sensor' => '-',
                        'identifier' => '-',
                        'group' => '-',
                        'date' => '-',
                        'measurement_id' => '-',
                        'temp_photo_file' => $savedTempFile,
                    ];
                    continue;
                }

                // Guardar el archivo físico exactamente con el nombre y carpeta que ya espera la BD (sin escribir en measurements)
                $targetDir = public_path($target['sub_dir'] ?? 'measurements');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0775, true);
                }
                $targetFileName = !empty($target['raw_base']) ? $target['raw_base'] : $cleanBase;
                $photo->move($targetDir, $targetFileName);

                $measurementId = $target['id'];
                $linkedCount++;

                $mDate = Carbon::parse($target['measured_at'])->format('d/m/Y');
                $processingItems[] = [
                    'file' => $cleanBase,
                    'status' => 'linked',
                    'status_label' => 'Guardada en servidor',
                    'reason' => "Imagen guardada en disco como {$targetFileName} para la medición #{$measurementId} (BD intacta).",
                    'sensor' => $target['sensor_name'] ?? '-',
                    'identifier' => $target['sensor_identifier'] ?? '-',
                    'group' => $target['group_name'] ?? '-',
                    'date' => $mDate,
                    'measurement_id' => $measurementId
                ];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Procesamiento masivo de fotos completado con éxito.',
            'summary' => [
                'total_evaluated' => $totalEvaluated,
                'linked_count' => $linkedCount,
                'rejected_older_than_year' => $rejectedOlderThanYear,
                'skipped_no_match' => $skippedNoMatch,
                'rejected_invalid_format' => $rejectedInvalidFormat,
                'items' => $processingItems,
            ]
        ]);
    }

    // =========================================================================
    // MEMORIAS DE FILTROS Y ÚLTIMO FILTRO APLICADO (por usuario, sin migraciones)
    // =========================================================================

    private function getFilterPresetsFilePath(int $userId): string
    {
        $dir = storage_path('app/filter_presets');
        if (!file_exists($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . DIRECTORY_SEPARATOR . "measurements_user_{$userId}.json";
    }

    private function readUserFilterPresetsStore(int $userId): array
    {
        $path = $this->getFilterPresetsFilePath($userId);
        if (!file_exists($path)) {
            return ['presets' => [], 'last_filter' => null];
        }
        $raw = @file_get_contents($path);
        $decoded = $raw ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return ['presets' => [], 'last_filter' => null];
        }
        return [
            'presets' => isset($decoded['presets']) && is_array($decoded['presets']) ? array_values($decoded['presets']) : [],
            'last_filter' => isset($decoded['last_filter']) && is_array($decoded['last_filter']) ? $decoded['last_filter'] : null,
        ];
    }

    private function writeUserFilterPresetsStore(int $userId, array $store): void
    {
        $path = $this->getFilterPresetsFilePath($userId);
        @file_put_contents($path, json_encode($store, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    private function sanitizeMeasurementFiltersPayload($rawFilters): array
    {
        if (!is_array($rawFilters)) {
            return [];
        }
        $allowedKeys = [
            'sensor_id',
            'identifier',
            'group_id',
            'template_id',
            'error_type',
            'has_photo',
            'consumption_type',
            'date_from',
            'date_to',
            'search',
            'custom_field',
            'custom_operator',
            'custom_values',
            'is_community',
            'sort_field',
            'sort_direction',
        ];
        $clean = [];
        foreach ($allowedKeys as $key) {
            if (!array_key_exists($key, $rawFilters)) {
                continue;
            }
            if ($key === 'is_community') {
                $clean[$key] = filter_var($rawFilters[$key], FILTER_VALIDATE_BOOLEAN);
            } else {
                $val = $rawFilters[$key];
                $clean[$key] = is_scalar($val) ? mb_substr(trim((string) $val), 0, 500) : '';
            }
        }
        return $clean;
    }

    /**
     * Devuelve todas las memorias de filtros guardadas del usuario y el último filtro aplicado.
     */
    public function getFilterPresets(Request $request)
    {
        $user = $request->user();
        $store = $this->readUserFilterPresetsStore((int) $user->id);

        return response()->json([
            'success' => true,
            'presets' => $store['presets'],
            'last_filter' => $store['last_filter'],
        ]);
    }

    /**
     * Crea o actualiza una memoria de filtro del usuario (nombre, nota, fijado o criterios).
     */
    public function saveFilterPreset(Request $request)
    {
        $request->validate([
            'id' => 'nullable|string|max:80',
            'name' => 'required|string|max:120',
            'note' => 'nullable|string|max:300',
            'pinned' => 'nullable|boolean',
            'filters' => 'required|array',
            'summary' => 'nullable|string|max:600',
        ]);

        $user = $request->user();
        $store = $this->readUserFilterPresetsStore((int) $user->id);
        $presets = $store['presets'];

        $presetId = trim((string) $request->input('id', ''));
        $name = trim((string) $request->input('name'));
        $note = trim((string) $request->input('note', ''));
        $summary = trim((string) $request->input('summary', ''));
        $filters = $this->sanitizeMeasurementFiltersPayload($request->input('filters', []));
        $nowStr = Carbon::now()->toIso8601String();

        $updated = false;
        if ($presetId !== '') {
            foreach ($presets as &$p) {
                if (($p['id'] ?? '') === $presetId) {
                    $p['name'] = $name;
                    if ($request->has('note')) {
                        $p['note'] = $note;
                    }
                    if ($request->has('pinned')) {
                        $p['pinned'] = $request->boolean('pinned');
                    }
                    $p['filters'] = $filters;
                    if ($summary !== '') {
                        $p['summary'] = $summary;
                    }
                    $p['updated_at'] = $nowStr;
                    $updated = true;
                    break;
                }
            }
            unset($p);
        }

        if (!$updated) {
            if (count($presets) >= 50) {
                return response()->json([
                    'success' => false,
                    'message' => 'Alcanzaste el límite de 50 memorias de filtros guardadas. Eliminá alguna para crear una nueva.',
                ], 422);
            }
            $presetId = 'flt_' . bin2hex(random_bytes(6));
            array_unshift($presets, [
                'id' => $presetId,
                'name' => $name,
                'note' => $note,
                'pinned' => $request->boolean('pinned', false),
                'filters' => $filters,
                'summary' => $summary,
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ]);
        }

        // Ordenar: fijadas primero, luego por fecha de actualización descendente
        usort($presets, function ($a, $b) {
            $pinA = !empty($a['pinned']) ? 1 : 0;
            $pinB = !empty($b['pinned']) ? 1 : 0;
            if ($pinA !== $pinB) {
                return $pinB <=> $pinA;
            }
            return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
        });

        $store['presets'] = array_values($presets);
        $this->writeUserFilterPresetsStore((int) $user->id, $store);

        return response()->json([
            'success' => true,
            'message' => $updated ? 'Memoria de filtro actualizada.' : 'Memoria de filtro guardada.',
            'preset_id' => $presetId,
            'presets' => $store['presets'],
        ]);
    }

    /**
     * Elimina una memoria de filtro guardada del usuario.
     */
    public function deleteFilterPreset(Request $request, string $presetId)
    {
        $user = $request->user();
        $store = $this->readUserFilterPresetsStore((int) $user->id);

        $beforeCount = count($store['presets']);
        $store['presets'] = array_values(array_filter($store['presets'], function ($p) use ($presetId) {
            return ($p['id'] ?? '') !== $presetId;
        }));

        if (count($store['presets']) === $beforeCount) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró la memoria de filtro solicitada.',
            ], 404);
        }

        $this->writeUserFilterPresetsStore((int) $user->id, $store);

        return response()->json([
            'success' => true,
            'message' => 'Memoria de filtro eliminada.',
            'presets' => $store['presets'],
        ]);
    }

    /**
     * Guarda el último filtro aplicado por el usuario para el botón "Repetir último filtro".
     */
    public function saveLastFilter(Request $request)
    {
        $request->validate([
            'filters' => 'required|array',
            'summary' => 'nullable|string|max:600',
        ]);

        $user = $request->user();
        $store = $this->readUserFilterPresetsStore((int) $user->id);

        $store['last_filter'] = [
            'filters' => $this->sanitizeMeasurementFiltersPayload($request->input('filters', [])),
            'summary' => trim((string) $request->input('summary', '')),
            'saved_at' => Carbon::now()->toIso8601String(),
        ];

        $this->writeUserFilterPresetsStore((int) $user->id, $store);

        return response()->json([
            'success' => true,
            'last_filter' => $store['last_filter'],
        ]);
    }

}