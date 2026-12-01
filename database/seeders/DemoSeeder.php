<?php

namespace Database\Seeders;

use App\Actions\Teams\CreateTeam;
use App\Models\User;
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
        if (DB::table('personas')->where('numero_documento', $this->rut(16234567))->exists()) {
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
        $corredorCarla = $this->corredor($carla, $rolCarla, 'Muñoz & Asociados Propiedades', 77123456, plan: 2, comision: 2.00, cuenta: ['banco' => 4, 'numero' => '0-000-71234-5', 'titular' => 'Carla Muñoz Rojas', 'rut' => 16234567]);
        $corredorDiego = $this->corredor($diego, $rolDiego, 'Fuentes Corretajes', 76543210, plan: 1, comision: 2.50, cuenta: ['banco' => 1, 'numero' => '00-123-45678-09', 'titular' => 'Diego Fuentes Araya', 'rut' => 13876543]);

        $this->zonas($corredorCarla, [[13, 3, true], [13, 2, false], [13, 1, false]]);
        $this->zonas($corredorDiego, [[5, 6, true], [5, 13, false]]);

        // ---------------------------------------------------------------
        // Propiedades
        // ---------------------------------------------------------------
        $deptoNunoa = $this->propiedad($rolAndrea, 'Departamento', ['comuna' => 3, 'calle' => 'Av. Irarrázaval', 'numero' => '3456', 'depto' => 'Depto 804', 'lat' => -33.45372, 'lng' => -70.59861], '2830-112', 62, 68, 2015,
            ['Dormitorios' => 2, 'Baños' => 2, 'Estacionamientos' => 1, 'Bodegas' => 1, 'Acepta Mascotas' => 'si', 'Piscina' => 'si', 'Amoblado' => 'no']);
        $casaProvidencia = $this->propiedad($rolAndrea, 'Casa', ['comuna' => 2, 'calle' => 'Los Jesuitas', 'numero' => '781', 'depto' => null, 'lat' => -33.43191, 'lng' => -70.60411], '1022-045', 165, 320, 1998,
            ['Dormitorios' => 4, 'Baños' => 3, 'Estacionamientos' => 2, 'Bodegas' => 1, 'Quincho' => 'si', 'Acepta Mascotas' => 'si', 'Amoblado' => 'no']);
        $oficinaProvidencia = $this->propiedad($rolAndrea, 'Oficina', ['comuna' => 2, 'calle' => 'Av. Providencia', 'numero' => '1208', 'depto' => 'Of. 1502', 'lat' => -33.42734, 'lng' => -70.61532], '1015-338', 48, 52, 2010,
            ['Baños' => 1, 'Estacionamientos' => 1, 'Amoblado' => 'semi']);
        $deptoVina = $this->propiedad($rolJorge, 'Departamento', ['comuna' => 6, 'calle' => 'Av. San Martín', 'numero' => '575', 'depto' => 'Depto 1203', 'lat' => -33.01693, 'lng' => -71.55212], '4410-077', 55, 60, 2012,
            ['Dormitorios' => 2, 'Baños' => 1, 'Estacionamientos' => 1, 'Acepta Mascotas' => 'no', 'Amoblado' => 'si']);
        $estacionamiento = $this->propiedad($rolJorge, 'Estacionamiento', ['comuna' => 1, 'calle' => 'Av. Apoquindo', 'numero' => '4500', 'depto' => 'Est. -2 N°118', 'lat' => -33.41492, 'lng' => -70.58763], '0612-990', 12.5, 12.5, 2009, []);

        $this->multimedia($deptoNunoa, 5);
        $this->multimedia($casaProvidencia, 6);
        $this->multimedia($oficinaProvidencia, 3);
        $this->multimedia($deptoVina, 4);
        $this->multimedia($estacionamiento, 1);

        DB::table('seguros_propiedad')->insert([
            ['propiedad_id' => $casaProvidencia, 'tipo_seguro' => 'incendio_sismo', 'compania_aseguradora' => 'Aseguradora Demo', 'numero_poliza' => 'DEMO-INC-0001', 'monto_cobertura' => 9500, 'moneda' => 'UF', 'fecha_inicio' => $this->hoy->copy()->subMonths(8), 'fecha_vencimiento' => $this->hoy->copy()->addMonths(4), 'estado' => 'vigente'],
            ['propiedad_id' => $deptoVina, 'tipo_seguro' => 'arriendo_garantizado', 'compania_aseguradora' => 'Aseguradora Demo', 'numero_poliza' => 'DEMO-ARR-0002', 'monto_cobertura' => 120, 'moneda' => 'UF', 'fecha_inicio' => $this->hoy->copy()->subMonths(3), 'fecha_vencimiento' => $this->hoy->copy()->addMonths(9), 'estado' => 'vigente'],
        ]);

        foreach ([$deptoNunoa, $deptoVina] as $propiedad) {
            DB::table('servicios_basicos_propiedad')->insert([
                ['propiedad_id' => $propiedad, 'tipo_servicio' => 'agua', 'proveedor_nombre' => 'Aguas Demo', 'identificador_cliente' => "AG-$propiedad-01", 'estado_deuda' => 'al_dia', 'monto_deuda' => 0, 'fecha_vencimiento' => $this->hoy->copy()->addDays(12)],
                ['propiedad_id' => $propiedad, 'tipo_servicio' => 'luz', 'proveedor_nombre' => 'Eléctrica Demo', 'identificador_cliente' => "EL-$propiedad-01", 'estado_deuda' => 'pendiente', 'monto_deuda' => 28450, 'fecha_vencimiento' => $this->hoy->copy()->addDays(5)],
                ['propiedad_id' => $propiedad, 'tipo_servicio' => 'gasto_comun', 'proveedor_nombre' => 'Administración Edificio', 'identificador_cliente' => "GC-$propiedad", 'estado_deuda' => 'al_dia', 'monto_deuda' => 0, 'fecha_vencimiento' => $this->hoy->copy()->addDays(10)],
            ]);
        }

        // ---------------------------------------------------------------
        // Mandatos y publicaciones
        // ---------------------------------------------------------------
        $this->mandato($deptoNunoa, $corredorCarla, 'MA-0101', 'exclusivo', 2.00, permiteCanje: true, mesesAtras: 2);
        $this->mandato($casaProvidencia, $corredorCarla, 'MA-0102', 'exclusivo', 2.00, permiteCanje: true, mesesAtras: 4);
        $this->mandato($oficinaProvidencia, $corredorCarla, 'MA-0103', 'abierto', 2.00, permiteCanje: false, mesesAtras: 1);
        $this->mandato($deptoVina, $corredorDiego, 'FC-0045', 'abierto', 2.50, permiteCanje: true, mesesAtras: 5);

        $pubNunoa = $this->publicacion($deptoNunoa, $corredorCarla, $rolCarla, 'arriendo', 'Depto 2D2B con terraza a pasos de Metro Irarrázaval', 650000, 'CLP', 95000, destacada: true, estado: 'activa', diasAtras: 20);
        $pubCasa = $this->publicacion($casaProvidencia, $corredorCarla, $rolCarla, 'venta', 'Casa familiar 4D3B con jardín en barrio Los Jesuitas', 14200, 'UF', 0, destacada: true, estado: 'cerrada_exito', diasAtras: 90);
        $pubOficina = $this->publicacion($oficinaProvidencia, $corredorCarla, $rolCarla, 'arriendo', 'Oficina habilitada en Av. Providencia, piso alto', 18, 'UF', 85000, destacada: false, estado: 'activa', diasAtras: 10);
        $pubVina = $this->publicacion($deptoVina, $corredorDiego, $rolDiego, 'arriendo', 'Depto amoblado con vista al mar, Av. San Martín', 480000, 'CLP', 70000, destacada: false, estado: 'cerrada_exito', diasAtras: 150);
        // Publicación directa del dueño, sin corredor
        $pubEstacionamiento = $this->publicacion($estacionamiento, null, $rolJorge, 'arriendo', 'Estacionamiento subterráneo en Apoquindo 4500', 75000, 'CLP', 0, destacada: false, estado: 'activa', diasAtras: 6);

        $this->telemetria($pubNunoa, [$rolValentina, $rolMatias, null], 40);
        $this->telemetria($pubOficina, [$rolMatias, null], 12);
        $this->telemetria($pubEstacionamiento, [$rolValentina, null], 9);

        // ---------------------------------------------------------------
        // Mesa 1: arriendo en curso (Carla con Valentina, depto Ñuñoa)
        // ---------------------------------------------------------------
        $mesaArriendo = $this->mesa('arriendo_demandante', $corredorCarla, $rolValentina, $deptoNunoa, $pubNunoa, 'abierta', 100, diasAtras: 12, completadas: 3);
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
        $mesaCanje = $this->mesa('canje_inter_corredor', $corredorDiego, $rolCarla, $casaProvidencia, $pubCasa, 'ganada', 50, diasAtras: 60, completadas: 5);
        $this->mensajes($mesaCanje, [
            [$rolDiego, 'texto_simple', 'Carla, tengo un cliente con crédito preaprobado buscando casa en Providencia.', null, 'sin_estado', 60],
            [$rolDiego, 'contraoferta_canje', 'Propongo split 50/50 de la comisión.', 50, 'aceptada', 59],
            [$rolDiego, 'solicitud_visita', 'Visita con el cliente el jueves 18:00.', null, 'aceptada', 55],
            [$rolDiego, 'oferta_canon', 'Oferta formal del cliente: UF 13.800.', 13800, 'aceptada', 40],
            [$rolCarla, 'acuerdo_cierre', 'Escritura firmada. ¡Gracias por el canje!', null, 'aceptada', 8],
        ]);
        DB::table('mesas_negociacion')->where('id', $mesaCanje)->update(['fecha_fin' => $this->hoy->copy()->subDays(8)]);

        DB::table('transacciones_ventas')->insert([
            'mesa_negociacion_id' => $mesaCanje,
            'propiedad_id' => $casaProvidencia,
            'publicacion_id' => $pubCasa,
            'corredor_principal_id' => $corredorCarla,
            'corredor_colaborador_id' => $corredorDiego,
            'tipo_operacion' => 'venta',
            'monto_operacion_total' => 13800,
            'moneda' => 'UF',
            'porcentaje_comision_total' => 2.00,
            'monto_comision_total' => 276,
            'split_comision_corredor_1_pct' => 50,
            'split_comision_corredor_2_pct' => 50,
            'cuenta_bancaria_liquidacion_id' => DB::table('corredores')->where('id', $corredorCarla)->value('cuenta_bancaria_principal_id'),
            'estado_transaccion' => 'comision_cobrada',
            'fecha_cierre' => $this->hoy->copy()->subDays(8),
        ]);

        // ---------------------------------------------------------------
        // Mesa 3: servicio complementario (gasfíter para depto Ñuñoa)
        // ---------------------------------------------------------------
        $mesaServicio = $this->mesa('servicio_complementario', $corredorCarla, $rolPedro, $deptoNunoa, null, 'abierta', 0, diasAtras: 3, completadas: 1);
        $this->mensajes($mesaServicio, [
            [$rolCarla, 'texto_simple', 'Pedro, necesito revisar una filtración en el baño antes de la entrega del depto.', null, 'sin_estado', 3],
            [$rolPedro, 'oferta_canon', 'Cotización: reparación de llave y sello $85.000 + IVA.', 85000, 'pendiente', 2],
        ]);

        // ---------------------------------------------------------------
        // Mesa 4: captación (Carla busca administrar el estacionamiento de Jorge)
        // ---------------------------------------------------------------
        $mesaCaptacion = $this->mesa('captacion', $corredorCarla, $rolJorge, $estacionamiento, $pubEstacionamiento, 'abierta', 100, diasAtras: 2, completadas: 0);
        $this->mensajes($mesaCaptacion, [
            [$rolCarla, 'texto_simple', 'Hola Jorge, vi tu publicación. Administro varias propiedades en Las Condes y podría arrendarlo más rápido.', null, 'sin_estado', 2],
        ]);

        // ---------------------------------------------------------------
        // Mesa 5 + contrato: arriendo cerrado en Viña (Diego con Matías)
        // ---------------------------------------------------------------
        $mesaVina = $this->mesa('arriendo_demandante', $corredorDiego, $rolMatias, $deptoVina, $pubVina, 'ganada', 100, diasAtras: 140, completadas: 5);
        DB::table('mesas_negociacion')->where('id', $mesaVina)->update(['fecha_fin' => $this->hoy->copy()->subDays(120)]);

        DB::table('contratos_arriendo')->insert([
            'propiedad_id' => $deptoVina,
            'arrendatario_id' => $rolMatias,
            'corredor_administrador_id' => $corredorDiego,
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

    /** RUT chileno con formato 12.345.678-9 y dígito verificador válido. */
    private function rut(int $numero): string
    {
        $suma = 0;
        $factor = 2;
        foreach (array_reverse(str_split((string) $numero)) as $digito) {
            $suma += (int) $digito * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }
        $dv = 11 - ($suma % 11);
        $dv = match ($dv) {
            11 => '0',
            10 => 'K',
            default => (string) $dv,
        };

        return number_format($numero, 0, ',', '.').'-'.$dv;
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
            'tipo_documento_id' => DB::table('tipos_documento')->where('codigo', 'RUT')->value('id'),
            'numero_documento' => $this->rut($rut),
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'fecha_nacimiento' => $nacimiento,
        ]);

        $contactoId = DB::table('contactos')->insertGetId([
            'persona_id' => $personaId, 'tipo_contacto' => 'email', 'valor_contacto' => $email, 'es_principal' => true,
        ]);
        DB::table('contactos')->insert([
            'persona_id' => $personaId, 'tipo_contacto' => 'whatsapp', 'valor_contacto' => $movil, 'es_principal' => false,
        ]);
        DB::table('personas')->where('id', $personaId)->update(['contacto_principal_id' => $contactoId]);

        return $personaId;
    }

    private function rol(int $personaId, string $nombreRol): int
    {
        return DB::table('persona_roles')->insertGetId([
            'persona_id' => $personaId,
            'entidad_rol_id' => DB::table('entidades_roles')->where('nombre_rol', $nombreRol)->value('id'),
        ]);
    }

    /**
     * @param  array{banco: int, numero: string, titular: string, rut: int}  $cuenta
     */
    private function corredor(int $personaId, int $rolId, string $agencia, int $rutAgencia, int $plan, float $comision, array $cuenta): int
    {
        $cuentaId = DB::table('cuentas_bancarias')->insertGetId([
            'persona_rol_id' => $rolId,
            'banco_id' => $cuenta['banco'],
            'tipo_cuenta_bancaria' => 'corriente',
            'numero_cuenta_bancaria' => $cuenta['numero'],
            'rut_titular' => $this->rut($cuenta['rut']),
            'nombre_titular' => $cuenta['titular'],
            'es_principal' => true,
        ]);

        return DB::table('corredores')->insertGetId([
            'persona_id' => $personaId,
            'rut_agencia' => $this->rut($rutAgencia),
            'nombre_agencia' => $agencia,
            'licencia_certificacion' => 'DEMO-LIC-'.$rutAgencia,
            'telefono_comercial' => DB::table('contactos')->where('persona_id', $personaId)->where('tipo_contacto', 'whatsapp')->value('valor_contacto'),
            'plan_id' => $plan,
            'comision_default_pct' => $comision,
            'cuenta_bancaria_principal_id' => $cuentaId,
            'calificacion_promedio' => 4.80,
        ]);
    }

    /**
     * @param  array<int, array{0: int, 1: int, 2: bool}>  $zonas  [region_id, comuna_id, es_principal]
     */
    private function zonas(int $corredorId, array $zonas): void
    {
        foreach ($zonas as [$region, $comuna, $principal]) {
            DB::table('zonas_corredor')->insert([
                'corredor_id' => $corredorId, 'region_id' => $region, 'comuna_id' => $comuna, 'es_principal' => $principal,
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
            'comuna_id' => $dir['comuna'],
            'calle' => $dir['calle'],
            'numero' => $dir['numero'],
            'depto_casa_oficina' => $dir['depto'],
            'latitud' => $dir['lat'],
            'longitud' => $dir['lng'],
        ]);

        $propiedadId = DB::table('propiedades')->insertGetId([
            'propietario_id' => $propietarioRolId,
            'tipo_propiedad_id' => DB::table('tipos_propiedad')->where('nombre', $tipo)->value('id'),
            'direccion_id' => $direccionId,
            'rol_avaluo' => $rolAvaluo,
            'superficie_util_m2' => $util,
            'superficie_total_m2' => $total,
            'anio_construccion' => $anio,
        ]);

        foreach ($caracteristicas as $nombre => $valor) {
            DB::table('propiedad_caracteristicas')->insert([
                'propiedad_id' => $propiedadId,
                'caracteristica_id' => DB::table('catalogo_caracteristicas')->where('nombre', $nombre)->value('id'),
                'valor' => (string) $valor,
            ]);
        }

        return $propiedadId;
    }

    private function multimedia(int $propiedadId, int $cantidad): void
    {
        for ($i = 1; $i <= $cantidad; $i++) {
            DB::table('propiedad_multimedia')->insert([
                'propiedad_id' => $propiedadId,
                'tipo_media' => 'imagen',
                'url' => "https://picsum.photos/seed/tucorredor-$propiedadId-$i/1200/800",
                'orden' => $i,
                'es_portada' => $i === 1,
            ]);
        }
    }

    private function mandato(int $propiedadId, int $corredorId, string $codigo, string $tipo, float $comision, bool $permiteCanje, int $mesesAtras): void
    {
        DB::table('mandatos_propiedad')->insert([
            'propiedad_id' => $propiedadId,
            'corredor_id' => $corredorId,
            'codigo_interno_corredor' => $codigo,
            'tipo_mandato' => $tipo,
            'comision_pactada_pct' => $comision,
            'notas_confidenciales_llaves' => 'Llaves en conserjería (demo).',
            'permite_canje' => $permiteCanje,
            'split_canje_pct' => 50,
            'estado_mandato' => 'activo',
            'fecha_inicio' => $this->hoy->copy()->subMonths($mesesAtras),
            'fecha_termino' => $this->hoy->copy()->subMonths($mesesAtras)->addYear(),
        ]);
    }

    private function publicacion(int $propiedadId, ?int $corredorId, int $publicadorRolId, string $operacion, string $titulo, float $precio, string $moneda, float $gastosComunes, bool $destacada, string $estado, int $diasAtras): int
    {
        $cerrada = $estado === 'cerrada_exito';

        return DB::table('publicaciones_propiedad')->insertGetId([
            'propiedad_id' => $propiedadId,
            'corredor_id' => $corredorId,
            'publicador_persona_rol_id' => $publicadorRolId,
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
                'publicacion_id' => $publicacionId,
                'demandante_persona_rol_id' => $demandante,
                'tipo_evento' => $tipo,
                'canal_envio' => $demandante ? 'web' : 'web_anonimo',
                'created_at' => $this->hoy->copy()->subDays($dias)->addHours(10 + $dias),
            ]);
        }

        $contar = fn (string $tipo) => collect($eventos)->where(0, $tipo)->count();
        DB::table('publicaciones_propiedad')->where('id', $publicacionId)->update([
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
    private function mesa(string $tipo, int $corredorId, int $contraparteRolId, int $propiedadId, ?int $publicacionId, string $estado, float $split, int $diasAtras, int $completadas): int
    {
        $inicio = $this->hoy->copy()->subDays($diasAtras);

        $mesaId = DB::table('mesas_negociacion')->insertGetId([
            'tipo_mesa' => $tipo,
            'corredor_id' => $corredorId,
            'contraparte_persona_rol_id' => $contraparteRolId,
            'propiedad_id' => $propiedadId,
            'publicacion_id' => $publicacionId,
            'estado_general' => $estado,
            'comision_split_pct' => $split,
            'fecha_inicio' => $inicio,
        ]);

        $plantillas = DB::table('etapas_plantilla')->where('tipo_mesa', $tipo)->where('activo', true)->orderBy('orden_etapa')->get();
        $diasPorEtapa = max(1, intdiv($diasAtras, max(1, $plantillas->count())));
        $etapaActual = null;
        $cursor = $inicio->copy();

        foreach ($plantillas as $i => $p) {
            $estadoEtapa = match (true) {
                $i < $completadas => 'completada',
                $i === $completadas && $estado === 'abierta' => 'en_curso',
                default => 'pendiente',
            };

            $etapaId = DB::table('mesa_negociacion_etapas')->insertGetId([
                'mesa_negociacion_id' => $mesaId,
                'etapa_plantilla_id' => $p->id,
                'orden_etapa' => $p->orden_etapa,
                'nombre_etapa' => $p->nombre_etapa,
                'estado_etapa' => $estadoEtapa,
                'fecha_inicio' => $cursor,
                'fecha_limite' => $p->dias_sla ? $cursor->copy()->addDays($p->dias_sla) : null,
                'fecha_completado' => $estadoEtapa === 'completada' ? $cursor->copy()->addDays($diasPorEtapa) : null,
            ]);

            if ($estadoEtapa === 'en_curso' || ($estadoEtapa === 'completada' && $p->es_final)) {
                $etapaActual = $etapaId;
            }
            if ($estadoEtapa === 'completada') {
                $cursor = $cursor->addDays($diasPorEtapa);
            }
        }

        DB::table('mesas_negociacion')->where('id', $mesaId)->update(['etapa_actual_id' => $etapaActual]);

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
                'mesa_negociacion_id' => $mesaId,
                'emisor_persona_rol_id' => $emisor,
                'tipo_mensaje_id' => DB::table('tipos_mensaje')->where('codigo', $codigo)->value('id'),
                'contenido_texto' => $texto,
                'monto_asociado' => $monto,
                'estado_propuesta' => $estado,
                'created_at' => $this->hoy->copy()->subDays($dias)->addHours(9)->addMinutes($n * 7),
            ]);
        }
    }
}
