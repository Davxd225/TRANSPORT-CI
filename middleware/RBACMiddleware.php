<?php
/**
 * Middleware de Contrôle d'Accès Basé sur les Rôles (RBAC)
 * 
 * Ce middleware vérifie:
 * 1. La présence et validité du token JWT
 * 2. Les permissions du rôle pour la route demandée
 * 3. Les restrictions géographiques (ville/gare)
 * 4. Prévient les attaques IDOR (Insecure Direct Object Reference)
 */

class RBACMiddleware
{
    private $pdo;
    private $user = null;
    private $token = null;
    
    // Hiérarchie des rôles (ordre d'importance)
    private $roleHierarchy = [
        'assistant' => 4,      // Global - Accès à tout
        'admin_ville' => 3,    // Restreint à sa ville
        'chef_gare' => 2,      // Restreint à sa gare
        'guichetier' => 1      // Scan uniquement
    ];

    // Permissions par rôle
    private $permissions = [
        'assistant' => [
            'GET' => ['admin-ville', 'chef-gare', 'guichetier', 'stats', 'analytics'],
            'POST' => ['admin-ville', 'chef-gare', 'guichetier', 'login'],
            'PUT' => ['admin-ville', 'chef-gare', 'guichetier'],
            'DELETE' => ['admin-ville', 'chef-gare', 'guichetier']
        ],
        'admin_ville' => [
            'GET' => ['admin-ville', 'chef-gare'],
            'POST' => ['admin-ville', 'chef-gare', 'login'],
            'PUT' => ['admin-ville', 'chef-gare'],
            'DELETE' => ['admin-ville', 'chef-gare']
        ],
        'chef_gare' => [
            'GET' => ['chef-gare', 'guichetier'],
            'POST' => ['chef-gare', 'guichetier', 'login'],
            'PUT' => ['chef-gare', 'guichetier'],
            'DELETE' => ['chef-gare', 'guichetier']
        ],
        'guichetier' => [
            'GET' => ['guichetier'],
            'POST' => ['guichetier', 'login'],
            'PUT' => [],
            'DELETE' => []
        ]
    ];

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Vérifie l'authentification et les permissions
     * 
     * @param string $method (GET, POST, PUT, DELETE)
     * @param string $resource (la route: 'admin-ville/chefs-gare', etc.)
     * @param int $resourceId (optionnel: ID de la ressource à vérifier)
     * @return bool true si autorisé, false sinon
     * @throws Exception si erreur
     */
    public function authorize($method, $resource, $resourceId = null)
    {
        try {
            // 1. Extraire et valider le token
            $this->extractAndValidateToken();

            // 2. Charger les informations de l'utilisateur
            if (!$this->loadUserFromToken()) {
                $this->respondError('Utilisateur non trouvé', 401);
            }

            // 3. Vérifier si le rôle a les permissions de base
            if (!$this->hasBasicPermission($method, $resource)) {
                $this->respondError(
                    "Accès refusé. Rôle '{$this->user['role']}' ne peut pas accéder à '$resource'",
                    403
                );
            }

            // 4. Vérifier les restrictions géographiques (IDOR prevention)
            if ($resourceId !== null) {
                if (!$this->canAccessResource($resource, $resourceId)) {
                    $this->respondError(
                        'Vous n\'avez pas accès à cette ressource',
                        403
                    );
                }
            }

            return true;

        } catch (Exception $e) {
            $this->respondError($e->getMessage(), 401);
        }
    }

    /**
     * Extrait le token du header Authorization
     * Format attendu: "Authorization: Bearer <token>"
     */
    private function extractAndValidateToken()
    {
        $headers = $this->getAuthorizationHeaders();

        if (empty($headers)) {
            throw new Exception('Token d\'authentification manquant');
        }

        // Extraire le token du header
        if (!preg_match('/Bearer\s+(.+?)$/', $headers, $matches)) {
            throw new Exception('Format d\'authentification invalide. Utilisez: Authorization: Bearer <token>');
        }

        $this->token = $matches[1];

        if (empty($this->token)) {
            throw new Exception('Token invalide');
        }
    }

    /**
     * Récupère les headers d'authentification
     * Gère les différentes façons de passer les headers selon le serveur
     */
    private function getAuthorizationHeaders()
    {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            return $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        return null;
    }

    /**
     * Valide et charge les données du token JWT
     * 
     * @return bool
     */
    private function loadUserFromToken()
    {
        try {
            // Décoder le JWT (sans validation de signature pour développement)
            // ⚠️ EN PRODUCTION: Implémenter la signature RS256 ou HS256
            $parts = explode('.', $this->token);

            if (count($parts) !== 3) {
                throw new Exception('Format de token invalide');
            }

            // Décoder le payload (partie 2)
            $payload = json_decode(base64_decode($parts[1]), true);

            if (!$payload) {
                throw new Exception('Payload du token invalide');
            }

            // Vérifier l'expiration
            if (isset($payload['exp']) && time() > $payload['exp']) {
                throw new Exception('Token expiré');
            }

            // Récupérer les infos complètes de l'utilisateur depuis la BD
            $stmt = $this->pdo->prepare('
                SELECT 
                    user_id, 
                    email, 
                    role, 
                    ville_id, 
                    gare_id, 
                    status
                FROM users 
                WHERE user_id = ? AND email = ?
                LIMIT 1
            ');

            $stmt->execute([$payload['user_id'], $payload['email']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                return false;
            }

            // Vérifier que l'utilisateur est actif
            if ($user['status'] !== 'actif') {
                throw new Exception('Compte utilisateur désactivé');
            }

            $this->user = $user;
            return true;

        } catch (Exception $e) {
            throw new Exception('Erreur de validation du token: ' . $e->getMessage());
        }
    }

    /**
     * Vérifie si le rôle a la permission de base pour accéder à cette ressource
     * 
     * @param string $method
     * @param string $resource
     * @return bool
     */
    private function hasBasicPermission($method, $resource)
    {
        $role = $this->user['role'];

        if (!isset($this->permissions[$role])) {
            return false;
        }

        if (!isset($this->permissions[$role][$method])) {
            return false;
        }

        // Extraire la ressource de base (ex: 'admin-ville' de 'admin-ville/chefs-gare')
        $baseResource = explode('/', $resource)[0];

        return in_array($baseResource, $this->permissions[$role][$method]);
    }

    /**
     * Vérifie que l'utilisateur peut accéder à cette ressource spécifique
     * Prévient les attaques IDOR
     * 
     * @param string $resource
     * @param int $resourceId
     * @return bool
     */
    private function canAccessResource($resource, $resourceId)
    {
        $role = $this->user['role'];

        // Assistant a accès à tout
        if ($role === 'assistant') {
            return true;
        }

        // Cas 1: Admin Ville accédant à un Chef de Gare
        if ($role === 'admin_ville' && strpos($resource, 'chefs-gare') !== false) {
            // Vérifier que le Chef de Gare appartient à la même ville
            $stmt = $this->pdo->prepare('
                SELECT ville_id FROM users 
                WHERE user_id = ? AND role = "chef_gare"
                LIMIT 1
            ');
            $stmt->execute([$resourceId]);
            $chef = $stmt->fetch(PDO::FETCH_ASSOC);

            return $chef && $chef['ville_id'] == $this->user['ville_id'];
        }

        // Cas 2: Chef de Gare accédant à un Guichetier
        if ($role === 'chef_gare' && strpos($resource, 'guichetier') !== false) {
            // Vérifier que le Guichetier appartient à la même gare
            $stmt = $this->pdo->prepare('
                SELECT gare_id FROM users 
                WHERE user_id = ? AND role = "guichetier"
                LIMIT 1
            ');
            $stmt->execute([$resourceId]);
            $guichetier = $stmt->fetch(PDO::FETCH_ASSOC);

            return $guichetier && $guichetier['gare_id'] == $this->user['gare_id'];
        }

        // Par défaut, refuser l'accès
        return false;
    }

    /**
     * Récupère l'utilisateur actuellement authentifié
     */
    public function getUser()
    {
        return $this->user;
    }

    /**
     * Récupère le rôle de l'utilisateur
     */
    public function getUserRole()
    {
        return $this->user['role'] ?? null;
    }

    /**
     * Récupère l'ID de l'utilisateur
     */
    public function getUserId()
    {
        return $this->user['user_id'] ?? null;
    }

    /**
     * Récupère l'ID de la ville (pour les admin_ville)
     */
    public function getVilleId()
    {
        return $this->user['ville_id'] ?? null;
    }

    /**
     * Récupère l'ID de la gare (pour les chef_gare et guichetier)
     */
    public function getGareId()
    {
        return $this->user['gare_id'] ?? null;
    }

    /**
     * Répondre avec une erreur en JSON
     */
    private function respondError($message, $statusCode)
    {
        http_response_code($statusCode);
        
        echo json_encode([
            'success' => false,
            'error' => $message,
            'code' => $statusCode
        ]);

        exit();
    }
}

/**
 * Utilitaire: Vérifier une permission spécifique dans le contrôleur
 */
function checkPermission($rbac, $method, $resource, $resourceId = null)
{
    return $rbac->authorize($method, $resource, $resourceId);
}

/**
 * Utilitaire: Obtenir les infos de l'utilisateur actuel
 */
function getCurrentUser($rbac)
{
    return $rbac->getUser();
}

/**
 * Utilitaire: Obtenir le rôle de l'utilisateur actuel
 */
function getCurrentUserRole($rbac)
{
    return $rbac->getUserRole();
}

?>
