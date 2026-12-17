/**
 * Campo de RUT: agrega puntos y guion mientras se escribe, acepta solo dígitos y K,
 * limita el largo y avisa al salir del campo si el dígito verificador no corresponde.
 */
import { useState } from 'react';
import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { formatearRut, RUT_LARGO_MAXIMO, rutValido } from '@/lib/rut';

type Props = Omit<
    ComponentProps<typeof Input>,
    'value' | 'defaultValue' | 'onChange' | 'type'
> & {
    /** Error que viene del servidor (ej. "El RUT o la contraseña son incorrectos."). */
    error?: string;
    /** Avisa el RUT formateado cada vez que cambia (para quien necesite leerlo, como el buscador). */
    onValor?: (rut: string) => void;
};

export default function RutInput({
    id,
    error,
    onBlur,
    onValor,
    ...props
}: Props) {
    const [valor, setValor] = useState('');
    const [errorLocal, setErrorLocal] = useState<string>();
    const mensaje = errorLocal ?? error;

    return (
        <>
            <Input
                {...props}
                id={id}
                type="text"
                inputMode="text"
                autoCapitalize="characters"
                spellCheck={false}
                maxLength={RUT_LARGO_MAXIMO}
                value={valor}
                onChange={(e) => {
                    const formateado = formatearRut(e.target.value);
                    setValor(formateado);
                    onValor?.(formateado);
                    setErrorLocal(undefined);
                }}
                onBlur={(e) => {
                    if (valor !== '' && !rutValido(valor)) {
                        setErrorLocal(
                            'El RUT ingresado no es válido. Revisa el número y el dígito verificador.',
                        );
                    }

                    onBlur?.(e);
                }}
                aria-invalid={!!mensaje}
                aria-describedby={mensaje ? `${id}-error` : undefined}
            />
            <InputError id={`${id}-error`} message={mensaje} />
        </>
    );
}
