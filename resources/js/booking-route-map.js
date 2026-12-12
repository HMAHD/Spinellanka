import L from "leaflet";
import "leaflet/dist/leaflet.css";

const SRI_LANKA_CENTER = [7.8731, 80.7718];
const DEFAULT_LANDING_ZOOM = 7;

/**
 * Decode Google-encoded polyline string into [lat, lng] pairs.
 * @param {string} encoded
 * @returns {Array<[number, number]>}
 */
const decodePolyline = (encoded) => {
  const points = [];
  let index = 0;
  let lat = 0;
  let lng = 0;

  while (index < encoded.length) {
    let shift = 0;
    let result = 0;
    let byte;
    do {
      byte = encoded.charCodeAt(index++) - 63;
      result |= (byte & 0x1f) << shift;
      shift += 5;
    } while (byte >= 0x20 && index < encoded.length);
    const dLat = result & 1 ? ~(result >> 1) : result >> 1;
    lat += dLat;

    shift = 0;
    result = 0;
    do {
      byte = encoded.charCodeAt(index++) - 63;
      result |= (byte & 0x1f) << shift;
      shift += 5;
    } while (byte >= 0x20 && index < encoded.length);
    const dLng = result & 1 ? ~(result >> 1) : result >> 1;
    lng += dLng;

    points.push([lat / 1e5, lng / 1e5]);
  }

  return points;
};

const createPinIcon = (badgeText, variant = "point") =>
  L.divIcon({
    className: `sl-leaflet-pin sl-leaflet-pin--${variant}`,
    html: `<span>${String(badgeText).replace(/[<>&"]/g, "")}</span>`,
    iconSize: [28, 28],
    iconAnchor: [14, 14],
  });

const getCsrfToken = () => {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta instanceof HTMLMetaElement ? meta.content : "";
};

const setupActiveRideDeviceMarker = (root, map) => {
  const toggleBtn = root.querySelector("[data-device-location-toggle]");
  const statusEl = root.querySelector("[data-device-location-status]");

  if (!(toggleBtn instanceof HTMLButtonElement)) {
    return;
  }

  let watchId = null;
  let localMarker = null;

  const stopWatching = (
    message = "Device position cleared from local map display.",
  ) => {
    if (watchId !== null && "geolocation" in navigator) {
      navigator.geolocation.clearWatch(watchId);
      watchId = null;
    }
    if (localMarker && map) {
      map.removeLayer(localMarker);
      localMarker = null;
    }
    toggleBtn.setAttribute("aria-pressed", "false");
    toggleBtn.textContent = "Show my position";
    if (statusEl) {
      statusEl.textContent = message;
    }
  };

  window.addEventListener("pagehide", () => {
    stopWatching("");
  });

  toggleBtn.addEventListener("click", () => {
    if (watchId !== null) {
      stopWatching(
        "Stopped showing device position (cleared from browser memory).",
      );
      return;
    }

    if (!("geolocation" in navigator) || !window.isSecureContext) {
      if (statusEl) {
        statusEl.textContent =
          "Browser location is unavailable in this context. Your text route itinerary remains active below.";
      }
      return;
    }

    toggleBtn.setAttribute("aria-pressed", "true");
    toggleBtn.textContent = "Stop showing position";
    if (statusEl) {
      statusEl.textContent = "Requesting browser-local device position…";
    }

    watchId = navigator.geolocation.watchPosition(
      (position) => {
        const lat = Number(position.coords.latitude);
        const lng = Number(position.coords.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
          return;
        }

        if (!map) {
          if (statusEl) {
            statusEl.textContent = `Local device position (${lat.toFixed(4)}, ${lng.toFixed(4)}) recorded in browser memory only.`;
          }
          return;
        }

        const bounds = map.getBounds();
        const withinBounds = bounds && bounds.contains([lat, lng]);

        if (withinBounds) {
          if (!localMarker) {
            localMarker = L.marker([lat, lng], {
              icon: createPinIcon("You", "device"),
              keyboard: false,
              interactive: false,
            }).addTo(map);
          } else {
            localMarker.setLatLng([lat, lng]);
          }
          if (statusEl) {
            statusEl.textContent =
              "Approximate browser-local device position shown on current map view (never stored, sent, or auto-panned).";
          }
        } else {
          if (localMarker) {
            map.removeLayer(localMarker);
            localMarker = null;
          }
          if (statusEl) {
            statusEl.textContent = `Your local position (${lat.toFixed(4)}, ${lng.toFixed(4)}) is outside the currently displayed route area. Map viewport kept unchanged for privacy.`;
          }
        }
      },
      () => {
        stopWatching(
          "Location permission declined or unavailable. Your route itinerary remains visible below.",
        );
      },
      { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 },
    );
  });
};
// END setupActiveRideDeviceMarker

const attachAutocomplete = (
  input,
  placeIdInput,
  latInput,
  lngInput,
  searchUrl,
  onManualEdit,
  onPlacePick,
) => {
  if (!(input instanceof HTMLInputElement) || !searchUrl) {
    return;
  }

  let listEl = input.parentElement?.querySelector(".sl-suggestions-list");
  if (!(listEl instanceof HTMLUListElement)) {
    listEl = document.createElement("ul");
    listEl.className = "sl-suggestions-list";
    listEl.setAttribute("role", "listbox");
    listEl.hidden = true;
    input.parentElement?.appendChild(listEl);
  }

  let debounceTimer = null;
  let controller = null;

  const hideList = () => {
    listEl.hidden = true;
    listEl.innerHTML = "";
  };

  const selectItem = (item) => {
    input.value = item.main_text || item.formatted_address || "";
    if (placeIdInput instanceof HTMLInputElement) {
      placeIdInput.value = item.place_id || "";
    }
    // Selecting a suggestion stores ONLY label & place_id; explicit pins stay separate
    hideList();
    if (typeof onPlacePick === "function") {
      onPlacePick();
    }
  };

  input.addEventListener("input", () => {
    if (placeIdInput instanceof HTMLInputElement) {
      placeIdInput.value = "";
    }
    if (latInput instanceof HTMLInputElement) {
      latInput.value = "";
    }
    if (lngInput instanceof HTMLInputElement) {
      lngInput.value = "";
    }
    if (typeof onManualEdit === "function") {
      onManualEdit();
    }

    if (debounceTimer) {
      window.clearTimeout(debounceTimer);
    }
    const q = input.value.trim();
    if (q.length < 3) {
      if (controller) {
        controller.abort();
      }
      hideList();
      return;
    }

    debounceTimer = window.setTimeout(async () => {
      if (controller) {
        controller.abort();
      }
      controller = new AbortController();

      try {
        const res = await fetch(searchUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-TOKEN": getCsrfToken(),
          },
          body: JSON.stringify({ query: q }),
          signal: controller.signal,
        });
        if (!res.ok) {
          hideList();
          return;
        }
        const data = await res.json();
        const items = Array.isArray(data?.results)
          ? data.results.slice(0, 6)
          : [];
        if (items.length === 0) {
          hideList();
          return;
        }

        listEl.innerHTML = "";
        items.forEach((item) => {
          const li = document.createElement("li");
          li.setAttribute("role", "option");
          const btn = document.createElement("button");
          btn.type = "button";
          btn.className = "sl-suggestion-btn";
          btn.textContent = item.formatted_address || item.main_text || "";
          btn.addEventListener("click", () => selectItem(item));
          li.appendChild(btn);
          listEl.appendChild(li);
        });
        listEl.hidden = false;
      } catch {
        hideList();
      }
    }, 350);
  });

  input.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && !listEl.hidden) {
      hideList();
    }
  });

  document.addEventListener("click", (e) => {
    if (!input.parentElement?.contains(e.target)) {
      hideList();
    }
  });
};

const setupBookingMap = (root) => {
  let config = {};
  try {
    config = JSON.parse(root.dataset.mapConfig || "{}");
  } catch {
    config = {};
  }

  const canvasEl = root.querySelector("[data-map-canvas]");
  const unavailableEl = root.querySelector("[data-map-unavailable]");
  const statusEl = root.querySelector("[data-map-status]");
  const itineraryEl = root.querySelector(".route-itinerary-list");
  const previewBtn = root.querySelector("[data-route-preview-btn]");
  const cancelPinBtn = root.querySelector("[data-pin-cancel-btn]");
  const prefersReducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;

  let map = null;
  let markerLayer = null;
  let routeLayer = null;
  let activePinTarget = null;

  const showUnavailable = () => {
    if (canvasEl instanceof HTMLElement) {
      canvasEl.hidden = true;
    }
    if (unavailableEl instanceof HTMLElement) {
      unavailableEl.hidden = false;
    }
    if (statusEl) {
      statusEl.textContent =
        "Base map unavailable. Typed itinerary and vehicle search remain fully usable.";
    }
  };

  if (canvasEl instanceof HTMLElement && config.tileUrl) {
    try {
      map = L.map(canvasEl, {
        center: SRI_LANKA_CENTER,
        zoom: DEFAULT_LANDING_ZOOM,
        attributionControl: false,
      });

      markerLayer = L.layerGroup().addTo(map);
      routeLayer = L.layerGroup().addTo(map);

      let tileErrorCount = 0;
      const tileLayer = L.tileLayer(config.tileUrl, {
        maxZoom: Number(config.tileMaxZoom || 19),
      });
      tileLayer.on("tileerror", () => {
        tileErrorCount += 1;
        if (tileErrorCount >= 3) {
          showUnavailable();
        }
      });
      tileLayer.addTo(map);
    } catch {
      map = null;
      showUnavailable();
    }
  }

  const hasValidCoord = (value) =>
    value !== null &&
    value !== undefined &&
    value !== "" &&
    Number.isFinite(Number(value));

  const renderPointsAndGeometry = (points, previewData) => {
    if (!map || !markerLayer || !routeLayer) {
      return;
    }

    markerLayer.clearLayers();
    routeLayer.clearLayers();

    const coords = [];
    (Array.isArray(points) ? points : []).forEach((pt, idx) => {
      if (pt && hasValidCoord(pt.latitude) && hasValidCoord(pt.longitude)) {
        const lat = Number(pt.latitude);
        const lng = Number(pt.longitude);
        coords.push([lat, lng]);
        const badge =
          idx === 0
            ? "A"
            : idx === points.length - 1 && points.length > 1
              ? "B"
              : String(idx);
        const marker = L.marker([lat, lng], {
          icon: createPinIcon(
            badge,
            idx === 0 ? "origin" : idx === points.length - 1 ? "dest" : "stop",
          ),
        }).bindPopup(String(pt.label || `Point ${idx + 1}`));
        markerLayer.addLayer(marker);
      }
    });

    const outbound = previewData?.outbound || null;
    if (config.mode !== "rent" && coords.length >= 2) {
      if (outbound?.encoded_polyline) {
        const decoded = decodePolyline(outbound.encoded_polyline);
        if (decoded.length >= 2) {
          routeLayer.addLayer(
            L.polyline(decoded, {
              color: "#0C1445",
              weight: 4,
              opacity: 0.9,
            }),
          );
        }
      } else {
        routeLayer.addLayer(
          L.polyline(coords, {
            color: "#18235D",
            weight: 3,
            dashArray: "6 8",
            opacity: 0.85,
          }),
        );
      }
    }

    if (coords.length >= 2) {
      map.fitBounds(L.latLngBounds(coords), {
        padding: [28, 28],
        animate: !prefersReducedMotion,
      });
    } else if (coords.length === 1) {
      map.setView(coords[0], 11, { animate: !prefersReducedMotion });
    } else {
      map.setView(SRI_LANKA_CENTER, DEFAULT_LANDING_ZOOM, { animate: false });
    }
  };

  renderPointsAndGeometry(
    config.initialPoints || [],
    config.initialPreview || null,
  );

  if (config.isActiveRide) {
    setupActiveRideDeviceMarker(root, map);
  }

  // Ride form synchronization & explicit Preview / Pin / Autocomplete interactions
  const rideForm = document.querySelector("#ride-booking-form");
  const stopsContainer = document.querySelector("#stops-container");

  const markStale = (
    reason = "Route changed — click Preview route on map to refresh server geometry.",
  ) => {
    if (statusEl) {
      statusEl.textContent = reason;
    }
  };

  const syncRideTextItinerary = () => {
    if (
      !(rideForm instanceof HTMLFormElement) ||
      !(itineraryEl instanceof HTMLOListElement)
    ) {
      return;
    }
    const originVal =
      document.querySelector("#origin_text")?.value?.trim() || "Pickup origin";
    const destVal =
      document.querySelector("#destination_text")?.value?.trim() ||
      "Final destination";
    const hasRet = document.querySelector("#has_return")?.checked || false;

    const lines = [`Pickup: ${originVal}`];
    if (stopsContainer instanceof HTMLElement) {
      stopsContainer.querySelectorAll(".stop-row").forEach((row, idx) => {
        const loc =
          row.querySelector('input[type="text"]')?.value?.trim() ||
          `En-route stop ${idx + 1}`;
        const waitMins = Number(row.querySelector("select")?.value || 0);
        lines.push(
          waitMins > 0
            ? `Stop ${idx + 1}: ${loc} (${waitMins} min wait)`
            : `Stop ${idx + 1}: ${loc}`,
        );
      });
    }
    lines.push(`Drop-off: ${destVal}`);
    if (hasRet) {
      lines.push(`Return leg: ${destVal} to ${originVal}`);
    }

    itineraryEl.innerHTML = "";
    lines.forEach((line) => {
      const li = document.createElement("li");
      li.textContent = line;
      itineraryEl.appendChild(li);
    });
  };

  if (rideForm instanceof HTMLFormElement) {
    const originInput = document.querySelector("#origin_text");
    const destInput = document.querySelector("#destination_text");

    attachAutocomplete(
      originInput,
      document.querySelector("#origin_place_id"),
      document.querySelector("#origin_latitude"),
      document.querySelector("#origin_longitude"),
      config.searchUrl,
      () => {
        syncRideTextItinerary();
        markStale();
      },
      () => {
        syncRideTextItinerary();
        markStale(
          "Suggestion selected — click Preview route on map to update.",
        );
      },
    );

    attachAutocomplete(
      destInput,
      document.querySelector("#destination_place_id"),
      document.querySelector("#destination_latitude"),
      document.querySelector("#destination_longitude"),
      config.searchUrl,
      () => {
        syncRideTextItinerary();
        markStale();
      },
      () => {
        syncRideTextItinerary();
        markStale(
          "Suggestion selected — click Preview route on map to update.",
        );
      },
    );

    const bindStopRow = (row) => {
      if (!(row instanceof HTMLElement) || row.dataset.mapBound === "1") {
        return;
      }
      row.dataset.mapBound = "1";
      const txt = row.querySelector('input[type="text"]');
      const pid = row.querySelector('input[name$="[place_id]"]');
      const lat = row.querySelector('input[name$="[latitude]"]');
      const lng = row.querySelector('input[name$="[longitude]"]');
      attachAutocomplete(
        txt,
        pid,
        lat,
        lng,
        config.searchUrl,
        () => {
          syncRideTextItinerary();
          markStale();
        },
        () => {
          syncRideTextItinerary();
          markStale(
            "Stop suggestion selected — click Preview route on map to update.",
          );
        },
      );
    };

    if (stopsContainer instanceof HTMLElement) {
      stopsContainer.querySelectorAll(".stop-row").forEach(bindStopRow);

      if ("MutationObserver" in window) {
        const observer = new MutationObserver(() => {
          stopsContainer.querySelectorAll(".stop-row").forEach(bindStopRow);
          syncRideTextItinerary();
          markStale();
        });
        observer.observe(stopsContainer, { childList: true, subtree: true });
      }
    }

    rideForm.addEventListener("input", syncRideTextItinerary);
    rideForm.addEventListener("change", (e) => {
      syncRideTextItinerary();
      if (e.target instanceof HTMLElement && e.target.id === "has_return") {
        markStale();
      }
    });

    // Pin target selection & clearing via delegated clicks
    const setPinMode = (targetObj) => {
      activePinTarget = targetObj;
      if (cancelPinBtn instanceof HTMLButtonElement) {
        cancelPinBtn.hidden = !targetObj;
      }
      if (canvasEl instanceof HTMLElement) {
        canvasEl.classList.toggle("is-pin-picking", !!targetObj);
      }
      if (statusEl && targetObj) {
        statusEl.textContent = `Click on the map to place a pin for ${targetObj.label}.`;
      }
    };

    if (cancelPinBtn instanceof HTMLButtonElement) {
      cancelPinBtn.addEventListener("click", () => {
        setPinMode(null);
        markStale("Pin mode cancelled.");
      });
    }

    rideForm.addEventListener("click", (e) => {
      const target = e.target instanceof Element ? e.target : null;
      const pinBtn = target?.closest("[data-pin-trigger]");
      if (pinBtn instanceof HTMLButtonElement) {
        const role = pinBtn.dataset.pinTrigger || "";
        if (role === "origin") {
          setPinMode({
            label: "Pickup origin",
            placeIdEl: document.querySelector("#origin_place_id"),
            latEl: document.querySelector("#origin_latitude"),
            lngEl: document.querySelector("#origin_longitude"),
          });
        } else if (role === "destination") {
          setPinMode({
            label: "Destination",
            placeIdEl: document.querySelector("#destination_place_id"),
            latEl: document.querySelector("#destination_latitude"),
            lngEl: document.querySelector("#destination_longitude"),
          });
        } else {
          const row = pinBtn.closest(".stop-row");
          if (row) {
            setPinMode({
              label: `Stop ${Number(row.dataset.index || 0) + 1}`,
              placeIdEl: row.querySelector('input[name$="[place_id]"]'),
              latEl: row.querySelector('input[name$="[latitude]"]'),
              lngEl: row.querySelector('input[name$="[longitude]"]'),
            });
          }
        }
        return;
      }

      const clearBtn = target?.closest("[data-pin-clear]");
      if (clearBtn instanceof HTMLButtonElement) {
        const role = clearBtn.dataset.pinClear || "";
        let latEl;
        let lngEl;
        if (role === "origin") {
          latEl = document.querySelector("#origin_latitude");
          lngEl = document.querySelector("#origin_longitude");
        } else if (role === "destination") {
          latEl = document.querySelector("#destination_latitude");
          lngEl = document.querySelector("#destination_longitude");
        } else {
          const row = clearBtn.closest(".stop-row");
          latEl = row?.querySelector('input[name$="[latitude]"]');
          lngEl = row?.querySelector('input[name$="[longitude]"]');
        }
        if (latEl instanceof HTMLInputElement) latEl.value = "";
        if (lngEl instanceof HTMLInputElement) lngEl.value = "";
        clearBtn.hidden = true;
        markStale(
          "Explicit map pin cleared — click Preview route on map to refresh.",
        );
      }
    });

    if (map) {
      map.on("click", (ev) => {
        if (!activePinTarget) {
          return;
        }
        const lat = Number(ev.latlng.lat.toFixed(6));
        const lng = Number(ev.latlng.lng.toFixed(6));
        if (activePinTarget.latEl instanceof HTMLInputElement) {
          activePinTarget.latEl.value = String(lat);
        }
        if (activePinTarget.lngEl instanceof HTMLInputElement) {
          activePinTarget.lngEl.value = String(lng);
        }
        // Explicit pin overrides any stale place_id
        if (activePinTarget.placeIdEl instanceof HTMLInputElement) {
          activePinTarget.placeIdEl.value = "";
        }
        const clearSibling =
          activePinTarget.latEl?.parentElement?.querySelector(
            "[data-pin-clear]",
          ) ||
          document.querySelector(
            `[data-pin-clear="${activePinTarget.label === "Pickup origin" ? "origin" : "destination"}"]`,
          );
        if (clearSibling instanceof HTMLButtonElement) {
          clearSibling.hidden = false;
        }
        const label = activePinTarget.label;
        setPinMode(null);
        markStale(
          `Pin set for ${label} (${lat.toFixed(4)}, ${lng.toFixed(4)}). Click Preview route on map to resolve.`,
        );
      });
    }

    syncRideTextItinerary();
  }

  // Airport Transfer / Pickup autocomplete binding when searchUrl exists on non-Ride forms
  if (!rideForm && config.searchUrl) {
    const placeInput = document.querySelector("#place_id");
    const targetInput =
      config.mode === "airport_transfer"
        ? document.querySelector("#origin_text")
        : config.mode === "airport_pickup"
          ? document.querySelector("#destination_text")
          : null;
    if (
      targetInput instanceof HTMLInputElement &&
      placeInput instanceof HTMLInputElement
    ) {
      attachAutocomplete(targetInput, placeInput, null, null, config.searchUrl);
    }
  }

  if (previewBtn instanceof HTMLButtonElement && config.previewUrl) {
    previewBtn.addEventListener("click", async () => {
      const points = [];

      if (rideForm instanceof HTMLFormElement) {
        const oText =
          document.querySelector("#origin_text")?.value?.trim() || "";
        const dText =
          document.querySelector("#destination_text")?.value?.trim() || "";
        if (!oText || !dText) {
          markStale(
            "Enter pickup origin and final destination before previewing the route.",
          );
          return;
        }

        const collectPt = (label, pidEl, latEl, lngEl) => ({
          label,
          place_id:
            pidEl instanceof HTMLInputElement && pidEl.value.trim()
              ? pidEl.value.trim()
              : null,
          latitude:
            latEl instanceof HTMLInputElement && latEl.value.trim()
              ? Number(latEl.value)
              : null,
          longitude:
            lngEl instanceof HTMLInputElement && lngEl.value.trim()
              ? Number(lngEl.value)
              : null,
        });

        points.push(
          collectPt(
            oText,
            document.querySelector("#origin_place_id"),
            document.querySelector("#origin_latitude"),
            document.querySelector("#origin_longitude"),
          ),
        );

        stopsContainer?.querySelectorAll(".stop-row").forEach((row) => {
          const sText =
            row.querySelector('input[type="text"]')?.value?.trim() || "";
          if (!sText) {
            return;
          }
          points.push(
            collectPt(
              sText,
              row.querySelector('input[name$="[place_id]"]'),
              row.querySelector('input[name$="[latitude]"]'),
              row.querySelector('input[name$="[longitude]"]'),
            ),
          );
        });

        points.push(
          collectPt(
            dText,
            document.querySelector("#destination_place_id"),
            document.querySelector("#destination_latitude"),
            document.querySelector("#destination_longitude"),
          ),
        );
      } else if (config.mode === "airport_transfer") {
        const originLabel =
          document.querySelector("#origin_text")?.value?.trim() || "";
        if (!originLabel) {
          markStale("Enter pickup hotel or address before previewing route.");
          return;
        }
        const pid = document.querySelector("#place_id")?.value?.trim() || null;
        points.push(
          {
            label: originLabel,
            place_id: pid,
            latitude: null,
            longitude: null,
          },
          {
            label: "Bandaranaike International Airport (CMB)",
            place_id: "cmb_airport",
            latitude: 7.1808,
            longitude: 79.8841,
          },
        );
      } else if (config.mode === "airport_pickup") {
        const destLabel =
          document.querySelector("#destination_text")?.value?.trim() || "";
        if (!destLabel) {
          markStale("Enter drop-off hotel or address before previewing route.");
          return;
        }
        const pid = document.querySelector("#place_id")?.value?.trim() || null;
        points.push(
          {
            label: "Bandaranaike International Airport (CMB)",
            place_id: "cmb_airport",
            latitude: 7.1808,
            longitude: 79.8841,
          },
          { label: destLabel, place_id: pid, latitude: null, longitude: null },
        );
      } else {
        markStale("Route preview available with complete points.");
        return;
      }

      if (statusEl) {
        statusEl.textContent = "Resolving server route preview…";
      }

      try {
        const res = await fetch(config.previewUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-TOKEN": getCsrfToken(),
          },
          body: JSON.stringify({
            service_type: config.mode,
            return_to_origin: Boolean(
              document.querySelector("#has_return")?.checked,
            ),
            points,
          }),
        });

        if (!res.ok) {
          markStale(
            "Unable to preview route right now. You can still search available vehicles directly.",
          );
          return;
        }

        const preview = await res.json();
        renderPointsAndGeometry(preview.points || [], preview);

        if (preview.state === "partial") {
          markStale(
            "Some free-text entries are unresolved on the map; typed itinerary and vehicle search still work.",
          );
        } else if (preview.state === "unavailable") {
          markStale(
            "Routing provider unavailable right now. Typed itinerary and default duration remain usable.",
          );
        } else if (preview.outbound) {
          const kind = preview.outbound.approximate
            ? "Approximate straight-line preview"
            : "Estimated route";
          const retTxt = preview.return
            ? ` · Return ~${preview.return.distance_km} km (${preview.return.duration_minutes} min)`
            : "";
          markStale(
            `${kind}: ~${preview.outbound.distance_km} km, ~${preview.outbound.duration_minutes} min.${retTxt}`,
          );
        }
      } catch {
        markStale(
          "Route preview request could not complete. Vehicle search remains usable.",
        );
      }
    });
  }
};

export const initBookingRouteMaps = () => {
  document.querySelectorAll("[data-booking-route-map]").forEach((root) => {
    if (root instanceof HTMLElement && root.dataset.mapInitialized !== "1") {
      root.dataset.mapInitialized = "1";
      setupBookingMap(root);
    }
  });
};
