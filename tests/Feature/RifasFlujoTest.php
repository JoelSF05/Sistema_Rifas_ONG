<?php

namespace Tests\Feature;

use App\Mail\RifaAprobadaMail;
use App\Mail\RifaIntegridadAprobadaMail;
use App\Mail\AnuncioSorteoMail;
use App\Mail\DonacionAprobadaMail;
use App\Mail\DonacionRechazadaMail;
use App\Mail\DonativoAprobadoMail;
use App\Models\Administrador;
use App\Models\Donacion;
use App\Models\Donativo;
use App\Models\Rifa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class RifasFlujoTest extends TestCase
{
    use RefreshDatabase;

    public function test_inicio_presenta_la_informacion_del_flyer_y_las_dos_formas_de_apoyar(): void
    {
        $response = $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('ONGD UJ MAYA')
            ->assertSee('Mujeres Transformando Vidas')
            ->assertSee('Chocolatada Navideña')
            ->assertSee('¡Tu apoyo hará posible esta gran chocolatada!')
            ->assertSee('class="event-details"', false)
            ->assertSee('class="event-date"', false)
            ->assertSee('class="event-location"', false)
            ->assertSee('class="event-time"', false)
            ->assertSee('19-12')
            ->assertSee('Rinconada Villasol,')
            ->assertSee('Jicamarca - Anexo 22')
            ->assertSee('22-12')
            ->assertSee('Dirección exacta por confirmar')
            ->assertSee('Arequipa')
            ->assertSee('9:00')
            ->assertSee('Urb. La Virreyna Mza. A Lte. 6 (Av. Cusco)')
            ->assertSee('Cooperativa el valle 2da etapa Campoy - SJL')
            ->assertSee('Leche')
            ->assertSee('images/donaciones/paneton.jpg')
            ->assertSee('images/donaciones/leche.jpg')
            ->assertSee('images/donaciones/chocolate.jpg')
            ->assertSee('images/donaciones/juguetes.jpg')
            ->assertSee('Ropa usable')
            ->assertSee('Artículos usables')
            ->assertSee('¡Tu generosidad hace la diferencia!')
            ->assertSee(route('rifas.create'), false)
            ->assertSee(route('donaciones.create'), false)
            ->assertSee(route('donativos.create'), false)
            ->assertSee('Hacer tu donativo')
            ->assertSee('Panel administrador')
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertDontSee('Yape / Plin')
            ->assertDontSee('944 493 189')
            ->assertDontSee('Margarita Herrera')
            ->assertDontSee('Código QR de Yape o Plin')
            ->assertDontSee('Espacio para QR de pago');

        $html = $response->getContent();
        $supportStart = strpos($html, 'class="home-card support-card"');
        $supportEnd = strpos($html, '</section>', $supportStart);
        $supportSection = substr($html, $supportStart, $supportEnd - $supportStart);

        $this->assertStringContainsString('Participar en las rifas', $supportSection);
        $this->assertStringContainsString('Hacer una donación directa', $supportSection);
    }

    public function test_donacion_directa_guarda_un_registro_separado_con_un_monto_permitido(): void
    {
        Storage::fake('public');

        $this->get(route('donaciones.create'))
            ->assertOk()
            ->assertSee('Volver al inicio')
            ->assertSee('href="'.route('inicio').'"', false)
            ->assertSee('name="monto" value="5"', false)
            ->assertSee('name="monto" value="10"', false)
            ->assertSee('name="monto" value="15"', false)
            ->assertSee('name="monto" value="20"', false)
            ->assertSee('name="monto" value="50"', false)
            ->assertDontSee('name="cantidad"', false)
            ->assertDontSee('944 493 189');

        $this->post(route('donaciones.store'), [
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'monto' => 20,
            'captura' => UploadedFile::fake()->image('yape.png'),
        ])->assertRedirect(route('donaciones.gracias'));

        $this->assertDatabaseHas('donaciones', [
            'correo' => 'ana@example.com',
            'monto' => 20,
            'estado' => Donacion::ESTADO_PENDIENTE,
        ]);
        $this->assertDatabaseCount('rifas', 0);
        $this->assertCount(1, Storage::disk('public')->allFiles('donaciones/comprobantes'));
    }

    public function test_donacion_rechaza_montos_fuera_de_las_opciones(): void
    {
        Storage::fake('public');

        $this->from(route('donaciones.create'))->post(route('donaciones.store'), [
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'monto' => 25,
            'captura' => UploadedFile::fake()->image('yape.png'),
        ])->assertSessionHasErrors('monto');

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_donativo_guarda_foto_pendiente_y_el_admin_puede_validarlo(): void
    {
        Mail::fake();
        Storage::fake('public');

        $this->get(route('donativos.create'))
            ->assertOk()
            ->assertSee('Haz tu donativo')
            ->assertSee('describe brevemente los productos')
            ->assertSee('Primero toma una fotografía clara')
            ->assertDontSee('Código QR', false);

        $this->post(route('donativos.store'), [
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'tipo_producto' => 'Ropa usable',
            'cantidad' => '5 prendas',
            'descripcion' => 'Abrigos y chompas limpias',
            'foto' => UploadedFile::fake()->image('ropa.png'),
        ])->assertRedirect(route('donativos.gracias'));

        $donativo = Donativo::query()->where('correo', 'ana@example.com')->firstOrFail();
        $this->assertSame(Donativo::ESTADO_PENDIENTE, $donativo->estado);
        $this->assertCount(1, Storage::disk('public')->allFiles('donativos/fotos'));

        $this->authenticateAdmin();
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Donativos')
            ->assertSee('Ropa usable')
            ->assertSee('5 prendas');

        $this->post(route('admin.donativos.aprobar', $donativo))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame(Donativo::ESTADO_APROBADA, $donativo->fresh()->estado);
        Mail::assertSent(
            DonativoAprobadoMail::class,
            fn (DonativoAprobadoMail $mail) => $mail->hasTo('ana@example.com')
                && str_contains($mail->render(), '¡Tu donativo fue validado!')
                && str_contains($mail->render(), 'Ropa usable')
                && str_contains($mail->render(), 'Gracias por tu generosidad')
        );
    }

    public function test_panel_admin_muestra_donaciones_y_permite_gestionar_su_estado_y_comprobante(): void
    {
        Mail::fake();
        Storage::fake('public');
        Storage::disk('public')->put('donaciones/comprobantes/pago.png', 'fake image content');
        $this->authenticateAdmin();
        $donacion = Donacion::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'monto' => 20,
            'comprobante_path' => 'donaciones/comprobantes/pago.png',
            'estado' => Donacion::ESTADO_PENDIENTE,
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Donaciones directas')
            ->assertSee('ana@example.com')
            ->assertSee('S/ 20.00')
            ->assertSee('admin-record-table-scroll')
            ->assertSee('admin/donaciones/'.$donacion->id.'/comprobante?', false);

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'admin.donaciones.comprobante',
            now()->addMinutes(10),
            ['donacion' => $donacion]
        );
        $this->get($url)->assertOk();

        $this->post(route('admin.donaciones.aprobar', $donacion))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame(Donacion::ESTADO_APROBADA, $donacion->fresh()->estado);
        Mail::assertSent(
            DonacionAprobadaMail::class,
            fn (DonacionAprobadaMail $mail) => $mail->hasTo('ana@example.com')
                && str_contains($mail->render(), '¡Gracias por tu generosidad!')
                && str_contains($mail->render(), 'S/ 20.00')
        );

        $segundaDonacion = Donacion::query()->create([
            'nombre' => 'Luis Soto',
            'correo' => 'luis@example.com',
            'telefono' => '999111222',
            'dni' => '87654321',
            'monto' => 10,
            'comprobante_path' => 'donaciones/comprobantes/pago.png',
            'estado' => Donacion::ESTADO_PENDIENTE,
        ]);
        $this->post(route('admin.donaciones.rechazar', $segundaDonacion))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame(Donacion::ESTADO_RECHAZADA, $segundaDonacion->fresh()->estado);
        Mail::assertSent(
            DonacionRechazadaMail::class,
            fn (DonacionRechazadaMail $mail) => $mail->hasTo('luis@example.com')
                && str_contains($mail->render(), 'No pudimos validar tu donación')
                && str_contains($mail->render(), 'S/ 10.00')
        );
    }

    public function test_panel_muestra_metricas_separadas_para_rifas_y_donaciones(): void
    {
        $this->authenticateAdmin();

        foreach ([
            ['cantidad' => 2, 'monto_total' => 10, 'estado' => Rifa::ESTADO_PENDIENTE],
            ['cantidad' => 3, 'monto_total' => 15, 'estado' => Rifa::ESTADO_APROBADA],
            ['cantidad' => 4, 'monto_total' => 20, 'estado' => Rifa::ESTADO_RECHAZADA],
        ] as $datos) {
            Rifa::query()->create($datos + [
                'nombre' => 'Ana Pérez',
                'correo' => 'ana@example.com',
                'telefono' => '999111222',
                'dni' => '12345678',
                'comprobante_path' => 'comprobantes/pago.png',
            ]);
        }

        foreach ([
            ['monto' => 20, 'estado' => Donacion::ESTADO_PENDIENTE],
            ['monto' => 10, 'estado' => Donacion::ESTADO_APROBADA],
            ['monto' => 5, 'estado' => Donacion::ESTADO_RECHAZADA],
        ] as $datos) {
            Donacion::query()->create($datos + [
                'nombre' => 'Luis Soto',
                'correo' => 'luis@example.com',
                'telefono' => '999111222',
                'dni' => '87654321',
                'comprobante_path' => 'donaciones/comprobantes/pago.png',
            ]);
        }

        $html = $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ver compras, comprobantes y acciones')
            ->assertSee('Ver donaciones, comprobantes y acciones')
            ->getContent();

        $rifasInicio = strpos($html, 'class="card admin-record-card raffle-records"');
        $rifasFin = strpos($html, '</section>', $rifasInicio);
        $rifasHtml = substr($html, $rifasInicio, $rifasFin - $rifasInicio);
        $donacionesInicio = strpos($html, 'class="card admin-record-card donations-admin-section"');
        $donacionesFin = strpos($html, '</section>', $donacionesInicio);
        $donacionesHtml = substr($html, $donacionesInicio, $donacionesFin - $donacionesInicio);

        $this->assertStringContainsString('<strong>9</strong>', $rifasHtml);
        $this->assertStringContainsString('<strong>2</strong>', $rifasHtml);
        $this->assertStringContainsString('<strong>3</strong>', $rifasHtml);
        $this->assertStringContainsString('S/ 25.00', $rifasHtml);
        $this->assertStringContainsString('S/ 15.00', $rifasHtml);
        $this->assertStringContainsString('<strong>3</strong>', $donacionesHtml);
        $this->assertStringContainsString('<strong>1</strong>', $donacionesHtml);
        $this->assertStringContainsString('S/ 30.00', $donacionesHtml);
        $this->assertStringContainsString('S/ 10.00', $donacionesHtml);
    }

    public function test_compra_se_guarda_pendiente_con_el_monto_correcto(): void
    {
        Storage::fake('public');
        Mail::fake();
        config(['rifas.precio' => 5]);

        $response = $this->post(route('rifas.store'), [
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 3,
            'captura' => UploadedFile::fake()->image('yape.png'),
        ]);

        $response->assertRedirect(route('rifas.gracias'));
        $this->assertDatabaseHas('rifas', [
            'correo' => 'ana@example.com',
            'cantidad' => 3,
            'monto_total' => 15,
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);
        $this->assertCount(1, Storage::disk('public')->allFiles('comprobantes'));
        Mail::assertNothingSent();
    }

    public function test_aprobar_asigna_codigos_unicos_y_envia_correo(): void
    {
        Storage::fake('public');
        Mail::fake();
        $this->authenticateAdmin();
        $rifa = Rifa::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 3,
            'monto_total' => 15,
            'comprobante_path' => 'comprobantes/pago.png',
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);

        $this->post(route('admin.rifas.aprobar', $rifa))
            ->assertRedirect(route('admin.dashboard'));

        $rifa->refresh();
        $this->assertSame(Rifa::ESTADO_APROBADA, $rifa->estado);
        $this->assertCount(3, $rifa->numeros);
        $this->assertCount(3, $rifa->numeros->pluck('numero')->unique());
        $this->assertSame(['0001', '0002', '0003'], $rifa->numeros->pluck('numero')->sort()->values()->all());
        Mail::assertSent(RifaAprobadaMail::class, fn (RifaAprobadaMail $mail) => $mail->hasTo('ana@example.com'));

        $siguienteRifa = Rifa::query()->create([
            'nombre' => 'Luis Soto',
            'correo' => 'luis@example.com',
            'telefono' => '999111222',
            'dni' => '87654321',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/pago-2.png',
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);

        $this->post(route('admin.rifas.aprobar', $siguienteRifa))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame('0004', $siguienteRifa->fresh()->numeros->first()->numero);
    }

    public function test_no_acepta_mas_de_quince_rifas(): void
    {
        Storage::fake('public');

        $this->from(route('rifas.create'))->post(route('rifas.store'), [
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 16,
            'captura' => UploadedFile::fake()->image('yape.png'),
        ])->assertSessionHasErrors('cantidad');

        $this->assertDatabaseCount('rifas', 0);
    }

    public function test_nombre_telefono_y_dni_rechazan_formatos_invalidos(): void
    {
        Storage::fake('public');

        $casos = [
            ['campo' => 'nombre', 'valor' => 'Ana Pérez2'],
            ['campo' => 'telefono', 'valor' => '999ABC222'],
            ['campo' => 'telefono', 'valor' => '9991112223'],
            ['campo' => 'dni', 'valor' => '1234567'],
            ['campo' => 'dni', 'valor' => '1234ABCD'],
        ];

        foreach ($casos as $caso) {
            $datos = [
                'nombre' => 'Ana Pérez',
                'correo' => 'ana@example.com',
                'telefono' => '999111222',
                'dni' => '12345678',
                'cantidad' => 1,
                'captura' => UploadedFile::fake()->image('yape.png'),
            ];
            $campo = $caso['campo'];
            $datos[$campo] = $caso['valor'];

            $this->from(route('rifas.create'))
                ->post(route('rifas.store'), $datos)
                ->assertSessionHasErrors($campo);
        }

        $this->assertDatabaseCount('rifas', 0);
    }

    public function test_enlace_de_comprobante_es_relativo_al_host_actual(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('comprobantes/pago.png', 'fake image content');
        $this->authenticateAdmin();
        Rifa::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/pago.png',
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('inicio').'"', false)
            ->assertSee('Volver al inicio')
            ->assertSee('admin/1/comprobante?', false)
            ->assertDontSee('/storage/comprobantes/pago.png');
    }

    public function test_comprobante_se_puede_ver_sin_enlace_simbolico(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('comprobantes/pago.png', 'fake image content');
        $this->authenticateAdmin();
        $rifa = Rifa::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/pago.png',
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'admin.rifas.comprobante',
            now()->addMinutes(10),
            ['rifa' => $rifa]
        );

        $this->get($url)
            ->assertOk();
    }

    public function test_comprobante_rechaza_enlace_firmado_invalido(): void
    {
        $this->authenticateAdmin();
        $rifa = Rifa::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/pago.png',
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);

        $this->get(route('admin.rifas.comprobante', ['rifa' => $rifa]))
            ->assertForbidden();
    }

    public function test_encabezado_muestra_la_identidad_de_uj_maya_con_su_logo(): void
    {
        $this->get(route('rifas.create'))
            ->assertOk()
            ->assertSee('class="purchase-page"', false)
            ->assertSee('Volver al inicio')
            ->assertSee('href="'.route('inicio').'"', false)
            ->assertDontSee('Panel administrador')
            ->assertSee('<strong>Uj Maya</strong>', false)
            ->assertSee('<span>ONGD</span>', false)
            ->assertDontSee('Lumina')
            ->assertSee('Pago por QR')
            ->assertSee('Captura del pago por QR')
            ->assertDontSee('Número de Yape:')
            ->assertDontSee('Pago por Yape');
    }

    public function test_premios_aparecen_debajo_del_formulario_y_pago(): void
    {
        $response = $this->get(route('rifas.create'))->assertOk();
        $response
            ->assertSee('¡Conoce nuestros premios!')
            ->assertSee('Parlante Bluetooth Xiaomi Speaker Essential 5W')
            ->assertSee('Libro Los juegos de los dioses, de Abigail Owen')
            ->assertSee('Espejo de maquillaje con luz LED')
            ->assertDontSee('Champagne')
            ->assertDontSee('Vino')
            ->assertSee('Y muchos premios más')
            ->assertSee('Sorteo navideño')
            ->assertDontSee('Edición navideña');

        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'class="prizes-section"'), strpos($html, 'class="purchase-grid"'));
    }

    public function test_pantalla_de_gracias_agradece_y_explica_el_envio_tras_validacion(): void
    {
        $this->get(route('rifas.gracias'))
            ->assertOk()
            ->assertSee('Volver al inicio')
            ->assertSee('href="'.route('inicio').'"', false)
            ->assertSee('¡Gracias por comprar tus rifas!')
            ->assertSee('niños y niñas disfruten de una chocolatada esta Navidad')
            ->assertSee('Cuando tu pago sea validado, te enviaremos a tu correo los números de tus rifas.');
    }

    public function test_correo_de_compra_validada_se_puede_reenviar(): void
    {
        Mail::fake();
        $this->authenticateAdmin();
        $rifa = Rifa::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/pago.png',
            'estado' => Rifa::ESTADO_APROBADA,
        ]);
        $rifa->numeros()->create(['numero' => '0001']);

        $this->post(route('admin.rifas.reenviar-correo', $rifa))
            ->assertRedirect(route('admin.dashboard'));

        Mail::assertSent(RifaAprobadaMail::class, fn (RifaAprobadaMail $mail) => $mail->hasTo('ana@example.com'));
    }

    public function test_admin_anuncia_sorteo_solo_a_participantes_de_rifas_validadas(): void
    {
        Mail::fake();
        $this->authenticateAdmin();

        Rifa::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/ana.png',
            'estado' => Rifa::ESTADO_APROBADA,
        ]);
        Rifa::query()->create([
            'nombre' => 'Luis Soto',
            'correo' => 'luis@example.com',
            'telefono' => '999111333',
            'dni' => '87654321',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/luis.png',
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);
        Rifa::query()->create([
            'nombre' => 'Ana Pérez duplicada',
            'correo' => 'ANA@example.com',
            'telefono' => '999111444',
            'dni' => '11223344',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/ana-2.png',
            'estado' => Rifa::ESTADO_APROBADA,
        ]);
        Donacion::query()->create([
            'nombre' => 'Donante directo',
            'correo' => 'donante@example.com',
            'telefono' => '999111555',
            'dni' => '99887766',
            'monto' => 20,
            'comprobante_path' => 'donaciones/donante.png',
            'estado' => Donacion::ESTADO_APROBADA,
        ]);

        $this->post(route('admin.rifas.anunciar-sorteo'), [
            'fecha_sorteo' => '2026-12-25',
            'hora_sorteo' => '6:30',
            'meridiano_sorteo' => 'PM',
            'enlace_facebook' => 'https://www.facebook.com/evento-rifa',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('estado');

        Mail::assertSentCount(1);
        Mail::assertSent(AnuncioSorteoMail::class, function (AnuncioSorteoMail $mail): bool {
            return $mail->hasTo('ana@example.com')
                && $mail->fechaSorteo === '2026-12-25'
                && $mail->horaSorteo === '6:30'
                && $mail->meridianoSorteo === 'PM'
                && $mail->enlaceFacebook === 'https://www.facebook.com/evento-rifa';
        });
        Mail::assertNotSent(AnuncioSorteoMail::class, fn (AnuncioSorteoMail $mail): bool =>
            $mail->hasTo('luis@example.com') || $mail->hasTo('donante@example.com')
        );
    }

    public function test_admin_puede_enviar_sorteo_a_un_correo_de_prueba(): void
    {
        Mail::fake();
        $this->authenticateAdmin();

        Rifa::query()->create([
            'nombre' => 'Participante real',
            'correo' => 'participante@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/participante.png',
            'estado' => Rifa::ESTADO_APROBADA,
        ]);
        Donacion::query()->create([
            'nombre' => 'Donante directo',
            'correo' => 'donante@example.com',
            'telefono' => '999111333',
            'dni' => '87654321',
            'monto' => 20,
            'comprobante_path' => 'donaciones/donante.png',
            'estado' => Donacion::ESTADO_APROBADA,
        ]);

        $this->post(route('admin.rifas.anunciar-sorteo'), [
            'fecha_sorteo' => '2026-12-25',
            'hora_sorteo' => '6:30',
            'meridiano_sorteo' => 'PM',
            'enlace_facebook' => '',
            'correo_prueba' => 'prueba@example.com',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('estado', 'Correo de prueba enviado a prueba@example.com.');

        Mail::assertSentCount(1);
        Mail::assertSent(AnuncioSorteoMail::class, function (AnuncioSorteoMail $mail): bool {
            return $mail->hasTo('prueba@example.com')
                && $mail->enlaceFacebook === null;
        });
        Mail::assertNotSent(AnuncioSorteoMail::class, fn (AnuncioSorteoMail $mail): bool =>
            $mail->hasTo('participante@example.com') || $mail->hasTo('donante@example.com')
        );
    }

    public function test_numeros_de_rifa_integridad_se_pueden_reenviar(): void
    {
        Mail::fake();
        $this->authenticateAdmin();

        Schema::create('rifas_integridad', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_original')->unique();
            $table->string('nombre');
            $table->string('correo');
            $table->string('telefono');
            $table->string('dni');
            $table->unsignedTinyInteger('cantidad');
            $table->decimal('monto_total', 10, 2);
            $table->string('comprobante_path');
            $table->string('estado');
            $table->timestamps();
        });

        Schema::create('rifas_numeros_integridad', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_original')->unique();
            $table->unsignedBigInteger('rifa_integridad_id');
            $table->string('numero');
            $table->timestamps();
        });

        $rifaId = DB::table('rifas_integridad')->insertGetId([
            'id_original' => 1,
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 2,
            'monto_total' => 10,
            'comprobante_path' => 'comprobantes/origen.png',
            'estado' => Rifa::ESTADO_APROBADA,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rifas_numeros_integridad')->insert([
            [
                'id_original' => 1,
                'rifa_integridad_id' => $rifaId,
                'numero' => '0001',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_original' => 2,
                'rifa_integridad_id' => $rifaId,
                'numero' => '0002',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->post(route('admin.rifas-integridad.reenviar-correo', $rifaId))
            ->assertRedirect(route('admin.dashboard'));

        Mail::assertSent(
            RifaIntegridadAprobadaMail::class,
            fn (RifaIntegridadAprobadaMail $mail) => $mail->hasTo('ana@example.com')
        );

        Schema::dropIfExists('rifas_numeros_integridad');
        Schema::dropIfExists('rifas_integridad');
    }

    public function test_panel_admin_exige_inicio_de_sesion_y_permite_cerrar_sesion(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('name="nombre"', false)
            ->assertSee('name="password"', false)
            ->assertSee('Volver al inicio')
            ->assertSee('href="'.route('inicio').'"', false)
            ->assertDontSee('name="email"', false);

        $admin = Administrador::query()->create([
            'nombre' => 'Admin',
            'password' => 'test-password',
        ]);
        $this->assertNotSame('test-password', $admin->password);

        $this->post(route('admin.login.authenticate'), [
            'nombre' => 'Admin',
            'password' => 'test-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Acceso de demostración');

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_login_admin_rechaza_credenciales_incorrectas(): void
    {
        Administrador::query()->create([
            'nombre' => 'Admin',
            'password' => 'test-password',
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.login.authenticate'), [
                'nombre' => 'Admin',
                'password' => 'incorrecta',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('credentials');

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_acciones_admin_tambien_requieren_autenticacion(): void
    {
        $rifa = Rifa::query()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'cantidad' => 1,
            'monto_total' => 5,
            'comprobante_path' => 'comprobantes/pago.png',
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);

        $this->post(route('admin.rifas.aprobar', $rifa))
            ->assertRedirect(route('admin.login'));

        $signedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'admin.rifas.comprobante',
            now()->addMinutes(10),
            ['rifa' => $rifa]
        );

        $this->get($signedUrl)
            ->assertRedirect(route('admin.login'));

        $this->assertSame(Rifa::ESTADO_PENDIENTE, $rifa->fresh()->estado);
    }

    public function test_login_no_autentica_si_el_administrador_no_existe_en_la_base_de_datos(): void
    {
        $this->from(route('admin.login'))
            ->post(route('admin.login.authenticate'), [
                'nombre' => 'Admin',
                'password' => 'test-password',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('credentials');
    }

    public function test_comando_elimina_donacion_de_prueba_y_reinicia_el_siguiente_id(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('donaciones/comprobantes/prueba.png', 'prueba');

        $donacion = Donacion::query()->create([
            'id' => 3,
            'nombre' => 'Donante de prueba',
            'correo' => 'prueba@example.com',
            'telefono' => '999111222',
            'dni' => '12345678',
            'monto' => 5,
            'comprobante_path' => 'donaciones/comprobantes/prueba.png',
            'estado' => Donacion::ESTADO_PENDIENTE,
        ]);

        $this->artisan('donaciones:limpiar-prueba', [
            'id' => $donacion->id,
            '--reset' => 3,
        ])
            ->assertSuccessful()
            ->expectsOutputToContain('eliminados');

        $this->assertDatabaseMissing('donaciones', ['id' => 3]);
        Storage::disk('public')->assertMissing('donaciones/comprobantes/prueba.png');

        $siguiente = Donacion::query()->create([
            'nombre' => 'Donante siguiente',
            'correo' => 'siguiente@example.com',
            'telefono' => '999111223',
            'dni' => '12345679',
            'monto' => 5,
            'comprobante_path' => 'donaciones/comprobantes/siguiente.png',
            'estado' => Donacion::ESTADO_PENDIENTE,
        ]);

        $this->assertSame(3, $siguiente->id);
    }

    private function authenticateAdmin(): void
    {
        $admin = Administrador::query()->create([
            'nombre' => 'Admin',
            'password' => 'test-password',
        ]);

        $this->withSession(['admin.id' => $admin->id]);
    }
}
