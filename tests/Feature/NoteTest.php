<?php

use App\Models\Note;
use App\Models\User;

/**
 * Header de autenticación simulada (middleware IdentifyUser).
 *
 * @return array<string, string>
 */
function as_user(User $user): array
{
    return ['X-User-Id' => (string) $user->id];
}

it('requiere identificar al usuario', function () {
    $this->postJson('/api/notes', [])->assertUnauthorized();
});

it('crea una nota', function () {
    $user = User::factory()->create();

    $this->withHeaders(as_user($user))
        ->postJson('/api/notes', [
            'title' => 'Terminar proyecto',
            'content' => 'Completar la API',
            'tags' => ['backend'],
        ])
        ->assertCreated()
        ->assertJson([
            'data' => [
                'userId' => $user->id,
                'title' => 'Terminar proyecto',
                'status' => 'pending',
                'tags' => ['backend'],
            ],
        ]);

    expect(Note::count())->toBe(1);
});

it('no crea una nota sin título o contenido', function () {
    $user = User::factory()->create();

    $this->withHeaders(as_user($user))
        ->postJson('/api/notes', ['title' => '', 'content' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'content']);
});

it('rechaza un estado inválido', function () {
    $user = User::factory()->create();

    $this->withHeaders(as_user($user))
        ->postJson('/api/notes', [
            'title' => 'X',
            'content' => 'Y',
            'status' => 'archivada',
        ])
        ->assertJsonValidationErrors(['status']);
});

it('lista las notas y filtra por estado', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->completed()->create();
    Note::factory()->for($user)->pending()->create();

    $this->withHeaders(as_user($user))
        ->getJson('/api/notes?status=completed')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'completed');
});

it('cambia el estado de una nota', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->pending()->create();

    $this->withHeaders(as_user($user))
        ->patchJson("/api/notes/{$note->id}/status", ['status' => 'in_progress'])
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');
});

it('solo el propietario puede editar o eliminar', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $note = Note::factory()->for($owner)->create();

    $this->withHeaders(as_user($other))
        ->patchJson("/api/notes/{$note->id}", ['title' => 'Hackeado'])
        ->assertForbidden();

    $this->withHeaders(as_user($other))
        ->deleteJson("/api/notes/{$note->id}")
        ->assertForbidden();

    $this->withHeaders(as_user($owner))
        ->deleteJson("/api/notes/{$note->id}")
        ->assertNoContent();

    expect(Note::count())->toBe(0);
});

it('recorre el flujo de uso completo', function () {
    $user = User::factory()->create();

    $id = $this->withHeaders(as_user($user))
        ->postJson('/api/notes', ['title' => 'Tarea', 'content' => 'Hacer algo'])
        ->json('data.id');

    $this->withHeaders(as_user($user))
        ->patchJson("/api/notes/{$id}/status", ['status' => 'in_progress'])
        ->assertJsonPath('data.status', 'in_progress');

    $this->withHeaders(as_user($user))
        ->patchJson("/api/notes/{$id}/status", ['status' => 'completed'])
        ->assertJsonPath('data.status', 'completed');

    $this->withHeaders(as_user($user))
        ->getJson('/api/notes?status=completed')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $id);
});
