<?php

namespace Tests\Feature\Characterization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Basis characterization test.
 *
 * Test di folder ini ditulis SEBELUM refactoring untuk mencatat perilaku sistem
 * apa adanya. Seluruh test harus lulus pada tag `pre-refactor` dan `post-refactor`.
 */
abstract class CharacterizationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        // Hak akses (filament-shield) bukan objek pengujian: izinkan semua aksi.
        Gate::before(fn () => true);
    }

    /**
     * Memanggil method protected (misalnya getData() pada widget) tanpa mengubah kodenya.
     */
    protected function callProtected(object $object, string $method, array $arguments = []): mixed
    {
        return (fn () => $this->{$method}(...$arguments))->call($object);
    }
}
