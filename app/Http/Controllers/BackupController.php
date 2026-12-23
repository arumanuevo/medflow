<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SensorGroup;
use App\Models\Sensor;
use App\Models\Measurement;
use Carbon\Carbon;
use Illuminate\Support\Str;

class BackupController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $activeWorkspace = session('active_workspace', $user->id);

        $groups = SensorGroup::where('user_id', $activeWorkspace)
            ->withCount('sensors')
            ->orderBy('name')
            ->get();

        $totalSensors = $groups->sum('sensors_count');

        return view('backup.index', compact('groups', 'totalSensors'));
    }

    public function fetchPhotoUrls(Request $request)
    {
        $request->validate([
            'group_id' => 'required|exists:sensor_groups,id'
        ]);

        $user = $request->user();
        $activeWorkspace = session('active_workspace', $user->id);
        $group = SensorGroup::where('user_id', $activeWorkspace)
            ->where('id', $request->group_id)
            ->firstOrFail();

        $sensorIds = $group->sensors()->pluck('id');

        $measurements = Measurement::whereIn('sensor_id', $sensorIds)
            ->whereNotNull('data->foto')
            ->where('data->foto', '!=', 'Sin Foto')
            ->where('data->foto', '!=', 'Expirada')
            ->select('id', 'sensor_id', 'measured_at', 'data')
            ->with(['sensor:id,name,identifier'])
            ->get();

        $urls = [];
        foreach ($measurements as $m) {
            $data = $m->data;
            if (isset($data['foto'])) {
                $fotoFile = ltrim($data['foto'], '/');
                $localPath = public_path($fotoFile);
                if (file_exists($localPath)) {
                    $fecha = Carbon::parse($m->measured_at)->format('Y-m-d');
                    $sensorName = Str::slug($m->sensor->name ?? 'sensor');

                    // The filename saved in zip
                    $exportName = "{$sensorName}_{$fecha}_v{$m->id}.jpg";

                    $urls[] = [
                        'url' => asset($fotoFile),
                        'filename' => $exportName
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'count' => count($urls),
            'files' => $urls
        ]);
    }

    /**
     * Descarga el respaldo completo del listado de medidores/sensores (de un grupo o de todos)
     * incluyendo columnas base, última lectura y todos los atributos dinámicos (metadata) en Excel o CSV.
     */
    public function exportSensors(Request $request)
    {
        @set_time_limit(300);
        $user = $request->user();
        $activeWorkspace = session('active_workspace', $user->id);

        $groupParam = $request->input('group_id', 'all');
        $format = strtolower((string) $request->input('format', 'xlsx'));
        if (!in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        $groupsQuery = SensorGroup::where('user_id', $activeWorkspace);
        $scopeSlug = 'Todos_los_Grupos';

        if ($groupParam && $groupParam !== 'all') {
            $targetGroup = (clone $groupsQuery)->where('id', (int) $groupParam)->firstOrFail();
            $allowedGroupIds = [$targetGroup->id];
            $scopeSlug = Str::slug($targetGroup->name, '_');
        } else {
            $allowedGroupIds = $groupsQuery->pluck('id')->all();
        }

        $sensors = Sensor::whereIn('group_id', $allowedGroupIds)
            ->with(['group', 'group.template', 'lastMeasurement'])
            ->orderBy('group_id')
            ->orderBy('name')
            ->get();

        // Descubrir todas las claves dinámicas (metadata) excluyendo claves internas y objetos/arrays
        $dynamicKeysSet = [];
        foreach ($sensors as $sensor) {
            $meta = is_array($sensor->metadata) ? $sensor->metadata : [];
            foreach ($meta as $k => $v) {
                if ($k === 'schedule' || is_array($v) || is_object($v)) {
                    continue;
                }
                $dynamicKeysSet[$k] = true;
            }
        }
        $dynamicKeys = array_keys($dynamicKeysSet);
        sort($dynamicKeys, SORT_NATURAL | SORT_FLAG_CASE);

        $baseHeaders = [
            'ID',
            'Nombre',
            'Identificador (KEY)',
            'Grupo',
            'Plantilla',
            'Área Común',
            'Descripción',
            'Latitud',
            'Longitud',
            'Última Lectura',
            'Fecha Última Lectura',
            'Próxima Medición',
            'Token Público',
            'Fecha Creación',
        ];

        $headers = array_merge($baseHeaders, array_map(function ($k) {
            return ucfirst(str_replace('_', ' ', (string) $k));
        }, $dynamicKeys));

        $buildRow = function (Sensor $s) use ($dynamicKeys): array {
            $coords = is_array($s->coordinates) ? $s->coordinates : [];
            $lat = $coords['lat'] ?? ($coords['latitude'] ?? '');
            $lng = $coords['lng'] ?? ($coords['lon'] ?? ($coords['longitude'] ?? ''));

            $lastM = $s->lastMeasurement;
            $lastVal = '';
            $lastDate = '';
            if ($lastM) {
                $mData = is_array($lastM->data) ? $lastM->data : [];
                $lastVal = $mData['valor'] ?? '';
                if ($lastVal === '' && $s->group && $s->group->template && !empty($s->group->template->schema['campos'])) {
                    foreach ($s->group->template->schema['campos'] as $c) {
                        if (($c['tipo'] ?? '') === 'numero' && ($c['requerido'] ?? false) && isset($mData[$c['nombre']])) {
                            $lastVal = $mData[$c['nombre']];
                            break;
                        }
                    }
                }
                $lastDate = $lastM->measured_at ? Carbon::parse($lastM->measured_at)->format('d/m/Y H:i') : '';
            }

            $row = [
                $s->id,
                $s->name ?? '',
                $s->identifier ?? '',
                $s->group->name ?? 'Sin grupo',
                $s->group->template->name ?? ($s->group->template->type ?? ''),
                $s->is_community ? 'Sí' : 'No',
                $s->description ?? '',
                $lat,
                $lng,
                $lastVal,
                $lastDate,
                $s->proxima_medicion ? Carbon::parse($s->proxima_medicion)->format('d/m/Y') : '',
                $s->public_token ?? '',
                $s->created_at ? Carbon::parse($s->created_at)->format('d/m/Y H:i') : '',
            ];

            $meta = is_array($s->metadata) ? $s->metadata : [];
            foreach ($dynamicKeys as $dk) {
                $val = $meta[$dk] ?? '';
                $row[] = (is_scalar($val) ? (string) $val : '');
            }

            return $row;
        };

        $timestamp = date('Ymd_His');

        // Exportación en Excel (.xlsx) si se solicitó y PhpSpreadsheet está disponible
        if ($format === 'xlsx' && class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Listado de Sensores');

            $colCount = count($headers);
            foreach ($headers as $idx => $h) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue($colLetter . '1', $h);
            }

            $rowNum = 2;
            foreach ($sensors as $sensor) {
                $rowData = $buildRow($sensor);
                foreach ($rowData as $idx => $val) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
                    // Guardar Identificador (KEY) y Token como texto explícito para evitar notación científica en Excel
                    if ($idx === 2 || $idx === 12) {
                        $sheet->setCellValueExplicit($colLetter . $rowNum, (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    } else {
                        $sheet->setCellValue($colLetter . $rowNum, $val);
                    }
                }
                $rowNum++;
            }

            $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
            $sheet->getStyle("A1:{$lastColLetter}1")->getFont()->setBold(true);
            $sheet->getStyle("A1:{$lastColLetter}1")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE9ECEF');

            for ($c = 1; $c <= $colCount; $c++) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $filename = "MedFlow_Sensores_{$scopeSlug}_{$timestamp}.xlsx";

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            $writer->save('php://output');
            exit;
        }

        // Exportación CSV con UTF-8 BOM para apertura directa en Excel
        $filename = "MedFlow_Sensores_{$scopeSlug}_{$timestamp}.csv";

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';');

        foreach ($sensors as $sensor) {
            fputcsv($out, $buildRow($sensor), ';');
        }

        fclose($out);
        exit;
    }
}
