<?php

namespace App\Services\Music;

/**
 * Kontrak penyimpanan metadata lagu.
 *
 * Implementasi beta memakai berkas JSON di ./data/music. Implementasi
 * berikutnya (mis. Supabase) cukup mengganti binding kontrak ini tanpa
 * mengubah controller, player, atau format respons.
 */
interface MusicLibrary
{
    /** @return array<int, array<string, mixed>> */
    public function all(): array;

    /** @return array<string, mixed>|null */
    public function find(string $id): ?array;

    /** @param array<string, mixed> $track */
    public function create(array $track): array;

    /** @param array<string, mixed> $attributes */
    public function update(string $id, array $attributes): ?array;

    /** @return array<string, mixed>|null */
    public function delete(string $id): ?array;
}
