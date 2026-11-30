// Customer map of the internal area: searches InternMapRoute and shows the places as list and as Advanced Markers on
// Google Maps (<gmp-map>, loaded through @googlemaps/js-api-loader). Search runs on load with the form defaults and
// again on every change. The place descriptions come as HTML built and escaped by PlaceDescription on the server.

import { importLibrary, setOptions } from '@googlemaps/js-api-loader';

// The pin tip of the old icons (50×42, shown 30×25) is at x=13/50, at the bottom. The info window points at the
// middle of the marker content, so the content is a frame centred on the tip and the icon overflows it to the right.
const ICON_WIDTH = 30;
const ICON_HEIGHT = 25;
const ICON_FRAME_WIDTH = `${2 * ICON_WIDTH * (13 / 50)}px`;
// Head colour of the icons st0.png to st7.png, for the dot in front of the category in the list.
const PIN_COLORS = ['#ffd802', '#8dff01', '#ffb601', '#ff0103', '#000000', '#dc73ff', '#46008c', '#ffffff'];
const MAX_ZOOM_AFTER_FIT = 14;
const ZOOM_ON_SELECT = 13;

export function initInternMap() {
  const root = document.querySelector('[data-intern-map]');
  if (!root) return;

  const form = root.querySelector('[data-intern-map-form]');
  const status = root.querySelector('[data-intern-map-status]');
  const list = root.querySelector('[data-intern-map-list]');
  const mapElement = root.querySelector('gmp-map');
  const itemTemplate = root.querySelector('[data-intern-map-item]');
  const infoTemplate = root.querySelector('[data-intern-map-info]');
  const filter = root.querySelector('[data-intern-map-filter]');
  const filterTemplate = root.querySelector('[data-intern-map-filter-item]');
  const { url, apiKey, iconBase } = root.dataset;

  const showStatus = (text, isError = false) => {
    status.textContent = text;
    status.toggleAttribute('data-error', isError);
  };

  // Google calls this when key, billing or referrer restriction don't fit.
  window.gm_authFailure = () => {
    console.error('Google Maps rejected the API key (key, billing or referrer restriction).');
    showStatus(root.dataset.textMapError, true);
  };

  setOptions({ key: apiKey, v: 'weekly', language: 'de', region: 'CH' });
  const libraries = Promise.all([importLibrary('maps'), importLibrary('marker'), importLibrary('core')]).then(
    (loaded) => {
      // The map is the working tool of the page: the mouse wheel zooms without Ctrl/Cmd. «Grosse Karte» replaces
      // Google's fullscreen, which would show the map without search and list.
      mapElement.innerMap.setOptions({ gestureHandling: 'greedy', fullscreenControl: false });
      return loaded;
    },
  );

  let result = null;
  let entries = [];
  // Categories switched off in the filter; they stay off for the next search.
  const hiddenStyles = new Set();
  let infoWindow = null;
  let request = null;

  const search = async () => {
    const params = new URLSearchParams(new FormData(form));
    request?.abort();
    request = new AbortController();

    let data;
    try {
      const response = await fetch(`${url}?${params}`, { signal: request.signal });
      if (response.status === 404) {
        showStatus(root.dataset.textNotFound.replace('{query}', params.get('q')), true);
        return;
      }
      if (!response.ok) throw new Error(`${url} answered ${response.status}`);
      data = await response.json();
    } catch (error) {
      if (error.name === 'AbortError') return;
      console.error('Customer map search failed.', error);
      showStatus(root.dataset.textLoadError, true);
      return;
    }

    let map, AdvancedMarkerElement, InfoWindow, LatLngBounds;
    try {
      [{ InfoWindow }, { AdvancedMarkerElement }, { LatLngBounds }] = await libraries;
      map = mapElement.innerMap;
    } catch (error) {
      console.error('Google Maps could not be loaded.', error);
      showStatus(root.dataset.textMapError, true);
      return;
    }

    result = data;
    render(data, { map, AdvancedMarkerElement, InfoWindow, LatLngBounds });
  };

  const render = (data, { map, AdvancedMarkerElement, InfoWindow, LatLngBounds }) => {
    infoWindow ??= new InfoWindow();
    infoWindow.close();
    entries.forEach(({ marker }) => {
      marker.map = null;
    });
    entries = [];
    list.replaceChildren();

    const open = (place, marker) => {
      const content = infoTemplate.content.firstElementChild.cloneNode(true);
      content.querySelector('[data-html]').innerHTML = place.html;
      const route = content.querySelector('[data-route]');
      if (place.route) route.href = place.route;
      else route.parentElement.remove();
      const title = document.createElement('span');
      title.className = 'intern-map-info-title';
      title.textContent = place.name;
      infoWindow.setHeaderContent(title);
      infoWindow.setContent(content);
      infoWindow.open({ anchor: marker, map });
    };

    const bounds = new LatLngBounds();
    for (const place of data.places) {
      const icon = new Image(ICON_WIDTH, ICON_HEIGHT);
      icon.src = `${iconBase}st${place.style}.png`;
      icon.alt = '';
      icon.draggable = false;
      icon.style.display = 'block';
      icon.style.maxWidth = 'none';
      const frame = document.createElement('div');
      frame.style.width = ICON_FRAME_WIDTH;
      frame.append(icon);

      const marker = new AdvancedMarkerElement({
        map,
        position: { lat: place.lat, lng: place.lng },
        content: frame,
        title: place.name,
        gmpClickable: true,
      });
      marker.addEventListener('gmp-click', () => open(place, marker));
      bounds.extend(marker.position);

      const item = itemTemplate.content.firstElementChild.cloneNode(true);
      const name = item.querySelector('[data-name]');
      name.textContent = place.name;
      const select = () => {
        map.panTo(marker.position);
        if ((map.getZoom() ?? 0) < ZOOM_ON_SELECT) map.setZoom(ZOOM_ON_SELECT);
        open(place, marker);
      };
      name.addEventListener('click', select);
      item.querySelector('[data-info]').addEventListener('click', select);
      item.querySelector('[data-distance]').textContent = `(${place.distance.toFixed(1)} km)`;
      item.querySelector('[data-contact]').innerHTML = place.contact;
      if (place.category) {
        item.querySelector('[data-category-dot]').style.backgroundColor = PIN_COLORS[place.style];
        item.querySelector('[data-category-text]').textContent = place.category;
      } else {
        item.querySelector('[data-category]').remove();
      }
      list.append(item);
      entries.push({ style: place.style, marker, item });
    }
    renderFilter(data.places);
    applyFilter();

    if (data.places.length === 0) {
      map.setCenter(data.center);
      return;
    }
    map.fitBounds(bounds, 48);
    // A single or very close hits would zoom in to street level.
    google.maps.event.addListenerOnce(map, 'idle', () => {
      if ((map.getZoom() ?? 0) > MAX_ZOOM_AFTER_FIT) map.setZoom(MAX_ZOOM_AFTER_FIT);
    });
  };

  // One switch per customer category in the hits, labelled with the colour word of NAV («… / AD1 / Rot»).
  const renderFilter = (places) => {
    const categories = new Map();
    for (const place of places) {
      if (!place.category) continue;
      const category = categories.get(place.style) ?? { label: place.category.split('/').pop().trim(), count: 0 };
      category.count++;
      categories.set(place.style, category);
    }
    const pills = [...categories].sort(([a], [b]) => a - b).map(([style, { label, count }]) => {
      const pill = filterTemplate.content.firstElementChild.cloneNode(true);
      const input = pill.querySelector('input');
      input.checked = !hiddenStyles.has(style);
      input.addEventListener('change', () => {
        if (input.checked) hiddenStyles.delete(style);
        else hiddenStyles.add(style);
        applyFilter();
      });
      pill.querySelector('[data-dot]').style.backgroundColor = PIN_COLORS[style];
      pill.querySelector('[data-label]').textContent = `${label} (${count})`;
      return pill;
    });
    filter.replaceChildren(filter.querySelector('legend'), ...pills);
    filter.hidden = pills.length === 0;
  };

  const applyFilter = () => {
    infoWindow?.close();
    let visibleCount = 0;
    entries.forEach(({ style, marker, item }) => {
      const visible = !hiddenStyles.has(style);
      marker.map = visible ? mapElement.innerMap : null;
      item.hidden = !visible;
      if (visible) visibleCount++;
    });
    const text = visibleCount < entries.length ? root.dataset.textFoundFiltered : root.dataset.textFound;
    showStatus(
      text
        .replace('{visible}', visibleCount)
        .replace('{count}', entries.length)
        .replace('{radius}', result.radius)
        .replace('{place}', `${result.postcode} ${result.place}`),
    );
  };

  // «Grosse Karte»: the working area (search, list, map) moves into the dialog and back, so search, markers, zoom and
  // an open info window stay. Moved directly: taken out of the document first, gmp-map drops its markers.
  const dialog = root.querySelector('[data-intern-map-dialog]');
  const body = root.querySelector('[data-intern-map-body]');
  root.querySelector('[data-intern-map-enlarge]').addEventListener('click', () => {
    dialog.querySelector('[data-intern-map-dialog-stage]').append(body);
    dialog.showModal();
  });
  dialog.addEventListener('close', () => dialog.before(body));

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    search();
  });
  // Radius and set apply at once; the place field waits for «Suchen» or Enter.
  form.addEventListener('change', (event) => {
    if (event.target.name !== 'q') search();
  });
  search();
}
