<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdmMunicipalCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('modulos')->insert([
            ['clave' => 'PADRON', 'nombre' => 'Padrón de Habitantes', 'descripcion' => 'Registro y consulta del padrón ciudadano', 'orden' => 1],
            ['clave' => 'TRAMITES', 'nombre' => 'Trámites y Constancias', 'descripcion' => 'Solicitudes, plantillas y emisión de documentos', 'orden' => 2],
            ['clave' => 'CAJA', 'nombre' => 'Control de Caja', 'descripcion' => 'Ingresos, egresos, recibos y cortes de caja', 'orden' => 3],
            ['clave' => 'OBRAS', 'nombre' => 'Obras y Reportes', 'descripcion' => 'Seguimiento de obra pública y reportes ciudadanos', 'orden' => 4],
            ['clave' => 'ADMIN', 'nombre' => 'Administración y Configuración', 'descripcion' => 'Entidades, usuarios, roles, periodos y respaldos', 'orden' => 5],
        ]);

        DB::table('cat_parentescos')->insert([
            ['nombre' => 'Padre / Madre'], ['nombre' => 'Hijo / Hija'],
            ['nombre' => 'Cónyuge / Pareja'], ['nombre' => 'Hermano / Hermana'],
            ['nombre' => 'Tutor / Dependiente'],
        ]);

        DB::table('metodos_pago')->insert([
            ['entidad_id' => null, 'nombre' => 'Efectivo', 'requiere_referencia' => 0],
            ['entidad_id' => null, 'nombre' => 'Transferencia bancaria', 'requiere_referencia' => 1],
            ['entidad_id' => null, 'nombre' => 'Depósito bancario', 'requiere_referencia' => 1],
            ['entidad_id' => null, 'nombre' => 'Cheque', 'requiere_referencia' => 1],
        ]);

        DB::table('cat_categorias_reporte')->insert([
            ['entidad_id' => null, 'nombre' => 'Agua potable'],
            ['entidad_id' => null, 'nombre' => 'Alumbrado público'],
            ['entidad_id' => null, 'nombre' => 'Caminos y pavimentación'],
            ['entidad_id' => null, 'nombre' => 'Drenaje y saneamiento'],
            ['entidad_id' => null, 'nombre' => 'Recolección de residuos'],
            ['entidad_id' => null, 'nombre' => 'Infraestructura comunitaria'],
        ]);

        DB::table('roles')->insert([
            ['entidad_id' => null, 'nombre' => 'Administrador', 'descripcion' => 'Configuración técnica, usuarios, catálogos y respaldos', 'es_predeterminado' => 1],
            ['entidad_id' => null, 'nombre' => 'Secretaría', 'descripcion' => 'Gestión del padrón de habitantes y trámites/constancias', 'es_predeterminado' => 1],
            ['entidad_id' => null, 'nombre' => 'Tesorería', 'descripcion' => 'Control de ingresos, egresos, recibos y cortes de caja', 'es_predeterminado' => 1],
            ['entidad_id' => null, 'nombre' => 'Obras Públicas', 'descripcion' => 'Gestión de obras, avances físicos y reportes ciudadanos', 'es_predeterminado' => 1],
            ['entidad_id' => null, 'nombre' => 'Autoridad', 'descripcion' => 'Supervisión, reportes y autorización de operaciones críticas', 'es_predeterminado' => 1],
        ]);
    }
}
