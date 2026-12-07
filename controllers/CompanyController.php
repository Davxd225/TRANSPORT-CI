<?php

require_once __DIR__ . '/../models/Company.php';
require_once __DIR__ . '/../models/CompanyActivityLog.php';
require_once __DIR__ . '/../models/CompanySession.php';
require_once __DIR__ . '/../models/Ville.php';
require_once __DIR__ . '/../models/User.php';

class CompanyController
{
    private Company $companyModel;

    public function __construct()
    {
        $this->companyModel = new Company();
    }

    public function getMe(array $user): void
    {
        $company = $this->companyModel->getForUser((int) $user['id']);
        if (!$company) {
            $this->respond(404, ['message' => 'Aucune compagnie associée à ce compte.']);
        }
        $this->respond(200, $company);
    }

    public function updateProfilePhoto(array $user): void
    {
        $this->requiredOwnerCompany($user);
        $upload = $_FILES['photo'] ?? null;
        if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $this->respond(422, ['success' => false, 'message' => 'Choisis une photo à envoyer.']);
        }
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->respond(422, ['success' => false, 'message' => 'La photo n’a pas pu être téléversée.']);
        }
        if ((int) ($upload['size'] ?? 0) > 5 * 1024 * 1024) {
            $this->respond(422, ['success' => false, 'message' => 'La photo ne doit pas dépasser 5 Mo.']);
        }
        if (!is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
            $this->respond(422, ['success' => false, 'message' => 'Le fichier photo est invalide.']);
        }

        $extensionsByMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file((string) $upload['tmp_name']);
        if (!isset($extensionsByMime[$mimeType])) {
            $this->respond(422, ['success' => false, 'message' => 'Utilise une image JPG, PNG ou WebP.']);
        }

        $directory = dirname(__DIR__) . '/public/uploads/profiles';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            $this->respond(500, ['success' => false, 'message' => 'Le dossier des photos de profil ne peut pas être créé.']);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensionsByMime[$mimeType];
        $photoUrl = '/public/uploads/profiles/' . $filename;
        if (!move_uploaded_file((string) $upload['tmp_name'], $directory . '/' . $filename)) {
            $this->respond(500, ['success' => false, 'message' => 'La photo ne peut pas être enregistrée.']);
        }

        try {
            $pdo = Database::getInstance()->getConnection();
            $current = $pdo->prepare('SELECT profile_photo_url FROM users WHERE id = :user_id LIMIT 1');
            $current->execute([':user_id' => (int) $user['id']]);
            $previousPhoto = $current->fetchColumn() ?: null;
            $update = $pdo->prepare('UPDATE users SET profile_photo_url = :photo_url WHERE id = :user_id');
            $update->execute([':photo_url' => $photoUrl, ':user_id' => (int) $user['id']]);
        } catch (Throwable $exception) {
            $this->removeProfilePhotoFile($photoUrl);
            error_log('Erreur enregistrement photo de profil: ' . $exception->getMessage());
            $this->respond(500, ['success' => false, 'message' => 'Impossible d’enregistrer la photo de profil.']);
        }

        $this->removeProfilePhotoFile($previousPhoto);
        $this->respond(200, ['success' => true, 'data' => ['photo_url' => $photoUrl]]);
    }

    public function deleteProfilePhoto(array $user): void
    {
        $this->requiredOwnerCompany($user);
        $pdo = Database::getInstance()->getConnection();
        $current = $pdo->prepare('SELECT profile_photo_url FROM users WHERE id = :user_id LIMIT 1');
        $current->execute([':user_id' => (int) $user['id']]);
        $photoUrl = $current->fetchColumn() ?: null;
        $delete = $pdo->prepare('UPDATE users SET profile_photo_url = NULL WHERE id = :user_id');
        $delete->execute([':user_id' => (int) $user['id']]);
        $this->removeProfilePhotoFile($photoUrl);
        $this->respond(200, ['success' => true, 'data' => ['photo_url' => null]]);
    }

    private function removeProfilePhotoFile(?string $photoUrl): void
    {
        if ($photoUrl === null || !str_starts_with($photoUrl, '/public/uploads/profiles/')) {
            return;
        }

        $path = dirname(__DIR__) . '/public/uploads/profiles/' . basename($photoUrl);
        if (is_file($path)) {
            unlink($path);
        }
    }

    public function updateMe(array $user): void
    {
        $company = $this->requiredOwnerCompany($user);
        $input = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $name = trim((string) ($input['name'] ?? ''));
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));

        if ($name === '' || mb_strlen($name) > 120 || $firstName === '' || $lastName === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($phone !== '' && !preg_match('/^\+?[0-9\s().-]{8,20}$/', $phone))) {
            $this->respond(422, ['success' => false, 'message' => 'Renseigne un nom de compagnie, un responsable et une adresse e-mail valides.']);
        }

        $beforeValues = [
            'name' => (string) ($company['name'] ?? ''),
            'first_name' => (string) ($user['first_name'] ?? ''),
            'last_name' => (string) ($user['last_name'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'phone' => (string) ($user['phone_number'] ?? ''),
        ];
        $afterValues = [
            'name' => $name,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
        ];
        $changes = [];
        foreach ($afterValues as $field => $value) {
            if ($beforeValues[$field] !== $value) {
                $changes[$field] = ['before' => $beforeValues[$field], 'after' => $value];
            }
        }

        try {
            $updated = $this->companyModel->updateOwnerProfile(
                (int) $company['id'],
                (int) $user['id'],
                $name,
                $firstName,
                $lastName,
                $email,
                $phone,
                ($user['role'] ?? '') === 'admin'
            );
            if ($changes) {
                $this->recordActivity(
                    (int) $company['id'],
                    $user,
                    'company.profile.updated',
                    'La fiche de la compagnie a été modifiée.',
                    'company',
                    (string) $company['id'],
                    ['changes' => $changes]
                );
            }
            $this->respond(200, ['success' => true, 'data' => $updated]);
        } catch (DomainException $exception) {
            $this->respond(403, ['success' => false, 'message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $this->respond(409, ['success' => false, 'message' => 'Ce nom de compagnie ou cet e-mail est déjà utilisé.']);
            }
            $this->respond(500, ['success' => false, 'message' => 'Impossible de modifier la fiche de la compagnie.']);
        }
    }

    public function getActivity(array $user): void
    {
        $cityId = null;
        $cityName = null;
        if (($user['role'] ?? '') === 'admin_ville') {
            $cityId = (int) ($user['id_ville'] ?? 0);
            if ($cityId <= 0) {
                $this->respond(403, ['message' => 'Votre compte n’est pas rattaché à une ville.']);
            }
            $company = $this->requiredCompany($user);
            $city = (new Ville())->getById($cityId, (int) $company['id']);
            if (!$city) {
                $this->respond(403, ['message' => 'Votre ville n’est pas rattachée à cette compagnie.']);
            }
            $cityName = (string) $city['nom'];
        } else {
            $company = $this->requiredOwnerCompany($user);
        }
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $search = substr(trim((string) ($_GET['search'] ?? '')), 0, 120);
        $result = (new CompanyActivityLog())->listForCompany(
            (int) $company['id'],
            $limit,
            $offset,
            $cityId,
            $cityName,
            $search
        );
        $this->respond(200, [
            'success' => true,
            'data' => $result['items'],
            'total' => $result['total'],
            'limit' => $limit,
            'offset' => $offset,
            'search' => $search,
            'has_more' => $offset + count($result['items']) < $result['total'],
        ]);
    }

    public function getSessions(array $user): void
    {
        $company = $this->requiredOwnerCompany($user);
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $role = substr(trim((string) ($_GET['role'] ?? '')), 0, 40);
        $result = (new CompanySession())->listForCompany((int) $company['id'], $limit, $offset, $role);

        $this->respond(200, [
            'success' => true,
            'data' => $result['items'],
            'total' => $result['total'],
            'online_count' => $result['online_count'],
            'active_today_count' => $result['active_today_count'],
            'latest_login_at' => $result['latest_login_at'],
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => $offset + count($result['items']) < $result['total'],
        ]);
    }

    public function endCurrentSession(array $user): void
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $authHeader = $headers['Authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/Bearer\s+(.+)$/', (string) $authHeader, $matches)) {
            $tokenHash = hash('sha256', $matches[1]);
            (new CompanySession())->endToken($tokenHash);
            $statement = Database::getInstance()->getConnection()->prepare(
                'DELETE FROM auth_tokens WHERE token_hash = :token_hash'
            );
            $statement->execute([':token_hash' => $tokenHash]);
        }

        $this->respond(200, ['success' => true]);
    }

    public function createCompany(array $user): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            $this->respond(422, ['message' => 'Le nom de la compagnie est obligatoire.']);
        }

        if ($user['role'] !== 'assistant') {
            $this->respond(403, ['message' => 'Seul l’assistant peut créer la compagnie.']);
        }

        try {
            $company = $this->companyModel->createCompanyForAssistant((int) $user['id'], $name);
            $this->recordActivity((int) $company['id'], $user, 'company.created', "Compagnie {$company['name']} créée.", 'company', (string) $company['id']);
            $this->respond(201, [
                'success' => true,
                'message' => 'Compagnie créée avec succès.',
                'company_id' => (int) $company['id'],
                'company_name' => $company['name'],
            ]);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            $this->respond(409, ['message' => 'Une compagnie avec ce nom existe déjà ou la création a échoué.']);
        } catch (Throwable $exception) {
            $this->respond(500, ['message' => 'Impossible de créer la compagnie.']);
        }
    }

    public function createPartnerCompany(array $user): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $this->respond(400, ['success' => false, 'message' => 'Données invalides.']);
        }

        $name = trim((string) ($input['name'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            $this->respond(422, ['success' => false, 'message' => 'Le nom de la compagnie est obligatoire (120 caractères maximum).']);
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255)) {
            $this->respond(422, ['success' => false, 'message' => 'L’adresse e-mail de contact est invalide.']);
        }

        try {
            $company = $this->companyModel->createPartnerCompany($name, $email);
            $this->recordActivity(
                (int) $company['id'],
                $user,
                'company.created',
                "Compagnie partenaire {$company['name']} créée.",
                'company',
                (string) $company['id']
            );
            $this->respond(201, [
                'success' => true,
                'message' => 'Compagnie partenaire créée avec succès.',
                'company_id' => $company['id'],
                'company_name' => $company['name'],
                'contact_email' => $company['contact_email'],
            ]);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[0] ?? $exception->getCode()) === '23000') {
                $this->respond(409, ['success' => false, 'message' => 'Une compagnie avec ce nom existe déjà.']);
            }
            error_log('Partner company creation failed: ' . $exception->getMessage());
            $this->respond(500, ['success' => false, 'message' => 'Impossible d’enregistrer la compagnie.']);
        } catch (Throwable $exception) {
            error_log('Partner company creation failed: ' . $exception->getMessage());
            $this->respond(500, ['success' => false, 'message' => 'Impossible d’enregistrer la compagnie.']);
        }
    }

    public function getPublicCompanies(): void
    {
        $this->respond(200, $this->companyModel->getPublicCompanies());
    }

    public function getCompanyStations(int $companyId): void
    {
        $stations = $this->companyModel->getStationsForCompany($companyId);
        if (!$stations) {
            $this->respond(404, ['message' => 'Aucune gare trouvée pour cette compagnie.']);
            return;
        }
        $this->respond(200, $stations);
    }

    public function getAgents(array $user): void
    {
        $company = $this->requiredCompany($user);
        $this->respond(200, $this->companyModel->getAgents((int) $company['id']));
    }

    public function getStations(array $user): void
    {
        $company = $this->requiredCompany($user);
        $cityId = null;
        $cityName = null;
        if (($user['role'] ?? '') === 'admin_ville' && !empty($user['id_ville'])) {
            $cityId = (int) $user['id_ville'];
            $city = (new Ville())->getById($cityId, (int) $company['id']);
            $cityName = $city['nom'] ?? null;
        }
        $this->respond(200, $this->companyModel->getStations((int) $company['id'], $cityId, $cityName));
    }

    public function createStation(array $user): void
    {
        $company = $this->requiredOwnerCompany($user);
        $input = json_decode(file_get_contents('php://input'), true);

        $city = trim((string) ($input['city'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        if ($city === '' || $name === '') {
            $this->respond(422, ['message' => 'La ville et le nom de la gare sont obligatoires.']);
        }

        try {
            $stationId = $this->companyModel->createStation((int) $company['id'], [
                'city' => $city,
                'name' => $name,
                'quartier' => trim((string) ($input['quartier'] ?? '')),
                'address' => trim((string) ($input['address'] ?? '')),
                'latitude' => $input['latitude'] ?? null,
                'longitude' => $input['longitude'] ?? null,
            ]);
            $this->recordActivity((int) $company['id'], $user, 'station.created', "Gare {$name} ajoutée à {$city}.", 'station', (string) $stationId);
            $this->respond(201, ['success' => true, 'station_id' => $stationId]);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            $this->respond(409, ['message' => 'Une gare portant ce nom existe déjà dans cette compagnie.']);
        }
    }

    public function createStationForAdminVille(array $user): void
    {
        if ($user['role'] !== 'admin_ville') {
            $this->respond(403, ['message' => 'Seuls les administrateurs de ville peuvent créer une gare.']);
        }

        $company = $this->companyModel->getForUser((int) $user['id']);
        if (!$company || empty($user['id_ville'])) {
            $this->respond(422, ['message' => 'Votre compte n’est pas correctement rattaché à une ville et une compagnie.']);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            $this->respond(422, ['message' => 'Le nom de la gare est obligatoire.']);
        }

        $ville = (new Ville())->getById((int) $user['id_ville'], (int) $company['id']);
        if (!$ville) {
            $this->respond(403, ['message' => 'Votre ville n’est pas rattachée à cette compagnie.']);
        }

        try {
            $stationId = $this->companyModel->createStation((int) $company['id'], [
                'city' => $ville['nom'],
                'name' => $name,
                'id_ville' => (int) $user['id_ville'],
                'quartier' => trim((string) ($input['quartier'] ?? '')),
                'address' => trim((string) ($input['address'] ?? '')),
                'latitude' => $input['latitude'] ?? null,
                'longitude' => $input['longitude'] ?? null,
            ]);
            $this->recordActivity((int) $company['id'], $user, 'station.created', "Gare {$name} ajoutée à {$ville['nom']}.", 'station', (string) $stationId);
            $this->respond(201, ['success' => true, 'station_id' => $stationId]);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            $this->respond(409, ['message' => 'Une gare portant ce nom existe déjà dans cette compagnie.']);
        }
    }

    public function getBuses(array $user): void
    {
        $company = $this->requiredCompany($user);
        $this->respond(200, $this->companyModel->getBuses((int) $company['id']));
    }

    public function getFleetLimit(array $user): void
    {
        $company = $this->requiredOwnerCompany($user);
        $this->respond(200, ['success' => true, 'data' => $this->companyModel->getFleetLimit((int) $company['id'])]);
    }

    public function updateFleetLimit(array $user): void
    {
        $company = $this->requiredOwnerCompany($user);
        $input = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $maxBuses = filter_var($input['max_buses'] ?? null, FILTER_VALIDATE_INT);
        if ($maxBuses === false || $maxBuses < 0 || $maxBuses > 500) {
            $this->respond(422, ['success' => false, 'message' => 'La limite doit être comprise entre 0 et 500 cars.']);
        }

        try {
            $fleetLimit = $this->companyModel->setFleetLimit((int) $company['id'], $maxBuses);
            $this->recordActivity((int) $company['id'], $user, 'fleet.limit.updated', "Limite de flotte fixée à {$maxBuses} cars.", 'fleet', (string) $company['id'], ['max_buses' => $maxBuses]);
            $this->respond(200, ['success' => true, 'data' => $fleetLimit]);
        } catch (DomainException $exception) {
            $this->respond(409, ['success' => false, 'message' => $exception->getMessage()]);
        }
    }

    public function createBus(array $user): void
    {
        $company = $this->requiredBusCreatorCompany($user);
        $input = $_POST;
        if (empty($input) && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            $input = json_decode((string) file_get_contents('php://input'), true) ?: [];
        }
        $photoUrl = null;

        try {
            $photoUrl = $this->storeBusPhoto($_FILES['photo'] ?? null);
            $busId = $this->companyModel->createBus((int) $company['id'], [
                'registration_number' => trim((string) ($input['registration_number'] ?? '')),
                'label' => trim((string) ($input['label'] ?? '')),
                'bus_type' => trim((string) ($input['bus_type'] ?? 'Ordinaire')),
                'bus_features' => $input['bus_features'] ?? '[]',
                'total_seats' => (int) ($input['total_seats'] ?? 40),
                'gold_seats' => (int) ($input['gold_seats'] ?? 0),
                'silver_seats' => (int) ($input['silver_seats'] ?? 0),
                'photo_url' => $photoUrl,
            ]);
            $this->recordActivity((int) $company['id'], $user, 'bus.created', 'Un car a été ajouté à la flotte.', 'bus', (string) $busId, ['registration_number' => trim((string) ($input['registration_number'] ?? ''))]);
            $this->respond(201, ['success' => true, 'bus_id' => $busId]);
        } catch (DomainException $exception) {
            $this->deleteBusPhoto($photoUrl);
            $this->respond(409, ['success' => false, 'message' => $exception->getMessage()]);
        } catch (InvalidArgumentException $exception) {
            $this->deleteBusPhoto($photoUrl);
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            $this->deleteBusPhoto($photoUrl);
            if ($exception->getCode() === '23000') {
                $this->respond(409, ['message' => 'Un car avec cette immatriculation existe déjà.']);
            }
            error_log('Erreur création car: ' . $exception->getMessage());
            $this->respond(500, ['message' => 'Impossible d’enregistrer ce car.']);
        } catch (Throwable $exception) {
            $this->deleteBusPhoto($photoUrl);
            error_log('Erreur création car: ' . $exception->getMessage());
            $this->respond(500, ['message' => 'Impossible d’enregistrer ce car.']);
        }
    }

    private function storeBusPhoto(?array $upload): ?string
    {
        if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('La photo n’a pas pu être téléversée.');
        }
        if ((int) ($upload['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('La photo ne doit pas dépasser 5 Mo.');
        }
        if (!is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
            throw new InvalidArgumentException('Le fichier photo est invalide.');
        }

        $extensionsByMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file((string) $upload['tmp_name']);
        if (!isset($extensionsByMime[$mimeType])) {
            throw new InvalidArgumentException('Utilise une image JPG, PNG ou WebP.');
        }

        $directory = dirname(__DIR__) . '/public/uploads/buses';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Le dossier des photos de cars ne peut pas être créé.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensionsByMime[$mimeType];
        if (!move_uploaded_file((string) $upload['tmp_name'], $directory . '/' . $filename)) {
            throw new RuntimeException('La photo du car ne peut pas être enregistrée.');
        }

        return '/public/uploads/buses/' . $filename;
    }

    private function deleteBusPhoto(?string $photoUrl): void
    {
        if ($photoUrl === null || !str_starts_with($photoUrl, '/public/uploads/buses/')) {
            return;
        }

        $filename = basename($photoUrl);
        $path = dirname(__DIR__) . '/public/uploads/buses/' . $filename;
        if (is_file($path)) {
            unlink($path);
        }
    }

    public function updateBus(array $user, int $busId): void
    {
        $company = $this->requiredOwnerCompany($user);
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        try {
            $updated = $this->companyModel->updateBus((int) $company['id'], $busId, [
                'registration_number' => trim((string) ($input['registration_number'] ?? '')),
                'label' => trim((string) ($input['label'] ?? '')),
                'bus_type' => trim((string) ($input['bus_type'] ?? 'Ordinaire')),
                'total_seats' => (int) ($input['total_seats'] ?? 0),
                'gold_seats' => (int) ($input['gold_seats'] ?? 0),
                'silver_seats' => (int) ($input['silver_seats'] ?? 0),
            ]);

            if (!$updated) {
                $this->respond(404, ['message' => 'Car introuvable pour cette compagnie.']);
            }

            $this->recordActivity((int) $company['id'], $user, 'bus.updated', "Car #{$busId} modifié.", 'bus', (string) $busId);
            $this->respond(200, ['success' => true]);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, ['message' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            $this->respond(409, ['message' => 'Un car avec cette immatriculation existe déjà.']);
        }
    }

    public function deactivateBus(array $user, int $busId): void
    {
        $company = $this->requiredOwnerCompany($user);
        $deactivated = $this->companyModel->deactivateBus((int) $company['id'], $busId);

        if (!$deactivated) {
            $this->respond(404, ['message' => 'Car introuvable pour cette compagnie.']);
        }

        $this->recordActivity((int) $company['id'], $user, 'bus.deactivated', "Car #{$busId} désactivé.", 'bus', (string) $busId);
        $this->respond(200, ['success' => true]);
    }

    public function getTrips(array $user): void
    {
        $company = $this->requiredCompany($user);
        $cityId = null;
        $cityName = null;
        if (($user['role'] ?? '') === 'admin_ville' && !empty($user['id_ville'])) {
            $cityId = (int) $user['id_ville'];
            $city = (new Ville())->getById($cityId, (int) $company['id']);
            if (!$city) {
                $this->respond(403, ['message' => 'Votre ville n’est pas rattachée à cette compagnie.']);
            }
            $cityName = (string) $city['nom'];
        }
        $this->respond(200, $this->companyModel->getTrips((int) $company['id'], $cityId, $cityName));
    }

    public function getTickets(array $user): void
    {
        $company = $this->requiredCompany($user);
        $cityId = null;
        if (($user['role'] ?? '') === 'admin_ville' && !empty($user['id_ville'])) {
            $cityId = (int) $user['id_ville'];
        }
        $this->respond(200, [
            'success' => true,
            'data' => $this->companyModel->getTickets((int) $company['id'], $cityId),
        ]);
    }

    public function getSales(array $user): void
    {
        $company = $this->requiredCompany($user);
        $status = trim((string) ($_GET['status'] ?? 'all'));
        if (!in_array($status, ['all', 'paid', 'rejected'], true)) {
            $this->respond(422, ['success' => false, 'message' => 'Le filtre de statut est invalide.']);
        }

        $from = trim((string) ($_GET['from'] ?? ''));
        $to = trim((string) ($_GET['to'] ?? ''));
        foreach (['from' => $from, 'to' => $to] as $label => $date) {
            if ($date !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)))) {
                $this->respond(422, ['success' => false, 'message' => "La date {$label} est invalide."]);
            }
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            $this->respond(422, ['success' => false, 'message' => 'La date de début doit précéder la date de fin.']);
        }

        $tripId = trim((string) ($_GET['trip_id'] ?? ''));
        $stationId = trim((string) ($_GET['station_id'] ?? ''));
        if (($tripId !== '' && !ctype_digit($tripId)) || ($stationId !== '' && !ctype_digit($stationId))) {
            $this->respond(422, ['success' => false, 'message' => 'Le trajet ou la gare sélectionné est invalide.']);
        }

        $cityId = ($user['role'] ?? '') === 'admin_ville' && !empty($user['id_ville'])
            ? (int) $user['id_ville']
            : null;
        $result = $this->companyModel->getSales((int) $company['id'], [
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'trip_id' => $tripId !== '' ? (int) $tripId : null,
            'station_id' => $stationId !== '' ? (int) $stationId : null,
            'limit' => max(1, min(100, (int) ($_GET['limit'] ?? 25))),
            'offset' => max(0, (int) ($_GET['offset'] ?? 0)),
        ], $cityId);

        $this->respond(200, ['success' => true] + $result);
    }

    public function getDashboardStats(array $user): void
    {
        $company = $this->requiredCompany($user);
        $cityId = null;
        $cityName = null;
        if (($user['role'] ?? '') === 'admin_ville' && !empty($user['id_ville'])) {
            $cityId = (int) $user['id_ville'];
            $city = (new Ville())->getById($cityId, (int) $company['id']);
            if (!$city) {
                $this->respond(403, ['message' => 'Votre ville n’est pas rattachée à cette compagnie.']);
            }
            $cityName = (string) $city['nom'];
        }
        $this->respond(200, $this->companyModel->getDashboardStats((int) $company['id'], $cityId, $cityName));
    }

    public function getCompanyPeople(array $user): void
    {
        $company = $this->requiredCompany($user);
        $userModel = new User();

        $admins = $userModel->getAdminsVillesByCompany((int) $company['id']);
        $chefs = $userModel->getChefGaresByCompany((int) $company['id']);
        $guichetiers = $userModel->getGuichetiersByCompany((int) $company['id']);

        $this->respond(200, [
            'success' => true,
            'data' => [
                'admins_villes' => $admins,
                'chefs_gare' => $chefs,
                'guichetiers' => $guichetiers,
            ],
        ]);
    }

    public function createTrip(array $user): void
    {
        $company = $this->requiredCompany($user);
        $input = json_decode(file_get_contents('php://input'), true);
        $required = [
            'departure_station_id', 'arrival_station_id', 'departure_date',
            'departure_time', 'arrival_date', 'arrival_time', 'price',
            'available_seats', 'status',
        ];

        foreach ($required as $field) {
            if (!isset($input[$field]) || $input[$field] === '') {
                $this->respond(422, ['message' => "Le champ {$field} est obligatoire."]);
            }
        }

        if ((int) $input['departure_station_id'] === (int) $input['arrival_station_id']) {
            $this->respond(422, ['message' => 'Les gares de départ et d’arrivée doivent être différentes.']);
        }

        if (!in_array($input['status'], ['brouillon', 'publie'], true)) {
            $this->respond(422, ['message' => 'Statut de trajet invalide.']);
        }

        try {
            $tripId = $this->companyModel->createTrip((int) $company['id'], [
                'bus_id' => isset($input['bus_id']) ? (int) $input['bus_id'] : null,
                'departure_station_id' => (int) $input['departure_station_id'],
                'arrival_station_id' => (int) $input['arrival_station_id'],
                'departure_date' => $input['departure_date'],
                'departure_time' => $input['departure_time'],
                'arrival_date' => $input['arrival_date'],
                'arrival_time' => $input['arrival_time'],
                'price' => (float) $input['price'],
                'available_seats' => (int) $input['available_seats'],
                'status' => $input['status'],
            ]);
            $this->recordActivity((int) $company['id'], $user, 'trip.created', "Trajet #{$tripId} créé.", 'trip', (string) $tripId, [
                'departure_station_id' => (int) $input['departure_station_id'],
                'arrival_station_id' => (int) $input['arrival_station_id'],
                'departure_date' => $input['departure_date'],
                'status' => $input['status'],
            ]);
            $this->respond(201, ['success' => true, 'trip_id' => $tripId]);
        } catch (PDOException $exception) {
            $this->respond(422, ['message' => 'Les ressources sélectionnées ne sont pas valides pour cette compagnie.']);
        }
    }

    public function updateTrip(array $user, int $tripId): void
    {
        $company = $this->requiredCompany($user);
        $input = json_decode(file_get_contents('php://input'), true);
        
        $required = [
            'departure_station_id', 'arrival_station_id', 'departure_date',
            'departure_time', 'arrival_date', 'arrival_time', 'price',
            'available_seats', 'status',
        ];

        foreach ($required as $field) {
            if (!isset($input[$field]) || $input[$field] === '') {
                $this->respond(422, ['message' => "Le champ {$field} est obligatoire."]);
            }
        }

        if ((int) $input['departure_station_id'] === (int) $input['arrival_station_id']) {
            $this->respond(422, ['message' => 'Les gares de départ et d’arrivée doivent être différentes.']);
        }

        if (!in_array($input['status'], ['brouillon', 'publie', 'termine', 'annule'], true)) {
            $this->respond(422, ['message' => 'Statut de trajet invalide.']);
        }

        try {
            $updated = $this->companyModel->updateTrip((int) $company['id'], $tripId, [
                'bus_id' => isset($input['bus_id']) ? (int) $input['bus_id'] : null,
                'departure_station_id' => (int) $input['departure_station_id'],
                'arrival_station_id' => (int) $input['arrival_station_id'],
                'departure_date' => $input['departure_date'],
                'departure_time' => $input['departure_time'],
                'arrival_date' => $input['arrival_date'],
                'arrival_time' => $input['arrival_time'],
                'price' => (float) $input['price'],
                'available_seats' => (int) $input['available_seats'],
                'status' => $input['status'],
            ]);

            if (!$updated) {
                $this->respond(404, ['message' => 'Trajet introuvable pour cette compagnie.']);
            }

            $this->recordActivity((int) $company['id'], $user, 'trip.updated', "Trajet #{$tripId} modifié.", 'trip', (string) $tripId, ['status' => $input['status']]);
            $this->respond(200, ['success' => true]);
        } catch (PDOException $exception) {
            $this->respond(422, ['message' => 'Les ressources sélectionnées ne sont pas valides pour cette compagnie.']);
        }
    }

    public function deleteTrip(array $user, int $tripId): void
    {
        $company = $this->requiredCompany($user);
        
        $deleted = $this->companyModel->deleteTrip((int) $company['id'], $tripId);

        if (!$deleted) {
            $this->respond(404, ['message' => 'Trajet introuvable pour cette compagnie.']);
        }

        $this->recordActivity((int) $company['id'], $user, 'trip.cancelled', "Trajet #{$tripId} annulé.", 'trip', (string) $tripId);
        $this->respond(200, ['success' => true]);
    }

    private function requiredCompany(array $user): array
    {
        $company = $this->companyModel->getForUser((int) $user['id']);
        if (!$company) {
            $this->respond(404, ['message' => 'Aucune compagnie associée à ce compte.']);
        }

        return $company;
    }

    private function recordActivity(
        int $companyId,
        array $user,
        string $action,
        string $summary,
        string $entityType = 'company',
        ?string $entityId = null,
        array $details = []
    ): void {
        try {
            (new CompanyActivityLog())->record($companyId, $user, $action, $summary, $entityType, $entityId, $details);
        } catch (Throwable $exception) {
            error_log('Company activity log failed: ' . $exception->getMessage());
        }
    }

    private function requiredOwnerCompany(array $user): array
    {
        $company = $this->requiredCompany($user);
        if ($company['membership_role'] !== 'owner' && $user['role'] !== 'admin') {
            $this->respond(403, ['message' => 'Seul le propriétaire de la compagnie peut modifier ses ressources.']);
        }

        return $company;
    }

    private function requiredBusCreatorCompany(array $user): array
    {
        if ($user['role'] === 'chef_gare') {
            $stationId = (int) ($user['id_gare'] ?? 0);
            if ($stationId <= 0) {
                $this->respond(403, ['message' => 'Aucune gare n’est associée à ce compte.']);
            }

            $company = $this->companyModel->getForStationManager($stationId);
            if (!$company) {
                $this->respond(404, ['message' => 'La compagnie de cette gare est introuvable.']);
            }

            return $company;
        }

        $company = $this->requiredCompany($user);
        if ($company['membership_role'] !== 'owner' && $user['role'] !== 'admin') {
            $this->respond(403, ['message' => 'Seul le propriétaire ou le chef de gare peut ajouter un car.']);
        }

        return $company;
    }

    private function respond(int $status, array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}