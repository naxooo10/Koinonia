<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\UTCDateTime;

class IncidenciaController extends Controller
{
    public function index()
    {
        $db = DB::connection('mongodb');
        $reportes = $db->table('incidencias')->orderBy('estado')->orderByDesc('fecha')->paginate(15);
        $nombres = $db->table('usuarios')->whereIn('_id', $reportes->pluck('usuario_id')->unique()->values()->all())
            ->pluck('nombre', 'id');

        return view('incidencias.index', compact('reportes', 'nombres'));
    }

    public function resolver(string $id): RedirectResponse
    {
        $filtro = DB::connection('mongodb')->table('incidencias')->where('_id', new \MongoDB\BSON\ObjectId($id));
        abort_unless((clone $filtro)->exists(), 404);
        $filtro->where('estado', 'abierta')->update(['estado' => 'resuelta']);

        return redirect('/incidencias')->with('exito', 'El problema quedó marcado como resuelto.');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['detalle' => ['required', 'string', 'min:10', 'max:2000']]);
        DB::connection('mongodb')->table('incidencias')->insert([
            'usuario_id' => (int) $request->user()->getAuthIdentifier(),
            'detalle' => $datos['detalle'],
            'estado' => 'abierta',
            'fecha' => new UTCDateTime(),
        ]);

        return redirect('/perfil')->with('exito', 'Recibimos tu reporte de incidencia.');
    }
}
