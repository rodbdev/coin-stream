@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>💰 Precio de Bitcoin en Tiempo Real</span>
                    <small class="text-muted" id="last-updated">Última actualización: --:--:--</small>
                </div>

                <div class="card-body">
                    <!-- Precio Principal -->
                    <div class="text-center mb-4">
                        <h1 id="bitcoin-price" class="display-4 fw-bold">
                            ${{ number_format($latestPrice->price ?? 0, 2) }}
                        </h1>
                        <div class="text-muted" id="bitcoin-source">
                            Fuente: {{ $latestPrice->source ?? 'N/A' }}
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-primary">USD</span>
                            <span class="badge bg-secondary" id="price-change">--</span>
                        </div>
                    </div>

                    <!-- Controles -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <button onclick="fetchBitcoinPrice()" class="btn btn-primary w-100">
                                <i class="fas fa-sync-alt"></i> Actualizar Ahora
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button onclick="toggleAutoRefresh()" id="auto-refresh-btn" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-play"></i> Auto-Refresh: OFF
                            </button>
                        </div>
                    </div>

                    <!-- Historial Reciente -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">📊 Historial Reciente</h5>
                        </div>
                        <div class="card-body">
                            <div id="price-history" class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Precio (USD)</th>
                                            <th>Fuente</th>
                                            <th>Hora</th>
                                        </tr>
                                    </thead>
                                    <tbody id="history-body">
                                        <!-- Se llenará via JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Estado del WebSocket -->
                    <div class="mt-4">
                        <div class="alert alert-info">
                            <i class="fas fa-plug"></i> 
                            Estado WebSocket: 
                            <span id="websocket-status" class="badge bg-secondary">Conectando...</span>
                            <small class="d-block mt-1">Actualizaciones en tiempo real via Laravel Reverb</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@vite(['resources/js/app.js'])
<script>
    let lastPrice = {{ $latestPrice->price ?? 0 }};
    let autoRefreshInterval = null;
    let autoRefreshEnabled = false;

    // Escuchar WebSocket para actualizaciones en tiempo real
    // La inicialización se realiza en DOMContentLoaded para asegurarnos de que
    // `window.Echo` esté disponible (evita errors cuando los assets aún no cargan).
    function initEchoListeners(retries = 0) {
        if (window.Echo && typeof window.Echo.channel === 'function') {
            try {
                window.Echo.channel('bitcoin-price')
                    .listen('.price.updated', (e) => {
                        console.log('Nuevo precio recibido via WebSocket:', e);
                        updatePriceDisplay(e.price, e.formatted_price, e.source);
                        addToHistory(e);
                        updateWebSocketStatus('connected');
                    })
                    .error((error) => {
                        console.error('Error en WebSocket:', error);
                        updateWebSocketStatus('error');
                    });
            } catch (err) {
                console.error('Error subscribing to Echo channel:', err);
            }
            return true;
        }

        if (retries < 6) {
            // reintentar cada 1s hasta 6 veces
            setTimeout(() => initEchoListeners(retries + 1), 1000);
        } else {
            console.warn('Echo no disponible tras varios intentos');
            updateWebSocketStatus('disconnected');
        }
        return false;
    }

    // Actualizar estado de conexión
    function updateWebSocketStatus(status) {
        const statusElement = document.getElementById('websocket-status');
        const badges = {
            'connected': ['Conectado', 'bg-success'],
            'connecting': ['Conectando...', 'bg-secondary'],
            'error': ['Error', 'bg-danger'],
            'disconnected': ['Desconectado', 'bg-warning']
        };
        
        if (badges[status]) {
            statusElement.textContent = badges[status][0];
            statusElement.className = 'badge ' + badges[status][1];
        }
    }

    // Actualizar display del precio
    function updatePriceDisplay(price, formattedPrice, source) {
        const priceElement = document.getElementById('bitcoin-price');
        const sourceElement = document.getElementById('bitcoin-source');
        const changeElement = document.getElementById('price-change');
        const lastUpdatedElement = document.getElementById('last-updated');
        
        // Calcular cambio
        const change = lastPrice ? ((price - lastPrice) / lastPrice * 100).toFixed(2) : 0;
        const changeText = change > 0 ? `+${change}%` : `${change}%`;
        
        // Actualizar elementos
        priceElement.textContent = `$${parseFloat(price).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        sourceElement.textContent = `Fuente: ${source}`;
        lastUpdatedElement.textContent = `Última actualización: ${new Date().toLocaleTimeString()}`;
        
        // Estilizar cambio
        changeElement.textContent = changeText;
        changeElement.className = `badge ${change >= 0 ? 'bg-success' : 'bg-danger'}`;
        
        // Animación
        priceElement.style.color = change >= 0 ? '#198754' : '#dc3545';
        setTimeout(() => {
            priceElement.style.color = '';
        }, 1000);
        
        lastPrice = price;
    }

    // Añadir al historial
    function addToHistory(data) {
        const historyBody = document.getElementById('history-body');
        const newRow = document.createElement('tr');
        
        // Limitar historial a 10 elementos
        if (historyBody.children.length >= 10) {
            historyBody.removeChild(historyBody.lastChild);
        }
        
        newRow.innerHTML = `
            <td>$${parseFloat(data.price).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
            <td><span class="badge bg-info">${data.source}</span></td>
            <td>${new Date(data.timestamp).toLocaleTimeString()}</td>
        `;
        
        historyBody.insertBefore(newRow, historyBody.firstChild);
    }

    // Función para obtener precio manualmente
    function fetchBitcoinPrice() {
        fetch('{{ route("bitcoin.price") }}')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updatePriceDisplay(data.price, `$${data.price.toFixed(2)}`, data.source);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al obtener el precio');
            });
    }

    // Auto-refresh
    function toggleAutoRefresh() {
        const button = document.getElementById('auto-refresh-btn');
        
        if (autoRefreshEnabled) {
            clearInterval(autoRefreshInterval);
            autoRefreshEnabled = false;
            button.innerHTML = '<i class="fas fa-play"></i> Auto-Refresh: OFF';
            button.className = 'btn btn-outline-secondary w-100';
        } else {
            autoRefreshEnabled = true;
            autoRefreshInterval = setInterval(fetchBitcoinPrice, 30000); // 30 segundos
            button.innerHTML = '<i class="fas fa-stop"></i> Auto-Refresh: ON';
            button.className = 'btn btn-outline-success w-100';
        }
    }

    // Cargar historial inicial
    function loadInitialHistory() {
        fetch('{{ route("bitcoin.history") }}')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    data.data.forEach(item => {
                        addToHistory({
                            price: item.price,
                            source: item.source,
                            timestamp: item.created_at
                        });
                    });
                }
            });
    }

    // Inicializar
    document.addEventListener('DOMContentLoaded', function() {
        loadInitialHistory();
        updateWebSocketStatus('connecting');
        // Inicializar listeners de Echo (se intentará varias veces si es necesario)
        initEchoListeners();

        // Verificar conexión inicial tras 5s
        setTimeout(() => {
            if (document.getElementById('websocket-status').textContent === 'Conectando...') {
                updateWebSocketStatus('disconnected');
            }
        }, 5000);
    });
</script>
@endsection