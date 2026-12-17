/**
 * Menú lateral según el perfil activo: cada rol tiene su archivo (menu/corredor.ts…).
 * Para darle módulos a un rol nuevo, crea menu/<vista>.ts y agrégalo aquí.
 * Propietario, comprador y proveedor, por ahora, solo tienen su inicio.
 */
import { LayoutGrid } from 'lucide-react';
import { dashboard } from '@/routes';
import type { NavItem, VistaPerfil } from '@/types';
import { menuCorredor } from './corredor';

export function menuDelPerfil(
    vista: VistaPerfil | undefined,
    team: string,
): NavItem[] {
    if (vista === 'corredor') {
        return menuCorredor(team);
    }

    return [{ title: 'Inicio', href: dashboard(team), icon: LayoutGrid }];
}
