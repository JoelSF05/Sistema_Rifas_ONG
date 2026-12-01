<?php

namespace Tests\Feature;

use App\Mail\RifaAprobadaMail;
use App\Models\Administrador;
use App\Models\Rifa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RifasFlujoTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee('href="'.route('rifas.create').'"', false)
            ->assertSee('Volver al formulario')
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

    public function test_encabezado_muestra_las_dos_identidades_junto_a_sus_logos(): void
    {
        $this->get(route('rifas.create'))
            ->assertOk()
            ->assertSee('class="purchase-page"', false)
            ->assertSee('<strong>Lumina</strong>', false)
            ->assertSee('<span>Equipo juvenil</span>', false)
            ->assertSee('<em>de Uj Maya</em>', false)
            ->assertSee('<strong>Uj Maya</strong>', false)
            ->assertSee('<span>ONGD</span>', false)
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

    public function test_panel_admin_exige_inicio_de_sesion_y_permite_cerrar_sesion(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('name="nombre"', false)
            ->assertSee('name="password"', false)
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

    private function authenticateAdmin(): void
    {
        $admin = Administrador::query()->create([
            'nombre' => 'Admin',
            'password' => 'test-password',
        ]);

        $this->withSession(['admin.id' => $admin->id]);
    }
}
