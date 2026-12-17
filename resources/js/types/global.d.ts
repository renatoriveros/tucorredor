import type { Auth } from '@/types/auth';
import type { Perfil } from '@/types/perfiles';
import type { Team } from '@/types/teams';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            teams: Team[];
            /** Perfil activo de la sesión (null antes de elegirlo). */
            perfil: Perfil | null;
            /** Todos los perfiles activos de la persona (selector del menú). */
            perfiles: Perfil[];
            [key: string]: unknown;
        };
    }
}
