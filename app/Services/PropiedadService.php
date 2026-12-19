<?php

namespace App\Services;

use App\Models\CatalogoCaracteristica;
use App\Models\Comuna;
use App\Models\Direccion;
use App\Models\Propiedad;
use App\Models\PublicacionPropiedad;
use App\Models\Region;
use App\Models\TipoPropiedad;
use App\Support\LimitesSubida;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Lógica del módulo Propiedades: lo que usa PropiedadController.
 *
 *   - opcionesFormulario(): las listas desplegables del formulario "Crear propiedad".
 *   - crear(): guarda la propiedad completa en una transacción: direcciones, propiedades,
 *     mandatos_propiedad, publicaciones_propiedad (borrador o activa), propiedad_caracteristicas
 *     propiedad_multimedia (fotos), seguros_propiedad y servicios_basicos_propiedad (paso 3, legal).
 *
 * Dueño (id_propietario) y representante (id_representante) son perfiles de persona_roles:
 * el dueño se busca por documento (PersonaService) y el representante es el corredor conectado.
 */
class PropiedadService
{
    /** @var array<int, string> Rutas de fotos subidas en esta ejecución (para borrarlas si algo falla). */
    protected array $fotosSubidas = [];

    // ------------------------------------------------------------------
    // Opciones del formulario
    // ------------------------------------------------------------------

    /**
     * Todo lo que el formulario necesita de la base. Cada lista incluye solo registros activos
     * y entrega su llave como "id" para el componente de lista desplegable del front.
     *
     * @return array<string, mixed>
     */
    public function opcionesFormulario(): array
    {
        return [
            'tiposPropiedad' => TipoPropiedad::activos()->orderBy('nombre')
                ->get(['id_tipo_propiedad as id', 'nombre']),
            // Por nombre, como las comunas: es más fácil encontrar la región que por su número.
            'regiones' => Region::activas()->orderBy('nombre')
                ->get(['id_region as id', 'nombre']),
            'comunas' => Comuna::activas()->orderBy('nombre')
                ->get(['id_comuna as id', 'id_region', 'nombre']),
            'caracteristicas' => self::catalogoCaracteristicas(),
            'limitesImagenes' => [
                'maxImagenes' => LimitesSubida::MAX_IMAGENES,
                'maxImagenBytes' => LimitesSubida::maxImagenBytes(),
                'maxTotalBytes' => LimitesSubida::maxTotalBytes(),
            ],
        ];
    }

    /**
     * Características activas del catálogo, con su llave como "id".
     * También la usa StorePropiedadRequest para validar.
     *
     * @return Collection<int, CatalogoCaracteristica>
     */
    public static function catalogoCaracteristicas(): Collection
    {
        return CatalogoCaracteristica::activas()
            ->orderBy('id_caracteristica')
            ->get(['id_caracteristica as id', 'nombre', 'categoria', 'tipo_dato', 'unidad_medida', 'opciones'])
            ->toBase();
    }

    // ------------------------------------------------------------------
    // Crear propiedad
    // ------------------------------------------------------------------

    /**
     * Guarda la propiedad en una sola transacción. Si algo falla, la base vuelve atrás
     * y se borran las fotos que alcanzaron a subirse.
     *
     * @param  array<string, mixed>  $datos  Datos ya validados por StorePropiedadRequest.
     * @param  array<int, UploadedFile>  $fotos  La primera es la portada.
     * @param  int  $idRepresentante  Perfil activo del corredor que la está captando.
     *
     * @throws Throwable
     */
    public function crear(array $datos, array $fotos, int $idRepresentante): Propiedad
    {
        $this->fotosSubidas = [];

        try {
            return DB::transaction(function () use ($datos, $fotos, $idRepresentante) {
                $direccion = Direccion::create($this->datosDireccion($datos));

                $propiedad = Propiedad::create([
                    'id_propietario' => $datos['id_propietario'],
                    'id_representante' => $idRepresentante,
                    'id_tipo_propiedad' => $datos['id_tipo_propiedad'],
                    'id_direccion' => $direccion->id_direccion,
                    'rol_avaluo' => $datos['rol_avaluo'] ?? null,
                    'superficie_util_m2' => $datos['superficie_util_m2'] ?? null,
                    'superficie_total_m2' => $datos['superficie_total_m2'],
                    'anio_construccion' => $datos['anio_construccion'] ?? null,
                    'estado_conservacion' => $datos['estado_conservacion'] ?? null,
                    'estado_ocupacion' => $datos['estado_ocupacion'] ?? null,
                    // Paso 3: inscripción en el Conservador y avalúo fiscal (opcionales).
                    ...Arr::only($datos, ['conservador', 'inscripcion_fojas', 'inscripcion_numero', 'inscripcion_anio', 'avaluo_fiscal']),
                ]);

                $this->guardarMandato($propiedad, $datos, $idRepresentante);
                $this->guardarPublicacion($propiedad, $datos, $idRepresentante);
                $this->guardarCaracteristicas($propiedad, $datos['caracteristicas'] ?? []);
                $this->guardarLegal($propiedad, $datos);
                $this->guardarFotos($propiedad, $fotos);

                return $propiedad;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($this->fotosSubidas);

            throw $e;
        }
    }

    /**
     * ¿Ya hay una propiedad con ese rol de avalúo en la comuna? En el SII el rol es único dentro de
     * cada comuna, así que la misma propiedad no se registra dos veces. Se ignoran los ceros a la
     * izquierda: "04182-003" y "4182-3" son el mismo rol.
     */
    public function rolRegistrado(string $rol, int $idComuna, ?int $exceptoPropiedad = null): bool
    {
        $buscado = self::normalizarRol($rol);

        return Propiedad::query()
            ->whereNotNull('rol_avaluo')
            // Al editar, la propia propiedad no cuenta como duplicado.
            ->when($exceptoPropiedad, fn ($q) => $q->whereKeyNot($exceptoPropiedad))
            ->whereHas('direccion', fn ($q) => $q->where('id_comuna', $idComuna))
            ->pluck('rol_avaluo')
            ->contains(fn (string $existente) => self::normalizarRol($existente) === $buscado);
    }

    private static function normalizarRol(string $rol): string
    {
        return collect(explode('-', $rol))
            ->map(fn (string $parte) => ltrim($parte, '0') ?: '0')
            ->implode('-');
    }

    /**
     * Sección "Mandato": lo acordado con el dueño. El corredor del mandato es quien capta
     * (el representante). Sin canje, split_canje_pct queda en null.
     *
     * @param  array<string, mixed>  $datos
     */
    protected function guardarMandato(Propiedad $propiedad, array $datos, int $idCorredor): void
    {
        $propiedad->mandatos()->create([
            'id_corredor_persona_rol' => $idCorredor,
            'estado_mandato' => 'activo',
            ...Arr::only($datos, [
                'tipo_mandato', 'comision_pactada_pct', 'permite_canje',
                'fecha_inicio', 'fecha_termino', 'codigo_interno_corredor', 'notas_confidenciales_llaves',
            ]),
            // Sin canje no hay reparto: null, para que la tabla no muestre un porcentaje que no aplica.
            'split_canje_pct' => ! empty($datos['permite_canje']) ? $datos['split_canje_pct'] : null,
        ]);
    }

    /**
     * Sección "Operación y precio": la oferta queda en borrador o, si se pidió, en revisión. Nunca se
     * publica directo: la aprueba un Administrador (RevisionPublicacionService).
     * El corredor que capta es a la vez el corredor del aviso y quien lo creó.
     *
     * @param  array<string, mixed>  $datos
     */
    protected function guardarPublicacion(Propiedad $propiedad, array $datos, int $idCorredor): void
    {
        $propiedad->publicaciones()->create([
            'id_corredor_persona_rol' => $idCorredor,
            'id_publicador_persona_rol' => $idCorredor,
            ...Arr::only($datos, ['operacion', 'titulo', 'descripcion', 'precio', 'tipo_moneda_precio', 'mostrar_direccion_exacta']),
            'gastos_comunes_referenciales' => $datos['gastos_comunes_referenciales'] ?? 0,
            ...$this->estadoSegunEnvio($datos),
        ]);
    }

    /**
     * Borrador, o en revisión (con la fecha de envío) si el corredor marcó "Enviar a revisión".
     *
     * @param  array<string, mixed>  $datos
     * @return array{estado_publicacion: string, fecha_envio_revision: CarbonInterface|null}
     */
    protected function estadoSegunEnvio(array $datos): array
    {
        $enviar = ! empty($datos['enviar_revision']);

        return [
            'estado_publicacion' => $enviar ? PublicacionPropiedad::EN_REVISION : PublicacionPropiedad::BORRADOR,
            'fecha_envio_revision' => $enviar ? now() : null,
        ];
    }

    /**
     * Sección "Dirección". La región no se guarda: se deduce de la comuna.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    protected function datosDireccion(array $datos): array
    {
        $opcionales = ['depto_casa_oficina', 'villa_condominio', 'codigo_postal', 'referencia', 'latitud', 'longitud'];

        return [
            'id_comuna' => $datos['id_comuna'],
            'calle' => $datos['calle'],
            'numero' => $datos['numero'],
            ...array_combine($opcionales, array_map(fn ($campo) => $datos[$campo] ?? null, $opcionales)),
        ];
    }

    /**
     * Paso 3: seguros y servicios básicos (opcionales).
     * El estado del seguro sale de sus fechas; un servicio al día se guarda con deuda 0.
     *
     * @param  array<string, mixed>  $datos
     */
    protected function guardarLegal(Propiedad $propiedad, array $datos): void
    {
        foreach ($datos['seguros'] ?? [] as $seguro) {
            $propiedad->seguros()->create([
                ...Arr::only($seguro, ['tipo_seguro', 'compania_aseguradora', 'numero_poliza', 'monto_cobertura', 'moneda', 'fecha_inicio', 'fecha_vencimiento']),
                'estado' => $seguro['fecha_vencimiento'] < now()->toDateString() ? 'vencido' : 'vigente',
            ]);
        }

        foreach ($datos['servicios'] ?? [] as $servicio) {
            $propiedad->servicios()->create([
                ...Arr::only($servicio, ['tipo_servicio', 'proveedor_nombre', 'identificador_cliente', 'estado_deuda', 'fecha_vencimiento']),
                'monto_deuda' => $servicio['monto_deuda'] ?? 0,
            ]);
        }
    }

    /**
     * Sección "Características": solo se guardan las que se completaron.
     *
     * @param  array<int|string, mixed>  $caracteristicas  id del catálogo => valor
     */
    protected function guardarCaracteristicas(Propiedad $propiedad, array $caracteristicas): void
    {
        $filas = collect($caracteristicas)
            ->reject(fn ($valor) => $valor === null || $valor === '')
            ->map(fn ($valor, $id) => ['id_caracteristica' => (int) $id, 'valor' => (string) $valor])
            ->values()
            ->all();

        $propiedad->caracteristicas()->createMany($filas);
    }

    /**
     * Sección "Imágenes": se guardan en storage/app/public/propiedades/{id}/.
     *
     * @param  array<int, UploadedFile>  $fotos
     */
    private function guardarFotos(Propiedad $propiedad, array $fotos): void
    {
        foreach (array_values($fotos) as $i => $foto) {
            $propiedad->multimedia()->create([
                'tipo_media' => 'imagen',
                'url' => $this->subirFoto($propiedad, $foto),
                'orden' => $i + 1,
                'es_portada' => $i === 0,
            ]);
        }
    }

    /**
     * Sube una foto y devuelve su URL relativa ("/storage/propiedades/12/abc.jpg"): funciona igual en
     * tucorredor.test y en localhost:8000. La ruta queda anotada para borrarla si algo falla.
     */
    protected function subirFoto(Propiedad $propiedad, UploadedFile $foto): string
    {
        $ruta = $foto->store("propiedades/{$propiedad->id_propiedad}", 'public');

        if ($ruta === false) {
            throw new RuntimeException("No se pudo guardar la imagen {$foto->getClientOriginalName()}.");
        }

        $this->fotosSubidas[] = $ruta;

        return '/storage/'.$ruta;
    }
}
