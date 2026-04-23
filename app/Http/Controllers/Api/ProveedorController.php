<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProveedorController extends Controller
{
    public function index()
    {
        return response()->json(['ok' => true, 'data' => DB::table('Proveedor')->orderBy('nombre')->get()]);
    }

    public function store(Request $request)
    {
        $id = DB::table('Proveedor')->insertGetId([
            'nombre'    => $request->input('nombre'),
            'empresa'   => $request->input('empresa', ''),
            'telefono'  => $request->input('telefono', ''),
            'correo'    => $request->input('correo', ''),
            'direccion' => $request->input('direccion', ''),
            'nit'       => $request->input('nit', ''),
            'contacto'  => $request->input('contacto', $request->input('nombre')),
        ]);
        return response()->json(['ok' => true, 'data' => ['id' => $id]]);
    }

    public function update(Request $request, $id)
    {
        DB::table('Proveedor')->where('id_proveedor', $id)->update([
            'nombre'    => $request->input('nombre'),
            'empresa'   => $request->input('empresa', ''),
            'telefono'  => $request->input('telefono', ''),
            'correo'    => $request->input('correo', ''),
            'direccion' => $request->input('direccion', ''),
            'nit'       => $request->input('nit', ''),
            'contacto'  => $request->input('contacto', $request->input('nombre')),
        ]);
        return response()->json(['ok' => true, 'msg' => 'Proveedor actualizado']);
    }

    public function destroy($id)
    {
        DB::table('Proveedor')->where('id_proveedor', $id)->delete();
        return response()->json(['ok' => true, 'msg' => 'Eliminado']);
    }
}