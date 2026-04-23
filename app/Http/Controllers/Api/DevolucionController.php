<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DevolucionController extends Controller
{
    public function index()
    {
        $rows = DB::table('Devolucion as d')
            ->leftJoin('Venta as v','d.id_venta','=','v.id_venta')
            ->select('d.*')
            ->orderByDesc('d.id')->get();
        return response()->json(['ok'=>true,'data'=>$rows]);
    }

    public function store(Request $request)
    {
        $items = $request->input('items',[]);
        $total = (float)$request->input('total',0);

        // Restaurar stock
        foreach ($items as $it) {
            $hid  = $it['id'] ?? 0;
            $cant = $it['cantidad'] ?? 1;
            if ($hid)
                DB::table('Herramienta')->where('id_herramienta',$hid)->increment('stock',$cant);
        }

        $id = DB::table('Devolucion')->insertGetId([
            'id_venta' => $request->input('ventaId'),
            'fecha'    => now(),
            'motivo'   => $request->input('motivo',''),
            'usuario'  => $request->input('usuario',''),
            'total'    => $total,
            'items'    => json_encode($items),
        ]);

        return response()->json(['ok'=>true,'data'=>['id'=>$id]]);
    }
}