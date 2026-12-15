<?php
namespace App\Http\Controllers;

use App\Models\Sensor;
use App\Models\Measurement;
use App\Models\SensorGroup;
use Illuminate\Http\Request;
use App\Models\UserSetting;
use Illuminate\Support\Facades\Log;

class MeasurementViewController extends Controller
{
    /**
     * Mostrar el listado de mediciones del usuario.
     */
    public function index()
    {

        $user = auth()->user();

        $sensors = Sensor::whereHas('group', function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereHas('sharedAccess', function ($q) use ($user) {
                    $q->where('shared_with', $user->id)
                        ->whereIn('role', ['inspector', 'admin']);
                });
        })->with(['group'])->get();

        $groups = SensorGroup::where('user_id', $user->id)
            ->orWhereHas('sharedAccess', function ($q) use ($user) {
                $q->where('shared_with', $user->id)
                    ->whereIn('role', ['inspector', 'admin']);
            })
            ->with(['user'])
            ->orderBy('name')
            ->get();

        $availableExtraFields = [];
        foreach ($sensors as $sensor) {
            $meta = is_array($sensor->metadata) ? $sensor->metadata : json_decode($sensor->metadata, true);
            if (!empty($meta) && is_array($meta)) {
                foreach ($meta as $k => $v) {
                    if ($k === 'schedule' || is_array($v) || is_object($v)) {
                        continue;
                    }
                    $availableExtraFields[$k] = true;
                }
            }
        }
        $availableExtraFields = array_keys($availableExtraFields);
        sort($availableExtraFields);

        $templates = \App\Models\Template::orderBy('name')->get();

        $availableTemplateFields = [];
        foreach ($groups->load('template') as $g) {
            $schema = $g->template->schema ?? null;
            if (is_array($schema) && !empty($schema['campos']) && is_array($schema['campos'])) {
                foreach ($schema['campos'] as $campo) {
                    $cName = isset($campo['nombre']) ? trim((string) $campo['nombre']) : '';
                    if ($cName !== '' && !in_array(strtolower($cName), ['foto', 'tipo'], true)) {
                        $availableTemplateFields[$cName] = true;
                    }
                }
            }
        }
        $availableTemplateFields['observaciones'] = true;
        $availableTemplateFields = array_keys($availableTemplateFields);
        sort($availableTemplateFields);

        $canImportMeasurements = false;
        try {
            $gate = new \App\Services\Subscription\SubscriptionGate($user);
            $canImportMeasurements = $gate->allows('import_sensors');
        } catch (\Throwable $e) {
            $canImportMeasurements = false;
        }

        return view('measurements.index', compact(
            'sensors',
            'groups',
            'availableExtraFields',
            'availableTemplateFields',
            'templates',
            'canImportMeasurements'
        ));
    }

    /**
     * Mostrar el formulario para seleccionar un sensor.
     * Si el usuario es colaborador, redirige a la vista específica de inspector.
     */
    public function selectSensor(Request $request)
    {
        $user = auth()->user();

        // ✅ Obtener el espacio activo (propio o colaborativo)
        $activeWorkspace = session('active_workspace', $user->id);
        $isOwner = $activeWorkspace == $user->id;

        \Log::info('🔍 selectSensor llamado', [
            'user_id' => $user->id,
            'active_workspace' => $activeWorkspace,
            'is_owner' => $isOwner,
        ]);

        // ✅ Si NO es propietario (es colaborador), redirigir a la vista de inspector
        if (!$isOwner) {
            // ✅ Verificar que el usuario tiene una colaboración activa en este workspace
            $collaboration = \App\Models\WorkspaceCollaborator::where('workspace_id', $activeWorkspace)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (!$collaboration) {
                \Log::warning('⚠️ Colaborador sin acceso al workspace', [
                    'user_id' => $user->id,
                    'workspace_id' => $activeWorkspace,
                ]);
                return redirect('/dashboard')->with('error', 'No tienes acceso a este espacio.');
            }

            // ✅ Redirigir a la vista específica de inspector
            return redirect()->route('measurements.inspector');
        }

        // ✅ Si es propietario, mostrar sus grupos y sensores
        $groups = SensorGroup::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereHas('sharedAccess', function ($q) use ($user) {
                    $q->where('shared_with', $user->id)
                        ->whereIn('role', ['inspector', 'admin']);
                });
        })->with(['user', 'template', 'sensors'])
            ->orderBy('name')
            ->get();

        // ✅ Si no hay grupos con sensores, mostrar mensaje
        if ($groups->isEmpty()) {
            return redirect()->route('sensors.index')->with('info', 'No tienes sensores para medir. Crea un sensor primero.');
        }

        return view('measurements.select-sensor', compact('groups', 'activeWorkspace', 'isOwner'));
    }

    public function create(Sensor $sensor)
    {
        $user = auth()->user();
        $activeWorkspace = session('active_workspace', $user->id);

        // ✅ Verificar que el sensor pertenece al workspace activo
        $sensorOwnerId = $sensor->group->user_id ?? null;

        // Si el sensor no pertenece al workspace activo, denegar acceso
        if ($sensorOwnerId != $activeWorkspace && $activeWorkspace != $user->id) {
            abort(403, 'No tienes permiso para tomar mediciones en este sensor.');
        }

        // ✅ Verificar permisos específicos
        $canTakeMeasurement = $user->hasRole('admin') ||
            ($sensor->group && $sensor->group->user_id === $user->id) ||
            ($sensor->group && $sensor->group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists()) ||
            // ✅ También permitir si es colaborador activo en el workspace del propietario
            \App\Models\WorkspaceCollaborator::where('workspace_id', $sensorOwnerId)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereIn('role', ['inspector', 'admin'])
                ->exists();

        if (!$canTakeMeasurement) {
            abort(403, 'No tienes permiso para tomar mediciones en este sensor.');
        }

        // ✅ Verificar que el usuario puede medir este sensor según su plan
        $subscriptionService = new \App\Services\Subscription\SubscriptionService($user);
        if (!$subscriptionService->canMeasureSensor($sensor)) {
            $planName = $subscriptionService->getPlan()->getPlanName();
            $maxSensors = $subscriptionService->getPlan()->getMaxSensors();
            $measurableSensors = $subscriptionService->getMeasurableSensorIds();

            abort(403, "No puedes tomar mediciones en este medidor con tu plan {$planName}. " .
                "Tu plan permite registrar mediciones en los primeros {$maxSensors} medidores. " .
                "Tus datos históricos se conservan, pero debes actualizar tu plan a Premium para medir en todos tus medidores.");
        }

        // Verificar plantilla
        if (!$sensor->group || !$sensor->group->template) {
            return redirect()->route('measurements.select-sensor')
                ->with('error', 'Este sensor no tiene una plantilla asociada.');
        }

        // Obtener medición anterior
        $previousMeasurement = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'desc')
            ->first();

        // Obtener configuraciones globales del usuario (como entero)
        $defaultPeriod = (int) UserSetting::get($user->id, 'default_measurement_period', 30);
        $defaultExpiry = (int) UserSetting::get($user->id, 'default_expiry_days', 5);

        // Usar SIEMPRE el defaultPeriod del usuario (como int)
        $periodoMedicion = $defaultPeriod;
        $diasVencimiento = $sensor->group->dias_vencimiento ?? $defaultExpiry;

        // Verificar si hay más sensores marcados para medición masiva
        $hasMoreSensors = Sensor::where('marcado_para_medicion', true)
            ->where('id', '!=', $sensor->id)
            ->whereHas('group', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('sharedAccess', function ($q2) use ($user) {
                        $q2->where('shared_with', $user->id)
                            ->whereIn('role', ['inspector', 'admin']);
                    });
            })
            ->exists();

        // Determinar si estamos en modo masivo (si hay más sensores marcados)
        $isBulkMode = $hasMoreSensors;
        $medidor = $sensor;

        // Obtener historial completo de mediciones para validación de secuencia en el formulario
        $allMeasurements = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'asc')
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'date' => $m->measured_at ? $m->measured_at->toISOString() : null,
                    'value' => (float) ($m->data['consumo_m3'] ?? $m->data['valor'] ?? 0)
                ];
            })
            ->toArray();

        return view('measurements.create', compact(
            'sensor',
            'medidor',
            'allMeasurements',
            'previousMeasurement',
            'periodoMedicion',
            'diasVencimiento',
            'defaultPeriod',
            'defaultExpiry',
            'hasMoreSensors',
            'isBulkMode' // <-- Nueva variable para indicar modo masivo
        ));
    }

    /**
     * Mostrar el formulario para editar una medición.
     */
    /**
     * Mostrar el formulario para editar una medición.
     */
    public function edit(Measurement $measurement)
    {
        $user = auth()->user();

        // Cargar relación del sensor y grupo
        $measurement->loadMissing(['sensor.group.template']);
        $sensor = $measurement->sensor;

        if (!$sensor) {
            abort(404, 'El medidor asociado a esta medición no fue encontrado.');
        }

        $group = $sensor->group;
        $sensorOwnerId = $group?->user_id ?? null;
        $activeWorkspace = session('active_workspace', $user->id);

        // Verificar permisos
        $canEditMeasurement = $user->hasRole('admin') ||
            ($sensorOwnerId === $user->id) ||
            ($group && $group->sharedAccess()
                ->where('shared_with', $user->id)
                ->whereIn('role', ['inspector', 'admin'])
                ->exists()) ||
            \App\Models\WorkspaceCollaborator::where('workspace_id', $sensorOwnerId)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereIn('role', ['inspector', 'admin'])
                ->exists();

        if (!$canEditMeasurement) {
            abort(403, 'No tienes permiso para editar esta medición.');
        }

        // Obtener configuraciones globales del usuario
        $defaultPeriod = UserSetting::get($user->id, 'default_measurement_period', 30);
        $defaultExpiry = UserSetting::get($user->id, 'default_expiry_days', 5);
        $medidor = $sensor;

        return view('measurements.edit', compact(
            'measurement',
            'sensor',
            'medidor',
            'defaultPeriod',
            'defaultExpiry'
        ));
    }
    /**
     * Redirigir al primer sensor marcado para medición masiva
     */
    public function bulkCreateRedirect()
    {
        $user = auth()->user();
        $activeWorkspace = session('active_workspace', $user->id);

        // ✅ Obtener el primer sensor marcado (ordenado por ID ascendente)
        $firstMarked = Sensor::where('marcado_para_medicion', true)
            ->whereHas('group', function ($q) use ($activeWorkspace) {
                $q->where('user_id', $activeWorkspace);
            })
            ->orderBy('id', 'asc')
            ->first();

        if (!$firstMarked) {
            return redirect()->route('measurements.select-sensor')
                ->with('info', 'No hay sensores marcados para medición masiva.');
        }

        Log::info('🔄 Redirigiendo a bulkCreate para el primer sensor marcado', [
            'sensor_id' => $firstMarked->id,
            'sensor_name' => $firstMarked->name,
            'active_workspace' => $activeWorkspace
        ]);

        return redirect()->route('measurements.bulk-create', $firstMarked->id);
    }

    /**
     * Mostrar el formulario de medición masiva para un sensor específico
     */
    public function bulkCreate(Sensor $sensor)
    {
        $user = auth()->user();
        $activeWorkspace = session('active_workspace', $user->id);

        // ✅ Verificar que el sensor pertenece al workspace activo
        $sensorOwnerId = $sensor->group->user_id ?? $user->id;
        $isOwner = $sensorOwnerId == $user->id;
        $isCollaborator = false;

        // ✅ Verificar si es colaborador activo
        if ($sensorOwnerId && $sensorOwnerId != $user->id) {
            $collaboration = \App\Models\WorkspaceCollaborator::where('workspace_id', $sensorOwnerId)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where('is_paused', false)
                ->whereIn('role', ['inspector', 'admin'])
                ->first();

            if ($collaboration) {
                $isCollaborator = true;
            }
        }

        if (!$isOwner && !$isCollaborator) {
            abort(403, 'No tienes permiso para tomar mediciones en este sensor.');
        }

        if (!$sensor->group || !$sensor->group->template) {
            return redirect()->route('measurements.select-sensor')
                ->with('error', 'Este sensor no tiene una plantilla asociada.');
        }

        // ✅ FORZAR MARCADO
        if (!$sensor->marcado_para_medicion) {
            $sensor->marcado_para_medicion = true;
            $sensor->save();
            $sensor->refresh();
        }

        // ✅ OBTENER TODOS LOS SENSORES MARCADOS
        $allMarkedSensors = Sensor::where('marcado_para_medicion', true)
            ->whereHas('group', function ($q) use ($sensorOwnerId) {
                $q->where('user_id', $sensorOwnerId);
            })
            ->orderBy('id', 'asc')
            ->get();

        $totalMarked = $allMarkedSensors->count();

        // ✅ ENCONTRAR POSICIÓN ACTUAL
        $currentPosition = 1;
        foreach ($allMarkedSensors as $index => $markedSensor) {
            if ($markedSensor->id === $sensor->id) {
                $currentPosition = $index + 1;
                break;
            }
        }

        // ✅ VERIFICAR SIGUIENTE SENSOR
        $nextSensor = null;
        $hasMoreSensors = false;

        foreach ($allMarkedSensors as $index => $markedSensor) {
            if ($markedSensor->id === $sensor->id && isset($allMarkedSensors[$index + 1])) {
                $nextSensor = $allMarkedSensors[$index + 1];
                $hasMoreSensors = true;
                break;
            }
        }

        // ✅ Obtener mediciones
        $previousMeasurement = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'desc')
            ->first();

        $allMeasurements = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'asc')
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'date' => $m->measured_at->toISOString(),
                    'value' => (float) ($m->data['consumo_m3'] ?? 0)
                ];
            })
            ->toArray();

        $lastValue = $previousMeasurement ? ($previousMeasurement->data['consumo_m3'] ?? null) : null;

        $defaultPeriod = (int) UserSetting::get($user->id, 'default_measurement_period', 30);
        $periodoMedicion = $sensor->group->periodo_medicion ?? $defaultPeriod;
        $diasVencimiento = $sensor->group->dias_vencimiento ?? 5;

        // ✅ URL del siguiente sensor
        $nextSensorUrl = null;
        if ($hasMoreSensors && $nextSensor) {
            $nextSensorUrl = route('measurements.bulk-create', $nextSensor->id);
        }

        Log::info('📊 BULK CREATE', [
            'sensor_actual' => $sensor->id,
            'posicion' => $currentPosition,
            'total' => $totalMarked,
            'siguiente' => $nextSensor ? $nextSensor->id : null,
            'todos' => $allMarkedSensors->pluck('id')->toArray()
        ]);

        $medidor = $sensor;
        $hasMoreMedidors = $hasMoreSensors;
        $nextMedidor = $nextSensor;

        return view('measurements.bulk-create', compact(
            'sensor',
            'medidor',
            'hasMoreMedidors',
            'nextMedidor',
            'previousMeasurement',
            'allMeasurements',
            'lastValue',
            'periodoMedicion',
            'diasVencimiento',
            'totalMarked',
            'currentPosition',
            'hasMoreSensors',
            'nextSensor',
            'nextSensorUrl'
        ));
    }

    /**
     * Mostrar formulario de importación masiva de mediciones
     */
    public function showBulkImportForm()
    {
        return view('measurements.bulk-import');
    }

    /**
     * Mostrar el formulario para seleccionar un sensor (para colaboradores).
     * Vista simplificada que solo muestra los sensores del espacio activo.
     */
    public function inspectorSelectSensor(Request $request)
    {
        $user = auth()->user();

        // ✅ Obtener el espacio activo
        $activeWorkspace = session('active_workspace', $user->id);

        \Log::info('🔍 inspectorSelectSensor', [
            'user_id' => $user->id,
            'active_workspace' => $activeWorkspace,
        ]);

        // ✅ Verificar que NO sea el propietario (redirigir si es propietario)
        if ($activeWorkspace == $user->id) {
            return redirect()->route('measurements.select-sensor')
                ->with('info', 'Eres el propietario. Usa la vista de selección de sensores normal.');
        }

        // ✅ Verificar que el usuario tiene una colaboración activa en este workspace
        // ✅ IMPORTANTE: Verificar que NO esté pausado (is_paused = false)
        $collaboration = \App\Models\WorkspaceCollaborator::where('workspace_id', $activeWorkspace)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('is_paused', false) // ✅ No permitir acceso si está pausado
            ->first();

        if (!$collaboration) {
            // ✅ Verificar si existe pero está pausado para dar mensaje específico
            $pausedCollaboration = \App\Models\WorkspaceCollaborator::where('workspace_id', $activeWorkspace)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where('is_paused', true)
                ->first();

            if ($pausedCollaboration) {
                return redirect('/dashboard')->with('error', 'Tu acceso a este espacio está temporalmente pausado. Contacta al propietario para reanudarlo.');
            }

            return redirect('/dashboard')->with('error', 'No tienes acceso a este espacio.');
        }

        // ✅ Obtener el propietario del workspace
        $owner = \App\Models\User::find($activeWorkspace);
        $ownerName = $owner ? $owner->name : 'Propietario';

        // ✅ Obtener TODOS los sensores del propietario
        $sensorsQuery = \App\Models\Sensor::whereHas('group', function ($query) use ($activeWorkspace) {
            $query->where('user_id', $activeWorkspace);
        })->with(['group', 'group.template']);

        // ✅ FASE 38: Restricción opcional por Ruteo Asignado
        if ($collaboration->has_restricted_access) {
            $sensorsQuery->whereHas('collaborators', function ($q) use ($collaboration) {
                $q->where('workspace_collaborator_id', $collaboration->id);
            });
        }

        $sensors = $sensorsQuery->get();

        // ✅ Evaluar limitantes basados en el PROPIETARIO, no en el colaborador
        $subscriptionService = new \App\Services\Subscription\SubscriptionService($owner);
        $measurableSensorIds = $subscriptionService->getMeasurableSensorIds();

        foreach ($sensors as $sensor) {
            $sensor->is_measurable = in_array($sensor->id, $measurableSensorIds);
        }

        // Medidores utilizables primero
        $sensors = $sensors->sort(function ($a, $b) {
            $measA = $a->is_measurable ? 1 : 0;
            $measB = $b->is_measurable ? 1 : 0;
            if ($measA !== $measB) {
                return $measB <=> $measA;
            }
            return strcasecmp($a->name, $b->name);
        })->values();

        \Log::info('🔍 inspectorSelectSensor resultado', [
            'user_id' => $user->id,
            'active_workspace' => $activeWorkspace,
            'sensors_count' => $sensors->count(),
            'is_paused' => $collaboration->is_paused,
        ]);

        return view('measurements.inspector-select-sensor', compact('sensors', 'ownerName', 'activeWorkspace'));
    }

    /**
     * Crear una nueva medición (para inspector colaborador)
     */
    public function inspectorCreate(Sensor $sensor)
    {
        $user = auth()->user();
        $activeWorkspace = session('active_workspace', $user->id);

        // ✅ Verificar que el sensor pertenece al workspace activo
        if ($sensor->group->user_id != $activeWorkspace) {
            abort(403, 'No tienes permiso para acceder a este sensor.');
        }

        // ✅ Verificar permisos de colaboración
        $collaboration = null;
        if (!$user->hasRole('admin') && !($sensor->group && $sensor->group->user_id === $user->id)) {
            $collaboration = \App\Models\WorkspaceCollaborator::where('workspace_id', $activeWorkspace)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereIn('role', ['inspector', 'admin'])
                ->first();

            if (!$collaboration) {
                abort(403, 'No tienes permiso para tomar mediciones en este sensor.');
            }
        }

        // ✅ Fase 38: Validar que el inspector pueda acceder a este sensor si está restringido
        if ($collaboration && $collaboration->has_restricted_access) {
            $isAssigned = \DB::table('collaborator_sensor')
                ->where('workspace_collaborator_id', $collaboration->id)
                ->where('sensor_id', $sensor->id)
                ->exists();

            if (!$isAssigned) {
                abort(403, 'Bloqueo Activo: No tienes este sensor asignado en tu cuadrilla/ruta.');
            }
        }

        // ✅ Obtener propietario
        $owner = \App\Models\User::find($activeWorkspace);
        $ownerName = $owner ? $owner->name : 'Propietario';

        // ✅ Obtener medición anterior
        $previousMeasurement = Measurement::where('sensor_id', $sensor->id)
            ->orderBy('measured_at', 'desc')
            ->first();

        // ✅ Encontrar el campo principal de la plantilla
        $mainField = 'valor';
        $template = $sensor->group->template ?? null;
        if ($template && isset($template->schema['campos'])) {
            foreach ($template->schema['campos'] as $campo) {
                if ($campo['tipo'] === 'numero' && ($campo['requerido'] ?? false)) {
                    $mainField = $campo['nombre'];
                    break;
                }
            }
        }

        // ✅ Obtener el valor de la última medición
        $lastValue = null;
        if ($previousMeasurement) {
            $lastValue = $previousMeasurement->data[$mainField] ?? null;
        }

        // ✅ Configuraciones
        $defaultPeriod = (int) \App\Models\UserSetting::get($user->id, 'default_measurement_period', 30);

        // ✅ Mediciones individuales del inspector NO deben enlazar con secuencia masiva en cola
        $hasMoreSensors = false;
        $totalMarked = 1;
        $currentPosition = 1;

        return view('measurements.inspector-create', compact(
            'sensor',
            'previousMeasurement',
            'defaultPeriod',
            'hasMoreSensors',
            'totalMarked',
            'currentPosition',
            'ownerName',
            'mainField',
            'lastValue'
        ));
    }
}