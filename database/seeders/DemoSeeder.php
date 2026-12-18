<?php

namespace Database\Seeders;

use App\Actions\Teams\CreateTeam;
use App\Models\User;
use App\Support\Rut;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de demostración (ficticios) que recorren los flujos principales:
 * corredores, propietarios, demandantes, proveedor de servicios, propiedades,
 * publicaciones (incluida una publicada directo por el dueño), mesas de
 * negociación en distintas etapas, un canje cerrado con su transacción y
 * un contrato de arriendo vigente.
 *
 * Usuarios de prueba (contraseña: password):
 *   carla@demo.tucorredor.cl   corredora
 *   diego@demo.tucorredor.cl   corredor
 *   andrea@demo.tucorredor.cl  propietaria
 *   jorge@demo.tucorredor.cl   propietario (publica sin corredor)
 *   valentina@demo.tucorredor.cl demandante
 *
 * Se ejecuta una sola vez: si ya existe la corredora demo, no hace nada.
 */
class DemoSeeder extends Seeder
{
    private CarbonInterface $hoy;

    public function run(): void
    {
        if (DB::table('personas')->where('numero_documento', '16234567')->exists()) {
            $this->command?->info('DemoSeeder: los datos demo ya existen, se omite.');

            return;
        }

        $this->hoy = now()->startOfDay();

        DB::transaction(fn () => $this->sembrar());
    }

    private function sembrar(): void
    {
        // ---------------------------------------------------------------
        // Personas, usuarios y roles
        // ---------------------------------------------------------------
        $carla = $this->persona(16234567, 'Carla', 'Muñoz Rojas', 'carla@demo.tucorredor.cl', '+56 9 8123 4501', '1987-03-14', conUsuario: true);
        $diego = $this->persona(13876543, 'Diego', 'Fuentes Araya', 'diego@demo.tucorredor.cl', '+56 9 7712 3402', '1979-08-02', conUsuario: true);
        $andrea = $this->persona(10987654, 'Andrea', 'Soto Mella', 'andrea@demo.tucorredor.cl', '+56 9 6654 1203', '1972-11-21', conUsuario: true);
        $jorge = $this->persona(9345678, 'Jorge', 'Navarro Pino', 'jorge@demo.tucorredor.cl', '+56 9 5543 2104', '1965-05-30', conUsuario: true);
        $valentina = $this->persona(20123456, 'Valentina', 'Reyes Lagos', 'valentina@demo.tucorredor.cl', '+56 9 4432 1005', '1996-01-09', conUsuario: true);
        $matias = $this->persona(18765432, 'Matías', 'Contreras Vidal', 'matias@demo.tucorredor.cl', '+56 9 3321 9806', '1990-07-17');
        $pedro = $this->persona(11223344, 'Pedro', 'Gálvez Tapia', 'pedro@demo.tucorredor.cl', '+56 9 2210 8707', '1975-09-12');

        $rolCarla = $this->rol($carla, 'Corredor');
        $rolDiego = $this->rol($diego, 'Corredor');
        $rolAndrea = $this->rol($andrea, 'Ofertante');
        $rolJorge = $this->rol($jorge, 'Ofertante');
        $rolValentina = $this->rol($valentina, 'Demandante');
        $rolMatias = $this->rol($matias, 'Demandante');
        $rolPedro = $this->rol($pedro, 'ProveedorServicio');

        // ---------------------------------------------------------------
        // Corredores, cuentas bancarias y zonas
        // ---------------------------------------------------------------
        $this->corredor($carla, $rolCarla, 'Muñoz & Asociados Propiedades', 77123456, plan: 2, comision: 2.00, cuenta: ['banco' => 4, 'numero' => '0-000-71234-5', 'titular' => 'Carla Muñoz Rojas', 'rut' => 16234567]);
        $this->corredor($diego, $rolDiego, 'Fuentes Corretajes', 76543210, plan: 1, comision: 2.50, cuenta: ['banco' => 1, 'numero' => '00-123-45678-09', 'titular' => 'Diego Fuentes Araya', 'rut' => 13876543]);

        $this->zonas($rolCarla, [[13, 3, true], [13, 2, false], [13, 1, false]]);
        $this->zonas($rolDiego, [[5, 6, true], [5, 13, false]]);

        // ---------------------------------------------------------------
        // Propiedades
        // ---------------------------------------------------------------
        $deptoNunoa = $this->propiedad($rolAndrea, 'Departamento', ['comuna' => 3, 'calle' => 'Av. Irarrázaval', 'numero' => '3456', 'depto' => 'Depto 804', 'lat' => -33.45372, 'lng' => -70.59861], '2830-112', 62, 68, 2015,
            ['Dormitorios' => 2, 'Baños' => 2, 'Estacionamientos' => 1, 'Bodegas' => 1, 'Acepta Mascotas' => 'si', 'Piscina' => 'si', 'Amoblado' => 'No']);
        $casaProvidencia = $this->propiedad($rolAndrea, 'Casa', ['comuna' => 2, 'calle' => 'Los Jesuitas', 'numero' => '781', 'depto' => null, 'lat' => -33.43191, 'lng' => -70.60411], '1022-045', 165, 320, 1998,
            ['Dormitorios' => 4, 'Baños' => 3, 'Estacionamientos' => 2, 'Bodegas' => 1, 'Quincho' => 'si', 'Acepta Mascotas' => 'si', 'Amoblado' => 'No']);
        $oficinaProvidencia = $this->propiedad($rolAndrea, 'Oficina', ['comuna' => 2, 'calle' => 'Av. Providencia', 'numero' => '1208', 'depto' => 'Of. 1502', 'lat' => -33.42734, 'lng' => -70.61532], '1015-338', 48, 52, 2010,
            ['Baños' => 1, 'Estacionamientos' => 1, 'Amoblado' => 'Semiamoblado']);
        $deptoVina = $this->propiedad($rolJorge, 'Departamento', ['comuna' => 6, 'calle' => 'Av. San Martín', 'numero' => '575', 'depto' => 'Depto 1203', 'lat' => -33.01693, 'lng' => -71.55212], '4410-077', 55, 60, 2012,
            ['Dormitorios' => 2, 'Baños' => 1, 'Estacionamientos' => 1, 'Acepta Mascotas' => 'no', 'Amoblado' => 'Sí']);
        $estacionamiento = $this->propiedad($rolJorge, 'Estacionamiento', ['comuna' => 1, 'calle' => 'Av. Apoquindo', 'numero' => '4500', 'depto' => 'Est. -2 N°118', 'lat' => -33.41492, 'lng' => -70.58763], '0612-990', 12.5, 12.5, 2009, []);

        // Estado al captarla (conservación y ocupación): uno de cada valor entre las cinco.
        foreach ([
            [$deptoNunoa, 'usada', 'habitada_dueno'],
            [$casaProvidencia, 'para_remodelar', 'desocupada'],
            [$oficinaProvidencia, 'usada', 'arrendada'],
            [$deptoVina, 'nueva', 'desocupada'],
            [$estacionamiento, 'usada', 'arrendada'],
        ] as [$id, $conservacion, $ocupacion]) {
            DB::table('propiedades')->where('id_propiedad', $id)
                ->update(['estado_conservacion' => $conservacion, 'estado_ocupacion' => $ocupacion]);
        }

        $this->multimedia($deptoNunoa, 5);
        $this->multimedia($casaProvidencia, 6);
        $this->multimedia($oficinaProvidencia, 3);
        $this->multimedia($deptoVina, 4);
        $this->multimedia($estacionamiento, 1);

        DB::table('seguros_propiedad')->insert([
            ['id_propiedad' => $casaProvidencia, 'tipo_seguro' => 'incendio_sismo', 'compania_aseguradora' => 'Aseguradora Demo', 'numero_poliza' => 'DEMO-INC-0001', 'monto_cobertura' => 9500, 'moneda' => 'UF', 'fecha_inicio' => $this->hoy->copy()->subMonths(8), 'fecha_vencimiento' => $this->hoy->copy()->addMonths(4), 'estado' => 'vigente'],
            ['id_propiedad' => $deptoVina, 'tipo_seguro' => 'arriendo_garantizado', 'compania_aseguradora' => 'Aseguradora Demo', 'numero_poliza' => 'DEMO-ARR-0002', 'monto_cobertura' => 120, 'moneda' => 'UF', 'fecha_inicio' => $this->hoy->copy()->subMonths(3), 'fecha_vencimiento' => $this->hoy->copy()->addMonths(9), 'estado' => 'vigente'],
        ]);

        foreach ([$deptoNunoa, $deptoVina] as $propiedad) {
            DB::table('servicios_basicos_propiedad')->insert([
                ['id_propiedad' => $propiedad, 'tipo_servicio' => 'agua', 'proveedor_nombre' => 'Aguas Demo', 'identificador_cliente' => "AG-$propiedad-01", 'estado_deuda' => 'al_dia', 'monto_deuda' => 0, 'fecha_vencimiento' => $this->hoy->copy()->addDays(12)],
                ['id_propiedad' => $propiedad, 'tipo_servicio' => 'luz', 'proveedor_nombre' => 'Eléctrica Demo', 'identificador_cliente' => "EL-$propiedad-01", 'estado_deuda' => 'pendiente', 'monto_deuda' => 28450, 'fecha_vencimiento' => $this->hoy->copy()->addDays(5)],
                ['id_propiedad' => $propiedad, 'tipo_servicio' => 'gasto_comun', 'proveedor_nombre' => 'Administración Edificio', 'identificador_cliente' => "GC-$propiedad", 'estado_deuda' => 'al_dia', 'monto_deuda' => 0, 'fecha_vencimiento' => $this->hoy->copy()->addDays(10)],
            ]);
        }

        // ---------------------------------------------------------------
        // Mandatos y publicaciones
        // ---------------------------------------------------------------
        $this->mandato($deptoNunoa, $rolCarla, '0101', 'exclusivo', 2.00, permiteCanje: true, mesesAtras: 2);
        $this->mandato($casaProvidencia, $rolCarla, '0102', 'exclusivo', 2.00, permiteCanje: true, mesesAtras: 4);
        $this->mandato($oficinaProvidencia, $rolCarla, '0103', 'abierto', 2.00, permiteCanje: false, mesesAtras: 1);
        $this->mandato($deptoVina, $rolDiego, '0045', 'abierto', 2.50, permiteCanje: true, mesesAtras: 5);

        $pubNunoa = $this->publicacion($deptoNunoa, $rolCarla, $rolCarla, 'arriendo', 'Depto 2D2B con terraza a pasos de Metro Irarrázaval', 650000, 'CLP', 95000, destacada: true, estado: 'activa', diasAtras: 20);
        $pubCasa = $this->publicacion($casaProvidencia, $rolCarla, $rolCarla, 'venta', 'Casa familiar 4D3B con jardín en barrio Los Jesuitas', 14200, 'UF', 0, destacada: true, estado: 'cerrada_exito', diasAtras: 90);
        $pubOficina = $this->publicacion($oficinaProvidencia, $rolCarla, $rolCarla, 'arriendo', 'Oficina habilitada en Av. Providencia, piso alto', 18, 'UF', 85000, destacada: false, estado: 'activa', diasAtras: 10);
        $pubVina = $this->publicacion($deptoVina, $rolDiego, $rolDiego, 'arriendo', 'Depto amoblado con vista al mar, Av. San Martín', 480000, 'CLP', 70000, destacada: false, estado: 'cerrada_exito', diasAtras: 150);
        // Publicación directa del dueño, sin corredor
        $pubEstacionamiento = $this->publicacion($estacionamiento, null, $rolJorge, 'arriendo', 'Estacionamiento subterráneo en Apoquindo 4500', 75000, 'CLP', 0, destacada: false, estado: 'activa', diasAtras: 6);

        $this->telemetria($pubNunoa, [$rolValentina, $rolMatias, null], 40);
        $this->telemetria($pubOficina, [$rolMatias, null], 12);
        $this->telemetria($pubEstacionamiento, [$rolValentina, null], 9);

        // ---------------------------------------------------------------
        // Mesa 1: arriendo en curso (Carla con Valentina, depto Ñuñoa)
        // ---------------------------------------------------------------
        $mesaArriendo = $this->mesa('arriendo_demandante', $rolCarla, $rolValentina, $deptoNunoa, $pubNunoa, 'abierta', 100, diasAtras: 12, completadas: 3);
        $this->mensajes($mesaArriendo, [
            [$rolValentina, 'texto_simple', 'Hola, me interesa el depto. ¿Sigue disponible y acepta mascotas?', null, 'sin_estado', 12],
            [$rolCarla, 'texto_simple', 'Hola Valentina, sí está disponible y acepta mascotas pequeñas.', null, 'sin_estado', 12],
            [$rolCarla, 'solicitud_visita', 'Visita propuesta: sábado 11:00 hrs.', null, 'aceptada', 11],
            [$rolValentina, 'oferta_canon', 'Ofrezco $620.000 con contrato a 2 años.', 620000, 'rechazada', 6],
            [$rolCarla, 'oferta_canon', 'La propietaria acepta $635.000 con contrato a 2 años.', 635000, 'aceptada', 5],
            [$rolCarla, 'solicitud_documentos', 'Para la evaluación necesito: 3 últimas liquidaciones, cotizaciones AFP y carnet.', null, 'pendiente', 4],
        ]);

        // ---------------------------------------------------------------
        // Mesa 2: canje entre corredores, ganada (Diego trae comprador a la casa de Carla)
        // ---------------------------------------------------------------
        $mesaCanje = $this->mesa('canje_inter_corredor', $rolDiego, $rolCarla, $casaProvidencia, $pubCasa, 'ganada', 50, diasAtras: 60, completadas: 5);
        $this->mensajes($mesaCanje, [
            [$rolDiego, 'texto_simple', 'Carla, tengo un cliente con crédito preaprobado buscando casa en Providencia.', null, 'sin_estado', 60],
            [$rolDiego, 'contraoferta_canje', 'Propongo split 50/50 de la comisión.', 50, 'aceptada', 59],
            [$rolDiego, 'solicitud_visita', 'Visita con el cliente el jueves 18:00.', null, 'aceptada', 55],
            [$rolDiego, 'oferta_canon', 'Oferta formal del cliente: UF 13.800.', 13800, 'aceptada', 40],
            [$rolCarla, 'acuerdo_cierre', 'Escritura firmada. ¡Gracias por el canje!', null, 'aceptada', 8],
        ]);
        DB::table('mesas_negociacion')->where('id_mesa_negociacion', $mesaCanje)->update(['fecha_fin' => $this->hoy->copy()->subDays(8)]);

        DB::table('transacciones_ventas')->insert([
            'id_mesa_negociacion' => $mesaCanje,
            'id_propiedad' => $casaProvidencia,
            'id_publicacion' => $pubCasa,
            'id_corredor_principal' => $rolCarla,
            'id_corredor_colaborador' => $rolDiego,
            'tipo_operacion' => 'venta',
            'monto_operacion_total' => 13800,
            'moneda' => 'UF',
            'porcentaje_comision_total' => 2.00,
            'monto_comision_total' => 276,
            'split_comision_corredor_1_pct' => 50,
            'split_comision_corredor_2_pct' => 50,
            'id_cuenta_bancaria_liquidacion' => DB::table('corredores')->where('id_persona_rol', $rolCarla)->value('id_cuenta_bancaria_principal'),
            'estado_transaccion' => 'comision_cobrada',
            'fecha_cierre' => $this->hoy->copy()->subDays(8),
        ]);

        // ---------------------------------------------------------------
        // Mesa 3: servicio complementario (gasfíter para depto Ñuñoa)
        // ---------------------------------------------------------------
        $mesaServicio = $this->mesa('servicio_complementario', $rolCarla, $rolPedro, $deptoNunoa, null, 'abierta', 0, diasAtras: 3, completadas: 1);
        $this->mensajes($mesaServicio, [
            [$rolCarla, 'texto_simple', 'Pedro, necesito revisar una filtración en el baño antes de la entrega del depto.', null, 'sin_estado', 3],
            [$rolPedro, 'oferta_canon', 'Cotización: reparación de llave y sello $85.000 + IVA.', 85000, 'pendiente', 2],
        ]);

        // ---------------------------------------------------------------
        // Mesa 4: captación (Carla busca administrar el estacionamiento de Jorge)
        // ---------------------------------------------------------------
        $mesaCaptacion = $this->mesa('captacion', $rolCarla, $rolJorge, $estacionamiento, $pubEstacionamiento, 'abierta', 100, diasAtras: 2, completadas: 0);
        $this->mensajes($mesaCaptacion, [
            [$rolCarla, 'texto_simple', 'Hola Jorge, vi tu publicación. Administro varias propiedades en Las Condes y podría arrendarlo más rápido.', null, 'sin_estado', 2],
        ]);

        // ---------------------------------------------------------------
        // Mesa 5 + contrato: arriendo cerrado en Viña (Diego con Matías)
        // ---------------------------------------------------------------
        $mesaVina = $this->mesa('arriendo_demandante', $rolDiego, $rolMatias, $deptoVina, $pubVina, 'ganada', 100, diasAtras: 140, completadas: 5);
        DB::table('mesas_negociacion')->where('id_mesa_negociacion', $mesaVina)->update(['fecha_fin' => $this->hoy->copy()->subDays(120)]);

        DB::table('contratos_arriendo')->insert([
            'id_propiedad' => $deptoVina,
            'id_arrendatario' => $rolMatias,
            'id_corredor_administrador' => $rolDiego,
            'canon_arriendo_monto' => 480000,
            'moneda' => 'CLP',
            'monto_garantia' => 480000,
            'dia_pago_mensual' => 5,
            'tipo_reajuste' => 'ipc_semestral',
            'fecha_inicio' => $this->hoy->copy()->subDays(118)->startOfMonth(),
            'fecha_termino' => $this->hoy->copy()->subDays(118)->startOfMonth()->addYear(),
            'estado_contrato' => 'activo',
        ]);
    }

    // -------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------

    /** RUT chileno con formato 12.345.678-9 (para columnas de texto como rut_agencia o rut_titular). */
    private function rut(int $numero): string
    {
        return Rut::formatear((string) $numero, Rut::calcularDv((string) $numero));
    }

    private function persona(int $rut, string $nombres, string $apellidos, string $email, string $movil, string $nacimiento, bool $conUsuario = false): int
    {
        $userId = null;

        if ($conUsuario) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => "$nombres ".strtok($apellidos, ' '),
                'password' => 'password',
                'email_verified_at' => now(),
            ])->save();

            if ($user->current_team_id === null) {
                app(CreateTeam::class)->handle($user, "Equipo de $nombres", isPersonal: true);
            }

            $userId = $user->id;
        }

        $personaId = DB::table('personas')->insertGetId([
            'user_id' => $userId,
            'id_tipo_documento' => DB::table('tipos_documento')->where('codigo', 'RUT')->value('id_tipo_documento'),
            'numero_documento' => (string) $rut,
            'digito_verificador' => Rut::calcularDv((string) $rut),
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'fecha_nacimiento' => $nacimiento,
        ]);

        DB::table('contactos')->insert([
            'id_persona' => $personaId, 'tipo_contacto' => 'email', 'valor_contacto' => $email, 'es_principal' => true,
        ]);
        DB::table('contactos')->insert([
            'id_persona' => $personaId, 'tipo_contacto' => 'whatsapp', 'valor_contacto' => $movil, 'es_principal' => false,
        ]);

        return $personaId;
    }

    private function rol(int $personaId, string $nombreRol): int
    {
        return DB::table('persona_roles')->insertGetId([
            'id_persona' => $personaId,
            'id_entidad_rol' => DB::table('entidades_roles')->where('nombre_rol', $nombreRol)->value('id_entidad_rol'),
        ]);
    }

    /**
     * @param  array{banco: int, numero: string, titular: string, rut: int}  $cuenta
     */
    private function corredor(int $personaId, int $rolId, string $agencia, int $rutAgencia, int $plan, float $comision, array $cuenta): void
    {
        $cuentaId = DB::table('cuentas_bancarias')->insertGetId([
            'id_persona_rol' => $rolId,
            'id_banco' => $cuenta['banco'],
            'tipo_cuenta_bancaria' => 'corriente',
            'numero_cuenta_bancaria' => $cuenta['numero'],
            'rut_titular' => $this->rut($cuenta['rut']),
            'nombre_titular' => $cuenta['titular'],
            'es_principal' => true,
        ]);

        DB::table('corredores')->insert([
            'id_persona_rol' => $rolId,
            'rut_agencia' => $this->rut($rutAgencia),
            'nombre_agencia' => $agencia,
            'licencia_certificacion' => 'DEMO-LIC-'.$rutAgencia,
            'telefono_comercial' => DB::table('contactos')->where('id_persona', $personaId)->where('tipo_contacto', 'whatsapp')->value('valor_contacto'),
            'id_plan' => $plan,
            'comision_default_pct' => $comision,
            'id_cuenta_bancaria_principal' => $cuentaId,
            'calificacion_promedio' => 4.80,
        ]);
    }

    /**
     * @param  array<int, array{0: int, 1: int, 2: bool}>  $zonas  [region_id, comuna_id, es_principal]
     */
    private function zonas(int $corredorRolId, array $zonas): void
    {
        foreach ($zonas as [$region, $comuna, $principal]) {
            DB::table('zonas_corredor')->insert([
                'id_corredor_persona_rol' => $corredorRolId, 'id_region' => $region, 'id_comuna' => $comuna, 'es_principal' => $principal,
            ]);
        }
    }

    /**
     * @param  array{comuna: int, calle: string, numero: string, depto: ?string, lat: float, lng: float}  $dir
     * @param  array<string, int|string>  $caracteristicas
     */
    private function propiedad(int $propietarioRolId, string $tipo, array $dir, string $rolAvaluo, float $util, float $total, int $anio, array $caracteristicas): int
    {
        $direccionId = DB::table('direcciones')->insertGetId([
            'id_comuna' => $dir['comuna'],
            'calle' => $dir['calle'],
            'numero' => $dir['numero'],
            'depto_casa_oficina' => $dir['depto'],
            'latitud' => $dir['lat'],
            'longitud' => $dir['lng'],
        ]);

        $propiedadId = DB::table('propiedades')->insertGetId([
            'id_propietario' => $propietarioRolId,
            'id_tipo_propiedad' => DB::table('tipos_propiedad')->where('nombre', $tipo)->value('id_tipo_propiedad'),
            'id_direccion' => $direccionId,
            'rol_avaluo' => $rolAvaluo,
            'superficie_util_m2' => $util,
            'superficie_total_m2' => $total,
            'anio_construccion' => $anio,
        ]);

        foreach ($caracteristicas as $nombre => $valor) {
            DB::table('propiedad_caracteristicas')->insert([
                'id_propiedad' => $propiedadId,
                'id_caracteristica' => DB::table('catalogo_caracteristicas')->where('nombre', $nombre)->value('id_caracteristica'),
                'valor' => (string) $valor,
            ]);
        }

        return $propiedadId;
    }

    private function multimedia(int $propiedadId, int $cantidad): void
    {
        for ($i = 1; $i <= $cantidad; $i++) {
            DB::table('propiedad_multimedia')->insert([
                'id_propiedad' => $propiedadId,
                'tipo_media' => 'imagen',
                'url' => "https://picsum.photos/seed/tucorredor-$propiedadId-$i/1200/800",
                'orden' => $i,
                'es_portada' => $i === 1,
            ]);
        }
    }

    private function mandato(int $propiedadId, int $corredorRolId, string $codigo, string $tipo, float $comision, bool $permiteCanje, int $mesesAtras): void
    {
        DB::table('mandatos_propiedad')->insert([
            'id_propiedad' => $propiedadId,
            'id_corredor_persona_rol' => $corredorRolId,
            'codigo_interno_corredor' => $codigo,
            'tipo_mandato' => $tipo,
            'comision_pactada_pct' => $comision,
            'notas_confidenciales_llaves' => 'Llaves en conserjería (demo).',
            'permite_canje' => $permiteCanje,
            'split_canje_pct' => $permiteCanje ? 50 : null,
            'estado_mandato' => 'activo',
            'fecha_inicio' => $this->hoy->copy()->subMonths($mesesAtras),
            'fecha_termino' => $this->hoy->copy()->subMonths($mesesAtras)->addYear(),
        ]);
    }

    private function publicacion(int $propiedadId, ?int $corredorRolId, int $publicadorRolId, string $operacion, string $titulo, float $precio, string $moneda, float $gastosComunes, bool $destacada, string $estado, int $diasAtras): int
    {
        $cerrada = $estado === 'cerrada_exito';

        return DB::table('publicaciones_propiedad')->insertGetId([
            'id_propiedad' => $propiedadId,
            'id_corredor_persona_rol' => $corredorRolId,
            'id_publicador_persona_rol' => $publicadorRolId,
            'operacion' => $operacion,
            'titulo' => $titulo,
            'descripcion' => "$titulo. Propiedad de demostración generada por DemoSeeder.",
            'precio' => $precio,
            'tipo_moneda_precio' => $moneda,
            'gastos_comunes_referenciales' => $gastosComunes,
            'mostrar_direccion_exacta' => false,
            'estado_publicacion' => $estado,
            'es_destacada' => $destacada,
            'fecha_publicacion' => $this->hoy->copy()->subDays($diasAtras),
            'fecha_cierre' => $cerrada ? $this->hoy->copy()->subDays(max(1, intdiv($diasAtras, 3))) : null,
        ]);
    }

    /**
     * Registra eventos de búsqueda y mantiene sincronizados los contadores.
     *
     * @param  array<int, int|null>  $demandantes  null = visitante anónimo
     */
    private function telemetria(int $publicacionId, array $demandantes, int $impresiones): void
    {
        $eventos = [];
        for ($i = 0; $i < $impresiones; $i++) {
            $eventos[] = ['impresion', $demandantes[$i % count($demandantes)], $i % 7];
        }
        foreach ($demandantes as $i => $demandante) {
            $eventos[] = ['vista_detalle', $demandante, $i + 1];
            if ($demandante !== null) {
                $eventos[] = ['guardado', $demandante, $i + 1];
                $eventos[] = ['like', $demandante, $i + 1];
                $eventos[] = ['clic_contacto', $demandante, $i];
            }
        }

        foreach ($eventos as [$tipo, $demandante, $dias]) {
            DB::table('interacciones_buscador_telemetria')->insert([
                'id_publicacion' => $publicacionId,
                'id_demandante_persona_rol' => $demandante,
                'tipo_evento' => $tipo,
                'canal_envio' => $demandante ? 'web' : 'web_anonimo',
                'created_at' => $this->hoy->copy()->subDays($dias)->addHours(10 + $dias),
            ]);
        }

        $contar = fn (string $tipo) => collect($eventos)->filter(fn (array $evento) => $evento[0] === $tipo)->count();
        DB::table('publicaciones_propiedad')->where('id_publicacion', $publicacionId)->update([
            'vistas_count' => $contar('vista_detalle'),
            'likes_count' => $contar('like'),
            'guardados_count' => $contar('guardado'),
            'contactos_count' => $contar('clic_contacto'),
        ]);
    }

    /**
     * Crea la mesa y sus etapas desde etapas_plantilla. Las primeras
     * $completadas quedan completadas; la siguiente en curso (si la mesa
     * sigue abierta) y el resto pendientes.
     */
    private function mesa(string $tipo, int $corredorRolId, int $contraparteRolId, int $propiedadId, ?int $publicacionId, string $estado, float $split, int $diasAtras, int $completadas): int
    {
        $inicio = $this->hoy->copy()->subDays($diasAtras);

        $mesaId = DB::table('mesas_negociacion')->insertGetId([
            'tipo_mesa' => $tipo,
            'id_corredor_persona_rol' => $corredorRolId,
            'id_contraparte_persona_rol' => $contraparteRolId,
            'id_propiedad' => $propiedadId,
            'id_publicacion' => $publicacionId,
            'estado_general' => $estado,
            'comision_split_pct' => $split,
            'fecha_inicio' => $inicio,
        ]);

        $plantillas = DB::table('etapas_plantilla')->where('tipo_mesa', $tipo)->where('activo', true)->orderBy('orden_etapa')->get();
        $diasPorEtapa = max(1, intdiv($diasAtras, max(1, $plantillas->count())));
        $cursor = $inicio->copy();

        foreach ($plantillas as $i => $p) {
            $estadoEtapa = match (true) {
                $i < $completadas => 'completada',
                $i === $completadas && $estado === 'abierta' => 'en_curso',
                default => 'pendiente',
            };

            DB::table('mesa_negociacion_etapas')->insert([
                'id_mesa_negociacion' => $mesaId,
                'id_etapa_plantilla' => $p->id_etapa_plantilla,
                'orden_etapa' => $p->orden_etapa,
                'nombre_etapa' => $p->nombre_etapa,
                'estado_etapa' => $estadoEtapa,
                'fecha_inicio' => $cursor,
                'fecha_limite' => $p->dias_sla ? $cursor->copy()->addDays($p->dias_sla) : null,
                'fecha_completado' => $estadoEtapa === 'completada' ? $cursor->copy()->addDays($diasPorEtapa) : null,
            ]);

            if ($estadoEtapa === 'completada') {
                $cursor = $cursor->addDays($diasPorEtapa);
            }
        }

        return $mesaId;
    }

    /**
     * @param  array<int, array{0: int, 1: string, 2: string, 3: float|int|null, 4: string, 5: int}>  $mensajes
     *                                                                                                           [emisor_rol, codigo_tipo, texto, monto, estado_propuesta, dias_atras]
     */
    private function mensajes(int $mesaId, array $mensajes): void
    {
        foreach ($mensajes as $n => [$emisor, $codigo, $texto, $monto, $estado, $dias]) {
            DB::table('mesa_mensajes')->insert([
                'id_mesa_negociacion' => $mesaId,
                'id_emisor_persona_rol' => $emisor,
                'id_tipo_mensaje' => DB::table('tipos_mensaje')->where('codigo', $codigo)->value('id_tipo_mensaje'),
                'contenido_texto' => $texto,
                'monto_asociado' => $monto,
                'estado_propuesta' => $estado,
                'created_at' => $this->hoy->copy()->subDays($dias)->addHours(9)->addMinutes($n * 7),
            ]);
        }
    }
}
