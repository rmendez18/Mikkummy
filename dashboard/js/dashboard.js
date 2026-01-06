// Configuración global de Chart.js
Chart.defaults.font.family = "'Montserrat', sans-serif";
Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(0,0,0,0.8)';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.titleFont.size = 14;
Chart.defaults.plugins.tooltip.bodyFont.size = 13;

// Función para ajustar la altura de los contenedores de gráficas
function adjustChartContainers() {
    const containers = document.querySelectorAll('.chart-container');
    containers.forEach(container => {
        if (window.innerWidth <= 991) {
            container.style.height = '300px';
        } else {
            container.style.height = '400px';
        }
    });
}

// Función para actualizar las opciones de las gráficas según el tamaño de la pantalla
function updateChartOptions() {
    const charts = Chart.instances;
    const isMobile = window.innerWidth <= 768;
    
    charts.forEach(chart => {
        const options = chart.options;
        
        // Ajustar posición de la leyenda
        options.plugins.legend.position = isMobile ? 'bottom' : 'top';
        
        // Ajustar tamaño de fuente de la leyenda
        options.plugins.legend.labels.font.size = isMobile ? 12 : 14;
        options.plugins.legend.labels.padding = 20;
        
        // Ajustar tamaño de fuente del título
        options.plugins.title.font.size = isMobile ? 14 : 16;
        
        // Ajustar tamaño de fuente de las etiquetas de ejes para gráficas de barras
        if (chart.config.type === 'bar') {
            options.scales.y.ticks.font.size = isMobile ? 10 : 12;
            options.scales.x.ticks.font.size = isMobile ? 10 : 12;
        }
        
        chart.update();
    });
}

// Función para manejar el sidebar en móviles
function handleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const toggleButton = document.querySelector('.navbar-toggler');
    const mainContent = document.querySelector('main');
    
    if (toggleButton) {
        toggleButton.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            mainContent.classList.toggle('sidebar-open');
        });
        
        // Cerrar sidebar al hacer clic fuera en móviles
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 991) {
                if (!sidebar.contains(event.target) && !toggleButton.contains(event.target)) {
                    sidebar.classList.remove('show');
                    mainContent.classList.remove('sidebar-open');
                }
            }
        });
    }
}

// Función para inicializar tooltips
function initTooltips() {
    const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltips.forEach(tooltip => {
        new bootstrap.Tooltip(tooltip);
    });
}

// Función para manejar la búsqueda en tablas
function handleTableSearch() {
    const searchInputs = document.querySelectorAll('.table-search');
    searchInputs.forEach(input => {
        input.addEventListener('keyup', function() {
            const searchText = this.value.toLowerCase();
            const table = this.closest('.card').querySelector('table');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                let found = false;

                for (let j = 0; j < cells.length - 1; j++) {
                    const cellText = cells[j].textContent.toLowerCase();
                    if (cellText.includes(searchText)) {
                        found = true;
                        break;
                    }
                }

                row.style.display = found ? '' : 'none';
            }
        });
    });
}

// Función para manejar la paginación
function handlePagination() {
    const paginationLinks = document.querySelectorAll('.pagination .page-link');
    paginationLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const page = this.getAttribute('data-page');
            // Aquí puedes agregar la lógica para cargar la página correspondiente
            console.log('Cargar página:', page);
        });
    });
}

// Función para manejar los filtros
function handleFilters() {
    const filters = document.querySelectorAll('.filter-select');
    filters.forEach(filter => {
        filter.addEventListener('change', function() {
            // Aquí puedes agregar la lógica para filtrar los datos
            console.log('Filtrar por:', this.value);
        });
    });
}

// Función para manejar los modales
function handleModals() {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('show.bs.modal', function() {
            // Ajustar el contenido del modal si es necesario
            const modalBody = this.querySelector('.modal-body');
            if (modalBody) {
                modalBody.style.maxHeight = window.innerHeight * 0.7 + 'px';
            }
        });
    });
}

// Función para manejar los formularios
function handleForms() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            // Aquí puedes agregar la lógica para manejar el envío del formulario
            console.log('Formulario enviado:', this.id);
        });
    });
}

// Función para manejar los estados de carga
function handleLoadingStates() {
    const loadingElements = document.querySelectorAll('.loading');
    loadingElements.forEach(element => {
        // Aquí puedes agregar la lógica para mostrar/ocultar estados de carga
        console.log('Elemento de carga:', element.id);
    });
}

// Inicializar todo cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Ajustar contenedores de gráficas
    adjustChartContainers();
    
    // Manejar sidebar
    handleSidebar();
    
    // Inicializar tooltips
    initTooltips();
    
    // Manejar búsqueda en tablas
    handleTableSearch();
    
    // Manejar paginación
    handlePagination();
    
    // Manejar filtros
    handleFilters();
    
    // Manejar modales
    handleModals();
    
    // Manejar formularios
    handleForms();
    
    // Manejar estados de carga
    handleLoadingStates();
    
    // Agregar event listeners para responsividad
    window.addEventListener('resize', function() {
        adjustChartContainers();
        updateChartOptions();
    });
}); 