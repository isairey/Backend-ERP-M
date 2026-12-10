
#!/usr/bin/env bash

set -e

echo "Creando controladores externos del modulo Tramites..."

# ==========================================
# PADRON
# ==========================================

mkdir -p app/Modules/Padron/Controllers

touch app/Modules/Padron/Controllers/HabitanteController.php

# ==========================================
# ADMINISTRACION
# ==========================================

mkdir -p app/Modules/Administracion/Controllers

touch app/Modules/Administracion/Controllers/AutoridadPeriodoController.php

# ==========================================
# CAJA
# ==========================================

mkdir -p app/Modules/Caja/Controllers

touch app/Modules/Caja/Controllers/MovimientoFinancieroController.php

# ==========================================
# RESULTADO
# ==========================================

echo ""
echo "Controladores creados correctamente."
echo ""

find app/Modules/Padron/Controllers \
     app/Modules/Administracion/Controllers \
     app/Modules/Caja/Controllers \
     -type f | sort

echo ""
echo "Total de archivos: 3"
