// Default view (used only until we get a real location fix)
const DEFAULT_LAT = -1.286389;
const DEFAULT_LNG = 36.817223;

const map = L.map('map').setView([DEFAULT_LAT, DEFAULT_LNG], 5);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19,
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

let marker = null;
const latInput = document.getElementById('latitude');
const lngInput = document.getElementById('longitude');
const addrInput = document.getElementById('address');
const statusBox = document.getElementById('locStatus');
const submitBtn = document.getElementById('submitBtn');

function setStatus(msg, cls) {
  statusBox.textContent = msg;
  statusBox.className = 'loc-status' + (cls ? ' ' + cls : '');
}

function reverseGeocode(lat, lng) {
  fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=16`)
    .then(r => r.json())
    .then(data => {
      const label = data && data.display_name ? data.display_name : '';
      addrInput.value = label;
      setStatus('📍 Location set' + (label ? ': ' + label : ''), 'ok');
    })
    .catch(() => {
      addrInput.value = '';
      setStatus('📍 Location set (address lookup unavailable)', 'ok');
    });
}

function placeMarker(lat, lng, doReverseGeocode = true) {
  latInput.value = lat.toFixed(7);
  lngInput.value = lng.toFixed(7);
  submitBtn.disabled = false;

  if (marker) {
    marker.setLatLng([lat, lng]);
  } else {
    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
    marker.on('dragend', () => {
      const pos = marker.getLatLng();
      placeMarker(pos.lat, pos.lng);
    });
  }
  map.setView([lat, lng], 16);
  if (doReverseGeocode) reverseGeocode(lat, lng);
}

// Click anywhere on the map to move the pin
map.on('click', (e) => {
  placeMarker(e.latlng.lat, e.latlng.lng);
});

// Try to auto-detect the user's current location
if (navigator.geolocation) {
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      placeMarker(pos.coords.latitude, pos.coords.longitude);
    },
    (err) => {
      setStatus('⚠️ Could not auto-detect your location (' + err.message + '). Click on the map to set it manually.', 'err');
    },
    { enableHighAccuracy: true, timeout: 10000 }
  );
} else {
  setStatus('⚠️ Your browser does not support geolocation. Click on the map to set your location manually.', 'err');
}

// Basic client-side validation guard before submit
document.getElementById('complaintForm').addEventListener('submit', function (e) {
  const errBox = document.getElementById('formErrorBox');
  if (!latInput.value || !lngInput.value) {
    e.preventDefault();
    errBox.style.display = 'block';
    errBox.textContent = 'Please set a location on the map before submitting.';
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
});
