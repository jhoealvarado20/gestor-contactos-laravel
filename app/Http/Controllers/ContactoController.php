<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactoRequest;
use App\Http\Requests\UpdateContactoRequest;
use App\Models\Contacto;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ContactoController extends Controller
{
    public function index(Request $request): View
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $buscar = trim($request->string('buscar')->toString());

        $contactos = $usuario->contactos()
            ->when($buscar !== '', function (Builder $query) use ($buscar): void {
                $termino = "%{$buscar}%";

                $query->where(function (Builder $query) use ($termino): void {
                    $query->where('nombres', 'like', $termino)
                        ->orWhere('apellidos', 'like', $termino)
                        ->orWhere('dni', 'like', $termino);
                });
            })
            ->with(['telefonos', 'correos'])
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('contactos.index', compact('contactos', 'buscar'));
    }

    public function create(): View
    {
        return view('contactos.create');
    }

    public function store(StoreContactoRequest $request): RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $datos = $request->validated();
        $fotoPath = $this->storePhoto($request->file('foto'));

        try {
            $contacto = DB::transaction(function () use ($usuario, $datos, $fotoPath): Contacto {
                $contacto = $usuario->contactos()->create([
                    'nombres' => $datos['nombres'],
                    'apellidos' => $datos['apellidos'],
                    'dni' => $datos['dni'],
                    'foto' => $fotoPath,
                ]);

                $contacto->telefonos()->createMany(array_map(
                    fn (string $telefono): array => ['telefono' => $telefono],
                    $datos['telefonos'],
                ));
                $contacto->correos()->createMany(array_map(
                    fn (string $correo): array => ['correo' => $correo],
                    $datos['correos'],
                ));

                return $contacto;
            });
        } catch (Throwable $exception) {
            $this->deletePhoto($fotoPath);

            throw $exception;
        }

        return redirect()
            ->route('contactos.show', $contacto)
            ->with('success', 'El contacto se creó correctamente.');
    }

    public function show(Contacto $contacto): View
    {
        abort_if($contacto->user_id !== auth()->id(), 403);

        $contacto->load(['telefonos', 'correos']);

        return view('contactos.show', compact('contacto'));
    }

    public function edit(Contacto $contacto): View
    {
        abort_if($contacto->user_id !== auth()->id(), 403);

        $contacto->load(['telefonos', 'correos']);

        return view('contactos.edit', compact('contacto'));
    }

    public function update(UpdateContactoRequest $request, Contacto $contacto): RedirectResponse
    {
        abort_if($contacto->user_id !== auth()->id(), 403);

        $datos = $request->validated();
        $fotoAnterior = $contacto->foto;
        $fotoNueva = $request->hasFile('foto') ? $this->storePhoto($request->file('foto')) : null;

        try {
            DB::transaction(function () use ($contacto, $datos, $fotoNueva): void {
                $contacto->update([
                    'nombres' => $datos['nombres'],
                    'apellidos' => $datos['apellidos'],
                    'dni' => $datos['dni'],
                    'foto' => $fotoNueva ?? $contacto->foto,
                ]);

                $contacto->telefonos()->delete();
                $contacto->correos()->delete();
                $contacto->telefonos()->createMany(array_map(
                    fn (string $telefono): array => ['telefono' => $telefono],
                    $datos['telefonos'],
                ));
                $contacto->correos()->createMany(array_map(
                    fn (string $correo): array => ['correo' => $correo],
                    $datos['correos'],
                ));
            });
        } catch (Throwable $exception) {
            if ($fotoNueva !== null) {
                $this->deletePhoto($fotoNueva);
            }

            throw $exception;
        }

        if ($fotoNueva !== null) {
            $this->deletePhoto($fotoAnterior);
        }

        return redirect()
            ->route('contactos.show', $contacto)
            ->with('success', 'El contacto se actualizó correctamente.');
    }

    public function destroy(Contacto $contacto): RedirectResponse
    {
        abort_if($contacto->user_id !== auth()->id(), 403);

        $fotoPath = $contacto->foto;

        DB::transaction(function () use ($contacto): void {
            $contacto->delete();
        });
        $this->deletePhoto($fotoPath);

        return redirect()
            ->route('contactos.index')
            ->with('success', 'El contacto se eliminó correctamente.');
    }

    private function storePhoto(UploadedFile $foto): string
    {
        $path = $foto->storeAs('contactos', $foto->hashName(), 'public');

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar la foto del contacto.');
        }

        return $path;
    }

    private function deletePhoto(?string $path): void
    {
        if ($path !== null && Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
            throw new RuntimeException('No se pudo eliminar la foto del contacto.');
        }
    }
}
