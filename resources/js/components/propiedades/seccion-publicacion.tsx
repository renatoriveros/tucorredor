/**
 * Tarjeta plegable "Aviso" de "Crear propiedad": gastos comunes, título, descripción y si se envía a
 * revisión (la operación y el precio están en "Lo esencial", campos-oferta.tsx).
 * Se guarda en publicaciones_propiedad, en la misma transacción que la propiedad, como borrador
 * o en revisión si se marca "Enviar a revisión" (PropiedadService / PropiedadEdicionService).
 * Nunca se publica directo: sale en la vitrina cuando un Administrador lo aprueba. Al editar
 * explica qué pasará según el estado del aviso (aviso.estado).
 * Reglas: lib/propiedades/reglas-publicacion.ts ↔ Requests/Concerns/ReglasPublicacion.php.
 */
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    EstadoAviso,
    FormularioPropiedad,
} from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES_PUBLICACION, montoChileno } from '@/lib/propiedades';
import type { CampoPropiedad } from '@/lib/propiedades';
import { cn } from '@/lib/utils';
import { Campo, ConUnidad, hayErrorEn, Seccion, selectClass } from './campos';

/** Campos de esta tarjeta: si alguno tiene error, la tarjeta se abre. */
const CAMPOS = [
    'gastos_comunes_referenciales',
    'titulo',
    'descripcion',
    'mostrar_direccion_exacta',
    'enviar_revision',
];

export default function SeccionPublicacion({
    formulario,
    aviso,
}: {
    formulario: FormularioPropiedad;
    /** Solo al editar. */
    aviso?: EstadoAviso;
}) {
    const { campo, cambiar, data, errors } = formulario;
    const enviar = data.enviar_revision === '1';
    const estado = aviso?.estado ?? 'borrador';
    // Desde estos estados el corredor decide si lo envía; los demás se explican con un texto.
    const decide = ['borrador', 'rechazada', 'en_revision'].includes(estado);

    /** Casilla Sí/No guardada como '1' / '0'. */
    const casilla = (nombre: CampoPropiedad, texto: string, ayuda: string) => (
        <div className="grid content-start gap-1">
            <Label className="flex items-center gap-2 font-normal">
                <Checkbox
                    id={nombre}
                    checked={data[nombre] === '1'}
                    onCheckedChange={(v) =>
                        cambiar(nombre, v === true ? '1' : '0')
                    }
                />
                {texto}
            </Label>
            <p className="pl-6 text-sm text-muted-foreground">{ayuda}</p>
        </div>
    );

    return (
        <Seccion
            id="seccion-publicacion"
            titulo="Aviso"
            descripcion="Título, descripción y gastos comunes. Puedes dejarlo como borrador: el título y la descripción se piden recién al enviarlo a revisión."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(errors, CAMPOS)}
        >
            <div className="grid gap-4 md:grid-cols-2">
                <Campo
                    id="gastos_comunes_referenciales"
                    label="Gastos comunes"
                    opcional
                    error={errors.gastos_comunes_referenciales}
                >
                    <ConUnidad unidad="CLP">
                        <Input
                            {...campo('gastos_comunes_referenciales')}
                            value={montoChileno(
                                data.gastos_comunes_referenciales,
                            )}
                            inputMode="numeric"
                            className="pr-12"
                            placeholder="95.000"
                        />
                    </ConUnidad>
                </Campo>

                <Campo
                    id="titulo"
                    label="Título del aviso"
                    error={errors.titulo}
                    largo={data.titulo.length}
                    limite={LIMITES_PUBLICACION.titulo}
                    className="md:col-span-2"
                >
                    <Input
                        {...campo('titulo')}
                        maxLength={LIMITES_PUBLICACION.titulo}
                        aria-required={enviar}
                        placeholder="Ej.: Depto 2D2B con terraza a pasos del metro"
                    />
                </Campo>

                <Campo
                    id="descripcion"
                    label="Descripción"
                    error={errors.descripcion}
                    largo={data.descripcion.length}
                    limite={LIMITES_PUBLICACION.descripcion}
                    className="md:col-span-2"
                >
                    <textarea
                        {...campo('descripcion')}
                        className={cn(selectClass, 'h-auto min-h-28')}
                        maxLength={LIMITES_PUBLICACION.descripcion}
                        rows={5}
                        aria-required={enviar}
                        placeholder="Lo que hace especial a la propiedad: luz, vista, barrio, transporte… (mínimo 30 caracteres)"
                    />
                </Campo>

                {casilla(
                    'mostrar_direccion_exacta',
                    'Mostrar la dirección exacta en el aviso',
                    'Si no la marcas, el aviso muestra solo la comuna.',
                )}

                {aviso?.motivo_rechazo && (
                    <p className="rounded-lg bg-destructive/10 p-3 text-sm text-destructive">
                        <strong>El administrador rechazó el aviso:</strong>{' '}
                        {aviso.motivo_rechazo}
                    </p>
                )}

                {decide ? (
                    <div
                        className={cn(
                            'rounded-lg border p-3 transition-colors',
                            enviar && 'border-brand-amber bg-brand-amber/10',
                        )}
                    >
                        {casilla(
                            'enviar_revision',
                            'Enviar a revisión al guardar',
                            enviar
                                ? 'Un administrador lo revisará y, si lo aprueba, saldrá en la vitrina. Necesita título, descripción y al menos una foto.'
                                : 'Quedará como borrador: podrás enviarlo a revisión después.',
                        )}
                    </div>
                ) : (
                    <p className="rounded-lg border p-3 text-sm text-muted-foreground">
                        {estado === 'activa'
                            ? 'El aviso está publicado. El precio y los gastos comunes se actualizan al guardar; si cambias el título, la descripción o las fotos, vuelve a revisión y sale de la vitrina hasta que lo aprueben.'
                            : 'El aviso está cerrado o pausado: estos cambios no lo vuelven a publicar.'}
                    </p>
                )}
            </div>
        </Seccion>
    );
}
