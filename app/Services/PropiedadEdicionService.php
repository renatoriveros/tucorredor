<?php

namespace App\Services;

use App\Models\Propiedad;
use App\Models\PropiedadMultimedia;
use App\Models\PublicacionPropiedad;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * "Editar inmueble": carga una propiedad en el mismo formulario de 3 pasos y guarda los cambios.
 * Reutiliza las piezas de PropiedadService (dirección, características, legal, subir fotos).
 *
 * Tablas: direcciones, propiedades, mandatos_propiedad y publicaciones_propiedad (se actualiza el más
 * reciente), propiedad_caracteristicas, seguros_propiedad y servicios_basicos_propiedad (se reemplazan),
 * propiedad_multimedia (se conservan, borran o agregan fotos). Página: pages/corredor/propiedades/edit.tsx.
 */
class PropiedadEdicionService extends PropiedadService
{
    private const CAMPOS_MANDATO = ['tipo_mandato', 'comision_pactada_pct', 'permite_canje', 'fecha_inicio', 'fecha_termino', 'codigo_interno_corredor', 'notas_confidenciales_llaves'];

    private const CAMPOS_PUBLICACION = ['operacion', 'titulo', 'descripcion', 'precio', 'tipo_moneda_precio', 'mostrar_direccion_exacta'];

    /** Solo se edita una propiedad del corredor: la representa o tiene su mandato (ver Propiedad::scopeDelCorredor). */
    public function esDelCorredor(Propiedad $propiedad, int $idPerfil): bool
    {
        return Propiedad::delCorredor($idPerfil)->whereKey($propiedad->id_propiedad)->exists();
    }

    /**
     * Los datos de la propiedad con la misma forma que el formulario (todo como texto), el dueño
     * para mostrarlo ya elegido y las fotos guardadas.
     *
     * @return array{propiedad: array<string, mixed>, aviso: array{estado: string|null, motivo_rechazo: string|null}, propietario: array<string, mixed>|null, fotos: array<int, array{id: int, url: string}>}
     */
    public function datosEdicion(Propiedad $p): array
    {
        $p->load(['direccion.comuna', 'mandatoActual', 'publicacionActual.ultimaRevision', 'caracteristicas', 'seguros', 'servicios', 'multimedia', 'propietario.persona']);
        $d = $p->direccion;
        $m = $p->mandatoActual;
        $pub = $p->publicacionActual;
        $texto = fn (mixed $v) => $v === null ? '' : (string) $v;

        $propiedad = [
            'id_propietario' => (string) $p->id_propietario,
            ...array_map($texto, Arr::only($p->getAttributes(), [
                'id_tipo_propiedad', 'rol_avaluo', 'superficie_total_m2', 'superficie_util_m2', 'anio_construccion',
                'estado_conservacion', 'estado_ocupacion', 'conservador', 'inscripcion_fojas', 'inscripcion_numero',
                'inscripcion_anio', 'avaluo_fiscal',
            ])),
            'superficie_total_m2' => self::monto($p->superficie_total_m2),
            'superficie_util_m2' => self::monto($p->superficie_util_m2),
            'id_region' => (string) $d->comuna->id_region,
            ...array_map($texto, Arr::only($d->getAttributes(), ['id_comuna', 'calle', 'numero', 'depto_casa_oficina', 'villa_condominio', 'codigo_postal', 'referencia', 'latitud', 'longitud'])),

            // Mandato más reciente (las propiedades antiguas podrían no tener: quedan los valores por defecto).
            'tipo_mandato' => $m->tipo_mandato ?? 'abierto',
            'comision_pactada_pct' => self::monto($m?->comision_pactada_pct) ?: '2',
            'permite_canje' => $m === null || $m->permite_canje ? '1' : '0',
            'split_canje_pct' => self::monto($m?->split_canje_pct) ?: '50',
            'fecha_inicio' => $m?->fecha_inicio->toDateString() ?? now()->toDateString(),
            'fecha_termino' => $m?->fecha_termino?->toDateString() ?? '',
            'codigo_interno_corredor' => $texto($m?->codigo_interno_corredor),
            'notas_confidenciales_llaves' => $texto($m?->notas_confidenciales_llaves),

            // Publicación más reciente.
            'operacion' => $pub->operacion ?? '',
            'tipo_moneda_precio' => $pub->tipo_moneda_precio ?? 'UF',
            'precio' => self::monto($pub?->precio),
            'gastos_comunes_referenciales' => self::monto($pub?->gastos_comunes_referenciales) === '0' ? '' : self::monto($pub?->gastos_comunes_referenciales),
            'titulo' => $pub->titulo ?? '',
            'descripcion' => $pub->descripcion ?? '',
            'mostrar_direccion_exacta' => $pub?->mostrar_direccion_exacta ? '1' : '0',
            // Marcado si ya va a revisión o está publicado (un publicado también necesita fotos).
            'enviar_revision' => in_array($pub?->estado_publicacion, [PublicacionPropiedad::EN_REVISION, PublicacionPropiedad::ACTIVA], true) ? '1' : '0',

            'caracteristicas' => $p->caracteristicas->mapWithKeys(fn ($c) => [$c->id_caracteristica => $c->valor])->all() ?: new \stdClass,
            'seguros' => $p->seguros->map(fn ($s) => [
                ...Arr::only($s->getAttributes(), ['tipo_seguro', 'compania_aseguradora', 'numero_poliza', 'moneda']),
                'monto_cobertura' => self::monto($s->monto_cobertura),
                'fecha_inicio' => $s->fecha_inicio->toDateString(),
                'fecha_vencimiento' => $s->fecha_vencimiento->toDateString(),
            ])->values()->all(),
            'servicios' => $p->servicios->map(fn ($s) => [
                ...Arr::only($s->getAttributes(), ['tipo_servicio', 'proveedor_nombre', 'identificador_cliente']),
                // "no_enlazado" no se elige a mano: se muestra sin estado para que el corredor lo indique.
                'estado_deuda' => in_array($s->estado_deuda, ['al_dia', 'pendiente', 'en_mora'], true) ? $s->estado_deuda : '',
                'monto_deuda' => $s->estado_deuda === 'al_dia' ? '' : self::monto($s->monto_deuda),
                'fecha_vencimiento' => $s->fecha_vencimiento?->toDateString() ?? '',
            ])->values()->all(),
        ];

        $persona = $p->propietario?->persona;

        return [
            'propiedad' => $propiedad,
            // Estado del aviso: la sección "Operación y precio" explica qué pasará al guardar.
            'aviso' => [
                'estado' => $pub?->estado_publicacion,
                'motivo_rechazo' => $pub?->estado_publicacion === PublicacionPropiedad::RECHAZADA ? $pub->ultimaRevision?->motivo : null,
            ],
            'propietario' => $persona ? [
                'id' => $p->id_propietario,
                'nombre' => $persona->nombre_completo,
                'rol' => PerfilService::ROLES[$p->propietario->id_entidad_rol]['nombre'] ?? 'Propietario',
            ] : null,
            'fotos' => $p->multimedia->where('tipo_media', 'imagen')
                ->map(fn (PropiedadMultimedia $f) => ['id' => $f->id_propiedad_multimedia, 'url' => $f->url])
                ->values()->all(),
        ];
    }

    /**
     * Guarda los cambios en una transacción. Las fotos que se quitan se borran del disco recién
     * después de confirmar; si algo falla, se borran las nuevas que alcanzaron a subirse.
     *
     * @param  array<string, mixed>  $datos  Validados por UpdatePropiedadRequest.
     * @param  array<int, UploadedFile>  $fotosNuevas
     * @param  list<string>  $ordenFotos  ["g:12", "n:0"…] (ver UpdatePropiedadRequest).
     *
     * @throws Throwable
     */
    public function actualizar(Propiedad $propiedad, array $datos, array $fotosNuevas, array $ordenFotos): void
    {
        $this->fotosSubidas = [];

        try {
            $borrar = DB::transaction(function () use ($propiedad, $datos, $fotosNuevas, $ordenFotos) {
                $propiedad->direccion->update($this->datosDireccion($datos));
                $propiedad->update(Arr::only($datos, [
                    'id_propietario', 'id_tipo_propiedad', 'rol_avaluo', 'superficie_util_m2', 'superficie_total_m2',
                    'anio_construccion', 'estado_conservacion', 'estado_ocupacion', 'conservador', 'inscripcion_fojas',
                    'inscripcion_numero', 'inscripcion_anio', 'avaluo_fiscal',
                ]) + array_fill_keys(['rol_avaluo', 'superficie_util_m2', 'anio_construccion', 'estado_conservacion', 'estado_ocupacion', 'conservador', 'inscripcion_fojas', 'inscripcion_numero', 'inscripcion_anio', 'avaluo_fiscal'], null));

                $this->actualizarMandato($propiedad, $datos);

                // Listas: se reemplazan completas (es lo que el corredor ve en el formulario).
                $propiedad->caracteristicas()->delete();
                $this->guardarCaracteristicas($propiedad, $datos['caracteristicas'] ?? []);
                $propiedad->seguros()->delete();
                $propiedad->servicios()->delete();
                $this->guardarLegal($propiedad, $datos);

                // Las fotos van antes del aviso: si cambiaron, un aviso publicado vuelve a revisión.
                $rutasQuitadas = $this->ordenarFotos($propiedad, $fotosNuevas, $ordenFotos);
                $this->actualizarPublicacion($propiedad, $datos, $fotosNuevas !== [] || $rutasQuitadas !== []);

                return $rutasQuitadas;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($this->fotosSubidas);

            throw $e;
        }

        Storage::disk('public')->delete($borrar);
    }

    /** @param  array<string, mixed>  $datos */
    private function actualizarMandato(Propiedad $propiedad, array $datos): void
    {
        $campos = [
            ...Arr::only($datos, self::CAMPOS_MANDATO) + ['fecha_termino' => null, 'codigo_interno_corredor' => null, 'notas_confidenciales_llaves' => null],
            'split_canje_pct' => ! empty($datos['permite_canje']) ? $datos['split_canje_pct'] : null,
        ];

        $propiedad->mandatoActual
            ? $propiedad->mandatoActual->update($campos)
            : $this->guardarMandato($propiedad, $datos, (int) ($propiedad->id_representante ?? $propiedad->id_propietario));
    }

    /**
     * Estado del aviso al guardar:
     *   - borrador, rechazado o en revisión: "Enviar a revisión" marcado → en revisión; si no → borrador.
     *   - publicado: precio y gastos comunes se actualizan al tiro; si cambió el título, la
     *     descripción o las fotos, vuelve a revisión y sale de la vitrina hasta que lo aprueben.
     *   - pausado, cerrado o cancelado: no se tocan desde aquí.
     *
     * @param  array<string, mixed>  $datos
     */
    private function actualizarPublicacion(Propiedad $propiedad, array $datos, bool $cambiaronFotos): void
    {
        $publicacion = $propiedad->publicacionActual;

        if ($publicacion === null) {
            $this->guardarPublicacion($propiedad, $datos, (int) ($propiedad->id_representante ?? $propiedad->id_propietario));

            return;
        }

        $estado = $publicacion->estado_publicacion;
        $cambios = [];

        if (in_array($estado, [...PublicacionPropiedad::ENVIABLES, PublicacionPropiedad::EN_REVISION], true)) {
            $cambios = $this->estadoSegunEnvio($datos);

            // Si ya estaba en revisión, conserva su lugar en la fila del revisor.
            if ($estado === PublicacionPropiedad::EN_REVISION && $cambios['estado_publicacion'] === PublicacionPropiedad::EN_REVISION) {
                $cambios['fecha_envio_revision'] = $publicacion->fecha_envio_revision;
            }
        } elseif ($estado === PublicacionPropiedad::ACTIVA) {
            $cambioContenido = $cambiaronFotos
                || $publicacion->titulo !== $datos['titulo']
                || $publicacion->descripcion !== $datos['descripcion'];

            if ($cambioContenido) {
                $cambios = ['estado_publicacion' => PublicacionPropiedad::EN_REVISION, 'fecha_envio_revision' => now()];
            }
        }

        $publicacion->update([
            ...Arr::only($datos, self::CAMPOS_PUBLICACION),
            'gastos_comunes_referenciales' => $datos['gastos_comunes_referenciales'] ?? 0,
            ...$cambios,
        ]);
    }

    /**
     * Deja las fotos en el orden pedido (la primera es la portada): conserva las guardadas que
     * aparecen, sube las nuevas y borra las guardadas que no aparecen. Una nueva que no aparece en
     * el orden va al final. Devuelve las rutas de disco a borrar después de confirmar.
     *
     * @param  array<int, UploadedFile>  $fotosNuevas
     * @param  list<string>  $ordenFotos
     * @return list<string>
     */
    private function ordenarFotos(Propiedad $propiedad, array $fotosNuevas, array $ordenFotos): array
    {
        $guardadas = $propiedad->multimedia()->where('tipo_media', 'imagen')->get()->keyBy('id_propiedad_multimedia');
        $nuevas = array_values($fotosNuevas);
        $orden = array_values(array_unique([
            ...$ordenFotos,
            ...array_map(fn ($i) => "n:{$i}", array_keys($nuevas)),
        ]));

        $conservadas = [];

        foreach ($orden as $posicion => $clave) {
            [$tipo, $numero] = explode(':', $clave);
            $atributos = ['orden' => $posicion + 1, 'es_portada' => $posicion === 0];

            if ($tipo === 'g' && $guardadas->has((int) $numero)) {
                $guardadas[(int) $numero]->update($atributos);
                $conservadas[] = (int) $numero;
            } elseif ($tipo === 'n' && isset($nuevas[(int) $numero])) {
                $propiedad->multimedia()->create([
                    'tipo_media' => 'imagen',
                    'url' => $this->subirFoto($propiedad, $nuevas[(int) $numero]),
                    ...$atributos,
                ]);
            }
        }

        // Las guardadas que no vienen en el orden se quitan (modelKeys: ids reales, no posiciones).
        $quitadas = $guardadas->reject(fn (PropiedadMultimedia $f) => in_array($f->id_propiedad_multimedia, $conservadas, true));
        PropiedadMultimedia::query()->whereKey($quitadas->modelKeys())->delete();

        return array_values($quitadas->map(fn (PropiedadMultimedia $f) => ltrim(str_replace('/storage/', '', $f->url), '/'))->all());
    }

    /** "650000.00" → "650000", "5250.50" → "5250.50", null → "" (como lo escribe el formulario). */
    private static function monto(mixed $valor): string
    {
        return $valor === null ? '' : preg_replace('/\.0+$/', '', (string) $valor);
    }
}
