/**
 * Logo compacto de TuCorredor para el sidebar y el header de la app.
 * El texto hereda el color del contenedor (blanco en el sidebar azul marino).
 */
export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-brand-amber text-sm font-bold text-white">
                TC
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-bold">
                    TuCorredor
                </span>
                <span className="truncate text-[11px] leading-tight opacity-70">
                    Gestión Inmobiliaria Integral
                </span>
            </div>
        </>
    );
}
