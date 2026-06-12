<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Http\Requests\UpdateNoteStatusRequest;
use App\Http\Resources\NoteResource;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoteController extends Controller
{
    /**
     * GET /notes — lista todas las notas. Filtro opcional: ?status=completed
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $notes = Note::query()
            ->status($request->query('status'))
            ->latest()
            ->get();

        return NoteResource::collection($notes);
    }

    /**
     * POST /notes — crea una nota para el usuario actual.
     */
    public function store(StoreNoteRequest $request): JsonResponse
    {
        $note = Note::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return NoteResource::make($note)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /notes/{note} — consulta una nota.
     */
    public function show(Note $note): NoteResource
    {
        return NoteResource::make($note);
    }

    /**
     * PATCH /notes/{note} — edita una nota (solo el propietario).
     */
    public function update(UpdateNoteRequest $request, Note $note): NoteResource
    {
        $this->ensureOwner($request, $note);

        $note->update($request->validated());

        return NoteResource::make($note);
    }

    /**
     * PATCH /notes/{note}/status — cambia el estado (solo el propietario).
     */
    public function updateStatus(UpdateNoteStatusRequest $request, Note $note): NoteResource
    {
        $this->ensureOwner($request, $note);

        $note->update(['status' => $request->validated('status')]);

        return NoteResource::make($note);
    }

    /**
     * DELETE /notes/{note} — elimina una nota (solo el propietario).
     */
    public function destroy(Request $request, Note $note): JsonResponse
    {
        $this->ensureOwner($request, $note);

        $note->delete();

        return response()->json(status: 204);
    }

    /**
     * Regla 2: solo el usuario propietario puede editar o eliminar su nota.
     */
    protected function ensureOwner(Request $request, Note $note): void
    {
        abort_if($note->user_id !== $request->user()->id, 403, 'Esta nota no te pertenece.');
    }
}
