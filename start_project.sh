#!/bin/bash

# 🚀 Script de inicio para Mikummy - Proyecto Local
# Autor: Asistente AI
# Fecha: $(date)

echo "🚀 Iniciando Mikummy - Proyecto Local"
echo "======================================"

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Función para imprimir con colores
print_status() {
    echo -e "${GREEN}✅${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}⚠️${NC} $1"
}

print_error() {
    echo -e "${RED}❌${NC} $1"
}

print_info() {
    echo -e "${BLUE}ℹ️${NC} $1"
}

# Verificar si XAMPP está instalado
if [ ! -d "/Applications/XAMPP" ]; then
    print_error "XAMPP no está instalado en /Applications/XAMPP"
    echo "Por favor instala XAMPP desde https://www.apachefriends.org/"
    exit 1
fi

print_status "XAMPP encontrado"

# Verificar si Apache está ejecutándose
if pgrep -f "httpd" > /dev/null; then
    print_status "Apache está ejecutándose"
else
    print_warning "Apache no está ejecutándose, intentando iniciar..."
    sudo /Applications/XAMPP/xamppfiles/bin/apache start
    if pgrep -f "httpd" > /dev/null; then
        print_status "Apache iniciado exitosamente"
    else
        print_error "No se pudo iniciar Apache"
        exit 1
    fi
fi

# Verificar si MySQL está ejecutándose
if pgrep -f "mysqld" > /dev/null; then
    print_status "MySQL está ejecutándose"
else
    print_warning "MySQL no está ejecutándose, intentando iniciar..."
    sudo /Applications/XAMPP/xamppfiles/bin/mysql.server start
    if pgrep -f "mysqld" > /dev/null; then
        print_status "MySQL iniciado exitosamente"
    else
        print_error "No se pudo iniciar MySQL"
        exit 1
    fi
fi

# Verificar que el proyecto esté en el directorio correcto
PROJECT_DIR="/Applications/XAMPP/xamppfiles/htdocs/mikummy1_1"
if [ -d "$PROJECT_DIR" ]; then
    print_status "Proyecto encontrado en $PROJECT_DIR"
else
    print_error "Proyecto no encontrado en $PROJECT_DIR"
    exit 1
fi

# Verificar conectividad HTTP
print_info "Verificando conectividad HTTP..."
HTTP_STATUS=$(curl -s -o /dev/null -w "%{http_code}" http://localhost/mikummy1_1/)
if [ "$HTTP_STATUS" == "200" ] || [ "$HTTP_STATUS" == "302" ]; then
    print_status "Aplicación web accesible (HTTP $HTTP_STATUS)"
else
    print_warning "Estado HTTP: $HTTP_STATUS"
fi

echo ""
echo "🌐 URLs Disponibles:"
echo "======================================"
echo "📱 Aplicación Principal: http://localhost/mikummy1_1/"
echo "🔧 Panel de Desarrollo:  http://localhost/mikummy1_1/run_local.html"
echo "⚙️  Dashboard Admin:      http://localhost/mikummy1_1/dashboard/"
echo "🔍 Diagnóstico:          http://localhost/mikummy1_1/test_delete_account.php"
echo "🗃️  Crear Tablas:         http://localhost/mikummy1_1/create_missing_tables.php"
echo "💾 phpMyAdmin:           http://localhost/phpmyadmin/"

echo ""
echo "🛠️  Comandos Útiles:"
echo "======================================"
echo "Detener servicios:    sudo /Applications/XAMPP/xamppfiles/bin/apache stop && sudo /Applications/XAMPP/xamppfiles/bin/mysql.server stop"
echo "Reiniciar Apache:     sudo /Applications/XAMPP/xamppfiles/bin/apache restart"
echo "Ver logs de Apache:   tail -f /Applications/XAMPP/xamppfiles/logs/error_log"
echo "Ver logs de MySQL:    tail -f /Applications/XAMPP/xamppfiles/var/mysql/*.err"

echo ""
print_info "Para abrir el panel de desarrollo, ejecuta:"
echo "open http://localhost/mikummy1_1/run_local.html"

# Opción para abrir automáticamente
echo ""
read -p "¿Quieres abrir el panel de desarrollo ahora? (y/n): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    print_status "Abriendo panel de desarrollo..."
    open http://localhost/mikummy1_1/run_local.html
fi

echo ""
print_status "¡Proyecto iniciado exitosamente! 🎉"
