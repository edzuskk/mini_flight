<x-layout>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
        }

        #map {
            width: 100%;
            height: 100vh;
            margin: 0;
            padding: 0;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 350px;
            height: 100vh;
            background: #1a1a1a;
            color: white;
            padding: 0;
            overflow-y: auto;
            box-shadow: 2px 0 20px rgba(0,0,0,0.15);
            z-index: 1000;
            transform: translateX(-500px);
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px;
            border-bottom: 2px solid rgba(255,255,255,0.2);
            background: rgba(0,0,0,0.1);
        }

        .sidebar-header h2 {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar li {
            margin: 0;
            padding: 15px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .sidebar b {
            color: rgba(255,255,255,0.8);
            font-weight: 500;
            margin-right: 10px;
        }

        .sidebar li div {
            text-align: right;
            color: rgba(255,255,255,0.95);
            font-weight: 600;
        }

        .close-btn {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .close-btn:hover {
            background: rgba(255,255,255,0.35);
            transform: rotate(90deg);
        }

        #sidebarContent h3 {
            margin: 0 0 15px 0;
            font-size: 24px;
            font-weight: 600;
            letter-spacing: 1px;
        }

        #sidebarContent {
            padding: 18px;
        }
    </style>

    <div id="map"></div>

    <div id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <h2>Flight Details</h2>
            <button class="close-btn" onclick="closeSidebar()">✕</button>
        </div>
        <div id="sidebarContent"></div>

    <script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.0.0/dist/maplibre-gl.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.0.0/dist/maplibre-gl.css" rel="stylesheet" />

    <script>
        const sidebar = document.getElementById("sidebar");
        const sidebarContent = document.getElementById("sidebarContent");

        function showSidebar(html) {
            sidebarContent.innerHTML = html;
            sidebar.style.transform = 'translateX(0px)';
        }

        function closeSidebar() {
            sidebar.style.transform = 'translateX(-500px)';
        }

        const map = new maplibregl.Map({
            container: 'map',
            style: 'https://basemaps.cartocdn.com/gl/dark-matter-gl-style/style.json',
            center: [0, 0],
            zoom: 1,
            maplibreLogo: false
        });

        const planes = {};

        async function loadPlanes() {
            try {
                const res = await fetch('/api/opensky');
                const data = await res.json();
                
                console.log('Planes data received:', data);

                if (!data || data.length === 0) {
                    console.warn('No planes data returned from API');
                    return;
                }

                data.forEach(p => {
                    if (!planes[p.id]) {
                        const container = document.createElement('div');
                        container.style.width = '32px';
                        container.style.height = '32px';

                        const plane = document.createElement('img');
                        plane.src = 'icons/plane.png';
                        plane.width = 32;
                        plane.height = 32;
                        plane.style.opacity = `${p.on_ground ? 0.5 : 1}`;
                        plane.style.transformOrigin = 'center';
                        plane.style.transform = `rotate(${p.heading}deg)`;

                        container.appendChild(plane);

                        planes[p.id] = new maplibregl.Marker({element: container})
                        .setLngLat([p.lng, p.lat])
                        .addTo(map)

                        plane.addEventListener('click', () =>{
                            showSidebar(`
                                <h3>Lidojums: ${p.callsign || 'N/A'}</h3>
                                <ul>
                                    <li><b>Valsts:</b> <div style="text-align:right; margin-top: -25px">${p.country ? p.country : 'N/A'}</div></li>
                                    <li><b>Augstums:</b> <div style="text-align:right; margin-top: -25px">${p.altitude ? p.altitude + ' m' : 'N/A'}</div></li>
                                    <li><b>Ātrums:</b> <div style="text-align:right; margin-top: -25px">${p.speed ? p.speed + ' m/s' : 'N/A'}</div></li>
                                    <li><b>Virziens:</b> <div style="text-align:right; margin-top: -25px">${p.heading ? p.heading + '°' : 'N/A'}</div></li>
                                    <li><b>Pēdējais atjauninājums:</b><div style="text-align:right; margin-top: -25px">
                                    ${p.last_contact 
                                        ? new Intl.DateTimeFormat('en-GB', {
                                            timeZone: 'Europe/Riga',
                                            hour: '2-digit',
                                            minute: '2-digit',
                                            second: '2-digit',
                                            hour12: false
                                            }).format(new Date(p.last_contact * 1000))
                                        : 'N/A'}</div></li>
                                    <li><b>Uz zemes vai gaisā:</b> <div style="text-align:right; margin-top: -25px">${p.on_ground ? 'Uz zemes' : 'Gaisā'}</div></li>
                                    <li><b>Vertikālā ātruma izmaiņa:</b> <div style="text-align:right; margin-top: -25px">${p.vertical_rate ? p.vertical_rate + ' m/s' : 'N/A'}</div></li>
                                    <li><b>Squawk kods:</b> <div style="text-align:right; margin-top: -25px">${p.squawk ? p.squawk : 'N/A'}</div></li>
                                    <li><b>Transpondera tips:</b> <div style="text-align:right; margin-top: -25px">${p.spi ? 'Aktīvs' : 'Nē'}</div></li>
                                    <li><b>Pozīcijas avots:</b> <div style="text-align:right; margin-top: -25px">${p.position_source === 0 ? 'ADS-B' : p.position_source === 1 ? 'ASTERIX' : p.position_source === 2 ? 'MLAT' : 'N/A'}</div></li>
                                </ul>  
                            `)
                        })
                    } else {
                        planes[p.id].setLngLat([p.lng, p.lat]);
                        planes[p.id].getElement().querySelector('img').style.transform = `rotate(${p.heading}deg)`;
                    }
                });
                
                console.log('Total planes on map:', Object.keys(planes).length);
            } catch (error) {
                console.error('Error loading planes:', error);
            }
        }

        loadPlanes();
        setInterval(loadPlanes, 5000);
    </script>
</x-layout>