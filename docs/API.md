# TransportCI API

## Présentation

Cette application expose une API PHP sécurisée dans le dossier public. L’architecture a été stabilisée autour d’un routeur central, d’un modèle de connexion PDO, d’un mécanisme d’authentification par token Bearer et d’une logique métier alignée sur le schéma MySQL réel.

## Authentification

Les endpoints protégés attendent un header Authorization :

```http
Authorization: Bearer <token>
```

Le token est stocké dans la table `auth_tokens` sous forme de hash SHA256.

## Routes principales

### Trajets publics

- `GET /api/trips?from=Yaoundé&to=Douala`
- `GET /api/trips/{id}`

Réponses:

```json
{
  "success": true,
  "data": [
    {
      "id": 12,
      "company_name": "Transport Plus",
      "departure_city": "Yaoundé",
      "arrival_city": "Douala",
      "departure_date": "2026-09-01",
      "departure_time": "07:00:00",
      "arrival_time": "11:30:00",
      "price": "4500.00",
      "available_seats": 12
    }
  ]
}
```

### Réservations

- `POST /api/bookings`
- `GET /api/bookings/me`

Payload recommandé pour la création :

```json
{
  "trip_id": 12,
  "seat_number": "A5",
  "passenger_name": "Jean Dupont",
  "passenger_phone": "+237690000000"
}
```

### Validation de billet

- `POST /api/tickets/validate`

Payload :

```json
{
  "qr_payload": "TCI-...",
  "reservation_code": "TR-ABC123"
}
```

### Profil

- `GET /api/profile`
- `PUT /api/profile`

### Entreprise

- `GET /api/company/me`
- `GET /api/company/agents`
- `GET /api/company/stations`
- `POST /api/company/stations`
- `GET /api/company/buses`
- `POST /api/company/buses`
- `GET /api/company/trips`
- `POST /api/company/trips`
- `PUT /api/company/trips/{id}`
- `DELETE /api/company/trips/{id}`

## Sécurité

- Utilisation de requêtes préparées PDO
- Vérification du token Bearer et rôle utilisateur
- Validation des champs côté serveur
- Hachage sécurisé des mots de passe via `password_hash`
- Pas d’exposition des détails techniques de BDD aux clients

## Points d’attention

- Les fichiers de config doivent être protégés par `.env`
- Les requêtes critiques doivent rester transactionnelles
- Les endpoints de production doivent utiliser HTTPS
- Les filtres de recherche doivent être sur index de base appropriés

## Variables d’environnement

Copier `.env.example` vers `.env` avant le démarrage de l’application.

```bash
cp .env.example .env
```
