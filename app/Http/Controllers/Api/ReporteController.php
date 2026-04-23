<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    public function dashboard()
    {
        $ventasHoy  = DB::table('Venta')->whereDate('fecha', now()->toDateString())->where(fn($q) => $q->whereNull('estado')->orWhere('estado','!=','anulada'));
        $ventasMes  = DB::table('Venta')->whereYear('fecha', now()->year)->whereMonth('fecha', now()->month)->where(fn($q) => $q->whereNull('estado')->orWhere('estado','!=','anulada'));

        return response()->json(['ok' => true, 'data' => [
            'ventasHoy'   => (float)$ventasHoy->sum('total'),
            'ventasHoyN'  => $ventasHoy->count(),
            'ventasMes'   => (float)$ventasMes->sum('total'),
            'alqActivos'  => DB::table('Alquiler')->where('estado','Activo')->count(),
            'stockBajo'   => DB::table('Herramienta')->whereRaw('stock <= stock_minimo AND stock > 0')->count(),
            'agotado'     => DB::table('Herramienta')->where('stock','<=',0)->count(),
            'clientes'    => DB::table('Cliente')->where('estado','activo')->count(),
        ]]);
    }

    public function graficos(Request $request)
    {
        $tipo  = $request->input('tipo', 'semana'); // dia | semana | mes
        $fecha = $request->input('fecha', now()->toDateString()); // YYYY-MM-DD o YYYY-MM

        // ── Datos del período filtrado ──────────────────────────
        $ventasPeriodo = [];
        $noAnulada = fn($q) => $q->whereNull('estado')->orWhere('estado', '!=', 'anulada');

        if ($tipo === 'dia') {
            // Desglose por hora del día seleccionado
            for ($h = 0; $h < 24; $h++) {
                $total = (float) DB::table('Venta')
                    ->whereDate('fecha', $fecha)
                    ->whereRaw('HOUR(fecha) = ?', [$h])
                    ->where($noAnulada)
                    ->sum('total');
                $ventasPeriodo[] = ['label' => sprintf('%02d:00', $h), 'total' => $total];
            }
        } elseif ($tipo === 'semana') {
            // Últimos 7 días desde la fecha
            for ($i = 6; $i >= 0; $i--) {
                $d     = now()->parse($fecha)->subDays($i)->toDateString();
                $total = (float) DB::table('Venta')
                    ->whereDate('fecha', $d)
                    ->where($noAnulada)
                    ->sum('total');
                $ventasPeriodo[] = ['label' => now()->parse($d)->locale('es')->isoFormat('ddd D'), 'total' => $total];
            }
        } elseif ($tipo === 'mes') {
            // Desglose por día del mes seleccionado (YYYY-MM)
            $year  = substr($fecha, 0, 4);
            $month = strlen($fecha) >= 7 ? substr($fecha, 5, 2) : now()->format('m');
            $dias  = cal_days_in_month(CAL_GREGORIAN, (int)$month, (int)$year);
            for ($d = 1; $d <= $dias; $d++) {
                $f     = sprintf('%s-%s-%02d', $year, $month, $d);
                $total = (float) DB::table('Venta')
                    ->whereDate('fecha', $f)
                    ->where($noAnulada)
                    ->sum('total');
                $ventasPeriodo[] = ['label' => (string)$d, 'total' => $total];
            }
        }

        // ── KPIs del período ─────────────────────────────────────
        $pq = DB::table('Venta')->where($noAnulada);
        if ($tipo === 'dia') {
            $pq->whereDate('fecha', $fecha);
        } elseif ($tipo === 'semana') {
            $inicio = now()->parse($fecha)->subDays(6)->toDateString();
            $pq->whereBetween(DB::raw('DATE(fecha)'), [$inicio, $fecha]);
        } elseif ($tipo === 'mes') {
            $year  = substr($fecha, 0, 4);
            $month = strlen($fecha) >= 7 ? substr($fecha, 5, 2) : now()->format('m');
            $pq->whereYear('fecha', $year)->whereMonth('fecha', $month);
        }
        $periodoTotal  = (float) $pq->sum('total');
        $periodoN      = $pq->count();
        $periodoTicket = $periodoN > 0 ? round($periodoTotal / $periodoN) : 0;

        // ── Top 5 productos del período ──────────────────────────
        $tq = DB::table('Detalle_Venta as dv')
            ->join('Herramienta as h', 'dv.id_herramienta', '=', 'h.id_herramienta')
            ->join('Venta as v', 'dv.id_venta', '=', 'v.id_venta')
            ->select('h.nombre', DB::raw('SUM(dv.cantidad) as cant'))
            ->where(fn($q) => $q->whereNull('v.estado')->orWhere('v.estado', '!=', 'anulada'));
        if ($tipo === 'dia') {
            $tq->whereDate('v.fecha', $fecha);
        } elseif ($tipo === 'semana') {
            $inicio = now()->parse($fecha)->subDays(6)->toDateString();
            $tq->whereBetween(DB::raw('DATE(v.fecha)'), [$inicio, $fecha]);
        } elseif ($tipo === 'mes') {
            $year  = substr($fecha, 0, 4);
            $month = strlen($fecha) >= 7 ? substr($fecha, 5, 2) : now()->format('m');
            $tq->whereYear('v.fecha', $year)->whereMonth('v.fecha', $month);
        }
        $topProductos = $tq->groupBy('h.nombre')->orderByDesc('cant')->limit(5)->get();

        // ── Datos estáticos (no cambian con el filtro) ───────────
        $alquileresPorEstado = DB::table('Alquiler')
            ->select('estado', DB::raw('count(*) as cant'))
            ->groupBy('estado')->get();

        $totalP  = DB::table('Herramienta')->count();
        $agotado = DB::table('Herramienta')->where('stock', '<=', 0)->count();
        $bajo    = DB::table('Herramienta')->whereRaw('stock > 0 AND stock <= stock_minimo')->count();

        $meses = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $meses[] = [
                'mes'     => $m->locale('es')->isoFormat('MMM YY'),
                'ventas'  => (float) DB::table('Venta')->whereYear('fecha',$m->year)->whereMonth('fecha',$m->month)->where($noAnulada)->sum('total'),
                'compras' => (float) DB::table('Compra')->whereYear('fecha',$m->year)->whereMonth('fecha',$m->month)->sum('total'),
            ];
        }

        return response()->json(['ok' => true, 'data' => [
            'ventasPeriodo'      => $ventasPeriodo,
            'periodoTotal'       => $periodoTotal,
            'periodoN'           => $periodoN,
            'periodoTicket'      => $periodoTicket,
            'topProductos'       => $topProductos,
            'alquileresPorEstado'=> $alquileresPorEstado,
            'stock'              => ['ok' => $totalP - $agotado - $bajo, 'bajo' => $bajo, 'agotado' => $agotado],
            'meses'              => $meses,
        ]]);
    }

    public function ventas(Request $request)
    {
        $tipo  = $request->input('tipo', 'mes');
        $fecha = $request->input('fecha', now()->format('Y-m'));

        $query = DB::table('Venta as v')
            ->leftJoin('Cliente as c', 'v.id_cliente', '=', 'c.id_cliente')
            ->select('v.id_venta','v.fecha','c.nombre as cliente','v.metodo_pago','v.total')
            ->where(fn($q) => $q->whereNull('v.estado')->orWhere('v.estado','!=','anulada'));

        if ($tipo === 'dia')       $query->whereDate('v.fecha', $fecha);
        elseif ($tipo === 'mes')   $query->whereYear('v.fecha', substr($fecha,0,4))->whereMonth('v.fecha', substr($fecha,5,2));
        else                       $query->whereYear('v.fecha', $fecha);

        $ventas = $query->orderByDesc('v.fecha')->get();
        $total  = $ventas->sum('total');

        $top = DB::table('Detalle_Venta as dv')
            ->join('Herramienta as h', 'dv.id_herramienta','=','h.id_herramienta')
            ->join('Venta as v', 'dv.id_venta','=','v.id_venta')
            ->select('h.nombre', DB::raw('SUM(dv.cantidad) as total_cant'), DB::raw('SUM(dv.precio*dv.cantidad) as total_val'))
            ->groupBy('h.nombre')->orderByDesc('total_cant')->limit(5)->get();

        return response()->json(['ok' => true, 'data' => [
            'ventas'   => $ventas,
            'total'    => (float)$total,
            'cantidad' => $ventas->count(),
            'top'      => $top,
        ]]);
    }
}