<?php

namespace Tests\Feature;

use App\Mail\LoteriaCodigosMail;
use App\Models\LoteriaCodigo;
use App\Models\LoteriaPedido;
use App\Services\Loteria\HistoricoLoteria;
use App\Services\Loteria\PasarelaStripe;
use Database\Seeders\PostLoteriaNavidadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoteriaTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETO = 'whsec_prueba';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'loteria.venta_activa' => true,
            'loteria.precio_centimos' => 500,
            'services.stripe.secret' => 'sk_test_prueba',
            'services.stripe.webhook_secret' => self::SECRETO,
        ]);
        Mail::fake();
    }

    public function test_el_post_sin_cabecera_se_puede_editar(): void
    {
        $this->seed(PostLoteriaNavidadSeeder::class);
        $post = \App\Models\Posts::where('slug', 'numeros-loteria-navidad')->firstOrFail();

        $this->actingAs(\App\Models\User::factory()->create())
            ->get(route('posts.edit', $post->id))
            ->assertOk()
            ->assertSee('numeros-loteria-navidad');
    }

    public function test_al_editar_un_post_se_guarda_la_imagen_de_cabecera(): void
    {
        $publico = sys_get_temp_dir().'/jondecasa-'.Str::random(8);
        $this->app->usePublicPath($publico);
        config(['services.tinify.key' => null]);
        $this->seed(PostLoteriaNavidadSeeder::class);
        $post = \App\Models\Posts::where('slug', 'numeros-loteria-navidad')->firstOrFail();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs(\App\Models\User::factory()->create())
            ->put(route('posts.update', $post->id), [
                'titulo' => $post->titulo,
                'slug' => $post->slug,
                'contenido' => '<p>Texto</p>',
                'altText' => 'Bombo',
                'header' => \Illuminate\Http\UploadedFile::fake()->createWithContent("Foto d'un bombo.png", $png),
            ])->assertSessionHasNoErrors()->assertRedirect(route('posts.index'));

        $header = $post->fresh()->header;
        $this->assertSame('Bombo', $header->altText);
        $this->assertStringEndsWith('_foto-dun-bombo.png', $header->ruta);
        $this->assertFileExists($publico.'/img/posts/'.$header->ruta);

        \Illuminate\Support\Facades\File::deleteDirectory($publico);
    }

    public function test_la_ruta_del_panel_de_un_post_lleva_al_blog(): void
    {
        $this->seed(PostLoteriaNavidadSeeder::class);
        $post = \App\Models\Posts::where('slug', 'numeros-loteria-navidad')->firstOrFail();
        $this->actingAs(\App\Models\User::factory()->create());

        foreach ([$post->id, $post->slug] as $clave) {
            $this->get('/posts/'.$clave)->assertRedirect('/blog/numeros-loteria-navidad');
        }
        $this->get('/posts/no-existe')->assertNotFound();
    }

    private function pedido(array $extra = []): LoteriaPedido
    {
        return LoteriaPedido::create($extra + [
            'token' => (string) Str::uuid(),
            'stripe_session_id' => 'cs_test_1',
            'importe_centimos' => 500,
            'moneda' => 'eur',
            'estado' => 'pendiente',
        ]);
    }

    private function webhook(string $tipo, array $objeto, string $secreto = self::SECRETO)
    {
        $cuerpo = json_encode([
            'id' => 'evt_1',
            'object' => 'event',
            'type' => $tipo,
            'data' => ['object' => $objeto],
        ]);
        $marca = time();
        $firma = 't='.$marca.',v1='.hash_hmac('sha256', $marca.'.'.$cuerpo, $secreto);

        return $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $firma,
            'CONTENT_TYPE' => 'application/json',
        ], $cuerpo);
    }

    private function sesionPagada(int $importe = 500): array
    {
        return [
            'id' => 'cs_test_1',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => $importe,
            'currency' => 'eur',
            'payment_intent' => 'pi_1',
            'customer_details' => ['email' => 'comprador@example.com'],
        ];
    }

    private function historico(): void
    {
        $this->app->instance(HistoricoLoteria::class, new class implements HistoricoLoteria {
            public function disponible(): bool
            {
                return true;
            }

            public function periodo(): ?array
            {
                return [1990, 2015];
            }

            public function premios(): iterable
            {
                return [
                    ['anio' => 2001, 'premio' => 'Gordo', 'numero' => '12345'],
                    ['anio' => 1990, 'premio' => '2º', 'numero' => '12345'],
                    ['anio' => 2010, 'premio' => 'Gordo', 'numero' => '00045'],
                    ['anio' => 2015, 'premio' => '3º', 'numero' => '99995'],
                ];
            }
        });
    }

    public function test_el_post_muestra_el_consultor_y_la_compra()
    {
        $this->seed(PostLoteriaNavidadSeeder::class);

        $this->get('/blog/numeros-loteria-navidad')
            ->assertOk()
            ->assertSee(route('loteria.consultar.enviar'), false)
            ->assertSee(route('loteria.comprar'), false);
    }

    public function test_comprar_crea_el_pedido_y_redirige_a_stripe()
    {
        $this->mock(PasarelaStripe::class)->shouldReceive('crearSesion')->once()
            ->andReturn((object) ['id' => 'cs_test_9', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_9']);

        $this->post('/loteria/comprar', ['acepto' => '1'])
            ->assertStatus(303)
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_9');

        $this->assertDatabaseHas('loteria_pedidos', ['stripe_session_id' => 'cs_test_9', 'estado' => 'pendiente']);
        $this->assertSame(0, LoteriaCodigo::count());
    }

    public function test_no_se_vende_sin_aceptar_ni_con_clave_real_sin_historico()
    {
        $this->post('/loteria/comprar')->assertSessionHasErrors('acepto');

        config(['services.stripe.secret' => 'sk_live_x']);
        $this->post('/loteria/comprar', ['acepto' => '1'])->assertSessionHasErrors('compra');

        $this->assertSame(0, LoteriaPedido::count());
    }

    public function test_en_produccion_no_se_vende_con_claves_de_prueba()
    {
        $this->app['env'] = 'production';

        $this->assertFalse(\App\Http\Controllers\LoteriaController::ventaDisponible());
    }

    public function test_el_webhook_entrega_cinco_codigos_una_sola_vez()
    {
        $this->pedido();

        $this->webhook('checkout.session.completed', $this->sesionPagada())->assertOk();
        $this->webhook('checkout.session.completed', $this->sesionPagada())->assertOk();

        $this->assertSame(5, LoteriaCodigo::count());
        $this->assertSame('pagado', LoteriaPedido::first()->estado);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', LoteriaCodigo::first()->codigo);
        Mail::assertSent(LoteriaCodigosMail::class, 1);
        // La ley exige confirmar por escrito la renuncia al desistimiento.
        $this->assertStringContainsString(
            'pierdes el derecho de desistimiento',
            (new LoteriaCodigosMail(LoteriaPedido::first()))->render()
        );
    }

    public function test_el_comando_de_prueba_genera_codigos_y_manda_el_correo()
    {
        $this->artisan('loteria:prueba', ['email' => 'prueba@example.com'])->assertExitCode(0);

        $this->assertSame(3, LoteriaCodigo::count());
        $this->assertSame('pagado', LoteriaPedido::first()->estado);
        $this->assertSame(0, LoteriaPedido::first()->importe_centimos);
        Mail::assertSent(LoteriaCodigosMail::class, fn ($correo) => $correo->hasTo('prueba@example.com'));
    }

    public function test_el_comando_de_prueba_exige_un_correo()
    {
        config(['loteria.email_prueba' => null]);

        $this->artisan('loteria:prueba')->assertExitCode(1);

        $this->assertSame(0, LoteriaPedido::count());
    }

    public function test_el_webhook_rechaza_firmas_e_importes_incorrectos()
    {
        $this->pedido();

        $this->webhook('checkout.session.completed', $this->sesionPagada(), 'whsec_otro')->assertStatus(400);
        $this->webhook('checkout.session.completed', $this->sesionPagada(1))->assertOk();

        $this->assertSame(0, LoteriaCodigo::count());
    }

    public function test_la_pagina_del_pedido_muestra_los_codigos()
    {
        $pedido = $this->pedido();
        $this->webhook('checkout.session.completed', $this->sesionPagada());

        $this->get('/loteria/pedido/'.$pedido->token)
            ->assertOk()
            ->assertSee(LoteriaCodigo::first()->codigo)
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_sin_historico_el_codigo_no_se_gasta()
    {
        $codigo = $this->pedido(['estado' => 'pagado'])->codigos()->create(['codigo' => 'ABCD-EFGH-JKLM']);

        $this->post('/loteria/consultar', ['codigo' => $codigo->codigo, 'numero' => '12345'])
            ->assertSessionHasErrors('codigo');

        $this->assertNull($codigo->fresh()->numero_consultado);
    }

    public function test_cada_codigo_sirve_para_un_solo_numero()
    {
        $this->historico();
        $codigo = $this->pedido(['estado' => 'pagado'])->codigos()->create(['codigo' => 'ABCD-EFGH-JKLM']);

        $this->post('/loteria/consultar', ['codigo' => 'abcdefghjklm', 'numero' => '12345'])
            ->assertOk()->assertSee('Histórico de 1990 a 2015')->assertSee('2001');
        $this->post('/loteria/consultar', ['codigo' => $codigo->codigo, 'numero' => '12345'])->assertOk();
        $this->get('/loteria/pedido/'.$codigo->pedido->token)->assertSee('Ver el 12345');
        $this->post('/loteria/consultar', ['codigo' => $codigo->codigo, 'numero' => '54321'])
            ->assertSessionHasErrors('codigo');

        $this->assertSame('12345', $codigo->fresh()->numero_consultado);
    }

    public function test_cuenta_apariciones_y_terminaciones()
    {
        $this->historico();
        $r = \App\Services\Loteria\EstadisticasNumero::calcular('12345', app(HistoricoLoteria::class)->premios());

        $this->assertSame([2001, 1990], array_column($r['apariciones'], 'anio'));
        $this->assertSame(['5', '45', '345', '2345'], array_column($r['terminaciones'], 'terminacion'));
        $this->assertSame([2, 2, 1, 1], array_column($r['terminaciones'], 'gordo'));
        $this->assertSame([4, 3, 2, 2], array_column($r['terminaciones'], 'total'));
        $this->assertSame(2010, $r['terminaciones'][0]['gordo_ultimo']);
    }

    public function test_resume_el_numero_sorteo_a_sorteo()
    {
        $premios = [
            ['anio' => 2003, 'premio' => 'Gordo', 'numero' => '42473', 'dinero' => 2000000],
            ['anio' => 2003, 'premio' => 'Pedrea, centena o terminación', 'numero' => '65900', 'dinero' => 1000],
            ['anio' => 2022, 'premio' => 'Gordo', 'numero' => '05490', 'dinero' => 4000000],
            ['anio' => 2022, 'premio' => 'Pedrea, centena o terminación', 'numero' => '99000', 'dinero' => 1000],
            ['anio' => 2023, 'premio' => 'Pedrea, centena o terminación', 'numero' => '70000', 'dinero' => 1000],
            ['anio' => 2023, 'premio' => 'Gordo', 'numero' => '88000', 'dinero' => 4000000],
        ];
        $r = \App\Services\Loteria\EstadisticasNumero::calcular('70000', $premios);

        // En 2003 el bombo llegaba a 65.999; en 2022 solo reintegro y en 2023, pedrea y reintegro.
        $this->assertSame(['fuera', 'reintegro', 'premio'], array_column($r['sorteos'], 'tipo'));
        $this->assertSame(2, $r['jugados']);
        $this->assertSame(2, $r['reintegros']);
        $this->assertSame(40, $r['gastado']);
        $this->assertSame(140, $r['ganado']);
        $this->assertSame(0, $r['principales']);

        // Acaba en 0 como el Gordo de 2022; el propio Gordo no cobra además el reintegro.
        $gordo = \App\Services\Loteria\EstadisticasNumero::calcular('05490', $premios);
        $this->assertSame(400000 + 20, $gordo['ganado']);
        $this->assertSame(1, $gordo['reintegros']);
        $this->assertSame(1, $gordo['principales']);
    }

    public function test_lee_el_historico_de_la_tabla()
    {
        $historico = app(HistoricoLoteria::class);
        $this->assertFalse($historico->disponible());

        $filas = [
            ['05490', 4000000], ['04074', 1250000], ['45250', 500000], ['25296', 200000],
            ['24492', 60000], ['05489', 20000], ['11111', 1000], ['11111', 1000],
            // Basura de la importación
            ['4074', 0], ['22ded', 0],
        ];
        foreach ($filas as [$numero, $dinero]) {
            \DB::table('loteria')->insert(['numero' => $numero, 'dinero' => $dinero, 'puesto' => '', 'anio' => 2022]);
        }

        $this->assertTrue($historico->disponible());
        $this->assertSame([2022, 2022], $historico->periodo());
        $premios = collect($historico->premios())->pluck('premio', 'numero');

        $this->assertCount(7, $premios);
        $this->assertCount(7, iterator_to_array($historico->premios(), false));
        $this->assertSame('Gordo', $premios['05490']);
        $this->assertSame('5.º premio', $premios['24492']);
        $this->assertSame('Aproximación', $premios['05489']);
        $this->assertSame('Pedrea, centena o terminación', $premios['11111']);
        // Dos premios en el mismo año se suman.
        $this->assertSame(2000, collect($historico->premios())->firstWhere('numero', '11111')['dinero']);

        $codigo = $this->pedido(['estado' => 'pagado'])->codigos()->create(['codigo' => 'ABCD-EFGH-JKLM']);
        $this->post('/loteria/consultar', ['codigo' => $codigo->codigo, 'numero' => '05490'])
            ->assertOk()->assertSee('Gordo')->assertSee('400.000 €');
    }

    public function test_un_reembolso_invalida_los_codigos()
    {
        $this->historico();
        $this->pedido();
        $this->webhook('checkout.session.completed', $this->sesionPagada());
        $this->webhook('charge.refunded', ['id' => 'ch_1', 'object' => 'charge', 'refunded' => true, 'payment_intent' => 'pi_1']);

        $this->post('/loteria/consultar', ['codigo' => LoteriaCodigo::first()->codigo, 'numero' => '12345'])
            ->assertSessionHasErrors('codigo');
    }

    public function test_el_panel_lista_los_codigos_con_comprador_y_numero(): void
    {
        $codigos = $this->pedido(['estado' => 'pagado', 'stripe_session_id' => 'prueba_x'])->codigos();
        LoteriaPedido::query()->update(['email' => 'comprador@example.test']);
        $codigos->create(['codigo' => 'ABCD-EFGH-JKLM'])
            ->forceFill(['numero_consultado' => '05490', 'consultado_at' => now()])->save();
        $codigos->create(['codigo' => 'NPQR-STUV-WXYZ']);

        $this->get('/loteria/codigos')->assertRedirect('/login');

        $this->actingAs(\App\Models\User::factory()->create())
            ->get('/loteria/codigos')
            ->assertOk()
            ->assertSee('comprador@example.test')
            ->assertSee('ABCD-EFGH-JKLM')
            ->assertSee('05490')
            ->assertSee('NPQR-STUV-WXYZ')
            ->assertSee('Sin usar');
    }

    public function test_la_calculadora_lleva_etiquetas_y_contenido_para_buscadores(): void
    {
        config(['app.url' => 'https://ejemplo.test']);
        $this->historico();
        $this->seed(PostLoteriaNavidadSeeder::class);

        $this->get('/blog/numeros-loteria-navidad')
            ->assertOk()
            ->assertSee('Histórico 1990-2015</title>', false)
            ->assertSee('<link rel="canonical" href="https://ejemplo.test/blog/numeros-loteria-navidad">', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Preguntas frecuentes')
            ->assertDontSee('Números del Gordo de Navidad')
            ->assertDontSee('acaba más veces el Gordo')
            ->assertDontSee('probabilidad de repetir');

        $this->get('/loteria/consultar')->assertSee('noindex,follow', false);
    }

    public function test_el_sitemap_apunta_a_las_entradas_bajo_blog(): void
    {
        config(['app.url' => 'https://ejemplo.test']);
        $publico = sys_get_temp_dir().'/jondecasa-'.Str::random(8);
        \Illuminate\Support\Facades\File::ensureDirectoryExists($publico);
        $this->app->usePublicPath($publico);
        $this->seed(PostLoteriaNavidadSeeder::class);
        \App\Models\Posts::query()->update(['visible' => 'S']);

        $this->artisan('sitemap:generate')->assertSuccessful();

        $mapa = file_get_contents($publico.'/sitemap.xml');
        $this->assertStringContainsString('<loc>https://ejemplo.test/blog/numeros-loteria-navidad</loc>', $mapa);
        $this->assertStringNotContainsString('<loc>https://ejemplo.test/numeros-loteria-navidad</loc>', $mapa);

        \Illuminate\Support\Facades\File::deleteDirectory($publico);
    }

    public function test_arriba_salen_los_premios_principales_del_ultimo_sorteo(): void
    {
        $this->app->instance(HistoricoLoteria::class, new class implements HistoricoLoteria {
            public function disponible(): bool
            {
                return true;
            }

            public function periodo(): ?array
            {
                return [2025, 2026];
            }

            public function premios(): iterable
            {
                return [
                    ['anio' => 2025, 'premio' => 'Gordo', 'numero' => '79432', 'dinero' => 4000000],
                    ['anio' => 2026, 'premio' => '5.º premio', 'numero' => '94529', 'dinero' => 61000],
                    ['anio' => 2026, 'premio' => '5.º premio', 'numero' => '09445', 'dinero' => 60000],
                    ['anio' => 2026, 'premio' => 'Gordo', 'numero' => '11076', 'dinero' => 4000000],
                    ['anio' => 2026, 'premio' => '2.º premio', 'numero' => '41078', 'dinero' => 1250000],
                ];
            }
        });
        $this->seed(PostLoteriaNavidadSeeder::class);
        $header = new \App\Models\Headers();
        $header->ruta = 'bombo.jpg';
        $header->save();
        \App\Models\Posts::query()->update(['header_id' => $header->id]);

        $this->get('/blog/numeros-loteria-navidad')
            ->assertOk()
            // La imagen solo sirve para compartir: en la página taparía el resto.
            ->assertSee('/img/posts/bombo.jpg">', false)
            ->assertDontSee('class="cabecera-post"', false)
            ->assertSeeInOrder([
                'Lotería de Navidad 2026: premios principales',
                'El Gordo', '400.000 € al décimo', '11076',
                '2.º premio', '125.000 € al décimo', '41078',
                '5.º premios', '6.000 € al décimo', '09445', '94529',
                'Preguntas frecuentes',
            ]);
    }

    public function test_cada_compra_avisa_una_vez_por_telegram(): void
    {
        config(['services.telegram.token' => '123:secreto', 'services.telegram.chat_id' => '42']);
        \Illuminate\Support\Facades\Http::fake(['api.telegram.org/*' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => []])]);
        $this->pedido();

        // Stripe puede repetir el aviso: el mensaje no.
        $this->webhook('checkout.session.completed', $this->sesionPagada())->assertOk();
        $this->webhook('checkout.session.completed', $this->sesionPagada())->assertOk();

        \Illuminate\Support\Facades\Http::assertSentCount(1);
        \Illuminate\Support\Facades\Http::assertSent(fn ($peticion) => $peticion->url() === 'https://api.telegram.org/bot123:secreto/sendMessage'
            && $peticion['chat_id'] === '42'
            && str_contains($peticion['text'], 'Nueva compra de lotería: 5 códigos por 5,00 €')
            && !str_contains($peticion['text'], 'comprador@example.com')
            && !str_contains($peticion['text'], LoteriaCodigo::first()->codigo));
    }

    public function test_si_telegram_falla_la_compra_se_entrega_y_el_token_no_se_registra(): void
    {
        config(['services.telegram.token' => '123:secreto', 'services.telegram.chat_id' => '42']);
        \Illuminate\Support\Facades\Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('Sin respuesta de https://api.telegram.org/bot123:secreto/sendMessage'));
        \Illuminate\Support\Facades\Log::spy();
        $this->pedido();

        $this->webhook('checkout.session.completed', $this->sesionPagada())->assertOk();

        $this->assertSame(5, LoteriaCodigo::count());
        Mail::assertSent(LoteriaCodigosMail::class, 1);
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
            ->withArgs(fn ($texto) => str_contains($texto, 'bot***') && !str_contains($texto, 'secreto'))
            ->once();
    }

    public function test_con_webhook_activo_dice_a_donde_apunta_sin_enseñar_claves(): void
    {
        config(['services.telegram.token' => '123:secreto', 'services.telegram.chat_id' => null]);
        \Illuminate\Support\Facades\Http::fake([
            '*getUpdates' => \Illuminate\Support\Facades\Http::response(['ok' => false, 'description' => 'Conflict: webhook is active'], 409),
            '*getWebhookInfo' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => ['url' => 'https://otra.example/bot/CLAVE-larguisima-de-otra-app-123']]),
        ]);

        $this->artisan('telegram:probar')
            ->expectsOutput('El bot envía sus mensajes a: otra.example/bot/***')
            ->assertExitCode(1);

        // Sin pedirlo, el webhook no se toca.
        \Illuminate\Support\Facades\Http::assertNotSent(fn ($peticion) => str_ends_with($peticion->url(), 'deleteWebhook'));
    }

    public function test_borra_el_webhook_solo_si_se_pide_y_lista_los_chats(): void
    {
        config(['services.telegram.token' => '123:secreto', 'services.telegram.chat_id' => null]);
        \Illuminate\Support\Facades\Http::fake([
            '*deleteWebhook' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => true]),
            '*getUpdates' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => [['message' => ['chat' => ['id' => 42, 'username' => 'jon']]]]]),
        ]);

        $this->artisan('telegram:probar', ['--borrar-webhook' => true])
            ->expectsOutput('Webhook borrado.')
            ->expectsTable(['chat_id', 'Nombre'], [[42, 'jon']])
            ->assertExitCode(0);
    }
}
