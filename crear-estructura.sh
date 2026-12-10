
#!/usr/bin/env bash

set -e

# Crear archivos solamente si no existen
crear_archivo() {
    mkdir -p "$(dirname "$1")"
    touch "$1"
}

# Modelos
models=(
Persona CatParentesco RelacionFamiliar Entidad UnidadTerritorial
Modulo EntidadModulo User Rol Permiso PeriodoAdministracion
AutoridadPeriodo BitacoraActividad RespaldoSistema Habitante
HabitanteHistorial PadronLoteImportacion TipoTramite PlantillaDocumento
Tramite TramiteEvidencia TramiteHistorialEstado CategoriaFinanciera
ConceptoFinanciero MetodoPago CorteCaja MovimientoFinanciero
MovimientoComprobante MovimientoAjusteAuditoria Obra ObraAvance
ObraEvidencia CategoriaReporte ReporteCiudadano ReporteEvidencia
)

for model in "${models[@]}"; do
    crear_archivo "app/Models/${model}.php"
done

# Módulos y directorios
modules=(Auth Administracion Personas Padron Tramites Caja Obras Reportes)

for module in "${modules[@]}"; do
    mkdir -p "app/Modules/${module}/Controllers"
    mkdir -p "app/Modules/${module}/Requests"
    mkdir -p "app/Modules/${module}/Services"
done

# Controladores
controllers=(
"Auth:AuthController"
"Administracion:UsuarioController"
"Administracion:RolController"
"Administracion:PermisoController"
"Administracion:EntidadController"
"Administracion:ModuloController"
"Administracion:UnidadTerritorialController"
"Administracion:PeriodoAdministracionController"
"Administracion:AutoridadPeriodoController"
"Administracion:BitacoraController"
"Administracion:RespaldoController"
"Personas:PersonaController"
"Personas:RelacionFamiliarController"
"Padron:HabitanteController"
"Padron:HabitanteHistorialController"
"Padron:PadronImportacionController"
"Tramites:TipoTramiteController"
"Tramites:TramiteController"
"Tramites:PlantillaDocumentoController"
"Tramites:TramiteEvidenciaController"
"Caja:CategoriaFinancieraController"
"Caja:ConceptoFinancieroController"
"Caja:MetodoPagoController"
"Caja:MovimientoFinancieroController"
"Caja:CorteCajaController"
"Caja:MovimientoAjusteController"
"Obras:ObraController"
"Obras:ObraAvanceController"
"Obras:ObraEvidenciaController"
"Reportes:ReporteCiudadanoController"
"Reportes:CategoriaReporteController"
)

for item in "${controllers[@]}"; do
    module="${item%%:*}"
    name="${item##*:}"
    crear_archivo "app/Modules/${module}/Controllers/${name}.php"
done

# Requests de autenticación
crear_archivo app/Modules/Auth/Requests/LoginRequest.php
crear_archivo app/Modules/Auth/Requests/ChangePasswordRequest.php
crear_archivo app/Http/Requests/Api/PaginationRequest.php

# Services
services=(
"Auth:AuthService"
"Administracion:UsuarioService"
"Administracion:RolService"
"Administracion:PermisoService"
"Administracion:EntidadService"
"Personas:PersonaService"
"Personas:RelacionFamiliarService"
"Padron:HabitanteService"
"Padron:PadronImportacionService"
"Tramites:TramiteService"
"Tramites:PlantillaDocumentoService"
"Caja:MovimientoFinancieroService"
"Caja:CorteCajaService"
"Caja:MovimientoAjusteService"
"Obras:ObraService"
"Obras:ObraAvanceService"
"Reportes:ReporteCiudadanoService"
)

for item in "${services[@]}"; do
    module="${item%%:*}"
    name="${item##*:}"
    crear_archivo "app/Modules/${module}/Services/${name}.php"
done

# Middleware
middleware=(
EnsureUserIsActive
CheckModuleEnabled
CheckPermission
)

for name in "${middleware[@]}"; do
    crear_archivo "app/Http/Middleware/${name}.php"
done

# API Resources
resources=(
PersonaResource UsuarioResource HabitanteResource
TramiteResource MovimientoFinancieroResource
ObraResource ReporteCiudadanoResource
)

for name in "${resources[@]}"; do
    crear_archivo "app/Http/Resources/${name}.php"
done

# Policies
policies=(
UsuarioPolicy HabitantePolicy TramitePolicy
MovimientoFinancieroPolicy CorteCajaPolicy
ObraPolicy ReporteCiudadanoPolicy
)

for name in "${policies[@]}"; do
    crear_archivo "app/Policies/${name}.php"
done

# Services generales
for name in AuditoriaService FolioService ArchivoService; do
    crear_archivo "app/Services/${name}.php"
done

# Seeders
seeders=(
EntidadSeeder ModuloSeeder ParentescoSeeder
MetodoPagoSeeder CategoriaReporteSeeder
RolSeeder PermisoSeeder RolPermisoSeeder
UsuarioAdministradorSeeder
)

for name in "${seeders[@]}"; do
    crear_archivo "database/seeders/${name}.php"
done

# Factories
factories=(
PersonaFactory UsuarioFactory HabitanteFactory TramiteFactory
)

for name in "${factories[@]}"; do
    crear_archivo "database/factories/${name}.php"
done

# Tests
for module in "${modules[@]}"; do
    mkdir -p "tests/Feature/${module}"
done

mkdir -p tests/Unit/Services
mkdir -p tests/Unit/Models

echo ""
echo "=========================================="
echo " ESTRUCTURA DEL ERP CREADA CORRECTAMENTE"
echo "=========================================="
