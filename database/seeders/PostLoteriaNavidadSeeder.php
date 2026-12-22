<?php

namespace Database\Seeders;

use App\Models\Posts;
use Illuminate\Database\Seeder;

/**
 * Crea el post del consultor de la Lotería de Navidad como borrador (no visible).
 * php artisan db:seed --class=PostLoteriaNavidadSeeder
 */
class PostLoteriaNavidadSeeder extends Seeder
{
    public function run(): void
    {
        $post = Posts::firstOrNew(['slug' => 'numeros-loteria-navidad']);

        if (!$post->exists) {
            $post->fill([
                'titulo' => '¿Ha salido tu número en la Lotería de Navidad?',
                'metaSeo' => 'lotería de navidad, números premiados, terminaciones',
                'resumen' => 'Consulta cuántas veces ha salido un número y sus terminaciones en el sorteo de Navidad.',
                'contenido' => '<p>Soy de los que hacen números. Antes de elegir décimo, mira qué dice el histórico del sorteo de Navidad sobre el tuyo.</p>',
                'visible' => 'N',
                'fechaPublicacion' => now(),
            ]);
        }

        $post->componente = 'loteria-navidad';
        $post->save();
    }
}
