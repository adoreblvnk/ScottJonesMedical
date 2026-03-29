<?php
require_once __DIR__ . '/../includes/header.php';
// Clinic data is now passed from ClinicController as $clinics
?>

<main class="container py-5" aria-labelledby="clinics-heading">
    <h1 id="clinics-heading" class="mb-4 display-4" style="font-family: 'Cabinet Grotesk', sans-serif;">Our Clinics</h1>
    
    <div class="row">
        <div class="col-lg-4 mb-4">
            <!-- No-JS fallback form -->
            <form action="/clinics" method="GET" class="p-4 border" style="border: 2px solid #121212 !important; box-shadow: 4px 4px 0 #121212; background: #F4F4F0;" aria-label="Search Clinics">
                <div class="mb-3">
                    <label for="search" class="form-label fw-bold">Search (Name or Address)</label>
                    <input type="text" class="form-control" id="search" name="search" placeholder="e.g., Downtown" style="border: 2px solid #121212; border-radius: 0;">
                </div>
                <div class="mb-3">
                    <label for="specialty" class="form-label fw-bold">Specialty</label>
                    <select class="form-select" id="specialty" name="specialty" style="border: 2px solid #121212; border-radius: 0;">
                        <option value="">Any Specialty</option>
                        <option value="cardiology">Cardiology</option>
                        <option value="pediatrics">Pediatrics</option>
                    </select>
                </div>
                <button type="submit" class="btn w-100 fw-bold" style="background: #E63946; color: #fff; border: 2px solid #121212; border-radius: 0;">Search Clinics</button>
            </form>

            <div class="clinic-list mt-4">
                <?php foreach ($clinics as $clinic): ?>
                <div class="clinic-card p-3 mb-3 border" data-id="<?= $clinic['id'] ?>" data-lat="<?= $clinic['lat'] ?>" data-lng="<?= $clinic['lng'] ?>" style="border: 2px solid #121212 !important; box-shadow: 4px 4px 0 #121212; background: #fff; cursor: pointer;">
                    <img src="/images/<?= htmlspecialchars($clinic['image']) ?>" alt="<?= htmlspecialchars($clinic['name']) ?> exterior view" class="img-fluid mb-3 border" style="border: 2px solid #121212 !important; width: 100%; height: 200px; object-fit: cover;">
                    <h3 class="h5 fw-bold"><?= htmlspecialchars($clinic['name']) ?></h3>
                    <p class="mb-1"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($clinic['address']) ?></p>
                    <p class="mb-1"><i class="bi bi-clock"></i> <?= htmlspecialchars($clinic['hours']) ?></p>
                    <p class="mb-2"><i class="bi bi-star"></i> <?= htmlspecialchars($clinic['specialties']) ?></p>
                    <a href="/directory?clinic=<?= $clinic['id'] ?>" class="btn btn-sm btn-outline-dark w-100 fw-bold" style="border-radius: 0;">View Doctors</a>
                    <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($clinic['name'] . ' ' . $clinic['address']) ?>" target="_blank" class="mt-2 d-block text-center" style="color: #E63946; font-weight: bold; text-decoration: underline;" aria-label="Open <?= htmlspecialchars($clinic['name']) ?> in Google Maps">Open in Google Maps</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div id="map" class="border w-100" style="height: 600px; border: 2px solid #121212 !important; box-shadow: 4px 4px 0 #121212;" aria-label="Map of Clinics" role="region"></div>
        </div>
    </div>
</main>

<script>
// Prevent heavy maps if requested
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initMap() {
    if (prefersReducedMotion) {
        document.getElementById('map').innerHTML = '<div class="p-4 text-center">Map disabled due to reduced motion preference. Please use the list view.</div>';
        return;
    }
    
    // Fallback static map location (Central Clinic)
    const center = { lat: 1.3225396, lng: 103.8458881 };
    const map = new google.maps.Map(document.getElementById("map"), {
        zoom: 11,
        center: center,
        gestureHandling: "cooperative",
        mapTypeControl: false,
        streetViewControl: false,
        zoomControl: true,
        styles: [
            { "featureType": "all", "elementType": "labels.text.fill", "stylers": [{"color": "#121212"}] },
            { "featureType": "poi.medical", "elementType": "geometry.fill", "stylers": [{"color": "#E63946"}] }
        ]
    });

    const markers = [];
    document.querySelectorAll('.clinic-card').forEach(card => {
        const lat = parseFloat(card.dataset.lat);
        const lng = parseFloat(card.dataset.lng);
        const title = card.querySelector('h3').innerText;
        
        const marker = new google.maps.Marker({
            position: { lat, lng },
            map,
            title: title,
            animation: google.maps.Animation.DROP
        });
        
        markers.push(marker);

        // Sync list to map
        card.addEventListener('mouseenter', () => {
            marker.setAnimation(google.maps.Animation.BOUNCE);
            setTimeout(() => marker.setAnimation(null), 750);
        });

        // Sync map to list
        marker.addListener('click', () => {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            card.style.backgroundColor = '#F4F4F0';
            setTimeout(() => card.style.backgroundColor = '#fff', 1000);
        });
    });
}
</script>
<?php
$mapsApiKey = getenv('GOOGLE_MAPS_API_KEY') ?: 'YOUR_API_KEY_HERE';
?>
<!-- Note: API Key is loaded from environment variables. 
     For production security, configure HTTP Referrer restrictions in Google Cloud Console
     so only your app's domains can use this key. Also configure API restrictions to only
     allow Maps JavaScript API, Places API, and Geocoding API. -->
<script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= htmlspecialchars($mapsApiKey) ?>&callback=initMap&libraries=places,geometry"></script>

<style>
    @media (prefers-reduced-motion: reduce) {
        * {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
