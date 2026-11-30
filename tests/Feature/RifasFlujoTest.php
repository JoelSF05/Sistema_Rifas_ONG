<?php

namespace Tests\Feature;

use App\Mail\RifaAprobadaMail;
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

    public function test_enlace_de_comprobante_es_relativo_al_host_actual(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('comprobantes/pago.png', 'fake image content');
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
}
