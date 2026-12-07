import { useEffect, useMemo } from "react";
import {
  MapContainer,
  Marker,
  Polyline,
  Popup,
  TileLayer,
  ZoomControl,
  useMap,
} from "react-leaflet";
import { divIcon } from "leaflet";

const defaultCenter = [7.54, -5.55];

function getStationPoint(route, side) {
  const id = route[`${side}_station_id`];
  const latitude = route[`${side}_latitude`];
  const longitude = route[`${side}_longitude`];
  if (id == null || latitude == null || longitude == null || latitude === "" || longitude === "") {
    return null;
  }

  const lat = Number(latitude);
  const lng = Number(longitude);
  if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) {
    return null;
  }

  return {
    id: Number(id),
    lat,
    lng,
    name: route[`${side}_station`],
    city: route[`${side}_city`],
  };
}

function MapViewport({ points, focusStationId, focusTripId, routes }) {
  const map = useMap();

  useEffect(() => {
    if (focusTripId) {
      const route = routes.find((item) => Number(item.trip_id) === Number(focusTripId));
      const routePoints = route
        ? [getStationPoint(route, "departure"), getStationPoint(route, "arrival")].filter(Boolean)
        : [];
      if (routePoints.length > 1) {
        map.fitBounds(routePoints.map((point) => [point.lat, point.lng]), { padding: [36, 36], maxZoom: 12, animate: false });
        return;
      }
    }

    if (focusStationId) {
      const point = points.find((item) => item.id === Number(focusStationId));
      if (point) {
        map.setView([point.lat, point.lng], Math.max(map.getZoom(), 11), { animate: false });
        return;
      }
    }

    if (points.length > 1) {
      map.fitBounds(points.map((point) => [point.lat, point.lng]), { padding: [36, 36], maxZoom: 10, animate: false });
    } else if (points.length === 1) {
      map.setView([points[0].lat, points[0].lng], 10);
    }
  }, [focusStationId, focusTripId, map, points, routes]);

  return null;
}

export default function OwnerSalesMap({
  routes = [],
  total = 0,
  loading = false,
  selectedStationId = "",
  selectedTripId = null,
  onStationSelect,
}) {
  const { points, routable, missingCoordinates } = useMemo(() => {
    const stationMap = new Map();
    const routableRoutes = [];
    let missing = 0;

    for (const route of routes) {
      const paidCount = Number(route.paid_count || 0);
      if (paidCount <= 0) continue;

      const departure = getStationPoint(route, "departure");
      const arrival = getStationPoint(route, "arrival");
      if (!departure || !arrival) missing += 1;

      for (const point of [departure, arrival]) {
        if (!point) continue;
        const current = stationMap.get(point.id) || {
          ...point,
          paidCount: 0,
          rejectedCount: 0,
        };
        current.paidCount += paidCount;
        current.rejectedCount += Number(route.rejected_count || 0);
        stationMap.set(point.id, current);
      }

      if (departure && arrival) routableRoutes.push({ ...route, departure, arrival });
    }

    return {
      points: [...stationMap.values()],
      routable: routableRoutes,
      missingCoordinates: missing,
    };
  }, [routes]);

  return (
    <div className="owner-sales-map-frame" aria-label="Carte des ventes par gare">
      <MapContainer
        className="owner-sales-map"
        center={defaultCenter}
        zoom={6}
        minZoom={4}
        maxZoom={17}
        zoomAnimation={false}
        scrollWheelZoom={false}
        zoomControl={false}
      >
        <TileLayer
          attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
          url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        />
        <MapViewport
          points={points}
          routes={routes}
          focusStationId={selectedStationId}
          focusTripId={selectedTripId}
        />
        {routable.map((route) => (
          <Polyline
            key={`trip-${route.trip_id}`}
            positions={[
              [route.departure.lat, route.departure.lng],
              [route.arrival.lat, route.arrival.lng],
            ]}
            pathOptions={{
              color: Number(route.trip_id) === Number(selectedTripId) ? "#e7782d" : "#587d70",
              weight: Number(route.trip_id) === Number(selectedTripId) ? 4 : 2,
              opacity: Number(route.trip_id) === Number(selectedTripId) ? 0.95 : 0.58,
              dashArray: Number(route.rejected_count || 0) > 0 && Number(route.paid_count || 0) === 0 ? "5 7" : undefined,
            }}
          />
        ))}
        {points.map((point) => {
          const isSelected = Number(point.id) === Number(selectedStationId);
          const hasPaid = point.paidCount > 0;
          const hasRejected = point.rejectedCount > 0;
          const markerTone = hasPaid && hasRejected ? "mixed" : "paid";
          const icon = divIcon({
            className: `owner-sales-marker-icon ${markerTone}${isSelected ? " is-selected" : ""}`,
            html: "<span></span>",
            iconSize: [18, 18],
            iconAnchor: [9, 9],
          });

          return (
            <Marker
              key={`station-${point.id}`}
              position={[point.lat, point.lng]}
              icon={icon}
              eventHandlers={{ click: () => onStationSelect?.(point.id) }}
            >
              <Popup>
                <strong>{point.name}</strong>
                <br />
                {point.city}
                <br />
                Paiements réservation réussis : {point.paidCount}
                {hasRejected ? ` · Échecs : ${point.rejectedCount}` : ""}
              </Popup>
            </Marker>
          );
        })}
        <ZoomControl position="bottomright" />
      </MapContainer>
      {!loading && total === 0 && (
        <div className="owner-sales-map-empty" role="status">
          <strong>Aucun paiement de réservation</strong>
          <span>Les paiements de réservation réussis apparaîtront ici.</span>
        </div>
      )}
      {!loading && total > 0 && points.length === 0 && (
        <div className="owner-sales-map-empty" role="status">
          <strong>Gares à géolocaliser</strong>
          <span>Les réservations payées existent, mais les gares concernées n’ont pas encore de coordonnées GPS.</span>
        </div>
      )}
      {!loading && total > 0 && points.length > 0 && missingCoordinates > 0 && (
        <p className="owner-sales-map-note" role="status">
          {missingCoordinates} trajet{missingCoordinates > 1 ? "s" : ""} sans coordonnées complètes n’apparaît pas sur la carte.
        </p>
      )}
      {loading && <div className="owner-sales-map-loading" role="status">Actualisation des paiements…</div>}
      <div className="owner-sales-map-legend" aria-label="Légende de la carte">
        <span><i className="paid" /> Paiements réservations</span>
        <span><i className="rejected" /> Échec</span>
        <span><i className="mixed" /> Mixte</span>
      </div>
    </div>
  );
}