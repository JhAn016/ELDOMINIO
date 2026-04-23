<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlquilerController extends Controller
{
    public function index()
    {
        $alqs = DB::table('Alquiler as a')
            ->leftJoin('Cliente as c', 'a.id_cliente', '=', 'c.id_cliente')
            ->select('a.*', 'c.nombre as cli_nom', 'c.telefono as cli_tel')
            ->orderByDesc('a.id_alquiler')->limit(200)->get();

        $result = $alqs->map(function($a) {
            $detalles = DB::table('Detalle_Alquiler as da')
                ->leftJoin('Herramienta as h', 'da.id_herramienta', '=', 'h.id_herramienta')
                ->select('da.*', 'h.nombre as prod_nom')
                ->where('da.id_alquiler', $a->id_alquiler)->get();
            return [
                'id_alquiler' => $a->id_alquiler,
                'cliente'     => $a->cli_nom ?? $a->cliente_nom ?? '',
                'cedula'      => $a->cedula ?? '',
                'tel'         => $a->cli_tel ?? $a->telefono ?? '',
                'ini'         => $a->fecha_inicio,
                'fin'         => $a->fecha_final,
                'estado'      => $this->calcularEstado($a),
                'total'       => (float)$a->total,
                'notas'       => $a->observaciones ?? '',
                'items'       => $detalles->map(fn($d) => [
                    'prodId'  => $d->id_herramienta,
                    'prodNom' => $d->prod_nom,
                    'cant'    => (int)$d->cantidad,
                    'pd'      => (float)$d->precio_dia,
                ]),
            ];
        });
        return response()->json(['ok' => true, 'data' => $result]);
    }

    public function store(Request $request)
    {
        $items = $request->input('items', []);
        $cliId = $request->input('cliId');
        if (!$cliId) {
            $cliId = DB::table('Cliente')->insertGetId([
                'nombre'   => $request->input('cliente', ''),
                'telefono' => $request->input('tel', ''),
                'documento'=> $request->input('cedula', ''),
                'estado'   => 'activo',
            ]);
        }
        $aid = DB::table('Alquiler')->insertGetId([
            'fecha_inicio'  => $request->input('ini'),
            'fecha_final'   => $request->input('fin'),
            'estado'        => 'Activo',
            'total'         => $request->input('total', 0),
            'observaciones' => $request->input('notas', ''),
            'id_usuario'    => $request->input('usuarioId', 1),
            'id_cliente'    => $cliId,
            'cliente_nom'   => $request->input('cliente', ''),
            'cedula'        => $request->input('cedula', ''),
            'telefono'      => $request->input('tel', ''),
        ]);
        foreach ($items as $it) {
            DB::table('Detalle_Alquiler')->insert([
                'id_alquiler'    => $aid,
                'id_herramienta' => $it['prodId'],
                'cantidad'       => $it['cant'],
                'precio_dia'     => $it['pd'],
            ]);
            DB::table('Herramienta')->where('id_herramienta', $it['prodId'])->decrement('stock', $it['cant']);
        }
        return response()->json(['ok' => true, 'data' => ['id' => $aid]]);
    }

    public function devolver(Request $request, $id)
    {
        $items = DB::table('Detalle_Alquiler')->where('id_alquiler', $id)->get();
        foreach ($items as $it)
            DB::table('Herramienta')->where('id_herramienta', $it->id_herramienta)->increment('stock', $it->cantidad);
        DB::table('Alquiler')->where('id_alquiler', $id)->update(['estado' => 'Devuelto']);
        return response()->json(['ok' => true, 'msg' => 'Devolución registrada']);
    }

    public function prorroga(Request $request, $id)
    {
        DB::table('Alquiler')->where('id_alquiler', $id)->update([
            'fecha_final' => $request->input('nuevaFecha'),
            'estado'      => 'Activo',
        ]);
        return response()->json(['ok' => true, 'msg' => 'Alquiler prorrogado']);
    }
    private function calcularEstado($alquiler)
{
    if ($alquiler->estado === 'Devuelto') return 'Devuelto';
    if ($alquiler->estado === 'Activo') {
        $fin = $alquiler->fecha_final;
        if ($fin && now()->toDateString() > $fin) return 'En mora';
        return 'En curso';
    }
    return $alquiler->estado ?? 'En curso';
}
public function cambiarEstado(Request $request, $id)
{
    $estado = $request->input('estado');
    $estadosBD = [
        'En curso' => 'Activo',
        'Devuelto' => 'Devuelto',
        'En mora'  => 'Vencido',
    ];
    $estadoBD = $estadosBD[$estado] ?? 'Activo';
    DB::table('Alquiler')->where('id_alquiler', $id)->update(['estado' => $estadoBD]);
    return response()->json(['ok' => true, 'msg' => 'Estado actualizado']);
}
}
