<?php

declare(strict_types=1);

class RoleAuthorizationMiddleware
{
    private array $currentUser;

    public function __construct(array $currentUser)
    {
        $this->currentUser = $currentUser;
    }

    /**
     * Vérifie si l'utilisateur a un rôle autorisé
     */
    public function authorize(array $allowedRoles): bool
    {
        if (!isset($this->currentUser['role'])) {
            return false;
        }

        return in_array($this->currentUser['role'], $allowedRoles, true);
    }

    /**
     * Vérifie si l'utilisateur peut voir les données d'une ville spécifique
     */
    public function canAccessVille(int $idVille): bool
    {
        // L'Assistant peut voir toutes les villes
        if ($this->currentUser['role'] === 'assistant') {
            return true;
        }

        // L'Admin de Ville ne peut voir que sa ville
        if ($this->currentUser['role'] === 'admin_ville') {
            return (int) $this->currentUser['id_ville'] === $idVille;
        }

        return false;
    }

    /**
     * Vérifie si l'utilisateur peut voir les données d'une gare spécifique
     */
    public function canAccessGare(int $idGare): bool
    {
        // L'Assistant et l'Admin de Ville peuvent voir toutes les gares
        if (in_array($this->currentUser['role'], ['assistant', 'admin_ville'], true)) {
            return true;
        }

        // Le Chef de Gare ne peut voir que sa gare
        if ($this->currentUser['role'] === 'chef_gare') {
            return (int) $this->currentUser['id_gare'] === $idGare;
        }

        // Le Guichetier ne peut voir que sa gare
        if ($this->currentUser['role'] === 'guichetier') {
            return (int) $this->currentUser['id_gare'] === $idGare;
        }

        return false;
    }

    /**
     * Vérifie si l'utilisateur peut voir les données d'un utilisateur spécifique
     */
    public function canAccessUser(array $targetUser): bool
    {
        // L'Assistant peut voir tous les utilisateurs
        if ($this->currentUser['role'] === 'assistant') {
            return true;
        }

        // L'Admin de Ville peut voir les utilisateurs de sa ville
        if ($this->currentUser['role'] === 'admin_ville') {
            // Si l'utilisateur cible est un Chef de Gare, vérifier que sa gare est dans la ville
            if ($targetUser['role'] === 'chef_gare') {
                // Vérifier via la gare (pas encore accessible ici, mais logique à implémenter)
                return true; // À améliorer avec une requête DB pour vérifier id_ville de la gare
            }
            return false;
        }

        // Le Chef de Gare peut voir les utilisateurs de sa gare
        if ($this->currentUser['role'] === 'chef_gare') {
            return $targetUser['role'] === 'guichetier' && 
                   (int) $targetUser['id_gare'] === (int) $this->currentUser['id_gare'];
        }

        return false;
    }

    /**
     * Récupère le rôle actuel
     */
    public function getRole(): string
    {
        return $this->currentUser['role'] ?? 'unknown';
    }

    /**
     * Récupère l'ID de l'utilisateur
     */
    public function getUserId(): ?int
    {
        return $this->currentUser['id'] ?? null;
    }

    /**
     * Récupère la ville assignée (si applicable)
     */
    public function getAssignedVille(): ?int
    {
        return $this->currentUser['id_ville'] ?? null;
    }

    /**
     * Récupère la gare assignée (si applicable)
     */
    public function getAssignedGare(): ?int
    {
        return $this->currentUser['id_gare'] ?? null;
    }
}
