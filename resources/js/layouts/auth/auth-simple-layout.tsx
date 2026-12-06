import { Link } from '@inertiajs/react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
            <div className="w-full max-w-sm">
                <div className="flex flex-col gap-6">
                    <Link
                        href={home()}
                        className="flex items-center justify-center gap-3"
                    >
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#0f294a] text-sm font-bold text-white">
                            TC
                        </div>
                        <div className="flex flex-col leading-tight">
                            <span className="text-base font-bold text-[#0f294a]">
                                TuCorredor
                            </span>
                            <span className="text-[11px] text-muted-foreground">
                                Gestión Inmobiliaria Real
                            </span>
                        </div>
                    </Link>

                    <div className="flex flex-col gap-6 rounded-xl border bg-card p-6 shadow-sm md:p-8">
                        <div className="space-y-1.5 text-center">
                            <h1 className="text-xl font-bold text-foreground">
                                {title}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}
