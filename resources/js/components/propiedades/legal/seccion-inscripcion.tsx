/**
 * Paso 3 · "Inscripción y avalúo": dónde está inscrita la propiedad en el Conservador de Bienes
 * Raíces (fojas, número y año) y su avalúo fiscal del SII. Columnas de propiedades; opcional,
 * pero la inscripción va completa o vacía (reglas-legal.ts ↔ ReglasLegal.php).
 */
import { Input } from '@/components/ui/input';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { montoChileno } from '@/lib/propiedades';
import { Campo, ConUnidad, hayErrorEn, Seccion } from '../campos';

export default function SeccionInscripcion({
    formulario,
}: {
    formulario: FormularioPropiedad;
}) {
    const { campo, data, errors } = formulario;

    return (
        <Seccion
            titulo="Inscripción y avalúo"
            descripcion="Los datos del certificado de dominio vigente. Si completas uno de la inscripción, completa los cuatro."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(errors, [
                'conservador',
                'inscripcion_fojas',
                'inscripcion_numero',
                'inscripcion_anio',
                'avaluo_fiscal',
            ])}
        >
            <div className="grid gap-4 md:grid-cols-4">
                <Campo
                    id="conservador"
                    label="Conservador"
                    error={errors.conservador}
                    opcional
                    className="md:col-span-4"
                >
                    <Input
                        {...campo('conservador')}
                        maxLength={100}
                        placeholder="Santiago"
                    />
                </Campo>
                <Campo
                    id="inscripcion_fojas"
                    label="Fojas"
                    error={errors.inscripcion_fojas}
                    opcional
                >
                    <Input
                        {...campo('inscripcion_fojas')}
                        inputMode="numeric"
                        placeholder="12345"
                    />
                </Campo>
                <Campo
                    id="inscripcion_numero"
                    label="Número"
                    error={errors.inscripcion_numero}
                    opcional
                >
                    <Input
                        {...campo('inscripcion_numero')}
                        inputMode="numeric"
                        placeholder="6789"
                    />
                </Campo>
                <Campo
                    id="inscripcion_anio"
                    label="Año"
                    error={errors.inscripcion_anio}
                    opcional
                >
                    <Input
                        {...campo('inscripcion_anio')}
                        inputMode="numeric"
                        placeholder="2015"
                    />
                </Campo>
                <Campo
                    id="avaluo_fiscal"
                    label="Avalúo fiscal"
                    error={errors.avaluo_fiscal}
                    opcional
                >
                    <ConUnidad unidad="CLP">
                        <Input
                            {...campo('avaluo_fiscal')}
                            value={montoChileno(data.avaluo_fiscal)}
                            inputMode="numeric"
                            placeholder="85.000.000"
                            className="pr-12"
                        />
                    </ConUnidad>
                </Campo>
            </div>
        </Seccion>
    );
}
