<?php

namespace Database\Seeders\Datos;

/**
 * División político-administrativa de Chile: las 56 provincias y 346 comunas, por región.
 *
 * La llave es el id_region de la tabla regiones (el mismo número oficial de la región).
 * Lo usa ComunasSeeder para completar las tablas provincias y comunas.
 */
final class TerritorioChile
{
    /** @var array<int, array<string, list<string>>> id_region => [provincia => [comunas]] */
    public const PROVINCIAS = [
        // Arica y Parinacota
        15 => [
            'Arica' => ['Arica', 'Camarones'],
            'Parinacota' => ['Putre', 'General Lagos'],
        ],
        // Tarapacá
        1 => [
            'Iquique' => ['Iquique', 'Alto Hospicio'],
            'Tamarugal' => ['Pozo Almonte', 'Camiña', 'Colchane', 'Huara', 'Pica'],
        ],
        // Antofagasta
        2 => [
            'Antofagasta' => ['Antofagasta', 'Mejillones', 'Sierra Gorda', 'Taltal'],
            'El Loa' => ['Calama', 'Ollagüe', 'San Pedro de Atacama'],
            'Tocopilla' => ['Tocopilla', 'María Elena'],
        ],
        // Atacama
        3 => [
            'Copiapó' => ['Copiapó', 'Caldera', 'Tierra Amarilla'],
            'Chañaral' => ['Chañaral', 'Diego de Almagro'],
            'Huasco' => ['Vallenar', 'Alto del Carmen', 'Freirina', 'Huasco'],
        ],
        // Coquimbo
        4 => [
            'Elqui' => ['La Serena', 'Coquimbo', 'Andacollo', 'La Higuera', 'Paihuano', 'Vicuña'],
            'Choapa' => ['Illapel', 'Canela', 'Los Vilos', 'Salamanca'],
            'Limarí' => ['Ovalle', 'Combarbalá', 'Monte Patria', 'Punitaqui', 'Río Hurtado'],
        ],
        // Valparaíso
        5 => [
            'Valparaíso' => ['Valparaíso', 'Casablanca', 'Concón', 'Juan Fernández', 'Puchuncaví', 'Quintero', 'Viña del Mar'],
            'Isla de Pascua' => ['Isla de Pascua'],
            'Los Andes' => ['Los Andes', 'Calle Larga', 'Rinconada', 'San Esteban'],
            'Petorca' => ['La Ligua', 'Cabildo', 'Papudo', 'Petorca', 'Zapallar'],
            'Quillota' => ['Quillota', 'La Calera', 'Hijuelas', 'La Cruz', 'Nogales'],
            'San Antonio' => ['San Antonio', 'Algarrobo', 'Cartagena', 'El Quisco', 'El Tabo', 'Santo Domingo'],
            'San Felipe de Aconcagua' => ['San Felipe', 'Catemu', 'Llaillay', 'Panquehue', 'Putaendo', 'Santa María'],
            'Marga Marga' => ['Quilpué', 'Limache', 'Olmué', 'Villa Alemana'],
        ],
        // Metropolitana de Santiago
        13 => [
            'Santiago' => [
                'Santiago', 'Cerrillos', 'Cerro Navia', 'Conchalí', 'El Bosque', 'Estación Central', 'Huechuraba',
                'Independencia', 'La Cisterna', 'La Florida', 'La Granja', 'La Pintana', 'La Reina', 'Las Condes',
                'Lo Barnechea', 'Lo Espejo', 'Lo Prado', 'Macul', 'Maipú', 'Ñuñoa', 'Pedro Aguirre Cerda', 'Peñalolén',
                'Providencia', 'Pudahuel', 'Quilicura', 'Quinta Normal', 'Recoleta', 'Renca', 'San Joaquín',
                'San Miguel', 'San Ramón', 'Vitacura',
            ],
            'Cordillera' => ['Puente Alto', 'Pirque', 'San José de Maipo'],
            'Chacabuco' => ['Colina', 'Lampa', 'Tiltil'],
            'Maipo' => ['San Bernardo', 'Buin', 'Calera de Tango', 'Paine'],
            'Melipilla' => ['Melipilla', 'Alhué', 'Curacaví', 'María Pinto', 'San Pedro'],
            'Talagante' => ['Talagante', 'El Monte', 'Isla de Maipo', 'Padre Hurtado', 'Peñaflor'],
        ],
        // Libertador General Bernardo O'Higgins
        6 => [
            'Cachapoal' => [
                'Rancagua', 'Codegua', 'Coinco', 'Coltauco', 'Doñihue', 'Graneros', 'Las Cabras', 'Machalí', 'Malloa',
                'Mostazal', 'Olivar', 'Peumo', 'Pichidegua', 'Quinta de Tilcoco', 'Rengo', 'Requínoa', 'San Vicente',
            ],
            'Cardenal Caro' => ['Pichilemu', 'La Estrella', 'Litueche', 'Marchigüe', 'Navidad', 'Paredones'],
            'Colchagua' => ['San Fernando', 'Chépica', 'Chimbarongo', 'Lolol', 'Nancagua', 'Palmilla', 'Peralillo', 'Placilla', 'Pumanque', 'Santa Cruz'],
        ],
        // Maule
        7 => [
            'Talca' => ['Talca', 'Constitución', 'Curepto', 'Empedrado', 'Maule', 'Pelarco', 'Pencahue', 'Río Claro', 'San Clemente', 'San Rafael'],
            'Cauquenes' => ['Cauquenes', 'Chanco', 'Pelluhue'],
            'Curicó' => ['Curicó', 'Hualañé', 'Licantén', 'Molina', 'Rauco', 'Romeral', 'Sagrada Familia', 'Teno', 'Vichuquén'],
            'Linares' => ['Linares', 'Colbún', 'Longaví', 'Parral', 'Retiro', 'San Javier', 'Villa Alegre', 'Yerbas Buenas'],
        ],
        // Ñuble
        16 => [
            'Diguillín' => ['Chillán', 'Bulnes', 'Chillán Viejo', 'El Carmen', 'Pemuco', 'Pinto', 'Quillón', 'San Ignacio', 'Yungay'],
            'Itata' => ['Quirihue', 'Cobquecura', 'Coelemu', 'Ninhue', 'Portezuelo', 'Ránquil', 'Treguaco'],
            'Punilla' => ['San Carlos', 'Coihueco', 'Ñiquén', 'San Fabián', 'San Nicolás'],
        ],
        // Biobío
        8 => [
            'Concepción' => [
                'Concepción', 'Coronel', 'Chiguayante', 'Florida', 'Hualqui', 'Lota', 'Penco', 'San Pedro de la Paz',
                'Santa Juana', 'Talcahuano', 'Tomé', 'Hualpén',
            ],
            'Arauco' => ['Lebu', 'Arauco', 'Cañete', 'Contulmo', 'Curanilahue', 'Los Álamos', 'Tirúa'],
            'Biobío' => [
                'Los Ángeles', 'Antuco', 'Cabrero', 'Laja', 'Mulchén', 'Nacimiento', 'Negrete', 'Quilaco', 'Quilleco',
                'San Rosendo', 'Santa Bárbara', 'Tucapel', 'Yumbel', 'Alto Biobío',
            ],
        ],
        // La Araucanía
        9 => [
            'Cautín' => [
                'Temuco', 'Carahue', 'Cunco', 'Curarrehue', 'Freire', 'Galvarino', 'Gorbea', 'Lautaro', 'Loncoche',
                'Melipeuco', 'Nueva Imperial', 'Padre Las Casas', 'Perquenco', 'Pitrufquén', 'Pucón', 'Saavedra',
                'Teodoro Schmidt', 'Toltén', 'Vilcún', 'Villarrica', 'Cholchol',
            ],
            'Malleco' => ['Angol', 'Collipulli', 'Curacautín', 'Ercilla', 'Lonquimay', 'Los Sauces', 'Lumaco', 'Purén', 'Renaico', 'Traiguén', 'Victoria'],
        ],
        // Los Ríos
        14 => [
            'Valdivia' => ['Valdivia', 'Corral', 'Lanco', 'Los Lagos', 'Máfil', 'Mariquina', 'Paillaco', 'Panguipulli'],
            'Ranco' => ['La Unión', 'Futrono', 'Lago Ranco', 'Río Bueno'],
        ],
        // Los Lagos
        10 => [
            'Llanquihue' => ['Puerto Montt', 'Calbuco', 'Cochamó', 'Fresia', 'Frutillar', 'Los Muermos', 'Llanquihue', 'Maullín', 'Puerto Varas'],
            'Chiloé' => ['Castro', 'Ancud', 'Chonchi', 'Curaco de Vélez', 'Dalcahue', 'Puqueldón', 'Queilén', 'Quellón', 'Quemchi', 'Quinchao'],
            'Osorno' => ['Osorno', 'Puerto Octay', 'Purranque', 'Puyehue', 'Río Negro', 'San Juan de la Costa', 'San Pablo'],
            'Palena' => ['Chaitén', 'Futaleufú', 'Hualaihué', 'Palena'],
        ],
        // Aysén del General Carlos Ibáñez del Campo
        11 => [
            'Coyhaique' => ['Coyhaique', 'Lago Verde'],
            'Aysén' => ['Aysén', 'Cisnes', 'Guaitecas'],
            'Capitán Prat' => ['Cochrane', "O'Higgins", 'Tortel'],
            'General Carrera' => ['Chile Chico', 'Río Ibáñez'],
        ],
        // Magallanes y de la Antártica Chilena
        12 => [
            'Magallanes' => ['Punta Arenas', 'Laguna Blanca', 'Río Verde', 'San Gregorio'],
            'Antártica Chilena' => ['Cabo de Hornos', 'Antártica'],
            'Tierra del Fuego' => ['Porvenir', 'Primavera', 'Timaukel'],
            'Última Esperanza' => ['Natales', 'Torres del Paine'],
        ],
    ];
}
