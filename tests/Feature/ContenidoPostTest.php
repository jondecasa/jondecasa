<?php

namespace Tests\Feature;

use App\Models\Posts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContenidoPostTest extends TestCase
{
    use RefreshDatabase;

    private const HTML = "<p>Primer párrafo<br>con salto</p>\n<p><strong>Segundo</strong> <a href=\"/blog\">enlace</a></p>\n<ul>\n<li>Uno</li>\n</ul>";

    public function test_al_editar_una_entrada_se_conserva_el_html_del_editor(): void
    {
        $post = Posts::create(['titulo' => 'Prueba', 'slug' => 'prueba', 'resumen' => '', 'metaSeo' => '', 'contenido' => '', 'visible' => 'S', 'fechaPublicacion' => now()]);
        $this->actingAs(User::factory()->create());

        $this->put("/posts/{$post->id}", [
            'titulo' => 'Prueba', 'slug' => 'prueba', 'visible' => 'on',
            'resumen' => '<b>Resumen</b>', 'contenido' => self::HTML,
        ])->assertRedirect(route('posts.index'));

        $post->refresh();
        $this->assertSame(self::HTML, $post->contenido);
        // El resto de campos se siguen limpiando.
        $this->assertSame('Resumen', $post->resumen);

        $this->get('/blog/prueba')->assertSee(self::HTML, false);
    }

    public function test_en_los_demas_formularios_el_html_se_quita(): void
    {
        \Illuminate\Support\Facades\Route::post('/prueba-filtro', fn () => request('contenido'))->middleware('web');

        $this->post('/prueba-filtro', ['contenido' => '<script>x</script>hola'])->assertContent('xhola');
    }
}
