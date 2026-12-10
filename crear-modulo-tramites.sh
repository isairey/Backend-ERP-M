
#!/usr/bin/env bash

set -e

echo "Creando estructura del modulo Tramites..."

# ==========================================
# DIRECTORIOS
# ==========================================

mkdir -p app/Modules/Tramites/Controllers
mkdir -p app/Modules/Tramites/Requests
mkdir -p app/Modules/Tramites/Services

# ==========================================
# CONTROLADORES
# ==========================================

controllers=(
    TramiteController
    TipoTramiteController
    PlantillaDocumentoController
    TramiteEvidenciaController
)

for file in "${controllers[@]}"; do
    touch "app/Modules/Tramites/Controllers/${file}.php"
done

# ==========================================
# REQUESTS
# ==========================================

requests=(
    StoreTramiteRequest
    UpdateTramiteEstatusRequest
    UpdateTramitePagoRequest
    StoreTipoTramiteRequest
    UpdateTipoTramiteRequest
    StorePlantillaDocumentoRequest
)

for file in "${requests[@]}"; do
    touch "app/Modules/Tramites/Requests/${file}.php"
done

# ==========================================
# SERVICES
# ==========================================

services=(
    TramiteService
    TipoTramiteService
    PlantillaDocumentoService
    TramiteEvidenciaService
    FolioTramiteService
    ConstanciaService
)

for file in "${services[@]}"; do
    touch "app/Modules/Tramites/Services/${file}.php"
done

# ==========================================
# RESULTADO
# ==========================================

echo ""
echo "Modulo Tramites creado correctamente."
echo ""

find app/Modules/Tramites -type f | sort

echo ""
echo "Total de archivos: $(find app/Modules/Tramites -type f | wc -l)"
