import { useEffect, useMemo, useState } from "react";
import {
  ArrowRight,
  ArrowUpRight,
  Bell,
  BusFront,
  CalendarDays,
  ChartNoAxesCombined,
  Check,
  ChevronDown,
  ChevronRight,
  ExternalLink,
  Clock3,
  FileText,
  Gauge,
  LayoutDashboard,
  LifeBuoy,
  LogOut,
  Mail,
  Menu,
  Plus,
  Search,
  ShieldCheck,
  TicketCheck,
  TrainFront,
  UserRoundPlus,
  UsersRound,
  WalletCards,
  X,
} from "lucide-react";
import { Link, useNavigate } from "react-router-dom";
import {
  apiRequest,
  createCompanyBus,
  getStoredSession,
  resolveLocalActivationUrl,
  tokenManager,
} from "../services/api";

const navigation = [
  { id: "dashboard", label: "Tableau de bord", icon: LayoutDashboard },
  { id: "departures", label: "Départs", icon: Clock3 },
  { id: "trips", label: "Trajets opérationnels", icon: BusFront },
  { id: "vehicles", label: "Véhicules", icon: TrainFront },
  { id: "tickets", label: "Billets", icon: TicketCheck },
  { id: "cashiers", label: "Guichetiers", icon: UsersRound },
  { id: "report", label: "Bilan de la gare", icon: ChartNoAxesCombined },
];

const busFeatureOptions = ["WiFi à bord", "Prises USB", "Sièges inclinables", "Eau offerte", "Toilettes", "Bagages inclus"];

function money(amount) {
  return `${new Intl.NumberFormat("fr-FR").format(amount)} FCFA`;
}

function normalizeSearch(value) {
  return value
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .trim()
    .toLowerCase();
}

function todayValue() {
  const today = new Date();
  today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
  return today.toISOString().slice(0, 10);
}

function nextScheduleDate(departureTime) {
  const today = todayValue();
  if (new Date(`${today}T${departureTime}`) > new Date()) return today;
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  tomorrow.setMinutes(tomorrow.getMinutes() - tomorrow.getTimezoneOffset());
  return tomorrow.toISOString().slice(0, 10);
}

function normalizeCashiers(cashiers) {
  return Array.isArray(cashiers)
    ? cashiers.map((cashier) => ({
        ...cashier,
        activation_url: resolveLocalActivationUrl(cashier.activation_url),
      }))
    : [];
}

function notificationTime(value) {
  const date = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(date.getTime())
    ? ""
    : date.toLocaleString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

function downloadCsv(filename, rows) {
  if (!rows.length) return false;
  const columns = Object.keys(rows[0]);
  const escapeCell = (value) =>
    `"${String(value ?? "").replaceAll('"', '""')}"`;
  const csv = [
    columns,
    ...rows.map((row) => columns.map((column) => row[column])),
  ]
    .map((row) => row.map(escapeCell).join(";"))
    .join("\r\n");
  const url = URL.createObjectURL(
    new Blob([`\uFEFF${csv}`], { type: "text/csv;charset=utf-8" }),
  );
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  link.click();
  URL.revokeObjectURL(url);
  return true;
}

function TripModal({
  station,
  destinations,
  vehicles,
  submitting,
  error,
  onClose,
  onSubmit,
}) {
  const [form, setForm] = useState({
    arrival_station_id: destinations[0] ? String(destinations[0].id) : "",
    bus_id: "",
    departure_date: todayValue(),
    departure_time: "08:00",
    arrival_date: todayValue(),
    arrival_time: "10:00",
    price: "",
    available_seats: vehicles[0]?.seats ? String(vehicles[0].seats) : "40",
    status: "publie",
  });
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));
  const selectedVehicle = vehicles.find(
    (vehicle) => String(vehicle.id) === form.bus_id,
  );

  return (
    <div
      className="station-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="station-modal station-trip-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="station-trip-title"
      >
        <button
          className="station-icon-button station-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={17} />
        </button>
        <span className="station-modal-mark">
          <BusFront size={20} />
        </span>
        <span className="station-eyebrow">
          PLANIFICATION · {station?.name || "MA GARE"}
        </span>
        <h2 id="station-trip-title">Créer un départ</h2>
        <p>
          Le départ sera automatiquement rattaché à{" "}
          {station?.name || "votre gare"} · {station?.city || "votre ville"}.
        </p>
        {destinations.length === 0 ? (
          <p className="station-trip-no-destination">
            Aucune gare d’arrivée active n’est configurée pour cette compagnie. Le propriétaire doit d’abord ajouter une autre gare dans l’espace compagnie.
          </p>
        ) : (
          <form
            onSubmit={async (event) => {
              event.preventDefault();
              if (await onSubmit(form)) onClose();
            }}
          >
            <label>
              Gare d’arrivée
              <select
                required
                value={form.arrival_station_id}
                onChange={update("arrival_station_id")}
              >
                <option value="" disabled>
                  Choisir une gare
                </option>
                {destinations.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name} · {item.city}
                  </option>
                ))}
              </select>
            </label>
            <div className="station-form-row">
              <label>
                Date de départ
                <input
                  required
                  type="date"
                  min={todayValue()}
                  value={form.departure_date}
                  onChange={update("departure_date")}
                />
              </label>
              <label>
                Heure de départ
                <input
                  required
                  type="time"
                  value={form.departure_time}
                  onChange={update("departure_time")}
                />
              </label>
            </div>
            <div className="station-form-row">
              <label>
                Date d’arrivée
                <input
                  required
                  type="date"
                  min={form.departure_date}
                  value={form.arrival_date}
                  onChange={update("arrival_date")}
                />
              </label>
              <label>
                Heure d’arrivée
                <input
                  required
                  type="time"
                  value={form.arrival_time}
                  onChange={update("arrival_time")}
                />
              </label>
            </div>
            <label>
              Véhicule
              <select
                value={form.bus_id}
                onChange={(event) => {
                  const busId = event.target.value;
                  const bus = vehicles.find(
                    (item) => String(item.id) === busId,
                  );
                  setForm((current) => ({
                    ...current,
                    bus_id: busId,
                    available_seats: bus?.seats
                      ? String(bus.seats)
                      : current.available_seats,
                  }));
                }}
              >
                <option value="">À affecter plus tard</option>
                {vehicles.map((vehicle) => (
                  <option key={vehicle.id} value={vehicle.id}>
                    {vehicle.label} · {vehicle.seats} places
                  </option>
                ))}
              </select>
            </label>
            <div className="station-form-row">
              <label>
                Prix du billet (FCFA)
                <input
                  required
                  min="1"
                  type="number"
                  value={form.price}
                  onChange={update("price")}
                  placeholder="Ex. 8 500"
                />
              </label>
              <label>
                Places disponibles
                <input
                  required
                  min="1"
                  max={selectedVehicle?.seats ?? 500}
                  type="number"
                  value={form.available_seats}
                  onChange={update("available_seats")}
                />
              </label>
            </div>
            <label>
              Publication
              <select value={form.status} onChange={update("status")}>
                <option value="publie">Publier maintenant</option>
                <option value="brouillon">Garder en brouillon</option>
              </select>
            </label>
            <div className="station-modal-note">
              <ShieldCheck size={15} /> Les réservations et paiements sont
              rattachés à la compagnie.
            </div>
            {error && (
              <p className="station-trip-error" role="alert">
                {error}
              </p>
            )}
            <button
              className="station-primary-button"
              type="submit"
              disabled={submitting || !form.arrival_station_id}
            >
              <Plus size={15} />{" "}
              {submitting ? "Enregistrement..." : "Enregistrer le trajet"}
            </button>
          </form>
        )}
      </section>
    </div>
  );
}

function TripScheduleModal({
  station,
  destinations,
  vehicles,
  submitting,
  error,
  onClose,
  onSubmit,
}) {
  const [form, setForm] = useState({
    arrival_station_id: destinations[0] ? String(destinations[0].id) : "",
    bus_id: "",
    departure_time: "08:00",
    arrival_time: "10:00",
    arrival_day_offset: "0",
    price: "",
    available_seats: vehicles[0]?.seats ? String(vehicles[0].seats) : "40",
  });
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));
  const selectedVehicle = vehicles.find(
    (vehicle) => String(vehicle.id) === form.bus_id,
  );

  return (
    <div
      className="station-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="station-modal station-trip-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="station-schedule-title"
      >
        <button
          className="station-icon-button station-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={17} />
        </button>
        <span className="station-modal-mark">
          <CalendarDays size={20} />
        </span>
        <span className="station-eyebrow">
          HORAIRE QUOTIDIEN · {station?.name || "MA GARE"}
        </span>
        <h2 id="station-schedule-title">Ajouter un horaire récurrent</h2>
        <p>
          Cet horaire sera visible chaque jour comme indisponible jusqu’à son activation pour une date précise.
        </p>
        {destinations.length === 0 ? (
          <p className="station-trip-no-destination">
            Aucune gare d’arrivée active n’est configurée pour cette compagnie. Le propriétaire doit d’abord ajouter une autre gare dans l’espace compagnie.
          </p>
        ) : (
          <form
            onSubmit={async (event) => {
              event.preventDefault();
              if (await onSubmit(form)) onClose();
            }}
          >
            <label>
              Gare d’arrivée
              <select
                required
                value={form.arrival_station_id}
                onChange={update("arrival_station_id")}
              >
                <option value="" disabled>Choisir une gare</option>
                {destinations.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name} · {item.city}
                  </option>
                ))}
              </select>
            </label>
            <div className="station-form-row">
              <label>
                Heure de départ
                <input required type="time" value={form.departure_time} onChange={update("departure_time")} />
              </label>
              <label>
                Heure d’arrivée
                <input required type="time" value={form.arrival_time} onChange={update("arrival_time")} />
              </label>
            </div>
            <label>
              Arrivée
              <select value={form.arrival_day_offset} onChange={update("arrival_day_offset")}>
                <option value="0">Le même jour</option>
                <option value="1">Le lendemain</option>
              </select>
            </label>
            <label>
              Véhicule habituel
              <select
                value={form.bus_id}
                onChange={(event) => {
                  const busId = event.target.value;
                  const bus = vehicles.find((item) => String(item.id) === busId);
                  setForm((current) => ({
                    ...current,
                    bus_id: busId,
                    available_seats: bus?.seats ? String(bus.seats) : current.available_seats,
                  }));
                }}
              >
                <option value="">À affecter lors de l’activation</option>
                {vehicles.map((vehicle) => (
                  <option key={vehicle.id} value={vehicle.id}>
                    {vehicle.label} · {vehicle.seats} places
                  </option>
                ))}
              </select>
            </label>
            <div className="station-form-row">
              <label>
                Prix du billet (FCFA)
                <input required min="1" type="number" value={form.price} onChange={update("price")} placeholder="Ex. 8 500" />
              </label>
              <label>
                Places disponibles
                <input
                  required
                  min="1"
                  max={selectedVehicle?.seats ?? 500}
                  type="number"
                  value={form.available_seats}
                  onChange={update("available_seats")}
                />
              </label>
            </div>
            <div className="station-modal-note">
              <ShieldCheck size={15} /> Les clients ne pourront réserver qu’après activation du départ.
            </div>
            {error && <p className="station-trip-error" role="alert">{error}</p>}
            <button
              className="station-primary-button"
              type="submit"
              disabled={submitting || !form.arrival_station_id}
            >
              <Plus size={15} /> {submitting ? "Enregistrement..." : "Enregistrer l’horaire"}
            </button>
          </form>
        )}
      </section>
    </div>
  );
}

function TripScheduleCard({ schedule, submitting, onActivate }) {
  const [departureDate, setDepartureDate] = useState(() => nextScheduleDate(schedule.departure_time));
  const alreadyActivated = schedule.activated_dates.includes(departureDate);
  const departureAt = new Date(`${departureDate}T${schedule.departure_time}`);
  const departurePassed = Number.isNaN(departureAt.getTime()) || departureAt <= new Date();

  return (
    <article className="station-trip-card station-schedule-card" key={schedule.id}>
      <div className="station-trip-card-top">
        <span>Chaque jour · {schedule.departure_time.slice(0, 5)}</span>
        <span className={`station-status ${alreadyActivated ? "good" : "planned"}`}>
          <i />
          {alreadyActivated ? "Activé" : "À activer"}
        </span>
      </div>
      <h3>{schedule.route}</h3>
      <p><BusFront size={13} /> {schedule.vehicle}</p>
      <div className="station-trip-progress station-schedule-details">
        <span>{schedule.arrival_time.slice(0, 5)} · {schedule.arrival_day_offset === 1 ? "lendemain" : "même jour"}</span>
        <strong>{Number(schedule.price).toLocaleString("fr-FR")} FCFA · {schedule.available_seats} places</strong>
      </div>
      <div className="station-schedule-activation">
        <label>
          Date du départ
          <input
            type="date"
            min={todayValue()}
            value={departureDate}
            onChange={(event) => setDepartureDate(event.target.value)}
          />
        </label>
        <button
          type="button"
          disabled={submitting || alreadyActivated || departurePassed}
          onClick={() => onActivate(schedule.id, departureDate)}
        >
          {alreadyActivated ? "Déjà activé à cette date" : departurePassed ? "Heure de départ passée" : submitting ? "Activation..." : "Activer ce départ"}
        </button>
      </div>
      <span className="station-trip-card-note">
        {alreadyActivated ? "Publié pour les clients à cette date" : "Indisponible dans la recherche jusqu’à activation"}
      </span>
    </article>
  );
}

function InvitationModal({ onClose, onSubmit }) {
  const [form, setForm] = useState({ firstName: "", lastName: "", email: "" });
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  return (
    <div
      className="station-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="station-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="station-modal-title"
      >
        <button
          className="station-icon-button station-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={17} />
        </button>
        <span className="station-modal-mark"><UserRoundPlus size={20} /></span>
        <span className="station-eyebrow">ÉQUIPE DE GARE</span>
        <h2 id="station-modal-title">Inviter un guichetier</h2>
        <p>Une invitation sera envoyée pour activer l’accès à cette gare.</p>
        <form
          onSubmit={async (event) => {
            event.preventDefault();
            if (await onSubmit(form)) onClose();
          }}
        >
          <div className="station-form-row">
            <label>
              Prénom
              <input
                autoFocus
                required
                value={form.firstName}
                onChange={update("firstName")}
                placeholder="Ex. Mariam"
              />
            </label>
            <label>
              Nom
              <input
                required
                value={form.lastName}
                onChange={update("lastName")}
                placeholder="Ex. Coulibaly"
              />
            </label>
          </div>
          <label>
            Adresse e-mail
            <input
              required
              type="email"
              value={form.email}
              onChange={update("email")}
              placeholder="nom@transportad.ci"
            />
          </label>
          <div className="station-modal-note">
            <ShieldCheck size={15} /> Le compte sera rattaché à cette gare.
          </div>
          <button className="station-primary-button" type="submit">
            <Mail size={15} /> Envoyer l’invitation
          </button>
        </form>
      </section>
    </div>
  );
}

function AddVehicleModal({ onClose, onSubmit, submitting, error }) {
  const [registrationNumber, setRegistrationNumber] = useState("");
  const [busType, setBusType] = useState("Ordinaire");
  const [totalSeats, setTotalSeats] = useState("40");
  const [goldSeats, setGoldSeats] = useState("24");
  const [silverSeats, setSilverSeats] = useState("24");
  const [busFeatures, setBusFeatures] = useState([]);
  const [photo, setPhoto] = useState(null);
  const [photoPreview, setPhotoPreview] = useState("");

  useEffect(() => {
    if (!photo) {
      setPhotoPreview("");
      return undefined;
    }
    const previewUrl = URL.createObjectURL(photo);
    setPhotoPreview(previewUrl);
    return () => URL.revokeObjectURL(previewUrl);
  }, [photo]);

  return (
    <div
      className="station-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section
        className="station-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="station-add-vehicle-title"
      >
        <button
          className="station-icon-button station-modal-close"
          onClick={onClose}
          aria-label="Fermer"
        >
          <X size={17} />
        </button>
        <span className="station-modal-mark"><BusFront size={20} /></span>
        <span className="station-eyebrow">FLOTTE DE LA COMPAGNIE</span>
        <h2 id="station-add-vehicle-title">Ajouter un car</h2>
        <p>Enregistre le car avec sa plaque. Une photo peut être ajoutée.</p>
        <form
          onSubmit={async (event) => {
            event.preventDefault();
            const payload = new FormData();
            payload.append("registration_number", registrationNumber.trim().toUpperCase());
            payload.append("bus_type", busType);
            payload.append("total_seats", busType === "Premium"
              ? String(Number(goldSeats) + Number(silverSeats))
              : totalSeats);
            payload.append("gold_seats", busType === "Premium" ? goldSeats : "0");
            payload.append("silver_seats", busType === "Premium" ? silverSeats : "0");
            payload.append("bus_features", JSON.stringify(busFeatures));
            if (photo) payload.append("photo", photo);
            if (await onSubmit(payload)) onClose();
          }}
        >
          <label>
            Plaque d’immatriculation
            <input
              autoFocus
              required
              maxLength={30}
              pattern={"[A-Za-z0-9 \\x2d]{4,30}"}
              value={registrationNumber}
              onChange={(event) => setRegistrationNumber(event.target.value)}
              placeholder="Ex. AB 1234 CI 01"
            />
          </label>
          <label>
            Classe du car
            <select value={busType} onChange={(event) => setBusType(event.target.value)}>
              <option>Ordinaire</option>
              <option>VIP</option>
              <option>Premium</option>
            </select>
          </label>
          {busType === "Premium" ? (
            <>
              <div className="station-form-row">
                <label>
                  Places cabine Gold
                  <input required min="1" max={Math.max(1, 100 - Number(silverSeats || 0))} type="number" value={goldSeats} onChange={(event) => setGoldSeats(event.target.value)} />
                </label>
                <label>
                  Places cabine Silver
                  <input required min="1" max={Math.max(1, 100 - Number(goldSeats || 0))} type="number" value={silverSeats} onChange={(event) => setSilverSeats(event.target.value)} />
                </label>
              </div>
              <p className="station-capacity-note">
                Capacité totale : {Number(goldSeats || 0) + Number(silverSeats || 0)} places
              </p>
            </>
          ) : (
            <label>
              Nombre de places
              <input required min="1" max="100" type="number" value={totalSeats} onChange={(event) => setTotalSeats(event.target.value)} />
            </label>
          )}
          <fieldset className="station-feature-options">
            <legend>Équipements et services affichés sur mobile</legend>
            {busFeatureOptions.map((feature) => (
              <label key={feature}>
                <input
                  type="checkbox"
                  checked={busFeatures.includes(feature)}
                  onChange={(event) => setBusFeatures((current) => event.target.checked
                    ? [...current, feature]
                    : current.filter((item) => item !== feature))}
                />
                {feature}
              </label>
            ))}
          </fieldset>
          <label>
            Photo du car (facultatif)
            <input
              type="file"
              accept="image/jpeg,image/png,image/webp"
              capture="environment"
              onChange={(event) => setPhoto(event.target.files?.[0] || null)}
            />
          </label>
          {photoPreview && (
            <img className="station-vehicle-photo-preview" src={photoPreview} alt="Aperçu du car" />
          )}
          {error && <p className="station-trip-error" role="alert">{error}</p>}
          <button className="station-primary-button" type="submit" disabled={
            submitting || (busType === "Premium" && Number(goldSeats || 0) + Number(silverSeats || 0) > 100)
          }>
            <Plus size={15} /> {submitting ? "Enregistrement..." : "Enregistrer le car"}
          </button>
        </form>
      </section>
    </div>
  );
}

function CashMovementModal({ onClose, onSubmit, submitting, error }) {
  const [form, setForm] = useState({ direction: "in", amount: "", reason: "" });
  const update = (field) => (event) =>
    setForm((current) => ({ ...current, [field]: event.target.value }));

  return (
    <div
      className="station-modal-backdrop"
      onMouseDown={(event) => event.target === event.currentTarget && onClose()}
    >
      <section className="station-modal" role="dialog" aria-modal="true" aria-labelledby="cash-movement-title">
        <button className="station-icon-button station-modal-close" onClick={onClose} aria-label="Fermer"><X size={17} /></button>
        <span className="station-modal-mark"><WalletCards size={20} /></span>
        <span className="station-eyebrow">JOURNAL DE CAISSE</span>
        <h2 id="cash-movement-title">Enregistrer un mouvement</h2>
        <p>Le mouvement sera enregistré pour {"cette gare"} et votre compte.</p>
        <form onSubmit={async (event) => { event.preventDefault(); if (await onSubmit(form)) onClose(); }}>
          <label>Type de mouvement<select value={form.direction} onChange={update("direction")}><option value="in">Entrée</option><option value="out">Sortie</option></select></label>
          <label>Montant (FCFA)<input required min="1" step="1" type="number" value={form.amount} onChange={update("amount")} /></label>
          <label>Motif<input required maxLength="190" value={form.reason} onChange={update("reason")} placeholder="Ex. Achat de fournitures" /></label>
          {error && <p className="station-trip-error" role="alert">{error}</p>}
          <button className="station-primary-button" type="submit" disabled={submitting || !form.amount || !form.reason.trim()}>{submitting ? "Enregistrement…" : "Enregistrer le mouvement"}</button>
        </form>
      </section>
    </div>
  );
}

function StationToast({ message, onClose }) {
  if (!message) return null;
  return (
    <div className="station-toast">
      <span>
        <Check size={14} />
      </span>
      {message}
      <button onClick={onClose} aria-label="Fermer">
        <X size={13} />
      </button>
    </div>
  );
}

function DepartureTable({ rows, stationName }) {
  return (
    <div className="station-table-scroll">
      <table className="station-table">
        <thead>
          <tr>
            <th>Heure</th>
            <th>Destination</th>
            <th>Véhicule</th>
            <th>Places vendues</th>
            <th>État</th>
          </tr>
        </thead>
        <tbody>
          {rows.map((trip) => (
            <tr key={trip.id}>
              <td>
                <strong className="station-time">{trip.time}</strong>
                <small>{trip.id}</small>
              </td>
              <td>
                <strong>{trip.route}</strong>
                <small>{stationName} · Départ</small>
              </td>
              <td>{trip.vehicle}</td>
              <td>
                <span className="station-seat-count">{trip.seats}</span>
              </td>
              <td>
                <span
                  className={`station-status ${trip.status === "Parti" ? "good" : trip.status === "Embarquement" ? "boarding" : "planned"}`}
                >
                  <i />
                  {trip.status}
                </span>
              </td>
            </tr>
          ))}
          {rows.length === 0 && (
            <tr>
              <td colSpan="5" className="station-empty">
                Aucun départ ne correspond à votre recherche.
              </td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}

export default function StationManagerDashboard() {
  const navigateRoute = useNavigate();
  const { user: currentUser } = getStoredSession();
  const isPreviewMode = Boolean(sessionStorage.getItem("transportci_preview_session"));
  const [activePage, setActivePage] = useState("dashboard");
  const [departures, setDepartures] = useState([]);
  const [operationalTrips, setOperationalTrips] = useState([]);
  const [tripSchedules, setTripSchedules] = useState([]);
  const [vehicles, setVehicles] = useState([]);
  const [fleetLimit, setFleetLimit] = useState({ max_buses: 0, active_buses: 0, available_slots: 0 });
  const [tickets, setTickets] = useState([]);
  const [cashiers, setCashiers] = useState([]);
  const [station, setStation] = useState(null);
  const [manager, setManager] = useState(null);
  const [destinationStations, setDestinationStations] = useState([]);
  const [tripSubmitting, setTripSubmitting] = useState(false);
  const [tripError, setTripError] = useState("");
  const [scheduleSubmitting, setScheduleSubmitting] = useState(false);
  const [scheduleError, setScheduleError] = useState("");
  const [activatingScheduleId, setActivatingScheduleId] = useState(null);
  const [vehicleSubmitting, setVehicleSubmitting] = useState(false);
  const [vehicleError, setVehicleError] = useState("");
  const [dashboardStats, setDashboardStats] = useState(null);
  const [dashboardLoading, setDashboardLoading] = useState(true);
  const [dashboardError, setDashboardError] = useState("");
  const [search, setSearch] = useState("");
  const [searchResultsOpen, setSearchResultsOpen] = useState(false);
  const [statusFilter, setStatusFilter] = useState("Tous");
  const [modal, setModal] = useState("");
  const [notificationsOpen, setNotificationsOpen] = useState(false);
  const [notifications, setNotifications] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [notificationsError, setNotificationsError] = useState("");
  const [cashMovements, setCashMovements] = useState([]);
  const [cashBalance, setCashBalance] = useState(0);
  const [cashSubmitting, setCashSubmitting] = useState(false);
  const [cashError, setCashError] = useState("");
  const [report, setReport] = useState(null);
  const [reportPeriod, setReportPeriod] = useState("week");
  const [reportLoadedPeriod, setReportLoadedPeriod] = useState(null);
  const [reportError, setReportError] = useState("");
  const [profileOpen, setProfileOpen] = useState(false);
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [toast, setToast] = useState("");
  const activeNavigation =
    navigation.find((item) => item.id === activePage) ?? navigation[0];
  const now = new Intl.DateTimeFormat("fr-FR", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(new Date());
  const managerName =
    manager?.name ||
    [currentUser?.first_name, currentUser?.last_name]
      .filter(Boolean)
      .join(" ") ||
    "Chef de gare";
  const managerInitials = managerName
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join("")
    .toUpperCase();
  const activeCashierCount = cashiers.filter(
    (cashier) => cashier.state === "En service",
  ).length;
  const pendingCashierCount = cashiers.length - activeCashierCount;
  const reportLoading =
    activePage === "report" && reportLoadedPeriod !== reportPeriod;
  const departuresWeekDelta =
    (dashboardStats?.departures_this_week ?? 0) -
    (dashboardStats?.departures_previous_week ?? 0);
  const normalizedSearch = normalizeSearch(search);
  const filteredDepartures = useMemo(
    () =>
      departures.filter((trip) => {
        const matchesSearch = normalizeSearch(
          `${trip.id} ${trip.time} ${trip.route} ${trip.vehicle} ${trip.seats} ${trip.status}`,
        ).includes(normalizedSearch);
        return (
          matchesSearch &&
          (statusFilter === "Tous" || trip.status === statusFilter)
        );
      }),
    [departures, normalizedSearch, statusFilter],
  );
  const filteredVehicles = useMemo(
    () =>
      vehicles.filter((vehicle) =>
        normalizeSearch(
          `${vehicle.label} ${vehicle.type} ${vehicle.state} ${vehicle.nextTrip} ${vehicle.seats}`,
        ).includes(normalizedSearch),
      ),
    [vehicles, normalizedSearch],
  );
  const filteredTickets = useMemo(
    () =>
      tickets.filter((ticket) =>
        normalizeSearch(
          `${ticket.id} ${ticket.time} ${ticket.trip} ${ticket.passenger} ${ticket.seat} ${ticket.state} ${ticket.amount}`,
        ).includes(normalizedSearch),
      ),
    [tickets, normalizedSearch],
  );
  const filteredCashiers = useMemo(
    () =>
      cashiers.filter((cashier) =>
        normalizeSearch(
          `${cashier.firstName} ${cashier.lastName} ${cashier.desk} ${cashier.email} ${cashier.state}`,
        ).includes(normalizedSearch),
      ),
    [cashiers, normalizedSearch],
  );
  const filteredCash = useMemo(
    () =>
      cashMovements.filter((movement) =>
        normalizeSearch(
          `${movement.label} ${movement.cashier} ${movement.type} ${movement.amount}`,
        ).includes(normalizedSearch),
      ),
    [cashMovements, normalizedSearch],
  );
  const globalSearchResults = useMemo(() => {
    if (!normalizedSearch) return [];

    const records = [
      ...departures.map((trip) => ({
        id: trip.id,
        page: "departures",
        label: trip.route,
        detail: `${trip.id} · ${trip.time} · ${trip.vehicle} · ${trip.status}`,
        category: "Départ",
        icon: Clock3,
        searchable: `${trip.id} ${trip.time} ${trip.route} ${trip.vehicle} ${trip.seats} ${trip.status}`,
      })),
      ...operationalTrips.map((trip) => ({
        id: trip.id,
        page: "trips",
        label: trip.route,
        detail: `${trip.id} · ${trip.date} · ${trip.time} · ${trip.status}`,
        category: "Trajet",
        icon: BusFront,
        searchable: `${trip.id} ${trip.date} ${trip.time} ${trip.route} ${trip.vehicle} ${trip.seats} ${trip.status}`,
      })),
      ...vehicles.map((vehicle) => ({
        id: vehicle.id,
        page: "vehicles",
        label: vehicle.label,
        detail: `${vehicle.type} · ${vehicle.state} · ${vehicle.nextTrip}`,
        category: "Véhicule",
        icon: BusFront,
        searchable: `${vehicle.label} ${vehicle.type} ${vehicle.state} ${vehicle.nextTrip} ${vehicle.seats}`,
      })),
      ...tickets.map((ticket) => ({
        id: ticket.id,
        page: "tickets",
        label: ticket.passenger,
        detail: `${ticket.id} · ${ticket.trip} · siège ${ticket.seat}`,
        category: "Billet",
        icon: TicketCheck,
        searchable: `${ticket.id} ${ticket.time} ${ticket.trip} ${ticket.passenger} ${ticket.seat} ${ticket.state} ${ticket.amount}`,
      })),
      ...cashiers.map((cashier) => ({
        id: cashier.id,
        page: "cashiers",
        label: `${cashier.firstName} ${cashier.lastName}`,
        detail: `${cashier.desk} · ${cashier.email} · ${cashier.state}`,
        category: "Guichetier",
        icon: UsersRound,
        searchable: `${cashier.firstName} ${cashier.lastName} ${cashier.desk} ${cashier.email} ${cashier.state}`,
      })),
    ];
    const matchingRecords = records.filter((record) =>
      normalizeSearch(
        `${record.category} ${record.label} ${record.detail} ${record.searchable}`,
      ).includes(normalizedSearch),
    );
    const matchingSections = navigation
      .filter((item) => normalizeSearch(item.label).includes(normalizedSearch))
      .map((item) => ({
        id: item.id,
        page: item.id,
        label: item.label,
        detail: "Ouvrir cette section",
        category: "Section",
        icon: item.icon,
      }));

    return [...matchingRecords.slice(0, 6), ...matchingSections].slice(0, 8);
  }, [normalizedSearch, departures, operationalTrips, vehicles, tickets, cashiers]);

  useEffect(() => {
    let isActive = true;
    let requestInProgress = false;

    async function loadDashboard() {
      if (requestInProgress) return;
      requestInProgress = true;
      try {
        const response = await apiRequest("/api/station/dashboard");
        if (!response.success || !response.data)
          throw new Error("Réponse de la gare invalide.");
        if (isActive) {
          setDepartures(response.data.departures || []);
          setOperationalTrips(response.data.operational_trips || []);
          setTripSchedules(response.data.trip_schedules || []);
          setVehicles(response.data.vehicles || []);
          setFleetLimit(response.data.fleet_limit || { max_buses: 0, active_buses: 0, available_slots: 0 });
          setTickets(response.data.tickets || []);
          setCashiers(normalizeCashiers(response.data.cashiers));
          setCashMovements(response.data.cash_movements || []);
          setCashBalance(Number(response.data.cash_balance || 0));
          setStation(response.data.station || null);
          setManager(response.data.manager || null);
          setDestinationStations(response.data.destination_stations || []);
          setDashboardStats(response.data.stats);
          setDashboardError("");
        }
      } catch (error) {
        if (isActive)
          setDashboardError(
            error.message || "Impossible de charger les données de la gare.",
          );
      } finally {
        requestInProgress = false;
        if (isActive) setDashboardLoading(false);
      }
    }

    loadDashboard();
    const interval = window.setInterval(loadDashboard, 10000);
    return () => {
      isActive = false;
      window.clearInterval(interval);
    };
  }, []);

  useEffect(() => {
    if (activePage !== "report") return undefined;

    let isActive = true;
    apiRequest(`/api/station/report?period=${reportPeriod}`)
      .then((response) => {
        if (isActive) {
          setReport(response.data || null);
          setReportError("");
          setReportLoadedPeriod(reportPeriod);
        }
      })
      .catch((error) => {
        if (isActive) {
          setReportError(error.message || "Impossible de charger le bilan.");
          setReportLoadedPeriod(reportPeriod);
        }
      });

    return () => {
      isActive = false;
    };
  }, [activePage, reportPeriod]);

  useEffect(() => {
    let isActive = true;
    let requestInProgress = false;

    async function loadNotifications() {
      if (requestInProgress) return;
      requestInProgress = true;
      try {
        const response = await apiRequest("/api/notifications");
        if (!response.success || !Array.isArray(response.data))
          throw new Error("Réponse de notification invalide.");
        if (isActive) {
          setNotifications(response.data);
          setUnreadCount(
            Number(
              response.unread_count ??
                response.data.filter((item) => Number(item.is_read) === 0)
                  .length,
            ),
          );
          setNotificationsError("");
        }
      } catch (error) {
        if (isActive)
          setNotificationsError(
            error.message || "Impossible de charger les notifications.",
          );
      } finally {
        requestInProgress = false;
      }
    }

    loadNotifications();
    const interval = window.setInterval(loadNotifications, 10000);
    return () => {
      isActive = false;
      window.clearInterval(interval);
    };
  }, []);

  async function markNotificationRead(notification) {
    if (Number(notification.is_read) === 1) return;
    try {
      await apiRequest(`/api/notifications/${notification.id}`, {
        method: "POST",
      });
      setNotifications((current) =>
        current.map((item) =>
          item.id === notification.id ? { ...item, is_read: 1 } : item,
        ),
      );
      setUnreadCount((current) => Math.max(0, current - 1));
    } catch (error) {
      setNotificationsError(
        error.message || "Impossible de marquer la notification comme lue.",
      );
    }
  }

  async function markAllNotificationsRead() {
    try {
      await apiRequest("/api/notifications/read-all", { method: "POST" });
      setNotifications((current) =>
        current.map((item) => ({ ...item, is_read: 1 })),
      );
      setUnreadCount(0);
      setNotificationsError("");
    } catch (error) {
      setNotificationsError(
        error.message || "Impossible de marquer les notifications comme lues.",
      );
    }
  }

  useEffect(() => {
    function handleSearchInput(event) {
      if (
        event.target instanceof HTMLInputElement &&
        event.target.getAttribute("aria-label") === "Rechercher dans la gare"
      ) {
        setSearchResultsOpen(Boolean(event.target.value.trim()));
      }
    }

    document.addEventListener("input", handleSearchInput);
    return () => document.removeEventListener("input", handleSearchInput);
  }, []);

  useEffect(() => {
    function handleSearchKeys(event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        document
          .querySelector('[aria-label="Rechercher dans la gare"]')
          ?.focus();
        setSearchResultsOpen(true);
      } else if (event.key === "Escape" && searchResultsOpen) {
        setSearchResultsOpen(false);
        setSearch("");
      } else if (
        event.key === "Enter" &&
        searchResultsOpen &&
        globalSearchResults[0]
      ) {
        setActivePage(globalSearchResults[0].page);
        setStatusFilter("Tous");
        setSearchResultsOpen(false);
      }
    }

    window.addEventListener("keydown", handleSearchKeys);
    return () => window.removeEventListener("keydown", handleSearchKeys);
  }, [globalSearchResults, searchResultsOpen]);

  function notify(message) {
    setToast(message);
    window.setTimeout(() => setToast(""), 2600);
  }

  function logout() {
    if (isPreviewMode) {
      sessionStorage.removeItem("transportci_preview_session");
      navigateRoute("/admin-ville", { replace: true });
      return;
    }

    tokenManager.clearSession();
    navigateRoute("/login", { replace: true });
  }

  function navigate(id, preserveSearch = false) {
    setActivePage(id);
    setMobileMenuOpen(false);
    if (!preserveSearch) setSearch("");
    setSearchResultsOpen(false);
    setStatusFilter("Tous");
  }

  function updateDepartureStatus(id) {
    setActivePage("departures");
    setSearch(id);
    setSearchResultsOpen(false);
    setStatusFilter("Tous");
  }

  async function submitTrip(form) {
    setTripSubmitting(true);
    setTripError("");

    try {
      const result = await apiRequest("/api/station/trips", {
        method: "POST",
        body: {
          ...form,
          arrival_station_id: Number(form.arrival_station_id),
          bus_id: form.bus_id ? Number(form.bus_id) : null,
          price: Number(form.price),
          available_seats: Number(form.available_seats),
        },
      });
      if (!result.success)
        throw new Error(
          result.message || "Le trajet n’a pas pu être enregistré.",
        );

      const response = await apiRequest("/api/station/dashboard");
      if (response.success && response.data) {
        setDepartures(response.data.departures || []);
        setOperationalTrips(response.data.operational_trips || []);
        setTripSchedules(response.data.trip_schedules || []);
        setVehicles(response.data.vehicles || []);
        setFleetLimit(response.data.fleet_limit || { max_buses: 0, active_buses: 0, available_slots: 0 });
        setTickets(response.data.tickets || []);
        setCashiers(normalizeCashiers(response.data.cashiers));
        setCashMovements(response.data.cash_movements || []);
        setCashBalance(Number(response.data.cash_balance || 0));
        setStation(response.data.station || null);
        setManager(response.data.manager || null);
        setDestinationStations(response.data.destination_stations || []);
        setDashboardStats(response.data.stats || null);
      }
      setActivePage("trips");
      setSearch("");
      notify("Départ enregistré et transmis à la compagnie.");
      return true;
    } catch (error) {
      setTripError(error.message || "Impossible d’enregistrer le trajet.");
      return false;
    } finally {
      setTripSubmitting(false);
    }
  }

  async function submitTripSchedule(form) {
    setScheduleSubmitting(true);
    setScheduleError("");
    try {
      const result = await apiRequest("/api/station/schedules", {
        method: "POST",
        body: {
          ...form,
          arrival_station_id: Number(form.arrival_station_id),
          bus_id: form.bus_id ? Number(form.bus_id) : null,
          arrival_day_offset: Number(form.arrival_day_offset),
          price: Number(form.price),
          available_seats: Number(form.available_seats),
        },
      });
      if (!result.success) {
        throw new Error(result.message || "L’horaire n’a pas pu être enregistré.");
      }

      const response = await apiRequest("/api/station/dashboard");
      if (!response.success || !response.data) {
        throw new Error("L’horaire est enregistré, mais la liste des horaires n’a pas pu être rechargée.");
      }
      setTripSchedules(response.data.trip_schedules || []);
      setOperationalTrips(response.data.operational_trips || []);
      setActivePage("trips");
      notify("Horaire quotidien ajouté. Il reste indisponible jusqu’à son activation.");
      return true;
    } catch (error) {
      setScheduleError(error.message || "Impossible d’enregistrer l’horaire.");
      return false;
    } finally {
      setScheduleSubmitting(false);
    }
  }

  async function activateTripSchedule(scheduleId, departureDate) {
    setActivatingScheduleId(scheduleId);
    try {
      const result = await apiRequest(`/api/station/schedules/${scheduleId}/activate`, {
        method: "POST",
        body: { departure_date: departureDate },
      });
      if (!result.success) {
        throw new Error(result.message || "Le départ n’a pas pu être activé.");
      }

      const response = await apiRequest("/api/station/dashboard");
      if (!response.success || !response.data) {
        throw new Error("Le départ est activé, mais les informations de la gare n’ont pas pu être rechargées.");
      }
      setTripSchedules(response.data.trip_schedules || []);
      setOperationalTrips(response.data.operational_trips || []);
      setDepartures(response.data.departures || []);
      notify("Départ activé et publié pour la date choisie.");
    } catch (error) {
      notify(error.message || "Impossible d’activer ce départ.");
    } finally {
      setActivatingScheduleId(null);
    }
  }

  async function submitVehicle(formData) {
    setVehicleSubmitting(true);
    setVehicleError("");
    try {
      await createCompanyBus(formData);
      const response = await apiRequest("/api/station/dashboard");
      if (!response.success || !response.data) {
        throw new Error("Le car est enregistré, mais la flotte n’a pas pu être rechargée.");
      }
      setVehicles(response.data.vehicles || []);
      setFleetLimit(response.data.fleet_limit || fleetLimit);
      notify("Le car est ajouté à la flotte de la compagnie.");
      return true;
    } catch (error) {
      setVehicleError(error.message || "Impossible d’enregistrer ce car.");
      return false;
    } finally {
      setVehicleSubmitting(false);
    }
  }

  async function submitCashMovement(form) {
    setCashSubmitting(true);
    setCashError("");
    try {
      await apiRequest("/api/station/cash", {
        method: "POST",
        body: {
          direction: form.direction,
          amount: Number(form.amount),
          reason: form.reason.trim(),
        },
      });
      const response = await apiRequest("/api/station/cash");
      if (!response.success || !response.data) {
        throw new Error("Le mouvement est enregistré, mais le journal n’a pas pu être rechargé.");
      }
      setCashMovements(response.data.movements || []);
      setCashBalance(Number(response.data.balance || 0));
      notify("Mouvement de caisse enregistré.");
      return true;
    } catch (error) {
      setCashError(error.message || "Impossible d’enregistrer le mouvement.");
      return false;
    } finally {
      setCashSubmitting(false);
    }
  }

  async function submitModal(form) {
    if (modal === "cashier") {
      try {
        const result = await apiRequest("/api/admin/guichetiers", {
          method: "POST",
          body: {
            first_name: form.firstName.trim(),
            last_name: form.lastName.trim(),
            email: form.email.trim(),
          },
        });
        const response = await apiRequest("/api/station/dashboard");
        if (response.success && response.data) {
          setCashiers(normalizeCashiers(response.data.cashiers));
          setCashMovements(response.data.cash_movements || []);
          setCashBalance(Number(response.data.cash_balance || 0));
        }
        notify(
          result.data?.email_sent === false
            ? "Compte créé, mais l’invitation e-mail n’a pas pu être envoyée."
            : `Invitation envoyée à ${form.email}`,
        );
        return true;
      } catch (error) {
        notify(error.message || "Impossible d’envoyer l’invitation.");
        return false;
      }
    }
    return false;
  }

  return (
    <div className="station-app">
      {mobileMenuOpen && (
        <button
          className="station-mobile-scrim"
          onClick={() => setMobileMenuOpen(false)}
          aria-label="Fermer le menu"
        />
      )}
      <aside className={`station-sidebar${mobileMenuOpen ? " is-open" : ""}`}>
        <Link
          className="station-brand"
          to="/chef-gare"
          onClick={() => navigate("dashboard")}
        >
          <span className="station-brand-mark" style={{ backgroundColor: '#F8F9F2', overflow: 'hidden' }}>
            <img src="/transportci-mark.svg" alt="" aria-hidden="true" style={{ width: '100%', height: '100%', objectFit: 'contain' }} />
          </span>
          <span>
            <strong>
              Transport<span>CI</span>
            </strong>
            <small>Voyagez en toute confiance</small>
          </span>
        </Link>
        <button
          className="station-company-switch"
          onClick={() =>
            notify(
              `${station?.company_name || "Votre compagnie"} · ${station?.name || "Votre gare"}`,
            )
          }
        >
          <span className="station-company-logo">
            <BusFront size={18} />
          </span>
          <span>
            <strong>{station?.company_name || "Chargement..."}</strong>
            <small>Compagnie · {station?.city || ""}</small>
          </span>
          <ChevronDown size={14} />
        </button>
        <div className="station-assignment">
          <span className="station-assignment-icon">
            <TrainFront size={15} />
          </span>
          <span>
            <small>VOTRE GARE</small>
            <strong>{station?.name || "Chargement..."}</strong>
            <small>{station?.city || ""}</small>
          </span>
          <i />
        </div>
        <p className="station-nav-label">ESPACE DE GESTION</p>
        <nav
          className="station-navigation"
          aria-label="Navigation chef de gare"
        >
          {navigation.map(({ id, label, icon: Icon }) => (
            <button
              key={id}
              className={`station-nav-item${activePage === id ? " is-active" : ""}`}
              onClick={() => navigate(id)}
            >
              <Icon size={16} />
              <span>{label}</span>
              {id === "cashiers" &&
                cashiers.some((cashier) => cashier.state !== "En service") && (
                  <i className="station-nav-badge" />
                )}
            </button>
          ))}
        </nav>
        <div className="station-sidebar-bottom">
          {isPreviewMode && (
            <div role="status">
              <small>Aperçu de {managerName} · lecture seule</small>
              <button className="station-logout" onClick={logout}>
                <LogOut size={15} /> Retour à l’administration
              </button>
            </div>
          )}
          <button
            className="station-help"
            onClick={() =>
              notify("Le support TransportCI peut vous aider pour votre gare.")
            }
          >
            <LifeBuoy size={16} />
            <span>
              <strong>Aide & Support</strong>
              <small>Assistance TransportCI</small>
            </span>
          </button>
          <button
            className="station-logout"
            onClick={logout}
          >
            <LogOut size={15} /> Se déconnecter
          </button>
          <div className="station-sidebar-foot">
            <span className="station-flag">
              <i />
              <i />
              <i />
            </span>{" "}
            TRANSPORTCI <span>·</span> {station?.name || "VOTRE GARE"}
          </div>
        </div>
      </aside>

      <main className="station-main">
        <header className="station-topbar">
          <button
            className="station-icon-button station-mobile-menu"
            onClick={() => setMobileMenuOpen(true)}
            aria-label="Ouvrir le menu"
          >
            <Menu size={18} />
          </button>
          <label className="station-search">
            <Search size={15} />
            <input
              aria-label="Rechercher dans la gare"
              placeholder="Rechercher un départ, billet, guichetier..."
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
            <kbd>⌘ K</kbd>
          </label>
          <div className="station-top-actions">
            <div className="station-popover-anchor">
              <button
                className="station-icon-button station-bell"
                aria-label="Notifications"
                onClick={() => {
                  setNotificationsOpen(!notificationsOpen);
                  setProfileOpen(false);
                }}
              >
                <Bell size={17} />
                <i hidden={unreadCount === 0}>{unreadCount > 99 ? "99+" : unreadCount}</i>
              </button>
            </div>
            <span className="station-top-divider" />
            <div className="station-popover-anchor">
              <button
                className="station-profile-button"
                onClick={() => {
                  setProfileOpen(!profileOpen);
                  setNotificationsOpen(false);
                }}
              >
                <span className="station-profile-avatar">{managerInitials}</span>
                <span>
                  <strong>{managerName}</strong>
                  <small>Chef de gare</small>
                </span>
                <ChevronDown size={13} />
              </button>
              {profileOpen && (
                <div className="station-popover station-profile-menu">
                  <strong>{managerName}</strong>
                  <span>Chef de gare · {station?.name || "Votre gare"}</span>
                  <button
                    onClick={() => {
                      setProfileOpen(false);
                      navigate("cashiers");
                    }}
                  >
                    <UsersRound size={14} /> Gérer les guichetiers
                  </button>
                  <button
                    onClick={() => {
                      setProfileOpen(false);
                      logout();
                    }}
                  >
                    <LogOut size={14} /> Se déconnecter
                  </button>
                </div>
              )}
            </div>
          </div>
        </header>

        {searchResultsOpen && search.trim() && (
          <div
            className="station-global-search-results"
            role="listbox"
            aria-label="Résultats de recherche"
          >
            {globalSearchResults.length ? (
              globalSearchResults.map((result, index) => (
                <button
                  key={`${result.category}-${result.id}`}
                  role="option"
                  aria-selected={index === 0}
                  className="station-global-search-result"
                  onClick={() => navigate(result.page, true)}
                >
                  <span className="station-global-search-icon">
                    <result.icon size={14} />
                  </span>
                  <span className="station-global-search-copy">
                    <strong>{result.label}</strong>
                    <small>{result.detail}</small>
                  </span>
                  <span className="station-global-search-category">
                    {result.category}
                  </span>
                </button>
              ))
            ) : (
              <p className="station-global-search-empty">
                Aucun départ, billet, véhicule ou guichetier trouvé.
              </p>
            )}
          </div>
        )}
        <div className="station-content">
          {notificationsOpen && (
            <div className="station-popover station-live-notifications">
              <div className="station-popover-heading">
                <strong>Notifications</strong>
                <span>
                  {unreadCount} non lue{unreadCount === 1 ? "" : "s"}
                </span>
              </div>
              {notificationsError && (
                <p className="station-live-notification-state">
                  {notificationsError}
                </p>
              )}
              {notifications.length === 0 && !notificationsError ? (
                <p className="station-live-notification-state">
                  Aucune notification pour le moment.
                </p>
              ) : (
                notifications.map((notification) => (
                  <button
                    className={`station-notification station-live-notification${Number(notification.is_read) === 1 ? " is-read" : ""}`}
                    key={notification.id}
                    onClick={() => markNotificationRead(notification)}
                  >
                    <span className="station-activity-icon blue">
                      <Bell size={13} />
                    </span>
                    <span>
                      <strong>{notification.title}</strong>
                      <small>{notification.message}</small>
                      <small>{notificationTime(notification.created_at)}</small>
                    </span>
                  </button>
                ))
              )}
              {unreadCount > 0 && (
                <button
                  className="station-popover-action"
                  onClick={markAllNotificationsRead}
                >
                  Tout marquer comme lu <Check size={12} />
                </button>
              )}
            </div>
          )}
          <section className="station-page-heading">
            <div>
              <span className="station-eyebrow">
                <i /> CHEF DE GARE · {station?.city || "VOTRE GARE"}
              </span>
              <h1>
                {activePage === "dashboard" ? (
                  <>
                    Bonjour, {manager?.name || "Chef de gare"}{" "}
                    <span className="station-wave">👋</span>
                  </>
                ) : (
                  activeNavigation.label
                )}
              </h1>
              <p>
                {activePage === "dashboard"
                  ? `Voici l’activité de votre gare ${station?.name || ""}.`
                  : `${activeNavigation.label} · ${station?.name || "Votre gare"} · ${station?.company_name || "Votre compagnie"}`}
              </p>
            </div>
            <div className="station-date">
              <CalendarDays size={14} />
              {now}
            </div>
          </section>

          {dashboardError && (
            <p className="station-dashboard-error" role="alert">
              {dashboardError}
            </p>
          )}
          {activePage === "dashboard" && (
            <section
              className="station-metrics station-metrics-live"
              aria-label="Indicateurs réels de la gare"
            >
              <article>
                <span className="station-metric-icon blue">
                  <BusFront size={17} />
                </span>
                <div>
                  <small>Départs du jour</small>
                  <strong>
                    {dashboardLoading
                      ? "…"
                      : dashboardStats
                        ? dashboardStats.departures_today
                        : "—"}
                  </strong>
                  <span className="station-metric-positive">
                    <ArrowUpRight size={12} />
                    {dashboardStats
                      ? ` ${departuresWeekDelta > 0 ? "+" : ""}${departuresWeekDelta} cette semaine`
                      : " Données indisponibles"}
                  </span>
                </div>
                <button
                  aria-label="Consulter les départs"
                  onClick={() => navigate("departures")}
                >
                  <ChevronRight size={15} />
                </button>
              </article>
              <article>
                <span className="station-metric-icon violet">
                  <TicketCheck size={17} />
                </span>
                <div>
                  <small>Billets vendus aujourd’hui</small>
                  <strong>
                    {dashboardLoading
                      ? "…"
                      : dashboardStats
                        ? dashboardStats.tickets_today
                        : "—"}
                  </strong>
                  <span className="station-metric-neutral">
                    Paiements confirmés
                  </span>
                </div>
                <button
                  aria-label="Consulter les billets"
                  onClick={() => navigate("tickets")}
                >
                  <ChevronRight size={15} />
                </button>
              </article>
              <article>
                <span className="station-metric-icon green">
                  <Gauge size={17} />
                </span>
                <div>
                  <small>Places réservées</small>
                  <strong>
                    {dashboardLoading
                      ? "…"
                      : dashboardStats
                        ? dashboardStats.reserved_seats_today
                        : "—"}{" "}
                    <small>
                      /{" "}
                      {dashboardLoading
                        ? "…"
                        : dashboardStats
                          ? dashboardStats.seat_capacity_today
                          : "—"}
                    </small>
                  </strong>
                  <span className="station-metric-neutral">
                    Départs du jour
                  </span>
                </div>
                <button
                  aria-label="Voir les trajets opérationnels"
                  onClick={() => navigate("trips")}
                >
                  <ChevronRight size={15} />
                </button>
              </article>
              <article>
                <span className="station-metric-icon orange">
                  <UsersRound size={17} />
                </span>
                <div>
                  <small>Guichetiers actifs</small>
                  <strong>
                    {dashboardLoading
                      ? "…"
                      : dashboardStats
                        ? cashiers.filter(
                            (cashier) => cashier.state === "En service",
                          ).length
                        : "—"}
                  </strong>
                  <span className="station-metric-neutral">
                    Affectés à cette gare
                  </span>
                </div>
                <button
                  aria-label="Consulter les guichetiers"
                  onClick={() => navigate("cashiers")}
                >
                  <ChevronRight size={15} />
                </button>
              </article>
            </section>
          )}

          {activePage === "dashboard" ? (
            <>
              <section className="station-hero">
                <div className="station-hero-art" aria-hidden="true">
                  <span className="station-sun" />
                  <span className="station-landscape hill-one" />
                  <span className="station-landscape hill-two" />
                  <span className="station-road" />
                  <span className="station-tree tree-one">♣</span>
                  <span className="station-tree tree-two">♣</span>
                  <div className="station-hero-bus">
                    <BusFront size={110} />
                  </div>
                </div>
                <div className="station-hero-copy">
                  <span className="station-hero-mark">
                    <TrainFront size={22} />
                  </span>
                  <div>
                    <div className="station-hero-title">
                      <h2>{station?.name || "Votre gare"}</h2>
                      <span>
                        <i />{" "}
                        {dashboardLoading
                          ? "Chargement"
                          : dashboardError
                            ? "À vérifier"
                            : "En service"}
                      </span>
                    </div>
                    <p>
                      {station?.city || "Gare non chargée"} ·{" "}
                      {station?.company_name || ""}
                    </p>
                    <div className="station-hero-meta">
                      <span>
                        <Clock3 size={14} />
                        <strong>
                          {dashboardStats?.departures_today ?? 0} départs
                          aujourd’hui
                        </strong>
                      </span>
                      <span>
                        <BusFront size={14} />
                        <strong>{vehicles.length} véhicules de la compagnie</strong>
                      </span>
                      <span>
                        <UsersRound size={14} />
                        <strong>
                          {
                            cashiers.filter(
                              (cashier) => cashier.state === "En service",
                            ).length
                          }{" "}
                          guichetiers actifs
                        </strong>
                      </span>
                    </div>
                  </div>
                </div>
                <button
                  className="station-hero-button"
                  onClick={() => navigate("departures")}
                >
                  Voir les départs <ArrowRight size={14} />
                </button>
              </section>

              {!dashboardLoading && (
                <section className="station-panel station-live-activity" role="status">
                  <div className="station-panel-heading">
                    <div>
                      <span className="station-panel-icon">
                        <UsersRound size={15} />
                      </span>
                      <h2>À faire en priorité</h2>
                    </div>
                  </div>
                  <div className="station-live-activity-row">
                    <span className="station-activity-icon blue">
                      <UserRoundPlus size={13} />
                    </span>
                    <span>
                      <strong>
                        {pendingCashierCount > 0
                          ? "Finalisez l’activation de vos guichetiers"
                          : activeCashierCount === 0
                            ? "Invitez votre premier guichetier"
                            : operationalTrips.length === 0
                              ? "Planifiez votre prochain départ"
                              : "Suivez les départs programmés"}
                      </strong>
                      <small>
                        {pendingCashierCount > 0
                          ? `${pendingCashierCount} invitation${pendingCashierCount === 1 ? " attend" : "s attendent"} encore leur prise de poste.`
                          : activeCashierCount === 0
                            ? "Un guichetier pourra vendre et valider les billets de votre gare."
                            : operationalTrips.length === 0
                              ? "Programmez un départ pour ouvrir les réservations aux voyageurs."
                              : "Vérifiez les prochains départs et les opérations de votre gare."}
                      </small>
                    </span>
                    <button
                      className="station-primary-action"
                      onClick={() =>
                        pendingCashierCount > 0
                          ? navigate("cashiers")
                          : activeCashierCount === 0
                            ? setModal("cashier")
                            : operationalTrips.length === 0
                              ? setModal("trip")
                              : navigate("trips")
                      }
                    >
                      {pendingCashierCount > 0 || activeCashierCount === 0
                        ? <UserRoundPlus size={14} />
                        : <BusFront size={14} />}
                      {pendingCashierCount > 0
                        ? "Voir l’équipe"
                        : activeCashierCount === 0
                          ? "Créer un guichetier"
                          : operationalTrips.length === 0
                            ? "Créer un départ"
                            : "Voir les départs"}
                    </button>
                  </div>
                </section>
              )}

              <section className="station-dashboard-grid">
                <article className="station-panel station-departures-panel">
                  <div className="station-panel-heading">
                    <div>
                      <span className="station-panel-icon">
                        <Clock3 size={15} />
                      </span>
                      <h2>Prochains départs</h2>
                      <span className="station-count">{departures.length}</span>
                    </div>
                    <button
                      className="station-link-button"
                      onClick={() => navigate("departures")}
                    >
                      Tous les départs <ChevronRight size={13} />
                    </button>
                  </div>
                  <DepartureTable
                    rows={departures.slice(0, 4)}
                    onStatusChange={updateDepartureStatus}
                  />
                </article>
                <article className="station-panel station-fleet-panel">
                  <div className="station-panel-heading">
                    <div>
                      <span className="station-panel-icon">
                        <BusFront size={15} />
                      </span>
                      <h2>Véhicules affectés</h2>
                    </div>
                    <button
                      className="station-link-button"
                      onClick={() => navigate("vehicles")}
                    >
                      Gérer <ChevronRight size={13} />
                    </button>
                  </div>
                  <div className="station-fleet-list">
                    {vehicles.slice(0, 3).map((vehicle) => (
                      <div className="station-fleet-row" key={vehicle.id}>
                        <span className="station-fleet-icon">
                          <BusFront size={15} />
                        </span>
                        <span>
                          <strong>{vehicle.label}</strong>
                          <small>{vehicle.nextTrip}</small>
                        </span>
                        <span
                          className={`station-fleet-status ${vehicle.state === "Au garage" ? "maintenance" : ""}`}
                        >
                          <i />
                          {vehicle.state}
                        </span>
                      </div>
                    ))}
                  </div>
                  <button
                    className="station-fleet-add"
                    disabled={fleetLimit.available_slots <= 0}
                      onClick={() => { setVehicleError(""); setModal("vehicle"); }}
                  >
                      <Plus size={13} /> {fleetLimit.available_slots > 0 ? "Ajouter un car" : "Plafond de cars atteint"}
                  </button>
                </article>
                <article className="station-panel station-tickets-panel">
                  <div className="station-panel-heading">
                    <div>
                      <span className="station-panel-icon">
                        <TicketCheck size={15} />
                      </span>
                      <h2>Derniers billets vendus</h2>
                    </div>
                    <button
                      className="station-link-button"
                      onClick={() => navigate("tickets")}
                    >
                      Voir les billets <ChevronRight size={13} />
                    </button>
                  </div>
                  <div className="station-mini-ticket-list">
                    {tickets.slice(0, 3).map((ticket) => (
                      <button
                        className="station-mini-ticket"
                        key={ticket.id}
                        onClick={() =>
                          notify(
                            `${ticket.id} · ${ticket.passenger} · ${money(ticket.amount)}`,
                          )
                        }
                      >
                        <span className="station-ticket-dot">
                          <TicketCheck size={13} />
                        </span>
                        <span>
                          <strong>{ticket.trip}</strong>
                          <small>
                            {ticket.passenger} · {ticket.time}
                          </small>
                        </span>
                        <strong>{money(ticket.amount)}</strong>
                      </button>
                    ))}
                  </div>
                </article>
                <article className="station-panel station-cash-summary">
                  <div className="station-panel-heading">
                    <div>
                      <span className="station-panel-icon">
                        <WalletCards size={15} />
                      </span>
                      <h2>Résumé de la caisse</h2>
                    </div>
                    <button
                      className="station-link-button"
                      onClick={() => navigate("cash")}
                    >
                      Ouvrir la caisse <ChevronRight size={13} />
                    </button>
                  </div>
                  <div className="station-cash-amount">
                    <span>Solde disponible</span>
                    <strong>{money(cashBalance)}</strong>
                  </div>
                  <div className="station-cash-breakdown">
                    <span>
                      <i className="cash-in-dot" />
                      Entrées du jour
                      <strong>
                        {money(
                          cashMovements
                            .filter((entry) => entry.amount > 0)
                            .reduce((sum, entry) => sum + entry.amount, 0),
                        )}
                      </strong>
                    </span>
                    <span>
                      <i className="cash-out-dot" />
                      Sorties du jour
                      <strong>
                        {money(
                          Math.abs(
                            cashMovements
                              .filter((entry) => entry.amount < 0)
                              .reduce((sum, entry) => sum + entry.amount, 0),
                          ),
                        )}
                      </strong>
                    </span>
                  </div>
                  <button
                    className="station-cash-cta"
                    onClick={() => navigate("cash")}
                  >
                    <WalletCards size={14} /> Voir le journal de caisse
                  </button>
                </article>
              </section>
            </>
          ) : activePage === "departures" ? (
            <section className="station-management">
              <div className="station-management-heading">
                <div>
                  <span className="station-eyebrow">
                    <i /> EXPLOITATION · {station?.name || "VOTRE GARE"}
                  </span>
                  <h2>Départs du jour</h2>
                  <p>
                    Suivez l’embarquement et l’état des départs de votre gare.
                  </p>
                </div>
                <span className="station-date">
                  <CalendarDays size={14} />
                  {now}
                </span>
              </div>
              <div className="station-summary-cards">
                <article>
                  <span>Départs programmés</span>
                  <strong>{departures.length}</strong>
                  <small>Aujourd’hui</small>
                </article>
                <article>
                  <span>En embarquement</span>
                  <strong>
                    {
                      departures.filter(
                        (trip) => trip.status === "Embarquement",
                      ).length
                    }
                  </strong>
                  <small>Sur les départs du jour</small>
                </article>
                <article>
                  <span>Places réservées</span>
                  <strong>{dashboardStats?.reserved_seats_today ?? 0} / {dashboardStats?.seat_capacity_today ?? 0}</strong>
                  <small>{dashboardStats?.seat_capacity_today ? `${Math.round((dashboardStats.reserved_seats_today / dashboardStats.seat_capacity_today) * 100)}% de remplissage` : "Aucune capacité publiée"}</small>
                </article>
              </div>
              <article className="station-panel station-full-table">
                <div className="station-list-toolbar">
                  <div>
                    <span className="station-panel-icon">
                      <Clock3 size={15} />
                    </span>
                    <strong>Tableau des départs</strong>
                    <span className="station-count">
                      {filteredDepartures.length}
                    </span>
                  </div>
                  <div>
                    <label>
                      <Search size={14} />
                      <input
                        placeholder="Trajet, véhicule..."
                        aria-label="Rechercher un départ"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                      />
                    </label>
                    <select
                      aria-label="Filtrer les départs"
                      value={statusFilter}
                      onChange={(event) => setStatusFilter(event.target.value)}
                    >
                      <option>Tous</option>
                      <option>À préparer</option>
                      <option>Embarquement</option>
                      <option>Parti</option>
                    </select>
                  </div>
                </div>
                <DepartureTable
                  rows={filteredDepartures}
                  onStatusChange={updateDepartureStatus}
                />
              </article>
            </section>
          ) : activePage === "trips" ? (
            <section className="station-management">
              <div className="station-management-heading">
                <div>
                  <span className="station-eyebrow">
                    <i /> SERVICE OPÉRATIONNEL
                  </span>
                  <h2>Trajets opérationnels</h2>
                  <p>Départs du jour et trajets à venir, y compris les brouillons.</p>
                </div>
                <div className="station-trip-actions">
                  <button className="station-primary-action" onClick={() => {
                    setScheduleError("");
                    setModal("schedule");
                  }}>
                    <CalendarDays size={14} /> Ajouter un horaire quotidien
                  </button>
                  <button className="station-primary-action" onClick={() => setModal("trip")}>
                    <Plus size={14} /> Créer un départ ponctuel
                  </button>
                </div>
              </div>
              <div className="station-trip-cards">
                {operationalTrips.map((trip) => (
                  <article className="station-trip-card" key={trip.id}>
                    <div className="station-trip-card-top">
                      <span>{trip.date} · {trip.time}</span>
                      <span
                        className={`station-status ${trip.status === "Parti" ? "good" : trip.status === "Embarquement" ? "boarding" : "planned"}`}
                      >
                        <i />
                        {trip.status}
                      </span>
                    </div>
                    <h3>{trip.route}</h3>
                    <p>
                      <BusFront size={13} />
                      {trip.vehicle}
                    </p>
                    <div className="station-trip-progress">
                      <span>Remplissage</span>
                      <strong>{trip.seats}</strong>
                      <i>
                        <b
                          style={{
                            width: `${Math.min(100, (Number(trip.seats.split("/")[0]) / Math.max(1, Number(trip.seats.split("/")[1]))) * 100)}%`,
                          }}
                        />
                      </i>
                    </div>
                    <span className="station-trip-card-note">{trip.status === "Brouillon" ? "Non visible dans l’application mobile" : "Publié pour les clients"}</span>
                  </article>
                ))}
                {operationalTrips.length === 0 && (
                  <p className="station-live-notification-state">Aucun départ activé à venir. Activez un horaire récurrent ou créez un départ ponctuel.</p>
                )}
              </div>
              <div className="station-management-heading station-schedule-heading">
                <div>
                  <span className="station-eyebrow"><i /> HORAIRES RÉCURRENTS</span>
                  <h2>Départs disponibles chaque jour</h2>
                  <p>Choisissez une date pour activer un départ et le rendre réservable.</p>
                </div>
              </div>
              <div className="station-trip-cards">
                {tripSchedules.map((schedule) => (
                  <TripScheduleCard
                    key={schedule.id}
                    schedule={schedule}
                    submitting={activatingScheduleId === schedule.id}
                    onActivate={activateTripSchedule}
                  />
                ))}
                {tripSchedules.length === 0 && (
                  <p className="station-live-notification-state">
                    Aucun horaire quotidien. Ajoutez un horaire pour le retrouver chaque jour et activer ses départs selon les besoins.
                  </p>
                )}
              </div>
            </section>
          ) : activePage === "vehicles" ? (
            <section className="station-management">
              <div className="station-management-heading">
                <div>
                  <span className="station-eyebrow">
                    <i /> FLOTTE DE LA COMPAGNIE
                  </span>
                  <h2>Véhicules de la gare</h2>
                  <p>
                    {fleetLimit.active_buses} car(s) actif(s) sur {fleetLimit.max_buses} autorisé(s) pour toute la compagnie.
                  </p>
                </div>
                <button
                  className="station-primary-action"
                  disabled={fleetLimit.available_slots <= 0 || vehicleSubmitting}
                  title={fleetLimit.available_slots <= 0 ? "Le plafond de la compagnie est atteint." : undefined}
                  onClick={() => { setVehicleError(""); setModal("vehicle"); }}
                >
                  <Plus size={14} /> {fleetLimit.available_slots > 0 ? `Ajouter un car · ${fleetLimit.available_slots} place(s)` : "Plafond de cars atteint"}
                </button>
              </div>
              <div className="station-summary-cards">
                <article>
                  <span>Cars actifs / plafond</span>
                  <strong>{fleetLimit.active_buses} / {fleetLimit.max_buses}</strong>
                    <small>{station?.company_name} · {station?.name}</small>
                </article>
                <article>
                  <span>À affecter</span>
                  <strong>
                    {
                      vehicles.filter(
                        (vehicle) => vehicle.state === "À affecter",
                      ).length
                    }
                  </strong>
                  <small>Sans trajet programmé</small>
                </article>
                <article>
                  <span>Affectés à un trajet</span>
                  <strong>
                    {
                      vehicles.filter(
                        (vehicle) => vehicle.state === "Affecté à un trajet",
                      ).length
                    }
                  </strong>
                  <small>Trajet planifié</small>
                </article>
              </div>
              <article className="station-panel station-full-table">
                <div className="station-list-toolbar">
                  <div>
                    <span className="station-panel-icon">
                      <BusFront size={15} />
                    </span>
                    <strong>Parc automobile</strong>
                    <span className="station-count">
                      {filteredVehicles.length}
                    </span>
                  </div>
                  <label>
                    <Search size={14} />
                    <input
                      aria-label="Rechercher un véhicule"
                      placeholder="Immatriculation, modèle..."
                      value={search}
                      onChange={(event) => setSearch(event.target.value)}
                    />
                  </label>
                </div>
                <div className="station-table-scroll">
                  <table className="station-table">
                    <thead>
                      <tr>
                        <th>Véhicule</th>
                        <th>Type</th>
                        <th>Places</th>
                        <th>Prochain trajet</th>
                        <th>État</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredVehicles.map((vehicle) => (
                        <tr key={vehicle.id}>
                          <td>
                            <span className="station-vehicle-cell">
                              <i>
                                <BusFront size={14} />
                              </i>
                              <strong>{vehicle.label}</strong>
                            </span>
                          </td>
                          <td>{vehicle.type}</td>
                          <td>{vehicle.seats} places</td>
                          <td>{vehicle.nextTrip}</td>
                          <td>
                            <span
                              className={`station-status ${vehicle.state === "Au garage" ? "maintenance" : vehicle.state === "Embarquement" ? "boarding" : "good"}`}
                            >
                              <i />
                              {vehicle.state}
                            </span>
                          </td>
                          <td>
                            <span>Compagnie</span>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "tickets" ? (
            <section className="station-management">
              <div className="station-management-heading">
                <div>
                  <span className="station-eyebrow">
                    <i /> CONTRÔLE DES VENTES · {station?.name || "VOTRE GARE"}
                  </span>
                  <h2>Billets de la gare</h2>
                  <p>
                    Consultez les billets émis au départ de cette gare.
                  </p>
                </div>
                <button
                  className="station-secondary-button"
                  onClick={() => {
                    if (!downloadCsv("billets-gare.csv", filteredTickets)) {
                      notify("Aucun billet à exporter.");
                    }
                  }}
                >
                  <FileText size={14} /> Exporter le relevé
                </button>
              </div>
              <div className="station-summary-cards">
                <article>
                  <span>Billets vendus aujourd’hui</span>
                  <strong>{dashboardStats?.tickets_today ?? 0}</strong>
                  <small>Nombre de billets payés aujourd’hui</small>
                </article>
                <article>
                  <span>Ventes comptabilisées</span>
                  <strong>{money(dashboardStats?.revenue_today ?? 0)}</strong>
                  <small>Revenus payés aujourd’hui</small>
                </article>
                <article>
                  <span>À vérifier</span>
                  <strong>
                    {
                      tickets.filter((ticket) => ticket.state === "À vérifier")
                        .length
                    }
                  </strong>
                  <small>Billets à contrôler</small>
                </article>
              </div>
              <article className="station-panel station-full-table">
                <div className="station-list-toolbar">
                  <div>
                    <span className="station-panel-icon">
                      <TicketCheck size={15} />
                    </span>
                    <strong>Billets récents</strong>
                    <span className="station-count">
                      {filteredTickets.length}
                    </span>
                  </div>
                  <label>
                    <Search size={14} />
                    <input
                      aria-label="Rechercher un billet"
                      placeholder="Billet, passager, trajet..."
                      value={search}
                      onChange={(event) => setSearch(event.target.value)}
                    />
                  </label>
                </div>
                <div className="station-table-scroll">
                  <table className="station-table">
                    <thead>
                      <tr>
                        <th>Heure</th>
                        <th>Numéro de billet</th>
                        <th>Trajet</th>
                        <th>Passager</th>
                        <th>Siège</th>
                        <th>Montant</th>
                        <th>Statut</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredTickets.map((ticket) => (
                        <tr
                          key={ticket.id}
                          onClick={() =>
                            notify(
                              `${ticket.id} · ${ticket.passenger} · siège ${ticket.seat}`,
                            )
                          }
                        >
                          <td>{ticket.time}</td>
                          <td>
                            <strong className="station-ticket-id">
                              {ticket.id}
                            </strong>
                          </td>
                          <td>{ticket.trip}</td>
                          <td>{ticket.passenger}</td>
                          <td>{ticket.seat}</td>
                          <td>{money(ticket.amount)}</td>
                          <td>
                            <span
                              className={`station-status ${ticket.state === "Payé" ? "good" : "boarding"}`}
                            >
                              <i />
                              {ticket.state}
                            </span>
                          </td>
                        </tr>
                      ))}
                      {filteredTickets.length === 0 && (
                        <tr>
                          <td colSpan="7" className="station-empty">
                            Aucun billet ne correspond à votre recherche.
                          </td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "cashiers" ? (
            <section className="station-management">
              <div className="station-management-heading">
                <div>
                  <span className="station-eyebrow">
                    <i /> ÉQUIPE DE LA GARE
                  </span>
                  <h2>Guichetiers</h2>
                  <p>
                    Invitez et suivez les personnes affectées aux guichets de
                    cette gare.
                  </p>
                </div>
                <button
                  className="station-primary-action"
                  onClick={() => setModal("cashier")}
                >
                  <UserRoundPlus size={15} /> Inviter un guichetier
                </button>
              </div>
              <div className="station-summary-cards">
                <article>
                  <span>Guichetiers actifs</span>
                  <strong>
                    {
                      cashiers.filter(
                        (cashier) => cashier.state === "En service",
                      ).length
                    }
                  </strong>
                  <small>{station?.name || "Cette gare"}</small>
                </article>
                <article>
                  <span>Invitations en attente</span>
                  <strong>
                    {
                      cashiers.filter(
                        (cashier) => cashier.state !== "En service",
                      ).length
                    }
                  </strong>
                  <small>Activation par e-mail</small>
                </article>
                <article>
                  <span>Comptes guichetiers</span>
                  <strong>{cashiers.length}</strong>
                  <small>Rattachés à cette gare</small>
                </article>
              </div>
              <article className="station-panel station-full-table">
                <div className="station-list-toolbar">
                  <div>
                    <span className="station-panel-icon">
                      <UsersRound size={15} />
                    </span>
                    <strong>Équipe guichet</strong>
                    <span className="station-count">
                      {filteredCashiers.length}
                    </span>
                  </div>
                  <label>
                    <Search size={14} />
                    <input
                      aria-label="Rechercher un guichetier"
                      placeholder="Nom, e-mail ou guichet..."
                      value={search}
                      onChange={(event) => setSearch(event.target.value)}
                    />
                  </label>
                </div>
                <div className="station-table-scroll">
                  <table className="station-table">
                    <thead>
                      <tr>
                        <th>Guichetier</th>
                        <th>Affectation</th>
                        <th>Adresse e-mail</th>
                        <th>Statut</th>
                        <th>Compte</th>
                        <th>Test d’activation</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredCashiers.map((cashier) => (
                        <tr key={cashier.id}>
                          <td>
                            <span className="station-person-cell">
                              <i>{cashier.initials}</i>
                              <strong>
                                {cashier.firstName} {cashier.lastName}
                              </strong>
                            </span>
                          </td>
                          <td>À configurer</td>
                          <td>{cashier.email}</td>
                          <td>
                            <span
                              className={`station-status ${cashier.state === "En service" ? "good" : "boarding"}`}
                            >
                              <i />
                              {cashier.state}
                            </span>
                          </td>
                          <td>{cashier.state === "En service" ? "Activé" : "Activation requise"}</td>
                          <td>
                            {cashier.activation_url && (
                              <a
                                className="station-icon-button"
                                href={cashier.activation_url}
                                target="_blank"
                                rel="noreferrer"
                                title={`Tester l’activation de ${cashier.firstName} ${cashier.lastName}`}
                                aria-label={`Tester l’activation de ${cashier.firstName} ${cashier.lastName}`}
                              >
                                <ExternalLink size={15} />
                              </a>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "cash" ? (
            <section className="station-management">
              <div className="station-management-heading">
                <div>
                  <span className="station-eyebrow">
                    <i /> SUIVI FINANCIER DE LA GARE
                  </span>
                  <h2>Caisse de la gare</h2>
                  <p>
                    Consultez les paiements en espèces confirmés pour les
                    billets au départ de cette gare.
                  </p>
                </div>
                <button
                  className="station-primary-action"
                  onClick={() => {
                    setCashError("");
                    setModal("cash");
                  }}
                >
                  <Plus size={15} /> Nouveau mouvement
                </button>
              </div>
              <div className="station-cash-hero">
                <div>
                  <span>Net enregistré aujourd’hui</span>
                  <strong>{money(cashBalance)}</strong>
                  <small>
                    <i /> Ventes espèces confirmées aujourd’hui
                  </small>
                </div>
                <span className="station-cash-hero-icon">
                  <WalletCards size={28} />
                </span>
                <div className="station-cash-flow">
                  <span>
                    <i className="cash-in-dot" /> Total des entrées
                    <strong>
                      {money(
                        cashMovements
                          .filter((entry) => entry.amount > 0)
                          .reduce((sum, entry) => sum + entry.amount, 0),
                      )}
                    </strong>
                  </span>
                  <span>
                    <i className="cash-out-dot" /> Sorties saisies
                    <strong>
                      {money(
                        Math.abs(
                          cashMovements
                            .filter((entry) => entry.amount < 0)
                            .reduce((sum, entry) => sum + entry.amount, 0),
                        ),
                      )}
                    </strong>
                  </span>
                </div>
              </div>
              <article className="station-panel station-full-table">
                <div className="station-list-toolbar">
                  <div>
                    <span className="station-panel-icon">
                      <WalletCards size={15} />
                    </span>
                    <strong>Journal de caisse</strong>
                    <span className="station-count">{filteredCash.length}</span>
                  </div>
                  <label>
                    <Search size={14} />
                    <input
                      aria-label="Rechercher un mouvement"
                      placeholder="Motif, guichetier..."
                      value={search}
                      onChange={(event) => setSearch(event.target.value)}
                    />
                  </label>
                  <button
                    className="station-secondary-button"
                    onClick={() => {
                      if (!downloadCsv("caisse-gare.csv", filteredCash)) {
                        notify("Aucun mouvement à exporter.");
                      }
                    }}
                  >
                    <FileText size={14} /> Exporter
                  </button>
                </div>
                <div className="station-table-scroll">
                  <table className="station-table">
                    <thead>
                      <tr>
                        <th>Heure</th>
                        <th>Motif</th>
                        <th>Enregistré par</th>
                        <th>Type</th>
                        <th>Montant</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredCash.map((entry) => (
                        <tr key={entry.id}>
                          <td>{entry.time}</td>
                          <td>
                            <strong>{entry.label}</strong>
                          </td>
                          <td>{entry.cashier}</td>
                          <td>
                            <span
                              className={`station-cash-type ${entry.type === "Entrée" ? "in" : "out"}`}
                            >
                              {entry.type}
                            </span>
                          </td>
                          <td
                            className={
                              entry.amount > 0
                                ? "station-cash-in"
                                : "station-cash-out"
                            }
                          >
                            {entry.amount > 0 ? "+" : "−"}{" "}
                            {money(Math.abs(entry.amount))}
                          </td>
                        </tr>
                      ))}
                      {filteredCash.length === 0 && (
                        <tr>
                          <td colSpan="5" className="station-empty">
                            Aucun mouvement trouvé.
                          </td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </article>
            </section>
          ) : activePage === "report" ? (
            <section className="station-management">
              <div className="station-management-heading">
                <div>
                  <span className="station-eyebrow">
                    <i /> PERFORMANCE · {station?.name || "VOTRE GARE"}
                  </span>
                  <h2>Bilan de la gare</h2>
                  <p>
                    Résumé des ventes et départs enregistrés à cette gare.
                  </p>
                </div>
                <label className="station-period">
                  <select
                    aria-label="Période du bilan"
                    value={reportPeriod}
                    onChange={(event) => setReportPeriod(event.target.value)}
                  >
                    <option value="week">Cette semaine</option>
                    <option value="month">Ce mois</option>
                    <option value="year">Cette année</option>
                  </select>
                  <ChevronDown size={13} />
                </label>
              </div>
              {reportError && (
                <p className="station-dashboard-error" role="alert">
                  {reportError}
                </p>
              )}
              <div className="station-summary-cards">
                <article>
                  <span>Billets vendus</span>
                  <strong>{reportLoading ? "…" : (report?.tickets_sold ?? 0)}</strong>
                  <small>Billets payés sur la période</small>
                </article>
                <article>
                  <span>Ventes de billets</span>
                  <strong>{money(report?.revenue ?? 0)}</strong>
                  <small>Ventes confirmées sur la période</small>
                </article>
                <article>
                  <span>Départs effectués</span>
                  <strong>{reportLoading ? "…" : (report?.completed_departures ?? 0)}</strong>
                  <small>Départs terminés sur la période</small>
                </article>
                <article>
                  <span>Net de caisse aujourd’hui</span>
                  <strong>{money(cashBalance)}</strong>
                  <small>Ventes espèces confirmées aujourd’hui</small>
                </article>
              </div>
              <article className="station-panel station-report-panel">
                <div className="station-panel-heading">
                  <div>
                    <span className="station-panel-icon">
                      <ChartNoAxesCombined size={15} />
                    </span>
                    <h2>Activité de la gare</h2>
                  </div>
                  <span className="station-report-legend">
                    <i /> Billets vendus
                  </span>
                </div>
                <div className="station-report-chart">
                  {(report?.series || []).map((bar) => (
                    <div key={bar.key}>
                      <span className="station-bar-value">
                        {bar.tickets_sold}
                      </span>
                      <i style={{ height: `${Math.max(4, (bar.tickets_sold / Math.max(1, ...report.series.map((item) => item.tickets_sold))) * 100)}%` }} />
                      <small>{bar.label}</small>
                    </div>
                  ))}
                </div>
              </article>
              <article className="station-panel station-report-foot">
                <div>
                  <span className="station-panel-icon">
                    <ShieldCheck size={15} />
                  </span>
                  <span>
                    <strong>Bilan limité à {station?.name || "votre gare"}</strong>
                    <small>
                      {report?.start_date} au {report?.end_date}. Les données
                      proviennent des paiements et départs enregistrés.
                    </small>
                  </span>
                </div>
                <button
                  onClick={() => {
                    if (!downloadCsv("bilan-gare.csv", report?.series || [])) {
                      notify("Aucune donnée de bilan à exporter.");
                    }
                  }}
                >
                  <FileText size={14} /> Exporter le bilan
                </button>
              </article>
            </section>
          ) : (
            <section className="station-management">
              <div className="station-empty-view">
                <span>
                  <activeNavigation.icon size={25} />
                </span>
                <span className="station-eyebrow">
                  <i /> {station?.name || "VOTRE GARE"} · {station?.city || ""}
                </span>
                <h2>{activeNavigation.label}</h2>
                <p>Cette section est dédiée aux opérations de votre gare.</p>
                <button
                  className="station-primary-action"
                  onClick={() => navigate("dashboard")}
                >
                  Retour au tableau de bord <ArrowRight size={14} />
                </button>
              </div>
            </section>
          )}

          {activePage === "dashboard" && (
            <section className="station-panel station-live-activity">
              <div className="station-panel-heading">
                <div>
                  <span className="station-panel-icon">
                    <Bell size={15} />
                  </span>
                  <h2>Activité récente</h2>
                  <span className="station-count">{notifications.length}</span>
                </div>
                <button
                  className="station-link-button"
                  onClick={() => setNotificationsOpen(true)}
                >
                  Toutes les notifications <ChevronRight size={13} />
                </button>
              </div>
              {notifications.length ? (
                notifications.slice(0, 5).map((notification) => (
                  <div
                    className="station-live-activity-row"
                    key={notification.id}
                  >
                    <span className="station-activity-icon blue">
                      <Bell size={13} />
                    </span>
                    <span>
                      <strong>{notification.title}</strong>
                      <small>{notification.message}</small>
                    </span>
                    <time>{notificationTime(notification.created_at)}</time>
                  </div>
                ))
              ) : (
                <p className="station-live-notification-state">
                  Aucune activité récente enregistrée.
                </p>
              )}
            </section>
          )}
          <footer className="station-footer">
            <span>© 2026 TransportCI · {station?.name || "Votre gare"}, {station?.city || ""}</span>
            <span>
              <i /> Activité de la gare
            </span>
            <span>Chef de gare · {managerName}</span>
          </footer>
        </div>
      </main>
      {modal === "trip" && (
        <TripModal
          station={station}
          destinations={destinationStations}
          vehicles={vehicles}
          submitting={tripSubmitting}
          error={tripError}
          onClose={() => setModal("")}
          onSubmit={submitTrip}
        />
      )}
      {modal === "schedule" && (
        <TripScheduleModal
          station={station}
          destinations={destinationStations}
          vehicles={vehicles}
          submitting={scheduleSubmitting}
          error={scheduleError}
          onClose={() => setModal("")}
          onSubmit={submitTripSchedule}
        />
      )}
      {modal === "vehicle" && (
        <AddVehicleModal
          onClose={() => setModal("")}
          onSubmit={submitVehicle}
          submitting={vehicleSubmitting}
          error={vehicleError}
        />
      )}
      {modal === "cashier" && (
        <InvitationModal
          onClose={() => setModal("")}
          onSubmit={submitModal}
        />
      )}
      {modal === "cash" && (
        <CashMovementModal
          onClose={() => setModal("")}
          onSubmit={submitCashMovement}
          submitting={cashSubmitting}
          error={cashError}
        />
      )}
      <StationToast message={toast} onClose={() => setToast("")} />
    </div>
  );
}
