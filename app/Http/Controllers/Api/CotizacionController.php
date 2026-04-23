<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CotizacionController extends Controller
{
    public function index()
    {
        $rows = DB::table('Cotizacion')->orderByDesc('id')->limit(100)->get();
        return response()->json(['ok' => true, 'data' => $rows]);
    }

    public function store(Request $request)
    {
        $id = DB::table('Cotizacion')->insertGetId([
            'cliente'  => $request->input('cliente', ''),
            'telefono' => $request->input('tel', ''),
            'fecha'    => now(),
            'items'    => json_encode($request->input('items', [])),
            'total'    => $request->input('total', 0),
            'notas'    => $request->input('notas', ''),
        ]);
        return response()->json(['ok' => true, 'data' => ['id' => $id]]);
    }

    public function destroy($id)
    {
        DB::table('Cotizacion')->where('id', $id)->delete();
        return response()->json(['ok' => true, 'msg' => 'Eliminada']);
    }
}