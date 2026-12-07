# Guide d'intégration API - TransportCI

Ce guide explique comment connecter les applications frontend (Mobile et Web Admin) à l'API backend commune.

## 📋 Table des matières

1. [Configuration des variables d'environnement](#configuration-des-variables-denvironnement)
2. [Client HTTP réutilisable (Axios)](#client-http-réutilisable-axios)
3. [Gestion des tokens JWT](#gestion-des-tokens-jwt)
4. [Gestion des rôles utilisateurs](#gestion-des-rôles-utilisateurs)
5. [Endpoints principaux](#endpoints-principaux)
6. [Gestion des erreurs](#gestion-des-erreurs)
7. [Exemples d'utilisation](#exemples-dutilisation)

---

## Configuration des variables d'environnement

### Mobile (React Native/Expo)

Fichier : `TransportCI-Mobile/.env`

```bash
# URL de l'API Backend
# - Android Émulateur: http://10.0.2.2/TransportCI
# - iOS Émulateur: http://localhost/TransportCI
# - Appareil physique: http://192.168.x.x/TransportCI (votre IP locale)
EXPO_PUBLIC_API_URL=http://10.0.2.2/TransportCI
```

### Web Admin (React/Vite)

Fichier : `DIRECTEUR-APP/.env.local`

```bash
# URL de l'API Backend
VITE_API_URL=http://localhost/TransportCI/public/index.php?url=
```

---

## Client HTTP réutilisable (Axios)

### Mobile

Fichier : `TransportCI-Mobile/services/apiClient.ts`

```typescript
import { api } from './services/apiClient';

// Méthodes disponibles
const data = await api.get('/api/endpoint');
const result = await api.post('/api/endpoint', { key: 'value' });
const updated = await api.put('/api/endpoint/id', { key: 'newValue' });
const deleted = await api.delete('/api/endpoint/id');
```

### Web Admin

Fichier : `DIRECTEUR-APP/src/services/apiClient.js`

```javascript
import { api } from './services/apiClient.js';

// Méthodes disponibles
const data = await api.get('/api/endpoint');
const result = await api.post('/api/endpoint', { key: 'value' });
const updated = await api.put('/api/endpoint/id', { key: 'newValue' });
const deleted = await api.delete('/api/endpoint/id');
```

---

## Gestion des tokens JWT

### Mobile (expo-secure-store)

Le token est automatiquement géré par `tokenManager` dans `apiClient.ts` :

```typescript
import { tokenManager } from './services/apiClient';

// Le token est automatiquement ajouté aux requêtes
const trips = await api.get('/api/trips');

// Déconnexion
await tokenManager.removeToken();
```

### Web (localStorage)

Le token est automatiquement géré par `tokenManager` dans `apiClient.js` :

```javascript
import { tokenManager } from './services/apiClient.js';

// Le token est automatiquement ajouté aux requêtes
const trips = await api.get('/api/trips');

// Déconnexion
tokenManager.removeToken();
```

---

## Gestion des rôles utilisateurs

### Mobile

Fichier : `TransportCI-Mobile/services/roleUtils.ts`

```typescript
import { isMobileClient, requireMobileClient } from './services/roleUtils';

// Vérifier si l'utilisateur est un client
if (isMobileClient(user)) {
  // Accès autorisé
}

// Lever une erreur si pas le bon rôle
requireMobileClient(user); // Lance RoleError si échec
```

### Web Admin

Fichier : `DIRECTEUR-APP/src/services/roleUtils.js`

```javascript
import { isWebAdmin, requireWebAdmin } from './services/roleUtils.js';

// Vérifier si l'utilisateur est admin/company
if (isWebAdmin(user)) {
  // Accès autorisé
}

// Lever une erreur si pas le bon rôle
requireWebAdmin(user); // Lance RoleError si échec
```

---

## Endpoints principaux

### Mobile Client

#### Authentification

```typescript
import { login, registerClient, verifyOtp } from './services/authApi';

// Connexion
const { user, token } = await login('email@example.com', 'password');

// Inscription
const response = await registerClient({
  phone: '+2250707070707',
  email: 'email@example.com',
  pin: '1234',
});

// Vérification OTP
const { user, token } = await verifyOtp({
  email: 'email@example.com',
  code: '123456',
});
```

#### Trajets

```typescript
import { getTrips, getTrip } from './services/tripApi';

// Rechercher des trajets
const trips = await getTrips({
  from: 'Abidjan',
  to: 'Yamoussoukro',
  date: '2026-10-15',
});

// Détails d'un trajet
const trip = await getTrip(tripId);
```

#### Réservations

```typescript
import { createBooking, getMyBookings } from './services/bookingApi';

// Créer une réservation
const booking = await createBooking({
  trip_id: 1,
  seat_number: '1A',
  passenger_name: 'Jean Kouassi',
  passenger_phone: '+2250707070707',
});

// Mes réservations
const bookings = await getMyBookings();
```

### Web Admin

#### Authentification

```javascript
import { useAuthStore } from './stores/authStore.js';

const { login, logout } = useAuthStore();

// Connexion
await login('admin@example.com', 'password');

// Déconnexion
logout();
```

#### Trajets (Admin)

```javascript
import { getAllTrips, createTrip, updateTrip, deleteTrip } from './services/adminApi.js';

// Liste des trajets
const trips = await getAllTrips();

// Créer un trajet
const newTrip = await createTrip({
  departure_city: 'Abidjan',
  arrival_city: 'Yamoussoukro',
  departure_time: '08:00',
  arrival_time: '10:00',
  price: 5000,
});

// Mettre à jour
await updateTrip(tripId, { price: 6000 });

// Supprimer
await deleteTrip(tripId);
```

#### Réservations (Admin)

```javascript
import { getAllBookings, updateBookingStatus } from './services/adminApi.js';

// Liste des réservations
const bookings = await getAllBookings();

// Mettre à jour le statut
await updateBookingStatus(bookingId, 'confirmed');
```

---

## Gestion des erreurs

### Intercepteurs Axios automatiques

Les erreurs sont automatiquement gérées par les intercepteurs :

- **401 Unauthorized** : Token automatiquement supprimé, redirection vers login
- **403 Forbidden** : Message d'erreur d'autorisation
- **404 Not Found** : Message de ressource introuvable
- **500+ Server Error** : Message d'erreur serveur
- **Network Error** : Message d'erreur de connexion

### Hook useApiCall

Pour faciliter la gestion des états dans les composants :

#### Mobile

```typescript
import { useApiCall } from './hooks/useApiCall';
import { getTrips } from './services/tripApi';

function TripSearch() {
  const { data, isLoading, error, execute } = useApiCall(getTrips);

  const handleSearch = () => {
    execute({ from: 'Abidjan', to: 'Yamoussoukro' });
  };

  if (isLoading) return <ActivityIndicator />;
  if (error) return <Text>{error}</Text>;

  return (
    <View>
      <Button title="Rechercher" onPress={handleSearch} />
      {data && <TripList trips={data} />}
    </View>
  );
}
```

#### Web Admin

```javascript
import { useApiCall } from './hooks/useApiCall.js';
import { getAllTrips } from './services/adminApi.js';

function TripManagement() {
  const { data, isLoading, error, execute } = useApiCall(getAllTrips);

  if (isLoading) return <div>Chargement...</div>;
  if (error) return <div className="error">{error}</div>;

  return (
    <div>
      <button onClick={() => execute()}>Charger les trajets</button>
      {data && <TripTable trips={data} />}
    </div>
  );
}
```

### ErrorBoundary

Pour capturer les erreurs non gérées au niveau composant :

#### Mobile

```typescript
import { ErrorBoundary } from './components/ErrorBoundary';

export default function App() {
  return (
    <ErrorBoundary>
      <MainApp />
    </ErrorBoundary>
  );
}
```

#### Web Admin

```javascript
import { ErrorBoundary } from './components/ErrorBoundary.jsx';

export default function App() {
  return (
    <ErrorBoundary>
      <MainApp />
    </ErrorBoundary>
  );
}
```

---

## Exemples d'utilisation complets

### Mobile - Page de recherche de trajets

```typescript
import React, { useState } from 'react';
import { View, TextInput, Button, FlatList, Text } from 'react-native';
import { useApiCall } from '../hooks/useApiCall';
import { getTrips } from '../services/tripApi';
import { Trip } from '../services/tripApi';

export function TripSearchScreen() {
  const [from, setFrom] = useState('');
  const [to, setTo] = useState('');
  const [date, setDate] = useState('');

  const { data: trips, isLoading, error, execute } = useApiCall<Trip[]>(getTrips);

  const handleSearch = () => {
    execute({ from, to, date });
  };

  return (
    <View style={{ padding: 20 }}>
      <TextInput
        placeholder="De"
        value={from}
        onChangeText={setFrom}
        style={{ borderWidth: 1, padding: 10, marginBottom: 10 }}
      />
      <TextInput
        placeholder="Vers"
        value={to}
        onChangeText={setTo}
        style={{ borderWidth: 1, padding: 10, marginBottom: 10 }}
      />
      <TextInput
        placeholder="Date (YYYY-MM-DD)"
        value={date}
        onChangeText={setDate}
        style={{ borderWidth: 1, padding: 10, marginBottom: 10 }}
      />
      <Button title="Rechercher" onPress={handleSearch} disabled={isLoading} />

      {isLoading && <Text>Chargement...</Text>}
      {error && <Text style={{ color: 'red' }}>{error}</Text>}

      <FlatList
        data={trips || []}
        keyExtractor={(item) => item.id.toString()}
        renderItem={({ item }) => (
          <View style={{ padding: 10, borderBottomWidth: 1 }}>
            <Text>{item.company_name}</Text>
            <Text>{item.departure_city} → {item.arrival_city}</Text>
            <Text>{item.price} FCFA</Text>
          </View>
        )}
      />
    </View>
  );
}
```

### Web Admin - Page de gestion des trajets

```javascript
import React, { useEffect } from 'react';
import { useApiCall } from '../hooks/useApiCall.js';
import { getAllTrips, deleteTrip } from '../services/adminApi.js';

export function TripManagement() {
  const { data: trips, isLoading, error, execute } = useApiCall(getAllTrips);

  useEffect(() => {
    execute();
  }, []);

  const handleDelete = async (tripId) => {
    if (confirm('Supprimer ce trajet ?')) {
      try {
        await deleteTrip(tripId);
        execute(); // Recharger la liste
      } catch (err) {
        alert('Erreur lors de la suppression');
      }
    }
  };

  if (isLoading) return <div className="p-4">Chargement...</div>;
  if (error) return <div className="p-4 text-red-500">{error}</div>;

  return (
    <div className="p-6">
      <h1 className="text-2xl font-bold mb-4">Gestion des trajets</h1>
      <table className="w-full border-collapse">
        <thead>
          <tr className="bg-gray-100">
            <th className="p-2 text-left">Compagnie</th>
            <th className="p-2 text-left">Départ</th>
            <th className="p-2 text-left">Arrivée</th>
            <th className="p-2 text-left">Prix</th>
            <th className="p-2 text-left">Actions</th>
          </tr>
        </thead>
        <tbody>
          {trips?.map((trip) => (
            <tr key={trip.id} className="border-b">
              <td className="p-2">{trip.company_name}</td>
              <td className="p-2">{trip.departure_city}</td>
              <td className="p-2">{trip.arrival_city}</td>
              <td className="p-2">{trip.price} FCFA</td>
              <td className="p-2">
                <button
                  onClick={() => handleDelete(trip.id)}
                  className="bg-red-500 text-white px-2 py-1 rounded"
                >
                  Supprimer
                </button>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
```

---

## Résumé

✅ **Configuration** : Variables d'environnement configurées pour Mobile et Web
✅ **Client HTTP** : Axios avec intercepteurs automatiques
✅ **Tokens JWT** : Gestion sécurisée (expo-secure-store pour Mobile, localStorage pour Web)
✅ **Rôles** : Vérification automatique du rôle utilisateur
✅ **Endpoints** : Services API connectés pour les fonctionnalités principales
✅ **Erreurs** : Gestion centralisée avec hooks et ErrorBoundary

Pour toute question ou problème, consultez les fichiers :
- `TransportCI-Mobile/services/apiClient.ts`
- `DIRECTEUR-APP/src/services/apiClient.js`
- `TransportCI-Mobile/services/roleUtils.ts`
- `DIRECTEUR-APP/src/services/roleUtils.js`
