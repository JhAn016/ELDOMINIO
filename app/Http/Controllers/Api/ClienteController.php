<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClienteController extends Controller
{
    public function index()
    {
        $rows = DB::table('Cliente')->where('estado', '!=', 'eliminado')->orWhereNull('estado')->orderBy('nombre')->get();
        return response()->json(['ok' => true, 'data' => $rows]);
    }

    public function store(Request $request)
    {
        $id = DB::table('Cliente')->insertGetId([
            'nombre'    => $request->input('nombre'),
            'tipo'      => $request->input('tipo', 'Final'),
            'telefono'  => $request->input('telefono', ''),
            'correo'    => $request->input('correo', ''),
            'direccion' => $request->input('direccion', ''),
            'documento' => $request->input('cedula', ''),
            'notas'     => $request->input('notas', ''),
            'estado'    => 'activo',
        ]);
        return response()->json(['ok' => true, 'data' => ['id' => $id]]);
    }

    public function update(Request $request, $id)
    {
        DB::table('Cliente')->where('id_cliente', $id)->update([
            'nombre'    => $request->input('nombre'),
            'tipo'      => $request->input('tipo', 'Final'),
            'telefono'  => $request->input('telefono', ''),
            'correo'    => $request->input('correo', ''),
            'direccion' => $request->input('direccion', ''),
            'documento' => $request->input('cedula', ''),
            'notas'     => $request->input('notas', ''),
        ]);
        return response()->json(['ok' => true, 'msg' => 'Cliente actualizado']);
    }

    public function destroy($id)
    {
        DB::table('Cliente')->where('id_cliente', $id)->update(['estado' => 'eliminado']);
        return response()->json(['ok' => true, 'msg' => 'Cliente eliminado']);
    }
}